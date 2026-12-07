<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $query = ContactMessage::with('resolvedBy')->latest();

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('topic') && $request->topic !== 'all') {
            $query->where('topic', $request->topic);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%");
            });
        }

        $messages = $query->paginate(20)->withQueryString();
        $counts = [
            'all' => ContactMessage::count(),
            'unread' => ContactMessage::where('status', 'unread')->count(),
            'read' => ContactMessage::where('status', 'read')->count(),
            'resolved' => ContactMessage::where('status', 'resolved')->count(),
        ];

        return view('admin.contacts.index', compact('messages', 'counts'));
    }

    public function show(ContactMessage $contact): View
    {
        if ($contact->status === 'unread' && auth()->user()?->hasPermission('customers.manage')) {
            $contact->update(['status' => 'read']);
        }

        $contact->load('resolvedBy');

        return view('admin.contacts.show', compact('contact'));
    }

    public function updateStatus(Request $request, ContactMessage $contact): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:unread,read,resolved',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        $prevStatus = $contact->status;
        $update = [
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $contact->admin_notes,
        ];

        if ($validated['status'] === 'resolved') {
            $update['resolved_by'] = auth()->id();
            $update['resolved_at'] = now();
        } else {
            $update['resolved_by'] = null;
            $update['resolved_at'] = null;
        }

        $contact->update($update);

        ActivityLog::log(
            'contact.status_updated',
            "Updated contact inquiry {$contact->ticket_number} from '{$prevStatus}' to '{$validated['status']}'.",
            $contact
        );

        return back()->with('success', "Contact inquiry {$contact->ticket_number} updated to {$validated['status']}.");
    }
}
