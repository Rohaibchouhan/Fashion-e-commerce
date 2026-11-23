<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview: {{ $page->title }} — WearDay Atelier</title>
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
    <div class="border-b border-slate-200/80 bg-white/80 backdrop-blur-md px-8 py-5 flex items-center justify-between">
        <div class="flex items-center gap-8">
            <a href="/" class="text-xl font-bold tracking-widest uppercase font-serif">WearDay</a>
            <nav class="hidden md:flex items-center gap-6 text-xs uppercase tracking-wider text-slate-600 font-medium">
                <a href="/shop" class="hover:text-black transition-colors">Collection</a>
                <a href="/pages/about-us" class="hover:text-black transition-colors">Atelier</a>
                <a href="/blog" class="hover:text-black transition-colors">Editorial</a>
            </nav>
        </div>
        <div class="flex items-center gap-4 text-xs font-medium text-slate-500">
            <span>Official Atelier Journal</span>
        </div>
    </div>

    <!-- Page Content Container -->
    <main class="flex-1 max-w-4xl mx-auto w-full px-6 py-16">
        <div class="space-y-4 text-center max-w-2xl mx-auto mb-14">
            <span class="text-[11px] font-bold uppercase tracking-widest text-slate-400">Atelier Editorial</span>
            <h1 class="text-4xl sm:text-5xl font-bold tracking-tight text-slate-900 font-serif leading-tight">
                {{ $page->title }}
            </h1>
            @if($page->excerpt)
                <p class="text-base text-slate-500 leading-relaxed pt-2">
                    {{ $page->excerpt }}
                </p>
            @endif
            <div class="pt-4 flex items-center justify-center gap-4 text-xs text-slate-400">
                <span>Updated {{ $page->updated_at ? $page->updated_at->format('F d, Y') : 'Recently' }}</span>
                <span>•</span>
                <span>WearDay Atelier Staff</span>
            </div>
        </div>

        <!-- Rendered Editorial Body -->
        <article class="prose prose-slate lg:prose-lg mx-auto bg-white p-8 sm:p-12 rounded-2xl border border-slate-200/70 shadow-sm leading-relaxed text-slate-700">
            {!! $page->content !!}
        </article>
    </main>

    <!-- Footer -->
    <footer class="border-t border-slate-200 bg-white py-12 px-6 text-center text-xs text-slate-400">
        <p>© {{ date('Y') }} WearDay Atelier. All rights reserved. Designed for timeless comfort and circular durability.</p>
    </footer>

</body>
</html>
