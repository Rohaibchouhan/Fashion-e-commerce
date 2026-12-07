@extends('admin.layouts.app')

@section('title', 'Brands')
@section('page_title', 'Brand Partners & Designer Labels')

@section('content')
<div class="space-y-6 text-xs">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-200 font-bold text-slate-900">
                Brands & Labels
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 text-slate-500 font-semibold uppercase tracking-wider text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Brand Name</th>
                            <th class="px-4 py-3">Slug</th>
                            <th class="px-4 py-3">Products</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Website</th>
                            <th class="px-4 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($brands as $b)
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="px-4 py-3 font-semibold text-slate-900">
                                <div class="flex items-center gap-2.5">
                                    @if($b->logo)
                                    <img src="{{ $b->logo }}" alt="{{ $b->name }}" class="w-7 h-7 object-contain rounded bg-slate-100 border border-slate-200 shrink-0" onerror="this.style.display='none'">
                                    @else
                                    <div class="w-7 h-7 rounded bg-slate-100 flex items-center justify-center text-slate-400 text-[10px] font-bold shrink-0">
                                        {{ strtoupper(substr($b->name, 0, 1)) }}
                                    </div>
                                    @endif
                                    <span>{{ $b->name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500">{{ $b->slug }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $b->products_count }} garments</td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ ($b->is_active ?? true) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500 border border-slate-200' }}">
                                    {{ ($b->is_active ?? true) ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-indigo-600">
                                @if($b->website)
                                <a href="{{ $b->website }}" target="_blank" rel="noopener noreferrer" class="hover:underline">{{ $b->website }}</a>
                                @else — @endif
                            </td>
                            <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                                <a href="{{ route('admin.brands.edit', $b->id) }}" class="text-indigo-600 font-semibold hover:underline">Edit</a>
                                <form action="{{ route('admin.brands.destroy', $b->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete brand \'{{ $b->name }}\'?')">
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

        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit">
            <h4 class="font-bold text-slate-900 text-sm mb-4">Add Brand Partner</h4>
            @if($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11px] space-y-1">
                @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
                @endforeach
            </div>
            @endif
            <form action="{{ route('admin.brands.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Brand Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">URL Slug (Optional)</label>
                    <input type="text" name="slug" value="{{ old('slug') }}" placeholder="Auto-generated from name if blank" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono text-[11px] focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Website URL</label>
                    <input type="url" name="website" value="{{ old('website') }}" placeholder="https://..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Brand Logo (Upload Image)</label>
                    <input type="file" name="logo_file" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-slate-600">
                    <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, or WEBP up to 2 MB</p>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Brand Bio / Atelier Description</label>
                    <textarea name="description" rows="3" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">{{ old('description') }}</textarea>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 text-slate-950 rounded border-slate-300">
                    <span class="font-semibold text-slate-700 text-xs">Active Brand</span>
                </label>

                <button type="submit" class="w-full py-2.5 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition cursor-pointer">
                    Register Brand
                </button>
            </form>
        </div>

    </div>
</div>
@endsection

