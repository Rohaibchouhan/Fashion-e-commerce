@extends('admin.layouts.app')

@section('title', 'Role Details: ' . $role->name)
@section('page_title', $role->name)
@section('page_subtitle', 'Role permissions and assigned user accounts')

@section('content')
<div class="space-y-6 text-xs">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">{{ session('error') }}</div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-1">
            <a href="{{ route('admin.roles') }}" class="text-slate-600 hover:text-slate-900 font-semibold">&larr; Back to Roles</a>
            <div class="flex items-center gap-2.5 pt-1">
                <h1 class="text-2xl font-bold text-slate-900">{{ $role->name }}</h1>
                @if($isSystemRole)
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">System Role</span>
                @else
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">Custom Role</span>
                @endif
            </div>
            <p class="text-slate-500 font-mono">{{ $role->slug }} &mdash; {{ $role->description ?: 'No description' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.roles.edit', $role) }}" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg font-semibold">Edit Role</a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">Assigned Permissions</h2>
            @if($role->slug === 'super_admin')
                <p class="text-slate-600">Super Admin bypasses granular checks and holds unrestricted permissions across all modules.</p>
            @elseif($groupedPermissions->isEmpty())
                <p class="text-slate-500">No permissions assigned to this role.</p>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($groupedPermissions as $module => $perms)
                        <div class="border border-slate-200 rounded-lg p-3.5 bg-slate-50/50">
                            <div class="font-bold uppercase tracking-wider text-[10px] text-slate-500 mb-2">{{ str_replace('_', ' ', $module) }}</div>
                            <ul class="space-y-1.5">
                                @foreach($perms as $perm)
                                    <li class="flex items-center justify-between gap-2">
                                        <span class="font-medium text-slate-800">{{ $perm->name }}</span>
                                        <span class="font-mono text-[10px] text-slate-500">{{ $perm->slug }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">Assigned Users ({{ $totalUsersCount }})</h2>
            @if($assignedUsers->isEmpty())
                <p class="text-slate-500">No users currently hold this role.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach($assignedUsers as $u)
                        <li class="py-2.5 flex items-center justify-between gap-2">
                            <div>
                                <a href="{{ route('admin.users.show', $u) }}" class="font-semibold text-slate-900 hover:underline">{{ $u->name }}</a>
                                <div class="text-[11px] text-slate-500">{{ $u->email }}</div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-slate-100 text-slate-700">{{ $u->status }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
