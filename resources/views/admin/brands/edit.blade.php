@extends('admin.layouts.app')

@section('title', 'Edit Brand: ' . $brand->name)
@section('page_title', 'Edit Brand: ' . $brand->name)

@section('content')
<div class="max-w-3xl space-y-6 text-xs">
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.brands') }}" class="text-slate-500 hover:text-slate-900 font-semibold">
            &larr; Back to Brands
        </a>
        <span class="font-mono text-[11px] text-slate-400">
            ID #{{ $brand->id }} &bull; {{ $brand->products_count ?? 0 }} linked products
        </span>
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

        <form action="{{ route('admin.brands.update', $brand->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4" onsubmit="this.querySelector('button[type=submit]').disabled=true;">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Brand Name *</label>
                    <input type="text" name="name" value="{{ old('name', $brand->name) }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                    @error('name')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">URL Slug</label>
                    <input type="text" name="slug" value="{{ old('slug', $brand->slug) }}" placeholder="Auto-generated from name if blank" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono text-[11px] focus:outline-none focus:ring-1 focus:ring-slate-950">
                    <p class="text-[11px] text-slate-400 mt-1">Must be unique across all brands. Leave unchanged to preserve existing slug.</p>
                    @error('slug')
                    <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Website URL</label>
                <input type="url" name="website" value="{{ old('website', $brand->website) }}" placeholder="https://..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                @error('website')
                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="p-4 rounded-lg border border-slate-200 bg-slate-50/60 space-y-3">
                <div class="font-semibold text-slate-800">Brand Logo</div>
                @if($brand->logo)
                <div class="flex items-center gap-4">
                    <img src="{{ $brand->logo }}" alt="{{ $brand->name }}" class="w-16 h-16 object-contain rounded-lg border border-slate-200 bg-white p-1">
                    <div class="space-y-1">
                        <div class="text-[11px] text-slate-500 font-mono break-all">{{ $brand->logo }}</div>
                        <label class="inline-flex items-center gap-2 cursor-pointer text-rose-700 font-semibold">
                            <input type="checkbox" name="remove_logo" value="1" class="w-3.5 h-3.5 rounded border-rose-300 text-rose-600">
                            <span>Remove existing logo</span>
                        </label>
                    </div>
                </div>
                @else
                <p class="text-[11px] text-slate-400">No logo currently configured.</p>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-1">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Upload Replacement Logo</label>
                        <input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-slate-600">
                        <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, or WEBP up to 2 MB. Leave blank to keep existing logo.</p>
                        @error('logo_file')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Or External Logo URL</label>
                        <input type="url" name="logo" value="{{ old('logo') }}" placeholder="Optional https://..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">
                        @error('logo')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Brand Bio / Atelier Description</label>
                <textarea name="description" rows="3" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none focus:ring-1 focus:ring-slate-950">{{ old('description', $brand->description) }}</textarea>
                @error('description')
                <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div class="pt-2 border-t border-slate-100">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none pt-2">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $brand->is_active ?? true) ? 'checked' : '' }} class="w-4 h-4 text-slate-950 rounded border-slate-300 focus:ring-slate-950">
                    <span class="font-semibold text-slate-700">Active Brand</span>
                </label>
            </div>

            <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                <a href="{{ route('admin.brands') }}" class="px-4 py-2 border border-slate-300 rounded-lg font-semibold text-slate-700 hover:bg-slate-50">
                    Cancel
                </a>
                <button type="submit" class="px-5 py-2 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition shadow-sm cursor-pointer">
                    Save Brand Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
