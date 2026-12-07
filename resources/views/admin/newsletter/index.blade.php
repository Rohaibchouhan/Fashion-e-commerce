@extends('admin.layouts.app')

@section('title', 'Newsletter Subscribers')
@section('page_title', 'Newsletter Subscribers')
@section('page_subtitle', 'Manage newsletter subscriptions and opt-out status')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white border border-[#E8ECEF] rounded-lg p-4">
            <div class="text-[11px] font-semibold text-[#6B7280] uppercase">Total Records</div>
            <div class="text-2xl font-bold text-[#111111] mt-1 font-mono">{{ $counts['all'] }}</div>
        </div>
        <div class="bg-white border border-emerald-200 rounded-lg p-4">
            <div class="text-[11px] font-semibold text-emerald-700 uppercase">Subscribed</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1 font-mono">{{ $counts['subscribed'] }}</div>
        </div>
        <div class="bg-white border border-neutral-200 rounded-lg p-4">
            <div class="text-[11px] font-semibold text-neutral-600 uppercase">Unsubscribed</div>
            <div class="text-2xl font-bold text-neutral-700 mt-1 font-mono">{{ $counts['unsubscribed'] }}</div>
        </div>
    </div>

    <div class="bg-white border border-[#E8ECEF] rounded-lg p-5">
        <form method="GET" action="{{ route('admin.newsletter') }}" class="flex flex-wrap gap-3 mb-5">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by email..." class="px-3 py-2 text-xs border border-[#E8ECEF] rounded-md w-64">
            <select name="status" class="px-3 py-2 text-xs border border-[#E8ECEF] rounded-md">
                <option value="all">All Statuses</option>
                <option value="subscribed" @selected(request('status') === 'subscribed')>Subscribed</option>
                <option value="unsubscribed" @selected(request('status') === 'unsubscribed')>Unsubscribed</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-[#111111] text-white text-xs font-semibold rounded-md">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-[#E8ECEF] text-[#6B7280] uppercase text-[10px]">
                    <tr>
                        <th class="py-2.5 px-3">Email</th>
                        <th class="py-2.5 px-3">Status</th>
                        <th class="py-2.5 px-3">Source</th>
                        <th class="py-2.5 px-3">Subscribed At</th>
                        <th class="py-2.5 px-3">Unsubscribed At</th>
                        <th class="py-2.5 px-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#F0F2F5]">
                    @forelse($subscribers as $sub)
                    <tr class="hover:bg-[#F8F9FA]">
                        <td class="py-3 px-3 font-medium text-[#111111]">{{ $sub->email }}</td>
                        <td class="py-3 px-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $sub->status === 'subscribed' ? 'bg-emerald-100 text-emerald-700' : 'bg-neutral-200 text-neutral-700' }}">
                                {{ $sub->status }}
                            </span>
                        </td>
                        <td class="py-3 px-3 text-[#6B7280]">{{ $sub->consent_source }}</td>
                        <td class="py-3 px-3 text-[#6B7280]">{{ $sub->subscribed_at?->format('M d, Y H:i') ?? '—' }}</td>
                        <td class="py-3 px-3 text-[#6B7280]">{{ $sub->unsubscribed_at?->format('M d, Y H:i') ?? '—' }}</td>
                        <td class="py-3 px-3 text-right">
                            <form method="POST" action="{{ route('admin.newsletter.status', $sub) }}" class="inline">
                                @csrf
                                <input type="hidden" name="status" value="{{ $sub->status === 'subscribed' ? 'unsubscribed' : 'subscribed' }}">
                                <button type="submit" class="text-xs font-semibold text-[#111111] hover:underline">
                                    {{ $sub->status === 'subscribed' ? 'Unsubscribe' : 'Reactivate' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-[#6B7280]">No newsletter subscribers found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $subscribers->links() }}</div>
    </div>
</div>
@endsection
