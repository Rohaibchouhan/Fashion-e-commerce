@extends('admin.layouts.app')

@section('title', 'Product Reviews & Moderation')
@section('page_title', 'Product Reviews & Moderation')

@section('content')
<div x-data="{
    detailModalOpen: false,
    deleteModalOpen: false,
    selectedReview: null,
    deleteUrl: '',
    openDetail(rev) {
        this.selectedReview = rev;
        this.detailModalOpen = true;
    },
    confirmDelete(url, rev) {
        this.deleteUrl = url;
        this.selectedReview = rev;
        this.deleteModalOpen = true;
    }
}" class="space-y-6 text-xs">

    <!-- Flash Notifications -->
    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between shadow-xs">
        <div class="flex items-center gap-2.5">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span class="font-medium">{{ session('success') }}</span>
        </div>
        <button type="button" @click="$el.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between shadow-xs">
        <div class="flex items-center gap-2.5">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm"></i>
            <span class="font-medium">{{ session('error') }}</span>
        </div>
        <button type="button" @click="$el.parentElement.remove()" class="text-rose-600 hover:text-rose-800">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    @endif

    <!-- Metric KPI Cards -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <a href="{{ route('admin.reviews') }}" class="p-4 rounded-xl bg-white border border-slate-200 shadow-2xs hover:border-slate-300 transition block">
            <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Total Reviews</div>
            <div class="text-2xl font-black text-slate-900 mt-1">{{ number_format($counts['all']) }}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">All customer submissions</div>
        </a>

        <a href="{{ route('admin.reviews', ['status' => 'pending']) }}" class="p-4 rounded-xl bg-white border {{ request('status') === 'pending' ? 'border-amber-400 ring-2 ring-amber-100' : 'border-slate-200' }} shadow-2xs hover:border-amber-300 transition block">
            <div class="flex items-center justify-between">
                <span class="text-[10px] uppercase font-bold text-amber-600 tracking-wider">Pending</span>
                @if($counts['pending'] > 0)
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                @endif
            </div>
            <div class="text-2xl font-black text-amber-600 mt-1">{{ number_format($counts['pending']) }}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">Requires moderation</div>
        </a>

        <a href="{{ route('admin.reviews', ['status' => 'approved']) }}" class="p-4 rounded-xl bg-white border {{ request('status') === 'approved' ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-slate-200' }} shadow-2xs hover:border-emerald-300 transition block">
            <div class="text-[10px] uppercase font-bold text-emerald-600 tracking-wider">Approved</div>
            <div class="text-2xl font-black text-emerald-700 mt-1">{{ number_format($counts['approved']) }}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">Live on storefront</div>
        </a>

        <a href="{{ route('admin.reviews', ['status' => 'rejected']) }}" class="p-4 rounded-xl bg-white border {{ request('status') === 'rejected' ? 'border-rose-400 ring-2 ring-rose-100' : 'border-slate-200' }} shadow-2xs hover:border-rose-300 transition block">
            <div class="text-[10px] uppercase font-bold text-rose-600 tracking-wider">Rejected</div>
            <div class="text-2xl font-black text-rose-600 mt-1">{{ number_format($counts['rejected']) }}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">Rejected submissions</div>
        </a>

        <a href="{{ route('admin.reviews', ['status' => 'hidden']) }}" class="p-4 rounded-xl bg-white border {{ request('status') === 'hidden' ? 'border-slate-400 ring-2 ring-slate-100' : 'border-slate-200' }} shadow-2xs hover:border-slate-300 transition block">
            <div class="text-[10px] uppercase font-bold text-slate-500 tracking-wider">Hidden / Archived</div>
            <div class="text-2xl font-black text-slate-700 mt-1">{{ number_format($counts['hidden']) }}</div>
            <div class="text-[10px] text-slate-500 mt-0.5">Hidden from store</div>
        </a>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs p-4 space-y-3">
        <!-- Quick Status Pills -->
        <div class="flex flex-wrap items-center gap-1.5 pb-2 border-b border-slate-100">
            @php $currentStatus = request('status', 'all'); @endphp
            <a href="{{ route('admin.reviews', array_merge(request()->except('status', 'page'), ['status' => 'all'])) }}"
               class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $currentStatus === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                All ({{ $counts['all'] }})
            </a>
            <a href="{{ route('admin.reviews', array_merge(request()->except('status', 'page'), ['status' => 'pending'])) }}"
               class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $currentStatus === 'pending' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200' }}">
                Pending Moderation ({{ $counts['pending'] }})
            </a>
            <a href="{{ route('admin.reviews', array_merge(request()->except('status', 'page'), ['status' => 'approved'])) }}"
               class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $currentStatus === 'approved' ? 'bg-emerald-700 text-white' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100 border border-emerald-200' }}">
                Approved & Live ({{ $counts['approved'] }})
            </a>
            <a href="{{ route('admin.reviews', array_merge(request()->except('status', 'page'), ['status' => 'rejected'])) }}"
               class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $currentStatus === 'rejected' ? 'bg-rose-700 text-white' : 'bg-rose-50 text-rose-800 hover:bg-rose-100 border border-rose-200' }}">
                Rejected ({{ $counts['rejected'] }})
            </a>
            <a href="{{ route('admin.reviews', array_merge(request()->except('status', 'page'), ['status' => 'hidden'])) }}"
               class="px-3 py-1.5 rounded-lg text-[11px] font-semibold transition {{ $currentStatus === 'hidden' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                Hidden ({{ $counts['hidden'] }})
            </a>
        </div>

        <!-- Search & Filter Form -->
        <form method="GET" action="{{ route('admin.reviews') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <input type="hidden" name="status" value="{{ request('status', 'all') }}">

            <!-- Search Field -->
            <div class="lg:col-span-4">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Search</label>
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Search customer, garment, review text..."
                           class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400 transition">
                </div>
            </div>

            <!-- Rating Filter -->
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Rating</label>
                <select name="rating" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400 transition">
                    <option value="all">All Ratings</option>
                    @foreach([5, 4, 3, 2, 1] as $star)
                    <option value="{{ $star }}" {{ request('rating') == (string) $star ? 'selected' : '' }}>
                        {{ $star }} Star{{ $star > 1 ? 's' : '' }} ({{ $star }}★)
                    </option>
                    @endforeach
                </select>
            </div>

            <!-- Verified Buyer Filter -->
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Buyer Status</label>
                <select name="verified" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400 transition">
                    <option value="all">All Submissions</option>
                    <option value="1" {{ request('verified') === '1' ? 'selected' : '' }}>Verified Buyers Only</option>
                    <option value="0" {{ request('verified') === '0' ? 'selected' : '' }}>Unverified Only</option>
                </select>
            </div>

            <!-- Date From -->
            <div class="lg:col-span-2">
                <label class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">From Date</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}"
                       class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400 transition">
            </div>

            <!-- Actions (Filter & Reset) -->
            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-2xs">
                    <i class="fa-solid fa-filter text-[10px]"></i>
                    <span>Apply</span>
                </button>
                @if(request()->anyFilled(['search', 'rating', 'verified', 'date_from', 'date_to']) || (request('status') && request('status') !== 'all'))
                <a href="{{ route('admin.reviews') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-lg text-xs font-medium transition" title="Clear Filters">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Reviews Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase tracking-wider text-[10px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Garment / Item</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Rating</th>
                        <th class="px-4 py-3">Review & Title</th>
                        <th class="px-4 py-3">Verification</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3 text-right">Moderation Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reviews as $rev)
                    @php
                        $jsonPayload = [
                            'id' => $rev->id,
                            'rating' => $rev->rating,
                            'title' => $rev->title,
                            'comment' => $rev->comment,
                            'status' => $rev->status ?? ($rev->is_approved ? 'approved' : 'pending'),
                            'is_verified' => (bool) $rev->is_verified_purchase,
                            'admin_reply' => $rev->admin_reply,
                            'date' => $rev->created_at->format('M d, Y h:i A'),
                            'customer' => [
                                'name' => $rev->user?->name ?? 'Customer',
                                'email' => $rev->user?->email ?? 'No email',
                            ],
                            'product' => [
                                'name' => $rev->product->name,
                                'sku' => $rev->product->sku,
                                'slug' => $rev->product->slug,
                                'image' => $rev->product->images->first()?->url,
                            ],
                            'order' => $rev->order ? [
                                'order_number' => $rev->order->order_number,
                                'status' => $rev->order->status->label(),
                            ] : null,
                            'approve_url' => route('admin.reviews.approve', $rev->id),
                            'reject_url' => route('admin.reviews.reject', $rev->id),
                            'hide_url' => route('admin.reviews.hide', $rev->id),
                            'restore_url' => route('admin.reviews.restore', $rev->id),
                            'reply_url' => route('admin.reviews.reply', $rev->id),
                            'delete_url' => route('admin.reviews.destroy', $rev->id),
                        ];
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition">
                        <!-- Garment / Product -->
                        <td class="px-4 py-3.5">
                            <div class="flex items-center gap-3">
                                @if($rev->product->images->isNotEmpty())
                                <img src="{{ $rev->product->images->first()->url }}" alt="{{ $rev->product->name }}" class="w-10 h-12 object-cover rounded border border-slate-200 shrink-0">
                                @else
                                <div class="w-10 h-12 rounded bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 shrink-0">
                                    <i class="fa-solid fa-shirt"></i>
                                </div>
                                @endif
                                <div>
                                    <a href="{{ route('admin.products.edit', $rev->product->id) }}" class="font-bold text-slate-900 hover:text-slate-600 transition block">
                                        {{ $rev->product->name }}
                                    </a>
                                    <span class="text-[10px] text-slate-400 font-mono">{{ $rev->product->sku }}</span>
                                </div>
                            </div>
                        </td>

                        <!-- Customer -->
                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-slate-900">{{ $rev->user?->name ?? 'Customer' }}</div>
                            <div class="text-[11px] text-slate-400">{{ $rev->user?->email ?? '—' }}</div>
                        </td>

                        <!-- Rating -->
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <div class="flex items-center gap-1 text-amber-500 font-bold">
                                <span>{{ $rev->rating }}</span>
                                <div class="flex items-center text-xs">
                                    @for($i = 1; $i <= 5; $i++)
                                        <i class="fa-solid fa-star {{ $i <= $rev->rating ? 'text-amber-400' : 'text-slate-200' }}"></i>
                                    @endfor
                                </div>
                            </div>
                        </td>

                        <!-- Review Text -->
                        <td class="px-4 py-3.5 max-w-xs">
                            <div class="font-bold text-slate-900 truncate" title="{{ $rev->title }}">{{ $rev->title }}</div>
                            <div class="text-slate-600 line-clamp-2 mt-0.5" title="{{ $rev->comment }}">{{ $rev->comment }}</div>
                            @if($rev->admin_reply)
                            <div class="mt-1 text-[10px] text-slate-500 italic flex items-center gap-1">
                                <i class="fa-solid fa-reply text-slate-400"></i>
                                <span>Store response attached</span>
                            </div>
                            @endif
                        </td>

                        <!-- Verified Buyer -->
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($rev->is_verified_purchase)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                <span>Verified Buyer</span>
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-500">
                                <span>Unverified</span>
                            </span>
                            @endif
                        </td>

                        <!-- Moderation Status -->
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @php
                                $st = $rev->status ?? ($rev->is_approved ? 'approved' : 'pending');
                            @endphp
                            @if($st === 'approved')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <i class="fa-solid fa-check"></i>
                                <span>Approved</span>
                            </span>
                            @elseif($st === 'pending')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                <i class="fa-solid fa-clock"></i>
                                <span>Pending</span>
                            </span>
                            @elseif($st === 'rejected')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                <i class="fa-solid fa-xmark"></i>
                                <span>Rejected</span>
                            </span>
                            @elseif($st === 'hidden')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300">
                                <i class="fa-solid fa-eye-slash"></i>
                                <span>Hidden</span>
                            </span>
                            @endif
                        </td>

                        <!-- Submission Date -->
                        <td class="px-4 py-3.5 whitespace-nowrap text-slate-500 text-[11px]">
                            <div>{{ $rev->created_at->format('M d, Y') }}</div>
                            <div class="text-[10px] text-slate-400">{{ $rev->created_at->format('h:i A') }}</div>
                        </td>

                        <!-- Moderation Actions -->
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <!-- View Details Modal Trigger -->
                                <button type="button"
                                        @click="openDetail({{ json_encode($jsonPayload) }})"
                                        class="p-1.5 text-slate-500 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 rounded-lg transition"
                                        title="View Review Details">
                                    <i class="fa-solid fa-eye"></i>
                                </button>

                                <!-- Status Actions -->
                                @if($st === 'pending')
                                    <!-- Approve -->
                                    <form action="{{ route('admin.reviews.approve', $rev->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-[11px] font-bold transition shadow-2xs"
                                                title="Approve and Publish">
                                            Approve
                                        </button>
                                    </form>
                                    <!-- Reject -->
                                    <form action="{{ route('admin.reviews.reject', $rev->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to reject this review? It will not appear on the storefront.');">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-[11px] font-bold transition"
                                                title="Reject Review">
                                            Reject
                                        </button>
                                    </form>
                                @elseif($st === 'approved')
                                    <!-- Hide -->
                                    <form action="{{ route('admin.reviews.hide', $rev->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-[11px] font-semibold transition"
                                                title="Hide from Storefront">
                                            Hide
                                        </button>
                                    </form>
                                @elseif($st === 'hidden' || $st === 'rejected')
                                    <!-- Restore -->
                                    <form action="{{ route('admin.reviews.restore', $rev->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 border border-emerald-200 rounded-lg text-[11px] font-bold transition"
                                                title="Restore Review">
                                            Restore
                                        </button>
                                    </form>
                                @endif

                                <!-- Delete -->
                                <button type="button"
                                        @click="confirmDelete('{{ route('admin.reviews.destroy', $rev->id) }}', {{ json_encode($jsonPayload) }})"
                                        class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition"
                                        title="Delete Review">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-12 text-center text-slate-400">
                            <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center mx-auto text-slate-400 mb-3 text-lg">
                                <i class="fa-solid fa-star"></i>
                            </div>
                            <div class="font-bold text-slate-700">No customer reviews found</div>
                            <p class="text-[11px] text-slate-400 mt-1 max-w-sm mx-auto">
                                No reviews matched your filter parameters. Try clearing your filters or search keywords.
                            </p>
                            @if(request()->anyFilled(['search', 'rating', 'verified', 'date_from', 'date_to']) || request('status') !== 'all')
                            <div class="mt-3">
                                <a href="{{ route('admin.reviews') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-900 text-white rounded-lg text-xs font-semibold">
                                    <i class="fa-solid fa-rotate-left text-[10px]"></i>
                                    <span>Reset Filters</span>
                                </a>
                            </div>
                            @endif
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($reviews->hasPages())
        <div class="p-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-[11px] text-slate-500">
                Showing {{ $reviews->firstItem() }} to {{ $reviews->lastItem() }} of {{ $reviews->total() }} reviews
            </div>
            <div>
                {{ $reviews->links() }}
            </div>
        </div>
        @endif
    </div>

    <!-- Review Inspection Detail Modal (Alpine.js) -->
    <div x-cloak x-show="detailModalOpen"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden transform transition-all"
             @click.away="detailModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">

            <!-- Modal Header -->
            <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-file-lines text-slate-500"></i>
                        <span>Review Details #<span x-text="selectedReview?.id"></span></span>
                    </h3>
                    <p class="text-[11px] text-slate-400 mt-0.5">Submitted on <span x-text="selectedReview?.date"></span></p>
                </div>
                <button type="button" @click="detailModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-6 space-y-5 text-xs max-h-[75vh] overflow-y-auto">
                <!-- Product & Customer Header Strip -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-xl bg-slate-50 border border-slate-200/80">
                    <!-- Product Info -->
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1">Garment Reviewed</div>
                        <div class="font-bold text-slate-900 text-sm" x-text="selectedReview?.product?.name"></div>
                        <div class="text-[11px] text-slate-500 font-mono mt-0.5">SKU: <span x-text="selectedReview?.product?.sku"></span></div>
                    </div>

                    <!-- Customer Info -->
                    <div>
                        <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1">Customer</div>
                        <div class="font-bold text-slate-900" x-text="selectedReview?.customer?.name"></div>
                        <div class="text-[11px] text-slate-500" x-text="selectedReview?.customer?.email"></div>
                        <div class="mt-1">
                            <template x-if="selectedReview?.is_verified">
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-800 bg-emerald-100/70 px-2 py-0.5 rounded-full border border-emerald-300">
                                    <i class="fa-solid fa-circle-check"></i> Verified Buyer
                                </span>
                            </template>
                            <template x-if="!selectedReview?.is_verified">
                                <span class="inline-flex items-center gap-1 text-[10px] font-medium text-slate-500 bg-slate-200/80 px-2 py-0.5 rounded-full">
                                    Unverified Review
                                </span>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- Star Rating & Review Title -->
                <div class="space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-900" x-text="selectedReview?.rating + ' / 5 Stars'"></span>
                        <div class="text-amber-400 flex items-center">
                            <template x-for="i in 5">
                                <i class="fa-solid fa-star text-xs" :class="i <= (selectedReview?.rating || 0) ? 'text-amber-400' : 'text-slate-200'"></i>
                            </template>
                        </div>
                    </div>
                    <h4 class="text-sm font-black text-slate-900" x-text="selectedReview?.title"></h4>
                </div>

                <!-- Review Content -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 leading-relaxed text-slate-700" x-text="selectedReview?.comment">
                </div>

                <!-- Admin Response Form -->
                <form :action="selectedReview?.reply_url" method="POST" class="space-y-2 pt-2 border-t border-slate-100">
                    @csrf
                    <label class="block font-bold text-slate-800 text-[11px]">
                        <i class="fa-solid fa-reply text-slate-400 mr-1"></i> Public Atelier Response
                    </label>
                    <textarea name="admin_reply" rows="3"
                              class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-slate-400 transition"
                              placeholder="Write an official response to this customer review..."
                              x-model="selectedReview.admin_reply"></textarea>
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition shadow-2xs">
                            Save Response
                        </button>
                    </div>
                </form>
            </div>

            <!-- Modal Footer Actions -->
            <div class="p-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between gap-2">
                <button type="button" @click="detailModalOpen = false" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-semibold transition">
                    Close
                </button>

                <div class="flex items-center gap-2">
                    <!-- Approve -->
                    <form :action="selectedReview?.approve_url" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg font-bold transition shadow-2xs">
                            Approve
                        </button>
                    </form>

                    <!-- Reject -->
                    <form :action="selectedReview?.reject_url" method="POST" class="inline" onsubmit="return confirm('Reject this review?');">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg font-bold transition">
                            Reject
                        </button>
                    </form>

                    <!-- Hide -->
                    <form :action="selectedReview?.hide_url" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="px-3 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-lg font-semibold transition">
                            Hide
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal (Alpine.js) -->
    <div x-cloak x-show="deleteModalOpen"
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0">

        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200 p-6 space-y-4 transform transition-all"
             @click.away="deleteModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100">

            <div class="w-12 h-12 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto text-lg">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>

            <div class="text-center space-y-1">
                <h3 class="text-sm font-bold text-slate-900">Delete Review Permanently?</h3>
                <p class="text-xs text-slate-500">
                    Are you sure you want to delete review #<span class="font-bold text-slate-800" x-text="selectedReview?.id"></span>?
                    This will remove the review and recalculate the product rating statistics.
                </p>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button type="button" @click="deleteModalOpen = false" class="flex-1 px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-semibold transition">
                    Cancel
                </button>
                <form :action="deleteUrl" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl font-bold transition shadow-xs">
                        Yes, Delete
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection
