@extends('admin.layouts.app')

@section('title', 'Banners & Badges')
@section('page_title', 'Homepage Banners & Trust Badges')

@section('content')
<div class="space-y-6 text-xs">
    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
        <div class="font-bold">Please fix the following validation error(s):</div>
        <ul class="list-disc list-inside space-y-0.5 text-[11px]">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <div class="lg:col-span-2 space-y-6">
            <!-- Banners -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-slate-200 font-bold text-slate-900">
                    Active Banners & Strips
                </div>
                <div class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                    @forelse($banners as $b)
                    <div class="border border-slate-200 rounded-lg overflow-hidden bg-slate-50 flex flex-col justify-between">
                        <div>
                            <div class="relative">
                                <img src="{{ $b->image_desktop }}" alt="{{ $b->title }}" class="w-full h-32 object-cover bg-slate-200">
                                <span class="absolute top-2 right-2 px-2 py-0.5 rounded text-[10px] font-semibold {{ $b->is_active ? 'bg-emerald-600 text-white' : 'bg-slate-700 text-white' }}">
                                    {{ $b->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <div class="p-3">
                                <div class="font-bold text-slate-900 text-sm">{{ $b->title }}</div>
                                @if($b->subtitle)
                                <div class="text-slate-500 mt-1 line-clamp-2">{{ $b->subtitle }}</div>
                                @endif
                                <div class="mt-2 text-[10px] text-slate-400 font-mono">
                                    Pos: {{ $b->position }} &bull; Order: {{ $b->sort_order ?? 0 }}
                                </div>
                            </div>
                        </div>
                        <div class="px-3 py-2 border-t border-slate-200 bg-white flex items-center justify-between gap-2 text-[11px]">
                            <form action="{{ route('admin.cms.banners.toggle', $b->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="text-slate-600 hover:text-slate-900 font-semibold cursor-pointer">
                                    {{ $b->is_active ? 'Disable' : 'Enable' }}
                                </button>
                            </form>
                            <div class="flex items-center gap-3">
                                <a href="{{ route('admin.cms.banners.edit', $b->id) }}" class="text-indigo-600 font-semibold hover:underline">Edit</a>
                                <form action="{{ route('admin.cms.banners.destroy', $b->id) }}" method="POST" onsubmit="return confirm('Delete banner \'{{ $b->title }}\'?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline cursor-pointer">Delete</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="md:col-span-2 p-6 text-center text-slate-400">
                        No banners configured yet.
                    </div>
                    @endforelse
                </div>
            </div>

            <!-- Trust Badges -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-slate-200 font-bold text-slate-900 flex items-center justify-between">
                    <span>Storefront Trust Badges ({{ $trustBadges->count() }})</span>
                    <span class="text-[11px] font-normal text-slate-400">Ordered by sort_order</span>
                </div>
                <div class="p-4 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @forelse($trustBadges as $badge)
                        <div class="p-3.5 border border-slate-200 rounded-lg bg-slate-50 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono bg-white border border-slate-200 text-slate-600">{{ $badge->icon }}</span>
                                <div class="flex items-center gap-2">
                                    <form action="{{ route('admin.cms.badges.toggle', $badge->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-semibold cursor-pointer {{ $badge->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-200 text-slate-600' }}">
                                            {{ $badge->is_active ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.cms.badges.destroy', $badge->id) }}" method="POST" onsubmit="return confirm('Delete trust badge \'{{ $badge->title }}\'?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-[10px] text-rose-600 hover:underline cursor-pointer">Delete</button>
                                    </form>
                                </div>
                            </div>
                            <form action="{{ route('admin.cms.badges.update', $badge->id) }}" method="POST" class="space-y-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="title" value="{{ $badge->title }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300 font-semibold text-slate-900">
                                <input type="text" name="description" value="{{ $badge->description }}" placeholder="Description" class="w-full px-2.5 py-1.5 rounded border border-slate-300 text-slate-600">
                                <div class="grid grid-cols-2 gap-2">
                                    <select name="icon" class="px-2 py-1.5 rounded border border-slate-300 text-[11px]">
                                        @foreach(\App\Http\Controllers\Admin\CmsController::ALLOWED_TRUST_BADGE_ICONS as $iconOpt)
                                        <option value="{{ $iconOpt }}" {{ $badge->icon === $iconOpt ? 'selected' : '' }}>{{ $iconOpt }}</option>
                                        @endforeach
                                    </select>
                                    <input type="number" min="0" name="sort_order" value="{{ $badge->sort_order ?? 0 }}" class="px-2 py-1.5 rounded border border-slate-300" title="Sort Order">
                                </div>
                                <div class="flex items-center justify-between pt-1">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer text-slate-700">
                                        <input type="checkbox" name="is_active" value="1" {{ $badge->is_active ? 'checked' : '' }} class="rounded border-slate-300">
                                        <span>Active</span>
                                    </label>
                                    <button type="submit" class="px-3 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded font-medium cursor-pointer">Save</button>
                                </div>
                            </form>
                        </div>
                        @empty
                        <div class="md:col-span-2 text-center text-slate-400 py-4">No trust badges configured yet.</div>
                        @endforelse
                    </div>

                    <form action="{{ route('admin.cms.badges.store') }}" method="POST" class="pt-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                        @csrf
                        <div class="sm:col-span-3">
                            <label class="block font-semibold text-slate-600 mb-1">New Badge Title *</label>
                            <input type="text" name="title" required placeholder="e.g. Easy Returns" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block font-semibold text-slate-600 mb-1">Description</label>
                            <input type="text" name="description" placeholder="e.g. 30-day return policy" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-slate-600 mb-1">Icon *</label>
                            <select name="icon" class="w-full px-2 py-1.5 rounded border border-slate-300">
                                @foreach(\App\Http\Controllers\Admin\CmsController::ALLOWED_TRUST_BADGE_ICONS as $iconOpt)
                                <option value="{{ $iconOpt }}">{{ $iconOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block font-semibold text-slate-600 mb-1">Order</label>
                            <input type="number" min="0" name="sort_order" value="0" class="w-full px-2 py-1.5 rounded border border-slate-300">
                        </div>
                        <div class="sm:col-span-2">
                            <input type="hidden" name="is_active" value="1">
                            <button type="submit" class="w-full py-1.5 bg-slate-950 hover:bg-slate-800 text-white rounded font-semibold cursor-pointer">Add Badge</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Homepage Sections -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="p-4 border-b border-slate-200 font-bold text-slate-900 flex items-center justify-between">
                    <span>Homepage Sections ({{ $sections->count() }})</span>
                    <span class="text-[11px] font-normal text-slate-400">Keyed by section_key</span>
                </div>
                <div class="p-4 space-y-4">
                    @forelse($sections as $sec)
                    <div class="p-3.5 border border-slate-200 rounded-lg bg-slate-50 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-bold text-slate-700">{{ $sec->section_key }}</span>
                            <div class="flex items-center gap-2">
                                <form action="{{ route('admin.cms.sections.toggle', $sec->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-2 py-0.5 rounded text-[10px] font-semibold cursor-pointer {{ $sec->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $sec->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.cms.sections.destroy', $sec->id) }}" method="POST" onsubmit="return confirm('Delete section \'{{ $sec->section_key }}\'?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-[10px] text-rose-600 hover:underline cursor-pointer">Delete</button>
                                </form>
                            </div>
                        </div>
                        <form action="{{ route('admin.cms.sections.update', $sec->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="_form_section_id" value="{{ $sec->id }}">
                            @php($isThisEditFailed = (string) old('_form_section_id') === (string) $sec->id)
                            <div class="sm:col-span-3">
                                <label class="block font-semibold text-slate-600 mb-1">Section Key *</label>
                                <input type="text" name="section_key" value="{{ $sec->section_key }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300 font-mono text-[11px]">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block font-semibold text-slate-600 mb-1">Title *</label>
                                <input type="text" name="title" value="{{ $sec->title }}" required class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="block font-semibold text-slate-600 mb-1">Subtitle</label>
                                <input type="text" name="subtitle" value="{{ $sec->subtitle }}" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                            </div>
                            <div class="sm:col-span-1">
                                <label class="block font-semibold text-slate-600 mb-1">Order</label>
                                <input type="number" min="0" name="sort_order" value="{{ $sec->sort_order ?? 0 }}" class="w-full px-2 py-1.5 rounded border border-slate-300">
                            </div>
                            <div class="sm:col-span-2 flex items-center justify-between gap-2">
                                <label class="inline-flex items-center gap-1 cursor-pointer text-slate-700">
                                    <input type="checkbox" name="is_active" value="1" {{ $sec->is_active ? 'checked' : '' }} class="rounded border-slate-300">
                                    <span>Active</span>
                                </label>
                                <button type="submit" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded font-medium cursor-pointer">Save</button>
                            </div>
                            <div class="sm:col-span-12">
                                <label class="block font-semibold text-slate-600 mb-1">Content JSON <span class="font-normal text-slate-400">(e.g. {"product_ids": [1, 2, 3]} for outfit_builder)</span></label>
                                <textarea name="content_json" rows="2" class="w-full px-2.5 py-1.5 rounded border {{ $isThisEditFailed && $errors->has('content_json') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }} font-mono text-[11px]" placeholder='{"product_ids": [1, 2, 3]}'>{{ $isThisEditFailed ? old('content_json', $sec->content ? json_encode($sec->content) : '') : ($sec->content ? json_encode($sec->content) : '') }}</textarea>
                                @if($isThisEditFailed)
                                    @error('content_json')
                                        <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                        </form>
                    </div>
                    @empty
                    <div class="text-center text-slate-400 py-4">No homepage sections configured yet.</div>
                    @endforelse

                    <form action="{{ route('admin.cms.sections.store') }}" method="POST" class="pt-4 border-t border-slate-200 grid grid-cols-1 sm:grid-cols-12 gap-2 items-end">
                        @csrf
                        <input type="hidden" name="_form_section_id" value="create">
                        @php($isCreateFailed = old('_form_section_id') === 'create')
                        <div class="sm:col-span-3">
                            <label class="block font-semibold text-slate-600 mb-1">Section Key *</label>
                            <input type="text" name="section_key" required placeholder="e.g. trust_badges" class="w-full px-2.5 py-1.5 rounded border border-slate-300 font-mono text-[11px]">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block font-semibold text-slate-600 mb-1">Title *</label>
                            <input type="text" name="title" required placeholder="e.g. Customer Favorites" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block font-semibold text-slate-600 mb-1">Subtitle</label>
                            <input type="text" name="subtitle" placeholder="Optional" class="w-full px-2.5 py-1.5 rounded border border-slate-300">
                        </div>
                        <div class="sm:col-span-1">
                            <label class="block font-semibold text-slate-600 mb-1">Order</label>
                            <input type="number" min="0" name="sort_order" value="0" class="w-full px-2 py-1.5 rounded border border-slate-300">
                        </div>
                        <div class="sm:col-span-2">
                            <input type="hidden" name="is_active" value="1">
                            <button type="submit" class="w-full py-1.5 bg-slate-950 hover:bg-slate-800 text-white rounded font-semibold cursor-pointer">Add Section</button>
                        </div>
                        <div class="sm:col-span-12">
                            <label class="block font-semibold text-slate-600 mb-1">Content JSON (optional; required for <span class="font-mono">outfit_builder</span>)</label>
                            <textarea name="content_json" rows="2" class="w-full px-2.5 py-1.5 rounded border {{ $isCreateFailed && $errors->has('content_json') ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300' }} font-mono text-[11px]" placeholder='{"product_ids": [1, 2, 3]}'>{{ $isCreateFailed ? old('content_json', '') : '' }}</textarea>
                            @if($isCreateFailed)
                                @error('content_json')
                                    <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Add Banner Form -->
        <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm h-fit">
            <h4 class="font-bold text-slate-900 text-sm mb-4">Add Homepage Banner</h4>
            @if($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-[11px] space-y-1">
                @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
                @endforeach
            </div>
            @endif
            <form action="{{ route('admin.cms.banners.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Banner Title *</label>
                    <input type="text" name="title" value="{{ old('title') }}" required class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Subtitle / Caption</label>
                    <input type="text" name="subtitle" value="{{ old('subtitle') }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Desktop Banner Image (Upload)</label>
                    <input type="file" name="image_desktop_file" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-slate-600">
                    <p class="text-[10px] text-slate-400 mt-1">Or provide an external URL below (JPG/PNG/WEBP up to 4 MB)</p>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Image Desktop URL</label>
                    <input type="url" name="image_desktop" value="{{ old('image_desktop') }}" placeholder="https://images.unsplash.com/..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Button Text</label>
                        <input type="text" name="button_text" value="{{ old('button_text') }}" placeholder="Explore" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Button URL</label>
                        <input type="text" name="button_url" value="{{ old('button_url') }}" placeholder="/shop or https://..." class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Placement Position *</label>
                        <select name="position" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                            <option value="hero_main" {{ old('position') === 'hero_main' ? 'selected' : '' }}>Hero Main Slider</option>
                            <option value="promo_strip" {{ old('position') === 'promo_strip' ? 'selected' : '' }}>Promo Strip</option>
                            <option value="collection_banner" {{ old('position') === 'collection_banner' ? 'selected' : '' }}>Collection Feature Banner</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Sort Order</label>
                        <input type="number" min="0" name="sort_order" value="{{ old('sort_order', 0) }}" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:outline-none">
                    </div>
                </div>

                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 text-slate-950 rounded border-slate-300">
                    <span class="font-semibold text-slate-700">Active Banner</span>
                </label>

                <button type="submit" class="w-full py-2.5 bg-slate-950 hover:bg-slate-800 text-white font-semibold rounded-lg transition cursor-pointer">
                    Create Banner
                </button>
            </form>
        </div>

    </div>
</div>
@endsection

