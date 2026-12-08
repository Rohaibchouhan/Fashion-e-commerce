@extends('admin.layouts.app')

@section('title', 'Roles & Permissions')
@section('page_title', 'Roles & Permissions')
@section('page_subtitle', 'Manage staff access levels, custom roles, and module permissions')

@section('content')
<div class="space-y-6 text-xs">

    @if(session('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">{{ session('error') }}</div>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Roles &amp; Permissions</h1>
            <p class="text-xs text-slate-500 mt-1">Protected system roles preserve core security; custom roles can be created and assigned to users.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.users') }}" class="px-3.5 py-2 border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 rounded-lg font-semibold transition">
                Manage Users
            </a>
            <a href="{{ route('admin.roles.create') }}" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg font-semibold shadow-sm transition">
                + Create Custom Role
            </a>
        </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[10px] border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5 font-semibold">Role</th>
                        <th class="px-5 py-3.5 font-semibold">Type</th>
                        <th class="px-5 py-3.5 font-semibold">Description</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Permissions</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Assigned Users</th>
                        <th class="px-5 py-3.5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($roles as $role)
                        @php $isSystem = in_array($role->slug, $systemSlugs, true); @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('admin.roles.show', $role) }}" class="font-bold text-slate-900 hover:underline">{{ $role->name }}</a>
                                <div class="text-[11px] font-mono text-slate-500">{{ $role->slug }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if($isSystem)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700 border border-slate-200">System Role</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">Custom Role</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 max-w-xs">{{ $role->description ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right font-mono text-slate-700">
                                {{ $role->slug === 'super_admin' ? 'All (Unrestricted)' : $role->permissions_count }}
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-slate-700">{{ $role->users_count }}</td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.roles.show', $role) }}" class="px-2.5 py-1 rounded border border-slate-200 text-slate-700 hover:bg-slate-50">View</a>
                                    <a href="{{ route('admin.roles.edit', $role) }}" class="px-2.5 py-1 rounded border border-slate-200 text-slate-700 hover:bg-slate-50">Edit</a>
                                    @if(!$isSystem && $role->users_count === 0)
                                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" onsubmit="return confirm('Delete custom role {{ addslashes($role->name) }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded border border-red-200 text-red-700 hover:bg-red-50">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-slate-500">No roles found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
