@extends('admin.layouts.app')

@section('title', 'Edit Role: ' . $role->name)
@section('page_title', 'Edit Role')
@section('page_subtitle', 'Update role details and assigned module permissions')

@section('content')
<div class="max-w-4xl space-y-6 text-xs">
    <div class="flex items-center justify-between">
        <a href="{{ route('admin.roles.show', $role) }}" class="text-slate-600 hover:text-slate-900 font-semibold">&larr; Back to Role Details</a>
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($isSystemRole)
        <div class="bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 rounded-lg">
            This is a protected system role. Its slug cannot be renamed and the role cannot be deleted.
            @if($isSuperAdminRole)
                Super Admin always retains unrestricted system access.
            @endif
        </div>
    @endif

    <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="bg-white border border-slate-200 rounded-xl p-6 shadow-xs space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block font-semibold text-slate-700 mb-1">Role Name *</label>
                <input id="name" type="text" name="name" value="{{ old('name', $role->name) }}" required maxlength="100" class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-slate-900">
            </div>
            <div>
                <label for="slug" class="block font-semibold text-slate-700 mb-1">Slug</label>
                <input id="slug" type="text" name="slug" value="{{ old('slug', $role->slug) }}" {{ $isSystemRole ? 'readonly' : '' }} maxlength="100" class="w-full px-3 py-2 border border-slate-200 rounded-lg font-mono {{ $isSystemRole ? 'bg-slate-100 text-slate-500' : '' }} focus:outline-none focus:ring-1 focus:ring-slate-900">
            </div>
        </div>

        <div>
            <label for="description" class="block font-semibold text-slate-700 mb-1">Description</label>
            <input id="description" type="text" name="description" value="{{ old('description', $role->description) }}" maxlength="255" class="w-full px-3 py-2 border border-slate-200 rounded-lg focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>

        @if(!$isSuperAdminRole)
            <div class="space-y-4">
                <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">Permissions by Module</h2>
                @php $selectedPermissions = old('permissions', $assignedPermissionIds); @endphp
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($groupedPermissions as $module => $perms)
                        <div class="border border-slate-200 rounded-lg p-4 space-y-2.5 bg-slate-50/40">
                            <div class="font-bold uppercase tracking-wider text-[10px] text-slate-500">{{ str_replace('_', ' ', $module) }}</div>
                            <div class="space-y-2">
                                @foreach($perms as $perm)
                                    <label class="flex items-start gap-2.5 cursor-pointer">
                                        <input type="checkbox" name="permissions[]" value="{{ $perm->id }}" {{ in_array($perm->id, $selectedPermissions) ? 'checked' : '' }} class="mt-0.5 rounded border-slate-300 text-slate-900 focus:ring-slate-900">
                                        <span>
                                            <span class="font-semibold text-slate-800 block">{{ $perm->name }}</span>
                                            <span class="text-[11px] font-mono text-slate-500">{{ $perm->slug }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="flex items-center justify-end gap-3 pt-2 border-t border-slate-100">
            <a href="{{ route('admin.roles.show', $role) }}" class="px-4 py-2 border border-slate-200 rounded-lg text-slate-700 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="px-5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg">Save Changes</button>
        </div>
    </form>
</div>
@endsection
