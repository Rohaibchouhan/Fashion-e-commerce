@extends('admin.layouts.app')

@section('title', 'Edit Banner: ' . $banner->title)
@section('page_title', 'Edit Banner: ' . $banner->title)

@section('content')
<div class="max-w-3xl space-y-6 text-xs">
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.cms.banners') }}" class="text-slate-500 hover:text-slate-900 font-semibold">
            &larr; Back to Banners
        </a>
        <span class="font-mono text-[11px] text-slate-400">ID #{{ $banner->id }}</span>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6 space-y-5">
        @if($errors->any())
        <div class="p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
            <div class="font-bold">Please fix the following validation errors:</div>
            @foreach($errors->all() as $error)
            <div>&bull; {{ $error }}</div>
            @endforeach
        </div>
        @endif

        <form action="{{ route('admin.cms.banners.update', $banner->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4" onsubmit="this.querySelector('button[type=submit]').disabled=true;">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Banner Title *</label>
                <input type="text" name="title" value="{{ old('title', $banner->title) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Subtitle / Caption</label>
                <input type="text" name="subtitle" value="{{ old('subtitle', $banner->subtitle) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
            </div>

            <div class="p-4 rounded-lg border border-slate-200 bg-slate-50/60 space-y-3">
                <div class="font-semibold text-slate-800">Desktop Banner Image</div>
                @if($banner->image_desktop)
                <img src="{{ $banner->image_desktop }}" alt="{{ $banner->title }}" class="w-full max-h-44 object-cover rounded-lg border border-slate-200">
                @endif
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Upload Replacement Image</label>
                        <input type="file" name="image_desktop_file" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-slate-600">
                        <p class="text-[10px] text-slate-400 mt-1">Leave blank to keep existing desktop image.</p>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Or Image Desktop URL</label>
                        <input type="url" name="image_desktop" value="{{ old('image_desktop') }}" placeholder="Optional https://..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="p-4 rounded-lg border border-slate-200 bg-slate-50/60 space-y-3">
                <div class="font-semibold text-slate-800">Mobile Banner Image (Optional)</div>
                @if($banner->image_mobile)
                <div class="flex items-center gap-4">
                    <img src="{{ $banner->image_mobile }}" alt="{{ $banner->title }} mobile" class="w-24 h-24 object-cover rounded-lg border border-slate-200">
                    <label class="inline-flex items-center gap-2 cursor-pointer text-rose-700 font-semibold">
                        <input type="checkbox" name="remove_image_mobile" value="1" class="w-3.5 h-3.5 rounded border-rose-300 text-rose-600">
                        <span>Remove mobile image</span>
                    </label>
                </div>
                @endif
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Upload Replacement Mobile Image</label>
                        <input type="file" name="image_mobile_file" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-slate-600">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Or Image Mobile URL</label>
                        <input type="url" name="image_mobile" value="{{ old('image_mobile') }}" placeholder="Optional https://..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Button Text</label>
                    <input type="text" name="button_text" value="{{ old('button_text', $banner->button_text) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Button URL</label>
                    <input type="text" name="button_url" value="{{ old('button_url', $banner->button_url) }}" placeholder="/shop or https://..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    @error('button_url')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Placement Position *</label>
                    <select name="position" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                        <option value="hero_main" {{ old('position', $banner->position) === 'hero_main' ? 'selected' : '' }}>Hero Main Slider</option>
                        <option value="promo_strip" {{ old('position', $banner->position) === 'promo_strip' ? 'selected' : '' }}>Promo Strip</option>
                        <option value="collection_banner" {{ old('position', $banner->position) === 'collection_banner' ? 'selected' : '' }}>Collection Feature Banner</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Sort Order</label>
                    <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $banner->sort_order ?? 0) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>
            </div>

            <div class="pt-2 border-t border-slate-100">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none pt-2">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $banner->is_active ?? true) ? 'checked' : '' }} class="w-4 h-4 text-slate-950 rounded border-slate-300">
                    <span class="font-semibold text-slate-700">Active Banner</span>
                </label>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('admin.cms.banners') }}" class="px-4 py-2 border border-slate-300 rounded-lg font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition shadow-sm cursor-pointer">
                    Save Banner Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
