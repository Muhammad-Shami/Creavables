<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\ContactMessage;
use App\Services\EmailNotifications;
use Throwable;

class AdminContactMessageController extends Controller {
    public function index(Request $request): View {
        $search = $request->query('search');
        $filter = $request->query('filter', 'all');

        $messages = new LengthAwarePaginator([], 0, 10);
        $unreadCount = 0;

        try {
            $query = ContactMessage::orderByDesc('created_at');

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('subject', 'like', "%{$search}%")
                      ->orWhere('message', 'like', "%{$search}%");
                });
            }

            if ($filter === 'unread') {
                $query->where('is_read', false);
            } elseif ($filter === 'read') {
                $query->where('is_read', true);
            }

            $messages = $query->paginate(10)->withQueryString();
            $unreadCount = ContactMessage::where('is_read', false)->count();
        } catch (Throwable $e) {}

        return view('admin.contact-messages.index', [
            'adminTitle' => 'Contact Inquiries',
            'messages' => $messages,
            'search' => $search,
            'filter' => $filter,
            'unreadCount' => $unreadCount
        ]);
    }

    public function show($id): View {
        $message = ContactMessage::findOrFail($id);

        if (!$message->is_read) {
            try {
                $message->update(['is_read' => true]);
            } catch (Throwable $e) {}
        }

        return view('admin.contact-messages.show', [
            'adminTitle' => "Message from {$message->name}",
            'msg' => $message
        ]);
    }

    public function toggleRead($id): RedirectResponse {
        $message = ContactMessage::findOrFail($id);
        $newStatus = !$message->is_read;

        $message->update(['is_read' => $newStatus]);

        $statusText = $newStatus ? 'marked as read' : 'marked as unread';

        return back()->with('success', "Message from {$message->name} was {$statusText}.");
    }

    public function reply(Request $request, $id, EmailNotifications $emails): RedirectResponse {
        $message = ContactMessage::findOrFail($id);

        $validated = $request->validate([
            'reply_message' => 'required|string|max:5000',
        ]);

        if (!$emails->contactReply($message, $validated['reply_message'])) {
            return back()
                ->withInput()
                ->with('error', 'The reply could not be sent. Please check the BREVO_* settings in .env and storage/logs/laravel.log, then try again.');
        }

        if (!$message->is_read) {
            $message->update(['is_read' => true]);
        }

        return back()->with('success', "Your reply was emailed to {$message->email}.");
    }

    public function destroy($id): RedirectResponse {
        $message = ContactMessage::findOrFail($id);
        $sender = $message->name;

        $message->delete();

        return redirect()->route('admin.contact-messages.index')
            ->with('success', "Message from {$sender} was deleted successfully.");
    }
}
