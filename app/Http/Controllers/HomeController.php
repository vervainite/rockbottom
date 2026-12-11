<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class HomeController extends Controller
{
    public function index()
    {
        $products = Product::active()
            ->with('category:id,name,slug')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit((int) config('rockbottom.max_active_products'))
            ->get();

        $categories = Category::query()
            ->join('products', 'products.category_id', '=', 'categories.id')
            ->where('products.active', 1)
            ->groupBy('categories.id', 'categories.name')
            ->orderBy('categories.name')
            ->select('categories.id', 'categories.name')
            ->selectRaw('COUNT(products.id) AS total')
            ->get();

        $catalogData = $products->map(fn (Product $product): array => [
            'id' => (int) $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => (float) $product->price,
            'stock' => (int) $product->stock,
            'category' => $product->category?->name ?? 'Collectible',
            'image' => rb_product_image_url($product->image),
        ])->all();

        return view('home', [
            'products' => $products,
            'categories' => $categories,
            'catalogData' => $catalogData,
            'title' => 'RockBottom — Cute Things From The Depths',
            'description' => 'A curated collection of rare finds, mysterious characters, and little treasures waiting beneath the surface.',
            'bodyClass' => 'page-home',
            'navActive' => 'home',
        ]);
    }

    public function contact(Request $request)
    {
        if ($request->filled('website')) {
            return redirect('/#contact')->with('success', 'Thank you — your note is on its way.');
        }

        $data = [
            'name' => trim(mb_substr((string) $request->input('name', ''), 0, 120)),
            'email' => mb_strtolower(trim(mb_substr((string) $request->input('email', ''), 0, 190))),
            'message' => trim(mb_substr((string) $request->input('message', ''), 0, 2000)),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'min:2'],
            'email' => ['required', 'email', 'max:190'],
            'message' => ['required', 'min:10'],
        ], [
            'name.required' => 'Please tell us your name.',
            'name.min' => 'Please tell us your name.',
            'email.required' => 'Enter a valid email address.',
            'email.email' => 'Enter a valid email address.',
            'message.required' => 'A few more words, please — at least 10 characters.',
            'message.min' => 'A few more words, please — at least 10 characters.',
        ]);

        if ($validator->fails()) {
            return redirect('/#contact')
                ->withErrors($validator)
                ->withInput($data)
                ->with('error', 'Please check the highlighted fields.');
        }

        ContactMessage::create($data);

        return redirect('/#contact')
            ->with('success', 'Your note is safely below the surface. We will reply by email soon.');
    }
}
