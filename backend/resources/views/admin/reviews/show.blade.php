@extends('admin.layouts.app')

@section('title', 'Review #' . $review->id)
@section('page_title', 'Review Moderation: #' . $review->id)

@section('content')
<div class="max-w-4xl space-y-6 text-xs">
    <!-- Breadcrumb & Back -->
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.reviews') }}" class="inline-flex items-center gap-2 text-slate-500 hover:text-slate-800 transition font-semibold">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to All Reviews</span>
        </a>

        @php $st = $review->status ?? ($review->is_approved ? 'approved' : 'pending'); @endphp
        <div class="flex items-center gap-2">
            @if($st === 'approved')
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                <i class="fa-solid fa-check"></i> Published & Live
            </span>
            @elseif($st === 'pending')
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold bg-amber-50 text-amber-800 border border-amber-200">
                <i class="fa-solid fa-clock"></i> Pending Moderation
            </span>
            @elseif($st === 'rejected')
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold bg-rose-50 text-rose-800 border border-rose-200">
                <i class="fa-solid fa-xmark"></i> Rejected
            </span>
            @elseif($st === 'hidden')
            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-bold bg-slate-100 text-slate-700 border border-slate-300">
                <i class="fa-solid fa-eye-slash"></i> Hidden
            </span>
            @endif
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <!-- Review Body -->
        <div class="p-6 space-y-6">
            <!-- Product & Customer Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 p-5 rounded-xl bg-slate-50 border border-slate-200/80">
                <!-- Product Section -->
                <div>
                    <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-2">Garment</div>
                    <div class="flex items-center gap-3">
                        @if($review->product->images->isNotEmpty())
                        <img src="{{ $review->product->images->first()->url }}" alt="{{ $review->product->name }}" class="w-14 h-16 object-cover rounded-lg border border-slate-200 shrink-0">
                        @else
                        <div class="w-14 h-16 rounded-lg bg-slate-200 border border-slate-300 flex items-center justify-center text-slate-400 shrink-0">
                            <i class="fa-solid fa-shirt text-lg"></i>
                        </div>
                        @endif
                        <div>
                            <div class="font-bold text-slate-900 text-sm">{{ $review->product->name }}</div>
                            <div class="text-slate-500 font-mono text-[11px]">SKU: {{ $review->product->sku }}</div>
                            <div class="text-[11px] text-slate-400 mt-1">
                                Overall Product Rating: <span class="font-bold text-slate-700">{{ number_format($review->product->rating, 1) }}★</span> ({{ $review->product->review_count }} reviews)
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Section -->
                <div>
                    <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-2">Customer & Order</div>
                    <div class="space-y-1">
                        <div class="font-bold text-slate-900 text-sm">{{ $review->user?->name ?? 'Customer' }}</div>
                        <div class="text-slate-500 text-[11px]">{{ $review->user?->email ?? 'No email on record' }}</div>
                        <div class="pt-1.5 flex flex-wrap items-center gap-2">
                            @if($review->is_verified_purchase)
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-800 bg-emerald-100/70 px-2.5 py-0.5 rounded-full border border-emerald-300">
                                <i class="fa-solid fa-circle-check"></i> Verified Buyer
                            </span>
                            @if($review->order)
                            <span class="text-slate-500 text-[11px]">
                                via Order <span class="font-mono font-bold text-slate-700">#{{ $review->order->order_number }}</span>
                            </span>
                            @endif
                            @else
                            <span class="inline-flex items-center gap-1 text-[10px] font-medium text-slate-500 bg-slate-200 px-2 py-0.5 rounded-full">
                                Unverified Review
                            </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rating & Content -->
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-slate-900 text-base">{{ $review->rating }} / 5 Stars</span>
                        <div class="flex items-center text-amber-400 text-sm">
                            @for($i = 1; $i <= 5; $i++)
                            <i class="fa-solid fa-star {{ $i <= $review->rating ? 'text-amber-400' : 'text-slate-200' }}"></i>
                            @endfor
                        </div>
                    </div>
                    <span class="text-slate-400 text-[11px]">{{ $review->created_at->format('F d, Y \a\t h:i A') }}</span>
                </div>

                <h3 class="text-base font-black text-slate-900">{{ $review->title }}</h3>
                <div class="p-5 rounded-xl bg-slate-50 border border-slate-200/80 leading-relaxed text-slate-700 text-xs">
                    {{ $review->comment }}
                </div>
            </div>

            <!-- Public Atelier Response -->
            <form action="{{ route('admin.reviews.reply', $review->id) }}" method="POST" class="p-5 rounded-xl bg-slate-50 border border-slate-200/80 space-y-3">
                @csrf
                <div class="flex items-center justify-between">
                    <label class="font-bold text-slate-900 text-xs flex items-center gap-2">
                        <i class="fa-solid fa-reply text-slate-400"></i>
                        <span>Public Response from WearDay</span>
                    </label>
                    @if($review->admin_reply)
                    <span class="text-[10px] text-emerald-700 font-semibold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">Response Published</span>
                    @endif
                </div>

                <textarea name="admin_reply" rows="3"
                          class="w-full p-3 bg-white border border-slate-200 rounded-lg text-xs text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-400"
                          placeholder="Compose a public comment from the customer care or atelier team...">{{ old('admin_reply', $review->admin_reply) }}</textarea>

                <div class="flex justify-end">
                    <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-bold transition shadow-2xs">
                        Save Public Response
                    </button>
                </div>
            </form>
        </div>

        <!-- Moderation Actions Footer -->
        <div class="p-5 border-t border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-3">
            <!-- Moderation Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                @if($st === 'pending')
                <form action="{{ route('admin.reviews.approve', $review->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i>
                        <span>Approve & Publish</span>
                    </button>
                </form>
                <form action="{{ route('admin.reviews.reject', $review->id) }}" method="POST" class="inline" onsubmit="return confirm('Reject this review?');">
                    @csrf
                    <button type="submit" class="px-4 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                        <i class="fa-solid fa-xmark"></i>
                        <span>Reject</span>
                    </button>
                </form>
                @elseif($st === 'approved')
                <form action="{{ route('admin.reviews.hide', $review->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-4 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 rounded-xl text-xs font-semibold transition flex items-center gap-1.5">
                        <i class="fa-solid fa-eye-slash"></i>
                        <span>Hide from Storefront</span>
                    </button>
                </form>
                @elseif($st === 'hidden' || $st === 'rejected')
                <form action="{{ route('admin.reviews.restore', $review->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Restore Review</span>
                    </button>
                </form>
                @endif
            </div>

            <!-- Delete Review -->
            <form action="{{ route('admin.reviews.destroy', $review->id) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this review? This action cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 rounded-xl text-xs font-bold transition flex items-center gap-1.5">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Delete Review</span>
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
