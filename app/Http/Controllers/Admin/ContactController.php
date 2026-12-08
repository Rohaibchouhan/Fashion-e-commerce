<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ContactReplyMail;
use App\Models\ActivityLog;
use App\Models\ContactMessage;
use App\Models\ContactReply;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizePermission($request, 'customers.view');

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

    public function show(Request $request, ContactMessage $contact): View
    {
        $this->authorizePermission($request, 'customers.view');

        if ($contact->status === 'unread' && $request->user()?->hasPermission('customers.manage')) {
            $contact->update(['status' => 'read']);
        }

        $contact->load(['resolvedBy', 'replies.adminUser']);

        return view('admin.contacts.show', compact('contact'));
    }

    public function updateStatus(Request $request, ContactMessage $contact): RedirectResponse
    {
        $this->authorizePermission($request, 'customers.manage');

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

    public function reply(Request $request, ContactMessage $contact): RedirectResponse
    {
        $actor = $this->authorizePermission($request, 'customers.manage');

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'reply_body' => ['required', 'string', 'min:2', 'max:5000'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        $subject = trim($validated['subject']);
        $replyBody = trim($validated['reply_body']);
        $idempotencyKey = !empty($validated['idempotency_key']) ? trim($validated['idempotency_key']) : null;

        if ($subject === '' || mb_strlen($replyBody) < 2) {
            throw ValidationException::withMessages([
                'reply_body' => ['Please enter a valid subject and reply message.'],
            ]);
        }

        if (!filter_var($contact->email, FILTER_VALIDATE_EMAIL)) {
            return back()->withInput()->with('error', 'The contact inquiry does not have a valid recipient email address.');
        }

        if ($idempotencyKey && ContactReply::where('contact_message_id', $contact->id)->where('idempotency_key', $idempotencyKey)->exists()) {
            return back()->with('warning', 'This reply was already submitted.');
        }

        try {
            DB::transaction(function () use ($contact, $actor, $subject, $replyBody, $idempotencyKey) {
                $reply = ContactReply::create([
                    'contact_message_id' => $contact->id,
                    'admin_user_id' => $actor->id,
                    'recipient_email' => $contact->email,
                    'subject' => $subject,
                    'body' => $replyBody,
                    'delivery_status' => 'queued',
                    'idempotency_key' => $idempotencyKey,
                ]);

                Mail::to($contact->email)->queue(new ContactReplyMail(
                    ticketNumber: $contact->ticket_number,
                    customerName: $contact->name,
                    replySubject: $subject,
                    replyBody: $replyBody,
                    originalMessage: $contact->message,
                    contactReplyId: $reply->id,
                ));

                EmailLog::create([
                    'recipient_email' => $contact->email,
                    'recipient_name' => $contact->name,
                    'subject' => "[WearDay Support] {$contact->ticket_number} - {$subject}",
                    'template_name' => 'emails.contact.reply',
                    'status' => 'queued',
                    'payload' => [
                        'contact_message_id' => $contact->id,
                        'reply_id' => $reply->id,
                        'ticket_number' => $contact->ticket_number,
                    ],
                    'sent_at' => now(),
                ]);

                if ($contact->status === 'unread') {
                    $contact->update(['status' => 'read']);
                }

                ActivityLog::log(
                    'contact.reply_queued',
                    "Queued reply to contact inquiry {$contact->ticket_number} by {$actor->name}.",
                    $contact
                );
            });
        } catch (Throwable $e) {
            Log::warning('Failed to queue contact reply email.', [
                'contact_message_id' => $contact->id,
                'ticket_number' => $contact->ticket_number,
                'error' => $e->getMessage(),
            ]);

            try {
                ContactReply::create([
                    'contact_message_id' => $contact->id,
                    'admin_user_id' => $actor->id,
                    'recipient_email' => $contact->email,
                    'subject' => $subject,
                    'body' => $replyBody,
                    'delivery_status' => 'failed',
                    'error_message' => 'Failed to dispatch reply to mail queue.',
                    'idempotency_key' => null,
                ]);

                EmailLog::create([
                    'recipient_email' => $contact->email,
                    'recipient_name' => $contact->name,
                    'subject' => "[WearDay Support] {$contact->ticket_number} - {$subject}",
                    'template_name' => 'emails.contact.reply',
                    'status' => 'failed',
                    'error_message' => 'Mail queue dispatch failed.',
                    'payload' => [
                        'contact_message_id' => $contact->id,
                        'ticket_number' => $contact->ticket_number,
                    ],
                ]);
            } catch (Throwable) {
                // Best-effort failure logging; never leak internal mail errors.
            }

            return back()->withInput()->with('error', 'Failed to send the reply email. Your draft has been preserved so you can try again.');
        }

        return back()->with('success', "Reply queued for {$contact->email} (Ticket {$contact->ticket_number}).");
    }

    protected function authorizePermission(Request $request, string $permission): User
    {
        $user = $request->user();
        if (!$user || !$user->hasPermission($permission)) {
            abort(403, "Unauthorized. Administrative permission ({$permission}) required.");
        }

        return $user;
    }
}
