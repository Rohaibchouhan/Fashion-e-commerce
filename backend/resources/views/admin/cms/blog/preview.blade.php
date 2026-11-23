@extends('admin.layouts.app')

@section('title', 'Preview: ' . $post->title)
@section('page_title', 'Story Preview')

@section('content')
<div class="space-y-6">
    <!-- Top Preview Control Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center space-x-3">
            <a href="{{ route('admin.cms.blog') }}" class="px-3.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold rounded-xl text-xs transition flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to Stories</span>
            </a>
            <div class="h-4 w-px bg-slate-200"></div>
            <span class="text-xs text-slate-500 font-medium">Status:</span>
            @if($post->status === 'published')
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Published</span>
            @elseif($post->status === 'draft')
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">Draft (Private)</span>
            @elseif($post->status === 'scheduled')
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">
                    Scheduled: {{ $post->scheduled_at ? $post->scheduled_at->format('M d, Y H:i') : 'Future' }}
                </span>
            @else
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200">Archived</span>
            @endif

            @if($post->is_featured)
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200 flex items-center gap-1">
                    <i class="fa-solid fa-star text-amber-600"></i> Featured Story
                </span>
            @endif
        </div>

        <div class="flex items-center space-x-2.5">
            <a href="{{ route('admin.cms.blog.edit', $post->id) }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs transition flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-pen"></i>
                <span>Edit Story</span>
            </a>
        </div>
    </div>

    <!-- Frontend Exact Look-and-Feel Container -->
    <div class="bg-white rounded-3xl border border-neutral-200/80 shadow-xs p-6 sm:p-12 max-w-5xl mx-auto">
        <article class="space-y-10">
            <!-- Breadcrumbs -->
            <nav class="flex items-center gap-2 text-xs text-neutral-400">
                <span>Home</span>
                <span>/</span>
                <span>Journal</span>
                <span>/</span>
                <span class="text-neutral-900 font-medium truncate max-w-md">{{ $post->title }}</span>
            </nav>

            <!-- Header Info -->
            <div class="space-y-4">
                <div class="flex flex-wrap items-center gap-3 text-xs text-neutral-500 font-semibold uppercase tracking-wider">
                    <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-800 font-bold text-[11px] border border-blue-100">
                        {{ $post->category->name ?? 'Style Guides' }}
                    </span>
                    <span>&bull;</span>
                    <span class="flex items-center gap-1.5">
                        <i class="fa-regular fa-clock text-neutral-400"></i> {{ $readingTime }} min read ({{ $wordCount }} words)
                    </span>
                    <span>&bull;</span>
                    <span>
                        @if($post->status === 'scheduled' && $post->scheduled_at)
                            Scheduled: {{ $post->scheduled_at->format('M d, Y') }}
                        @elseif($post->published_at)
                            {{ $post->published_at->format('M d, Y') }}
                        @else
                            {{ $post->created_at->format('M d, Y') }} (Draft)
                        @endif
                    </span>
                </div>

                <h1 class="text-3xl sm:text-5xl font-black text-neutral-900 tracking-tight leading-tight">
                    {{ $post->title }}
                </h1>

                @if($post->excerpt)
                <p class="text-base sm:text-lg text-neutral-600 leading-relaxed font-normal">
                    {{ $post->excerpt }}
                </p>
                @endif

                <!-- Author Block & Tags -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-3 border-t border-neutral-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full bg-neutral-900 text-white font-bold flex items-center justify-center text-xs">
                            {{ strtoupper(substr($post->author->name ?? 'WD', 0, 2)) }}
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-neutral-900">{{ $post->author->name ?? 'WearDay Atelier' }}</h4>
                            <p class="text-[10px] text-neutral-400">Atelier Editorial Team</p>
                        </div>
                    </div>

                    @if($post->tags->count() > 0)
                    <div class="flex flex-wrap items-center gap-1.5">
                        @foreach($post->tags as $tag)
                        <span class="px-2.5 py-1 rounded-lg bg-neutral-100 text-neutral-700 text-[11px] font-medium">
                            #{{ $tag->name }}
                        </span>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>

            <!-- Hero Cover Image -->
            @if($post->featured_image)
            <div class="relative w-full aspect-[21/9] rounded-3xl overflow-hidden bg-neutral-100 shadow-xs border border-neutral-200">
                <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" class="w-full h-full object-cover">
            </div>
            @endif

            <!-- Article Content Body (Summernote WYSIWYG Output with prose styling) -->
            <div class="max-w-3xl mx-auto text-sm sm:text-base text-neutral-800 leading-relaxed font-normal space-y-4">
                {!! $post->content !!}
            </div>

            <!-- Featured Pieces in This Guide Preview -->
            @if($products->count() > 0)
            <div class="pt-10 border-t border-neutral-200 space-y-6">
                <div class="flex items-center justify-between">
                    <h3 class="text-xl font-bold text-neutral-900">Featured In This Story</h3>
                    <span class="text-xs font-bold text-neutral-500">Curated Wardrobe Pieces</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                    @foreach($products as $prod)
                    <div class="rounded-2xl border border-neutral-200/80 p-4 space-y-3">
                        <div class="aspect-square rounded-xl bg-neutral-100 overflow-hidden">
                            @if($prod->images->first())
                            <img src="{{ $prod->images->first()->image_path }}" class="w-full h-full object-cover">
                            @endif
                        </div>
                        <div>
                            <div class="text-xs font-bold text-neutral-900 truncate">{{ $prod->name }}</div>
                            <div class="text-xs text-neutral-500">${{ number_format($prod->price, 2) }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Footer Details -->
            <div class="pt-8 border-t border-neutral-100 text-xs text-neutral-400 flex flex-wrap items-center justify-between gap-3">
                <span>Comments: {{ $post->allow_comments ? 'Enabled for readers' : 'Disabled for this article' }}</span>
                <span>SEO Meta Title: {{ $post->meta_title ?: 'Default Store Meta' }}</span>
                <span>Canonical: {{ $post->canonical_url ?: 'Default /blog/' . $post->slug }}</span>
            </div>
        </article>
    </div>
</div>
@endsection
