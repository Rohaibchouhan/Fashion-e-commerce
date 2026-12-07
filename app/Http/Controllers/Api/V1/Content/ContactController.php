<?php

namespace App\Http\Controllers\Api\V1\Content;

use App\Http\Controllers\Controller;
use App\Mail\ContactMessageNotificationMail;
use App\Models\ContactMessage;
use App\Models\EmailLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ContactController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email:rfc|max:191',
            'order_number' => 'nullable|string|max:60',
            'topic' => 'required|string|in:order_inquiry,sizing,returns,collaboration,general',
            'message' => 'required|string|min:10|max:3000',
        ]);

        $ticketNumber = 'WD-MSG-' . Str::upper(Str::random(6));
        while (ContactMessage::where('ticket_number', $ticketNumber)->exists()) {
            $ticketNumber = 'WD-MSG-' . Str::upper(Str::random(6));
        }

        $contactMessage = ContactMessage::create([
            'ticket_number' => $ticketNumber,
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'order_number' => !empty($validated['order_number']) ? trim($validated['order_number']) : null,
            'topic' => $validated['topic'],
            'message' => trim($validated['message']),
            'status' => 'unread',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);

        $recipient = config('mail.contact_recipient') ?: config('mail.from.address');
        if (!empty($recipient)) {
            Mail::to($recipient)->queue(new ContactMessageNotificationMail($contactMessage));

            EmailLog::create([
                'recipient_email' => $recipient,
                'recipient_name' => 'WearDay Concierge',
                'subject' => "[WearDay Contact] {$contactMessage->ticket_number} - {$contactMessage->topic}",
                'template_name' => 'emails.contact.notification',
                'status' => 'queued',
                'payload' => [
                    'contact_message_id' => $contactMessage->id,
                    'ticket_number' => $contactMessage->ticket_number,
                ],
                'sent_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Your inquiry has been received. Our client concierge team will respond shortly.',
            'data' => [
                'id' => $contactMessage->id,
                'ticket_number' => $contactMessage->ticket_number,
                'status' => $contactMessage->status,
                'created_at' => $contactMessage->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
