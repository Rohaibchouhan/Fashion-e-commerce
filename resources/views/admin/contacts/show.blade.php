@extends('admin.layouts.app')

@section('title', 'Inquiry ' . $contact->ticket_number)
@section('page_title', 'Contact Inquiry ' . $contact->ticket_number)
@section('page_subtitle', 'Submitted by ' . $contact->name . ' (' . $contact->email . ')')

@section('content')
<div class="space-y-6 max-w-4xl">
    <a href="{{ route('admin.contacts') }}" class="inline-flex items-center text-xs font-semibold text-[#6B7280] hover:text-[#111111]">
        &larr; Back to Contact Inquiries
    </a>

    <div class="bg-white border border-[#E8ECEF] rounded-lg p-6 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#F0F2F5] pb-4">
            <div>
                <div class="text-xs text-[#6B7280]">Ticket Number</div>
                <div class="text-lg font-bold font-mono text-[#111111]">{{ $contact->ticket_number }}</div>
            </div>
            <div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold uppercase
                    {{ $contact->status === 'resolved' ? 'bg-emerald-100 text-emerald-700' : ($contact->status === 'read' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800') }}">
                    {{ $contact->status }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div><span class="text-[#6B7280]">Sender:</span> <strong>{{ $contact->name }}</strong></div>
            <div><span class="text-[#6B7280]">Email:</span> <strong>{{ $contact->email }}</strong></div>
            <div><span class="text-[#6B7280]">Topic:</span> <strong>{{ ucwords(str_replace('_', ' ', $contact->topic)) }}</strong></div>
            <div><span class="text-[#6B7280]">Order Number:</span> <strong>{{ $contact->order_number ?? 'N/A' }}</strong></div>
            <div><span class="text-[#6B7280]">Submitted:</span> <strong>{{ $contact->created_at?->toDayDateTimeString() }}</strong></div>
            @if($contact->resolved_at)
            <div><span class="text-[#6B7280]">Resolved:</span> <strong>{{ $contact->resolved_at->toDayDateTimeString() }}</strong> by {{ $contact->resolvedBy?->name ?? 'Admin' }}</div>
            @endif
        </div>

        <div class="pt-2">
            <div class="text-xs font-semibold uppercase text-[#6B7280] mb-2">Customer Message</div>
            <div class="p-4 rounded-md bg-[#F8F9FA] border border-[#E8ECEF] text-xs text-[#111111] whitespace-pre-wrap leading-relaxed">{{ $contact->message }}</div>
        </div>
    </div>

    <div class="bg-white border border-[#E8ECEF] rounded-lg p-6">
        <h3 class="text-sm font-bold text-[#111111] mb-4">Update Status & Internal Notes</h3>
        <form method="POST" action="{{ route('admin.contacts.status', $contact) }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#374151] mb-1">Status</label>
                <select name="status" class="px-3 py-2 text-xs border border-[#E8ECEF] rounded-md w-56">
                    <option value="unread" @selected($contact->status === 'unread')>Unread</option>
                    <option value="read" @selected($contact->status === 'read')>Read</option>
                    <option value="resolved" @selected($contact->status === 'resolved')>Resolved</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#374151] mb-1">Admin Notes</label>
                <textarea name="admin_notes" rows="4" class="w-full p-3 text-xs border border-[#E8ECEF] rounded-md" placeholder="Internal concierge notes...">{{ old('admin_notes', $contact->admin_notes) }}</textarea>
            </div>
            <button type="submit" class="px-5 py-2 bg-[#111111] text-white text-xs font-semibold rounded-md">Save Changes</button>
        </form>
    </div>
</div>
@endsection
