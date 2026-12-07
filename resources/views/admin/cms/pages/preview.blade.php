<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview: {{ $page->title }} — WearDay Atelier</title>
    @include('admin.partials.favicon')
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .font-serif { font-family: 'Playfair Display', serif; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
            vertical-align: middle;
        }
    </style>
</head>
<body class="bg-[#faf9f8] text-[#1c1b1f] antialiased min-h-screen flex flex-col">

    <!-- Admin Preview Top Banner -->
    <header class="sticky top-0 z-50 bg-slate-950 text-white px-6 py-3 shadow-md flex items-center justify-between">
        <div class="flex items-center gap-3">
            <span class="inline-flex items-center justify-center w-6 h-6 rounded bg-amber-500 text-slate-950 font-bold text-xs">P</span>
            <div class="flex items-center gap-2 text-xs">
                <span class="font-bold uppercase tracking-wider text-amber-400">Atelier Preview Mode</span>
                <span class="text-slate-400">•</span>
                <span class="text-slate-300">Viewing static page draft: <strong>{{ $page->title }}</strong></span>
                <span class="text-slate-500 font-mono">({{ $page->slug }})</span>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-xs text-slate-400 hidden sm:inline">Status: {{ $page->is_published ? 'Published' : 'Draft' }}</span>
            <a href="{{ route('admin.cms.pages.edit', $page) }}" class="px-3.5 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-semibold flex items-center gap-1.5 transition-colors">
                <span class="material-symbols-outlined text-[16px]">edit</span>
                <span>Back to Editor</span>
            </a>
            <a href="{{ route('admin.cms.pages') }}" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition-colors">
                CMS Directory
            </a>
        </div>
    </header>

    <!-- Public Storefront Navigation Mock -->
    @php $frontendUrl = rtrim(config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000')), '/'); @endphp
    <div class="border-b border-slate-200/80 bg-white/80 backdrop-blur-md px-8 py-5 flex items-center justify-between">
        <div class="flex items-center gap-8">
            <a href="{{ $frontendUrl }}/" class="text-xl font-black tracking-tight text-neutral-900">WearDay</a>
            <nav class="hidden md:flex items-center gap-6 text-xs uppercase tracking-wider text-slate-600 font-medium">
                <a href="{{ $frontendUrl }}/shop" class="hover:text-black transition-colors">Collection</a>
                <a href="{{ $frontendUrl }}/about" class="hover:text-black transition-colors">Atelier</a>
                <a href="{{ $frontendUrl }}/blog" class="hover:text-black transition-colors">Editorial</a>
            </nav>
        </div>
        <div class="flex items-center gap-4 text-xs font-medium text-slate-500">
            @if($page->is_published)
                <a href="{{ $page->liveUrl() }}" target="_blank" class="text-emerald-700 hover:underline font-semibold flex items-center gap-1">
                    <span>Open Live Page</span>
                    <span class="material-symbols-outlined text-[14px]">open_in_new</span>
                </a>
            @else
                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-semibold">Draft Preview — Not Publicly Visible</span>
            @endif
        </div>
    </div>

    <!-- Page Content Container (Matches Next.js /pages/[slug] Layout) -->
    <main class="flex-1 max-w-4xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-8 sm:py-14 space-y-8">
        <nav class="flex items-center gap-2 text-xs text-neutral-400">
            <a href="{{ $frontendUrl }}/" class="hover:text-neutral-700">Home</a>
            <span>/</span>
            <span class="text-neutral-700 font-medium">{{ $page->title }}</span>
        </nav>

        <header class="space-y-3 border-b border-neutral-200/80 pb-6">
            <span class="text-[11px] font-bold uppercase tracking-widest text-neutral-400">
                WearDay Atelier • Information
            </span>
            <h1 class="text-3xl sm:text-5xl font-black text-neutral-900 tracking-tight leading-tight">
                {{ $page->title }}
            </h1>
            @if($page->excerpt)
                <p class="text-sm sm:text-base text-neutral-600 leading-relaxed max-w-2xl pt-1">
                    {{ $page->excerpt }}
                </p>
            @endif
        </header>

        <!-- Rendered Editorial Body -->
        <article class="prose prose-neutral max-w-none text-xs sm:text-sm text-neutral-800 leading-relaxed space-y-4 pt-2">
            {!! $page->content !!}
        </article>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white py-12 px-6 text-center text-xs text-slate-400">
        <p>© {{ date('Y') }} WearDay Atelier. All rights reserved. Designed for timeless comfort and circular durability.</p>
    </footer>

</body>
</html>
