@extends('admin.layouts.app')

@section('title', 'Categories')
@section('page_title', 'Category Architecture & Hierarchy')

@section('content')
<div class="space-y-6 text-xs">

    <!-- Global Homepage Slider Setting Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full {{ $showAllHomepage ? 'bg-emerald-500 animate-pulse' : 'bg-amber-500' }}"></span>
                <h3 class="font-bold text-slate-900 text-sm">Homepage Category Slider Controls</h3>
                <span class="px-2 py-0.5 rounded text-[10px] font-semibold tracking-wide uppercase {{ $showAllHomepage ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                    {{ $showAllHomepage ? 'Mode: Show All Categories' : 'Mode: Custom Curated Selection' }}
                </span>
            </div>
            <p class="text-slate-500 text-xs">
                @if($showAllHomepage)
                    Every active category automatically appears in the homepage carousel slider. Individual slider selections below are preserved in the background.
                @else
                    Only categories with <strong class="text-slate-800 font-semibold">Slider Visibility = Enabled</strong> appear in the homepage carousel slider.
                @endif
            </p>
        </div>

        <form action="{{ route('admin.categories.toggle_global_slider') }}" method="POST" class="shrink-0 flex items-center gap-3">
            @csrf
            <button type="submit" class="px-4 py-2 rounded-lg font-semibold text-xs transition flex items-center gap-2 {{ $showAllHomepage ? 'bg-slate-100 hover:bg-slate-200 text-slate-800 border border-slate-300' : 'bg-slate-950 hover:bg-slate-800 text-white shadow-sm' }}">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                </svg>
                <span>{{ $showAllHomepage ? 'Switch to Custom Selection' : 'Enable Show All Categories' }}</span>
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Left: Category List -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-4 border-b border-slate-200 flex items-center justify-between">
                    <span class="font-bold text-slate-900 text-sm">Categories List ({{ $categories->total() }})</span>
                    <span class="text-slate-400 text-xs">Click slider badges to toggle individual visibility</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider text-[10px] border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3">Category Name</th>
                                <th class="px-4 py-3">Slug</th>
                                <th class="px-4 py-3">Gender</th>
                                <th class="px-4 py-3">Parent</th>
                                <th class="px-4 py-3 text-center">Homepage Slider</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($categories as $cat)
                            <tr class="hover:bg-slate-50/50 transition">
                                <td class="px-4 py-3 font-semibold text-slate-900 flex items-center space-x-2">
                                    @if($cat->image)
                                    <img src="{{ $cat->image }}" class="w-7 h-7 object-cover rounded bg-slate-100 flex-shrink-0" onerror="this.style.display='none'">
                                    @else
                                    <div class="w-7 h-7 rounded bg-slate-100 flex items-center justify-center text-slate-400 text-[10px] font-bold flex-shrink-0">
                                        {{ strtoupper(substr($cat->name, 0, 1)) }}
                                    </div>
                                    @endif
                                    <span>{{ $cat->parent_id ? '— ' . $cat->name : $cat->name }}</span>
                                </td>
                                <td class="px-4 py-3 font-mono text-[11px] text-slate-500">{{ $cat->slug }}</td>
                                <td class="px-4 py-3 capitalize text-slate-700">{{ $cat->gender }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $cat->parent->name ?? 'Root' }}</td>
                                <td class="px-4 py-3 text-center">
                                    <form action="{{ route('admin.categories.toggle_slider', $cat->id) }}" method="POST" class="inline-block category-slider-form" data-id="{{ $cat->id }}">
                                        @csrf
                                        <button type="submit" 
                                            class="slider-toggle-btn group inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium transition border cursor-pointer {{ $cat->show_in_homepage_slider ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200' }}"
                                            title="Click to toggle individual slider visibility for {{ $cat->name }}">
                                            <span class="status-dot w-1.5 h-1.5 rounded-full {{ $cat->show_in_homepage_slider ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                                            <span class="status-text">{{ $cat->show_in_homepage_slider ? 'Enabled' : 'Disabled' }}</span>
                                            @if($showAllHomepage)
                                                <span class="text-[9px] text-emerald-600/70 ml-0.5" title="Visible on homepage because Show All is active">(live)</span>
                                            @endif
                                        </button>
                                    </form>
                                </td>
                                <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                                    <a href="{{ route('admin.categories.edit', $cat->id) }}" class="text-indigo-600 font-semibold hover:underline">Edit</a>
                                    <form action="{{ route('admin.categories.destroy', $cat->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete category \'{{ $cat->name }}\'?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @if($categories->hasPages())
            <div class="p-4 border-t border-slate-200 bg-slate-50">
                {{ $categories->links() }}
            </div>
            @endif
        </div>

        <!-- Right: Create Category Form -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit">
            <h4 class="font-bold text-slate-900 text-sm mb-4">Add New Category</h4>
            @if($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11px] space-y-1">
                @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
                @endforeach
            </div>
            @endif
            <form action="{{ route('admin.categories.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Category Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">URL Slug (Optional)</label>
                    <input type="text" name="slug" value="{{ old('slug') }}" placeholder="Auto-generated from name if blank" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono text-[11px] focus:outline-none focus:ring-1 focus:ring-slate-950">
                    @error('slug')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Parent Category</label>
                    <select name="parent_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                        <option value="">None (Top-Level Category)</option>
                        @foreach($parentCategories as $parent)
                        <option value="{{ $parent->id }}">{{ $parent->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Gender Segment *</label>
                    <select name="gender" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                        <option value="all">All / Universal</option>
                        <option value="men">Men</option>
                        <option value="women">Women</option>
                        <option value="unisex">Unisex</option>
                    </select>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Cover Image URL</label>
                    <input type="url" name="image" placeholder="https://images.unsplash.com/..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                    <p class="text-[11px] text-slate-400 mt-1">Direct image URL for cards &amp; slider thumbnails</p>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Short Description</label>
                    <textarea name="description" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950"></textarea>
                </div>

                <!-- Homepage Slider setting for new category -->
                <div class="pt-2 pb-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                        <input type="checkbox" name="show_in_homepage_slider" value="1" checked class="w-4 h-4 text-slate-950 rounded border-slate-300 focus:ring-slate-950">
                        <span class="font-semibold text-slate-700 text-xs">Show in Homepage Category Slider</span>
                    </label>
                    <p class="text-[11px] text-slate-400 mt-0.5 ml-6">When checked, this category is enabled for the homepage slider</p>
                </div>

                <button type="submit" class="w-full py-2.5 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition shadow-sm">
                    Create Category
                </button>
            </form>
        </div>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Ajax toggle for category slider without full page jump
    const forms = document.querySelectorAll('.category-slider-form');
    forms.forEach(form => {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = form.querySelector('.slider-toggle-btn');
            const dot = form.querySelector('.status-dot');
            const text = form.querySelector('.status-text');
            const token = form.querySelector('input[name="_token"]').value;

            try {
                btn.style.opacity = '0.5';
                btn.disabled = true;

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                });

                if (response.ok) {
                    const data = await response.json();
                    const isEnabled = data.show_in_homepage_slider;

                    if (isEnabled) {
                        btn.className = 'slider-toggle-btn group inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium transition border cursor-pointer bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100';
                        dot.className = 'status-dot w-1.5 h-1.5 rounded-full bg-emerald-500';
                        text.textContent = 'Enabled';
                    } else {
                        btn.className = 'slider-toggle-btn group inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium transition border cursor-pointer bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200';
                        dot.className = 'status-dot w-1.5 h-1.5 rounded-full bg-slate-400';
                        text.textContent = 'Disabled';
                    }
                } else {
                    form.submit(); // fallback to standard post
                }
            } catch (err) {
                form.submit(); // fallback to standard post
            } finally {
                btn.style.opacity = '1';
                btn.disabled = false;
            }
        });
    });
});
</script>
@endsection
