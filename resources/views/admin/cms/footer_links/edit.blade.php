@extends('admin.layouts.app')

@section('title', 'Edit Footer Navigation Link — WearDay Atelier')
@section('page_title', 'Edit Footer Navigation Link')

@section('content')
<div class="space-y-6 max-w-[1440px] mx-auto w-full text-slate-800">
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500">
                <a href="{{ route('admin.cms.pages', ['tab' => 'footer']) }}" class="hover:text-black">Content Management</a>
                <span>/</span>
                <span>Footer Menu</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Edit Footer Navigation Link</h1>
        </div>
    </div>

    <form action="{{ route('admin.cms.footer_links.update', $footerLink->id) }}" method="POST">
        @csrf
        @method('PUT')
        @include('admin.cms.footer_links._form', ['footerLink' => $footerLink])
    </form>
</div>
@endsection
