<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('status', 'all');
        if (!in_array($filter, ['all', 'new', 'read'], true)) {
            $filter = 'all';
        }

        $messages = ContactMessage::query()
            ->when($filter !== 'all', fn ($builder) => $builder->where('status', $filter))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $counts = ['all' => 0, 'new' => 0, 'read' => 0];
        foreach (DB::table('contact_messages')->selectRaw('status, COUNT(*) AS total')->groupBy('status')->get() as $row) {
            $counts[$row->status] = (int) $row->total;
            $counts['all'] += (int) $row->total;
        }

        return view('admin.messages', [
            'title' => 'Messages',
            'messages' => $messages,
            'filter' => $filter,
            'counts' => $counts,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'message_id' => ['required', 'integer', 'min:1'],
            'action' => ['required', 'in:read,unread,delete'],
        ]);

        $message = ContactMessage::find((int) $validated['message_id']);

        if (!$message) {
            return redirect()->route('admin.messages.index')->with('error', 'That message action was not valid.');
        }

        if ($validated['action'] === 'delete') {
            $message->delete();
            return redirect()->route('admin.messages.index')->with('success', 'Message deleted.');
        }

        $status = $validated['action'] === 'read' ? 'read' : 'new';
        $message->status = $status;
        $message->save();

        return redirect()->route('admin.messages.index')
            ->with('success', $status === 'read' ? 'Marked as read.' : 'Marked as unread.');
    }
}
