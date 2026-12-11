<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    public function __construct(private ImageService $images)
    {
    }

    public function show()
    {
        $profile = auth()->user()->fresh();

        $ordersCount = (int) Order::where('user_id', $profile->id)->where('status', '<>', 'Cancelled')->count();
        $spent = (float) Order::where('user_id', $profile->id)->where('status', '<>', 'Cancelled')->sum('total');
        $treasures = (int) OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.user_id', $profile->id)
            ->where('orders.status', '<>', 'Cancelled')
            ->sum('order_items.quantity');

        $rank = $ordersCount >= 5 ? 'Abyss regular' : ($ordersCount >= 3 ? 'Reef keeper' : ($ordersCount >= 1 ? 'Beachcomber' : 'Newcomer'));
        $collectorNo = str_pad((string) $profile->id, 4, '0', STR_PAD_LEFT);

        return view('profile', [
            'profile' => $profile,
            'ordersCount' => $ordersCount,
            'spent' => $spent,
            'treasures' => $treasures,
            'rank' => $rank,
            'collectorNo' => $collectorNo,
            'joined' => rb_date($profile->created_at, 'M Y'),
            'avatarUrl' => rb_profile_image_url($profile->avatar),
            'coverUrl' => rb_profile_image_url($profile->cover),
            'cardStyle' => rb_card_style($profile->card_style),
            'styleMeta' => rb_card_styles()[rb_card_style($profile->card_style)],
            'title' => 'My profile — RockBottom',
            'bodyClass' => 'account-page',
            'navActive' => 'account',
            'accountActive' => 'profile',
        ]);
    }

    public function updateProfile(Request $request)
    {
        $profile = auth()->user();

        Validator::make($request->all(), [
            'email' => ['required', 'email', 'max:190', 'unique:users,email,' . $profile->id],
            'phone' => ['nullable', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'address' => ['nullable', 'max:500'],
        ], [
            'email.required' => 'Enter a valid email address.',
            'email.email' => 'Enter a valid email address.',
            'email.unique' => 'That email is already used by another account.',
            'phone.regex' => 'Enter a valid phone number.',
        ])->validate();

        $phone = trim((string) $request->input('phone', ''));
        $address = trim((string) $request->input('address', ''));

        $profile->forceFill([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
            'phone' => $phone !== '' ? $phone : null,
            'address' => $address !== '' ? $address : null,
        ])->save();

        return redirect()->to(route('profile') . '#details')
            ->with('success', 'Your contact details have been updated.');
    }

    public function updateCard(Request $request)
    {
        $profile = auth()->user();

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'min:2', 'max:120'],
            'bio' => ['nullable', 'max:200'],
            'card_style' => ['required', 'in:' . implode(',', array_keys(rb_card_styles()))],
        ], [
            'name.required' => 'Please enter the name on your card.',
            'name.min' => 'Please enter the name on your card.',
            'card_style.in' => 'Choose one of the card designs.',
            'card_style.required' => 'Choose one of the card designs.',
            'bio.max' => 'Keep the card line under 200 characters.',
        ]);

        if ($validator->fails()) {
            return redirect()->to(route('profile') . '#card-studio')
                ->withErrors($validator)
                ->withInput();
        }

        $oldAvatar = $profile->avatar;
        $oldCover = $profile->cover;
        $uploadedAvatar = null;
        $uploadedCover = null;
        $errors = [];

        if ($request->hasFile('avatar')) {
            try {
                $uploadedAvatar = $this->images->handleProfile($request->file('avatar'), (int) $profile->id, 'avatar');
            } catch (\RuntimeException $e) {
                $errors['avatar'] = $e->getMessage();
            }
        }

        if ($request->hasFile('cover')) {
            try {
                $uploadedCover = $this->images->handleProfile($request->file('cover'), (int) $profile->id, 'cover');
            } catch (\RuntimeException $e) {
                $errors['cover'] = $e->getMessage();
            }
        }

        if ($errors !== []) {
            if ($uploadedAvatar !== null) {
                $this->images->deleteProfile($uploadedAvatar);
            }
            if ($uploadedCover !== null) {
                $this->images->deleteProfile($uploadedCover);
            }
            return redirect()->to(route('profile') . '#card-studio')
                ->withErrors($errors)
                ->withInput();
        }

        $nextAvatar = $uploadedAvatar ?? ($request->boolean('remove_avatar') ? null : $oldAvatar);
        $nextCover = $uploadedCover ?? ($request->boolean('remove_cover') ? null : $oldCover);

        try {
            $profile->forceFill([
                'name' => trim((string) $request->input('name')),
                'bio' => trim((string) $request->input('bio', '')) !== '' ? trim((string) $request->input('bio')) : null,
                'card_style' => (string) $request->input('card_style'),
                'avatar' => $nextAvatar,
                'cover' => $nextCover,
            ])->save();
        } catch (\Throwable $e) {
            report($e);
            if ($uploadedAvatar !== null) {
                $this->images->deleteProfile($uploadedAvatar);
            }
            if ($uploadedCover !== null) {
                $this->images->deleteProfile($uploadedCover);
            }
            return redirect()->to(route('profile') . '#card-studio')
                ->withErrors(['form' => 'Your card could not be saved just now.'])
                ->withInput();
        }

        if ($oldAvatar !== null && $oldAvatar !== $nextAvatar) {
            $this->images->deleteProfile($oldAvatar);
        }
        if ($oldCover !== null && $oldCover !== $nextCover) {
            $this->images->deleteProfile($oldCover);
        }

        return redirect()->to(route('profile') . '#card-studio')
            ->with('success', 'Your collector card is ready.');
    }

    public function changePassword(Request $request)
    {
        $profile = auth()->user();

        $validator = Validator::make($request->all(), [
            'current_password' => ['required'],
            'new_password' => ['required', 'min:8', 'max:200'],
            'password_confirm' => ['required', 'same:new_password'],
        ], [
            'current_password.required' => 'That current password is not correct.',
            'new_password.min' => 'Use at least 8 characters.',
            'new_password.required' => 'Use at least 8 characters.',
            'password_confirm.same' => 'The new passwords do not match.',
            'password_confirm.required' => 'The new passwords do not match.',
        ]);

        if ($validator->fails()) {
            return redirect()->to(route('profile') . '#settings')
                ->withErrors($validator);
        }

        if (!Hash::check((string) $request->input('current_password'), $profile->password)) {
            return redirect()->to(route('profile') . '#settings')
                ->withErrors(['current_password' => 'That current password is not correct.']);
        }

        $profile->forceFill(['password' => (string) $request->input('new_password')])->save();
        $request->session()->regenerate();

        return redirect()->route('profile')->with('success', 'Your password has been changed.');
    }
}
