@extends('admin.layouts.app')

@section('title', 'Contact Inquiries')
@section('page_title', 'Contact Inquiries')
@section('page_subtitle', 'Customer concierge messages, support tickets, and resolution status')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4">
            <div class="text-[11px] font-semibold text-[#6B7280] uppercase">Total Inquiries</div>
            <div class="text-2xl font-bold text-[#111111] mt-1 font-mono">{{ $counts['all'] }}</div>
        </div>
        <div class="bg-white border border-amber-200 rounded-lg p-4">
            <div class="text-[11px] font-semibold text-amber-700 uppercase">Unread</div>
            <div class="text-2xl font-bold text-amber-700 mt-1 font-mono">{{ $counts['unread'] }}</div>
        </div>
        <div class="bg-white border border-blue-200 rounded-lg p-4">
            <div class="text-[11px] font-semibold text-blue-700 uppercase">Read</div>
            <div class="text-2xl font-bold text-blue-700 mt-1 font-mono">{{ $counts['read'] }}</div>
        </div>
        <div class="bg-white border border-emerald-200 rounded-lg p-4">
            <div class="text-[11px] font-semibold text-emerald-700 uppercase">Resolved</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1 font-mono">{{ $counts['resolved'] }}</div>
        </div>
    </div>

    <div class="bg-white border border-[#E8ECEF] rounded-lg p-5">
        <form method="GET" action="{{ route('admin.contacts') }}" class="flex flex-wrap gap-3 mb-5">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search ticket, name, email, order..." class="px-3 py-2 text-xs border border-[#E8ECEF] rounded-md w-64">
            <select name="status" class="px-3 py-2 text-xs border border-[#E8ECEF] rounded-md">
                <option value="all">All Statuses</option>
                <option value="unread" @selected(request('status') === 'unread')>Unread</option>
                <option value="read" @selected(request('status') === 'read')>Read</option>
                <option value="resolved" @selected(request('status') === 'resolved')>Resolved</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-[#111111] text-white text-xs font-semibold rounded-md">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-[#E8ECEF] text-[#6B7280] uppercase text-[10px]">
                    <tr>
                        <th class="py-2.5 px-3">Ticket</th>
                        <th class="py-2.5 px-3">Sender</th>
                        <th class="py-2.5 px-3">Topic</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3">Submitted</th>
                        <th class="py-2.5 px-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F0F2F5]">
                    @forelse($messages as $msg)
                    <tr class="hover:bg-[#F8F9FA]">
                        <td class="py-3 px-3 font-mono font-semibold text-[#111111]">{{ $msg->ticket_number }}</td>
                        <td class="py-3 px-3">
                            <div class="font-semibold text-[#111111]">{{ $msg->name }}</div>
                            <div class="text-[#6B7280]">{{ $msg->email }}</div>
                        </td>
                        <td class="py-3 px-3">{{ ucwords(str_replace('_', ' ', $msg->topic)) }}</td>
                        <td class="py-3 px-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $msg->status === 'resolved' ? 'bg-emerald-100 text-emerald-700' : ($msg->status === 'read' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800') }}">
                                {{ $msg->status }}
                            </span>
                        </td>
                        <td class="py-3 px-3 text-[#6B7280]">{{ $msg->created_at?->format('M d, Y H:i') }}</td>
                        <td class="py-3 px-3 text-right">
                            <a href="{{ route('admin.contacts.show', $msg) }}" class="text-xs font-semibold text-[#111111] hover:underline">View</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-[#6B7280]">No contact inquiries found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $messages->links() }}</div>
    </div>
</div>
@endsection
