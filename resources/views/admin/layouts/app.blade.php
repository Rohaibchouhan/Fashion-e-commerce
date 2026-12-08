<!DOCTYPE html>
<html lang="en" class="h-full bg-[#F8F9FA]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') | WEARDAY ATELIER</title>

    @include('admin.partials.favicon')

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN with forms and container queries -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            sidebar: '#0C0E12',
                            sidebarHover: '#151921',
                            sidebarActive: '#1D232E',
                            bg: '#F8F9FA',
                            border: '#E8ECEF',
                            heading: '#111111',
                            subtext: '#6B7280',
                        }
                    }
                }
            }
        }
    </script>

    <!-- FontAwesome for specialized icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Custom CSS for specialized layout & scrollbars -->
    <style>
        [x-cloak] { display: none !important; }
        .custom-sidebar-scroll::-webkit-scrollbar {
            width: 4px;
        }
        .custom-sidebar-scroll::-webkit-scrollbar-track {
            background: #0C0E12;
        }
        .custom-sidebar-scroll::-webkit-scrollbar-thumb {
            background: #232A36;
            border-radius: 2px;
        }
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #F1F5F9;
        }
        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 3px;
        }

        /* Material Symbols Outlined font styling for Google Stitch UI */
        .material-symbols-outlined {
            font-family: 'Material Symbols Outlined' !important;
            font-weight: normal;
            font-style: normal;
            font-size: 20px;
            line-height: 1;
            letter-spacing: normal;
            text-transform: none;
            display: inline-block;
            white-space: nowrap;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-feature-settings: 'liga';
            -webkit-font-smoothing: antialiased;
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
            vertical-align: middle;
        }
    </style>

    <!-- Material Symbols Outlined from Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    @stack('styles')
</head>
<body class="bg-[#F8F9FA] text-[#111111] font-sans antialiased min-h-screen flex selection:bg-neutral-900 selection:text-white">
    <div x-data="{ mobileSidebarOpen: false }" class="min-h-screen flex flex-1 w-full">

        <!-- Mobile Drawer Backdrop & Sidebar -->
        <div x-show="mobileSidebarOpen" class="fixed inset-0 z-50 flex lg:hidden" x-cloak>
            <div @click="mobileSidebarOpen = false" class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity"></div>
            <aside class="relative flex-1 flex flex-col max-w-xs w-full bg-[#0C0E12] text-[#94A3B8] h-full overflow-hidden z-50">
                <div class="px-5 py-4 border-b border-[#1A202C] flex items-center justify-between flex-shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded bg-white flex items-center justify-center font-bold text-xs text-[#0C0E12] tracking-tighter shadow-sm">
                            WD
                        </div>
                        <div>
                            <div class="text-white text-sm font-bold tracking-widest leading-none">WEARDAY</div>
                            <div class="text-[9px] text-[#64748B] font-semibold tracking-wider uppercase mt-1">ONLINE STORE ADMIN</div>
                        </div>
                    </div>
                    <button @click="mobileSidebarOpen = false" type="button" class="text-neutral-400 hover:text-white p-1" aria-label="Close menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>

                <!-- Mobile Nav Links -->
                <nav class="flex-1 px-3 py-4 space-y-5 text-[12px] font-medium overflow-y-auto custom-sidebar-scroll">
                    <!-- Overview -->
                    <div>
                        <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">OVERVIEW</span>
                        <div class="space-y-0.5">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.dashboard') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-all">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4 {{ request()->routeIs('admin.dashboard') ? 'text-white' : '' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Dashboard</span>
                                </div>
                                @if(request()->routeIs('admin.dashboard'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.activity_logs') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.activity_logs*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Activity Logs</span>
                                </div>
                                @if(request()->routeIs('admin.activity_logs*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            @if(auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole(['super_admin', 'admin']) || auth()->user()?->hasPermission('payments.view'))
                            <a href="{{ route('admin.reports') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.reports*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Reports & Analytics</span>
                                </div>
                                @if(request()->routeIs('admin.reports*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            @endif
                        </div>
                    </div>

                    <!-- Catalog -->
                    <div>
                        <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">CATALOG</span>
                        <div class="space-y-0.5">
                            <a href="{{ route('admin.products') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.products*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Products</span>
                                </div>
                                @if(request()->routeIs('admin.products*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.categories') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.categories*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Categories</span>
                                </div>
                                @if(request()->routeIs('admin.categories*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.brands') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.brands*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.386a8.25 8.25 0 004.836-4.836c.486-.827.313-1.908-.386-2.607L11.159 3.659A2.25 2.25 0 009.568 3z" stroke-linecap="round" stroke-linejoin="round"></path><path d="M6 6h.008v.008H6V6z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Brands</span>
                                </div>
                                @if(request()->routeIs('admin.brands*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.inventory') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.inventory*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Inventory & Stock</span>
                                </div>
                                @if(request()->routeIs('admin.inventory*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                        </div>
                    </div>

                    <!-- Orders & Fulfillment -->
                    <div>
                        <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">ORDERS & FULFILLMENT</span>
                        <div class="space-y-0.5">
                            <a href="{{ route('admin.orders') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.orders*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Orders</span>
                                </div>
                                @if(request()->routeIs('admin.orders*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.payments') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.payments*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 002.25 19.5z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Payments</span>
                                </div>
                                @if(request()->routeIs('admin.payments*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.shipping') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.shipping*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V4.5A2.25 2.25 0 0012 2.25H4.5A2.25 2.25 0 002.25 4.5v9.75m12-6.75H2.25" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Shipping & Delivery</span>
                                </div>
                                @if(request()->routeIs('admin.shipping*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.returns') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.returns*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Returns & Exchanges</span>
                                </div>
                                @if(request()->routeIs('admin.returns*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.refunds') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.refunds*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Refunds</span>
                                </div>
                                @if(request()->routeIs('admin.refunds*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                        </div>
                    </div>

                    <!-- Customers & Marketing -->
                    <div>
                        <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">CUSTOMERS & MARKETING</span>
                        <div class="space-y-0.5">
                            <a href="{{ route('admin.customers') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.customers*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Customers</span>
                                </div>
                                @if(request()->routeIs('admin.customers*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.coupons') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.coupons*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Coupons & Promos</span>
                                </div>
                                @if(request()->routeIs('admin.coupons*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.reviews') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.reviews*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Reviews Moderation</span>
                                </div>
                                @if(request()->routeIs('admin.reviews*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.contacts') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.contacts*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Contact Inquiries</span>
                                </div>
                                @if(request()->routeIs('admin.contacts*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.newsletter') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.newsletter*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Newsletter</span>
                                </div>
                                @if(request()->routeIs('admin.newsletter*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                        </div>
                    </div>

                    <!-- CMS & Content -->
                    <div>
                        <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">CMS & CONTENT</span>
                        <div class="space-y-0.5">
                            <a href="{{ route('admin.cms.banners') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.cms.banners*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Banners & Sections</span>
                                </div>
                                @if(request()->routeIs('admin.cms.banners*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.cms.pages') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.cms.pages*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Static Pages & FAQ</span>
                                </div>
                                @if(request()->routeIs('admin.cms.pages*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.cms.blog') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.cms.blog*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Blog Management</span>
                                </div>
                                @if(request()->routeIs('admin.cms.blog*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                        </div>
                    </div>

                    <!-- Settings & Team -->
                    <div>
                        <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">SETTINGS & TEAM</span>
                        <div class="space-y-0.5">
                            <a href="{{ route('admin.settings') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.settings*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.397.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.107-1.204l-.527-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z" stroke-linecap="round" stroke-linejoin="round"></path><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Store Settings</span>
                                </div>
                                @if(request()->routeIs('admin.settings*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            <a href="{{ route('admin.users') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.users*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>User Management</span>
                                </div>
                                @if(request()->routeIs('admin.users*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            @if(auth()->user()?->hasPermission('admin_users.manage'))
                            <a href="{{ route('admin.roles') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.roles*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Roles &amp; Permissions</span>
                                </div>
                                @if(request()->routeIs('admin.roles*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                            @endif
                            <a href="{{ route('admin.email_logs') }}" class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.email_logs*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors">
                                <div class="flex items-center gap-3">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span>Email Delivery Logs</span>
                                </div>
                                @if(request()->routeIs('admin.email_logs*'))
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                                @endif
                            </a>
                        </div>
                    </div>
                </nav>

                <!-- Current Admin User Profile (Pinned at bottom) -->
                <div class="p-4 border-t border-[#1A202C] bg-[#0A0C10] flex items-center justify-between flex-shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded bg-[#1D232E] text-white flex items-center justify-center text-xs font-semibold border border-neutral-700/60 shadow-xs">
                            {{ substr(auth()->user()->name ?? 'SA', 0, 2) }}
                        </div>
                        <div class="leading-tight truncate max-w-[140px]">
                            <p class="text-xs font-semibold text-white tracking-tight truncate">{{ auth()->user()->name ?? 'Administrator' }}</p>
                            <p class="text-[10px] text-[#64748B] truncate">{{ auth()->user()->roles->first()->name ?? 'Store Admin' }}</p>
                        </div>
                    </div>
                    <form action="{{ route('admin.logout') }}" method="POST">
                        @csrf
                        <button aria-label="Sign out" class="text-[#64748B] hover:text-white transition-colors p-1.5 rounded hover:bg-[#151921]" type="submit">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                        </button>
                    </form>
                </div>
            </aside>
        </div>

        <!-- Desktop Sidebar (Fixed height viewport, Scrollable nav, Pinned user badge) -->
        <aside class="hidden lg:flex w-64 bg-[#0C0E12] text-[#94A3B8] flex-col flex-shrink-0 border-r border-[#191F2B] select-none sticky top-0 h-screen self-start z-40 overflow-hidden" data-purpose="sidebar-navigation">
            <!-- Brand Monogram Header (Pinned top) -->
            <div class="px-6 py-5 border-b border-[#1A202C] flex items-center justify-between flex-shrink-0">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                    <div class="w-8 h-8 rounded bg-white flex items-center justify-center font-bold text-xs text-[#0C0E12] tracking-tighter shadow-sm group-hover:scale-105 transition-transform">
                        WD
                    </div>
                    <div>
                        <div class="text-white text-sm font-bold tracking-widest leading-none">WEARDAY</div>
                        <div class="text-[9px] text-[#64748B] font-semibold tracking-wider uppercase mt-1">ONLINE STORE ADMIN</div>
                    </div>
                </a>
                <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-mono tracking-tight text-[#94A3B8] bg-[#161B24] border border-[#232A36]">PROD</span>
            </div>

            <!-- Navigation Groups (Independently scrollable) -->
            <nav class="flex-1 px-3 py-5 space-y-6 text-[12px] font-medium overflow-y-auto custom-sidebar-scroll">
                <!-- Section 1: Overview -->
                <div>
                    <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">OVERVIEW</span>
                    <div class="space-y-0.5">
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.dashboard') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} group transition-all" href="{{ route('admin.dashboard') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4 {{ request()->routeIs('admin.dashboard') ? 'text-white' : '' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Dashboard</span>
                            </div>
                            @if(request()->routeIs('admin.dashboard'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.activity_logs*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.activity_logs') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Activity Logs</span>
                            </div>
                            @if(request()->routeIs('admin.activity_logs*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        @if(auth()->user()?->isSuperAdmin() || auth()->user()?->hasRole(['super_admin', 'admin']) || auth()->user()?->hasPermission('payments.view'))
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.reports*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.reports') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Reports & Analytics</span>
                            </div>
                            @if(request()->routeIs('admin.reports*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        @endif
                    </div>
                </div>

                <!-- Section 2: Catalog -->
                <div>
                    <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">CATALOG</span>
                    <div class="space-y-0.5">
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.products*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.products') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Products</span>
                            </div>
                            @if(request()->routeIs('admin.products*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.categories*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.categories') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Categories</span>
                            </div>
                            @if(request()->routeIs('admin.categories*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.brands*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.brands') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.386a8.25 8.25 0 004.836-4.836c.486-.827.313-1.908-.386-2.607L11.159 3.659A2.25 2.25 0 009.568 3z" stroke-linecap="round" stroke-linejoin="round"></path><path d="M6 6h.008v.008H6V6z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Brands</span>
                            </div>
                            @if(request()->routeIs('admin.brands*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.inventory*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.inventory') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Inventory & Stock</span>
                            </div>
                            @if(request()->routeIs('admin.inventory*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                    </div>
                </div>

                <!-- Section 3: Orders & Fulfillment -->
                <div>
                    <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">ORDERS & FULFILLMENT</span>
                    <div class="space-y-0.5">
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.orders*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.orders') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Orders</span>
                            </div>
                            @if(request()->routeIs('admin.orders*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.payments*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.payments') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 002.25 19.5z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Payments</span>
                            </div>
                            @if(request()->routeIs('admin.payments*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.shipping*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.shipping') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.25V4.5A2.25 2.25 0 0012 2.25H4.5A2.25 2.25 0 002.25 4.5v9.75m12-6.75H2.25" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Shipping & Delivery</span>
                            </div>
                            @if(request()->routeIs('admin.shipping*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.returns*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.returns') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Returns & Exchanges</span>
                            </div>
                            @if(request()->routeIs('admin.returns*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.refunds*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.refunds') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 6v12m-3-2.818l.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Refunds</span>
                            </div>
                            @if(request()->routeIs('admin.refunds*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                    </div>
                </div>

                <!-- Section 4: Customers & Marketing -->
                <div>
                    <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">CUSTOMERS & MARKETING</span>
                    <div class="space-y-0.5">
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.customers*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.customers') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Customers</span>
                            </div>
                            @if(request()->routeIs('admin.customers*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.coupons*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.coupons') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Coupons & Promos</span>
                            </div>
                            @if(request()->routeIs('admin.coupons*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.reviews*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.reviews') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Reviews Moderation</span>
                            </div>
                            @if(request()->routeIs('admin.reviews*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                    </div>
                </div>

                <!-- Section 5: CMS & Content -->
                <div>
                    <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">CMS & CONTENT</span>
                    <div class="space-y-0.5">
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.cms.banners*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.cms.banners') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Banners & Sections</span>
                            </div>
                            @if(request()->routeIs('admin.cms.banners*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.cms.pages*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.cms.pages') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Static Pages & FAQ</span>
                            </div>
                            @if(request()->routeIs('admin.cms.pages*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.cms.blog*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.cms.blog') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Blog Management</span>
                            </div>
                            @if(request()->routeIs('admin.cms.blog*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                    </div>
                </div>

                <!-- Section 6: Settings & Team -->
                <div>
                    <span class="px-3 text-[10px] font-semibold text-[#475569] uppercase tracking-wider block mb-1.5">SETTINGS & TEAM</span>
                    <div class="space-y-0.5">
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.settings*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.settings') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.397.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.107-1.204l-.527-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z" stroke-linecap="round" stroke-linejoin="round"></path><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Store Settings</span>
                            </div>
                            @if(request()->routeIs('admin.settings*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.users*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.users') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>User Management</span>
                            </div>
                            @if(request()->routeIs('admin.users*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        @if(auth()->user()?->hasPermission('admin_users.manage'))
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.roles*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.roles') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Roles &amp; Permissions</span>
                            </div>
                            @if(request()->routeIs('admin.roles*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                        @endif
                        <a class="flex items-center justify-between px-3 py-2 rounded-md {{ request()->routeIs('admin.email_logs*') ? 'bg-[#1D232E] text-white font-medium' : 'text-[#94A3B8] hover:bg-[#151921] hover:text-white' }} transition-colors" href="{{ route('admin.email_logs') }}">
                            <div class="flex items-center gap-3">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                <span>Email Delivery Logs</span>
                            </div>
                            @if(request()->routeIs('admin.email_logs*'))
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            @endif
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Bottom User Profile Card (Pinned at bottom) -->
            <div class="p-4 border-t border-[#1A202C] bg-[#0A0C10] flex items-center justify-between flex-shrink-0" data-purpose="user-profile-badge">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded bg-[#1D232E] text-white flex items-center justify-center text-xs font-semibold border border-neutral-700/60 shadow-xs">
                        {{ substr(auth()->user()->name ?? 'SA', 0, 2) }}
                    </div>
                    <div class="leading-tight truncate max-w-[130px]">
                        <p class="text-xs font-semibold text-white tracking-tight truncate">{{ auth()->user()->name ?? 'Super Administrator' }}</p>
                        <p class="text-[10px] text-[#64748B] truncate">{{ auth()->user()->roles->first()->name ?? 'Store Administrator' }}</p>
                    </div>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button aria-label="Sign out" class="text-[#64748B] hover:text-white transition-colors p-1.5 rounded hover:bg-[#151921]" type="submit" title="Sign out">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
            <!-- TopBar: Utility Strip + Operational Controls Header -->
            <header class="bg-white border-b border-[#E8ECEF] sticky top-0 z-20 backdrop-blur-md bg-white/95" data-purpose="dashboard-header">
                <!-- Utility Top Strip -->
                <div class="px-5 lg:px-8 py-2.5 {{ request()->routeIs('admin.dashboard') ? 'border-b border-[#F0F2F5]' : '' }} flex items-center justify-between text-xs text-[#6B7280]">
                    <div class="flex items-center gap-3">
                        <!-- Mobile Hamburger Button -->
                        <button @click="mobileSidebarOpen = true" type="button" class="lg:hidden p-1.5 rounded text-neutral-600 hover:text-[#111111] hover:bg-[#F2F4F7] transition" aria-label="Open navigation menu">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"></path></svg>
                        </button>
                        <span class="inline-flex items-center gap-1.5 font-medium text-[11px] text-[#111111]">
                            <span class="relative flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                            </span>
                            Live Atelier Sync
                        </span>
                        <span class="text-neutral-300">|</span>
                        <span class="font-mono text-[10px] text-[#8C95A6]">Store Status: Live</span>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="relative w-64 hidden sm:block">
                            <input class="w-full pl-8 pr-12 py-1 text-xs bg-[#F8F9FA] border border-[#E8ECEF] rounded text-[#111111] placeholder-[#9CA3AF] focus:outline-none focus:border-neutral-900 focus:bg-white transition-all" placeholder="Search orders, SKUs, customers..." type="text">
                            <svg class="w-3.5 h-3.5 text-neutral-400 absolute left-2.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                            <kbd class="absolute right-2 top-1/2 -translate-y-1/2 font-mono text-[9px] bg-white border border-[#E8ECEF] px-1 py-0.2 rounded text-neutral-400">⌘K</kbd>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="relative" id="admin-notif-wrapper">
                                <button id="admin-notif-bell" type="button" aria-label="Notifications" class="relative p-1.5 rounded text-neutral-600 hover:text-[#111111] hover:bg-[#F2F4F7] transition-colors border border-transparent hover:border-[#E8ECEF]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                                    <span id="admin-notif-badge" class="hidden absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 rounded-full bg-[#111111] text-white text-[9px] font-bold leading-4 text-center border border-white">0</span>
                                </button>
                                <div id="admin-notif-dropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-lg shadow-xl border border-[#E8ECEF] z-50 overflow-hidden">
                                    <div class="px-4 py-3 border-b border-[#E8ECEF] flex items-center justify-between bg-[#F8F9FA]">
                                        <span class="text-xs font-bold text-[#111111]">Admin Notifications</span>
                                        <button id="admin-notif-read-all" type="button" class="text-[11px] font-medium text-neutral-600 hover:text-[#111111]">Mark all read</button>
                                    </div>
                                    <div id="admin-notif-list" class="max-h-80 overflow-y-auto divide-y divide-[#F2F4F7]">
                                        <div class="p-6 text-center text-xs text-neutral-500">Loading...</div>
                                    </div>
                                    <div id="admin-notif-push-bar" class="hidden px-4 py-2.5 border-t border-[#E8ECEF] bg-[#FAFAFA] flex items-center justify-between gap-2">
                                        <span id="admin-notif-push-status" class="text-[11px] text-neutral-600">Desktop push alerts</span>
                                        <button id="admin-notif-enable-push" type="button" class="px-2.5 py-1 rounded bg-[#111111] text-white text-[11px] font-semibold hover:bg-neutral-800">Enable</button>
                                    </div>
                                </div>
                            </div>
                            <div class="h-4 w-px bg-[#E8ECEF]"></div>
                            <div class="flex items-center gap-1.5 pl-1 cursor-pointer group">
                                <div class="w-6 h-6 rounded-full bg-[#111111] text-white flex items-center justify-center font-bold text-[9px] tracking-tight">
                                    {{ substr(auth()->user()->name ?? 'SA', 0, 2) }}
                                </div>
                                <span class="text-[11px] font-medium text-[#111111] hidden md:inline group-hover:underline">{{ auth()->user()->name ?? 'Admin' }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                @if(request()->routeIs('admin.dashboard'))
                <!-- Main Title & Operational Controls (Overview Page Only) -->
                <div class="px-5 lg:px-8 py-4 lg:py-5 flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-3">
                            <h1 class="text-lg lg:text-xl font-bold tracking-tight text-[#111111] leading-snug">@yield('page_title', 'Business Intelligence & Operations')</h1>
                            <span class="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-neutral-100 text-neutral-700 border border-neutral-200 whitespace-nowrap">Online Store</span>
                        </div>
                        <p class="text-xs text-[#6B7280] mt-1 leading-normal">@yield('page_subtitle', 'Real-time store metrics, fulfillment pipeline, and boutique catalog')</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 flex-shrink-0">
                        @hasSection('header_actions')
                            @yield('header_actions')
                        @else
                            <div class="inline-flex p-0.5 bg-[#F2F4F7] rounded border border-[#E8ECEF] text-xs font-medium text-neutral-600">
                                <button type="button" class="px-2.5 py-1 text-[11px] rounded bg-white text-[#111111] font-semibold shadow-xs whitespace-nowrap">Today</button>
                                <button type="button" class="px-2.5 py-1 text-[11px] rounded hover:text-neutral-900 transition-colors whitespace-nowrap">7D</button>
                                <button type="button" class="px-2.5 py-1 text-[11px] rounded hover:text-neutral-900 transition-colors whitespace-nowrap">MTD</button>
                                <button type="button" class="px-2.5 py-1 text-[11px] rounded hover:text-neutral-900 transition-colors whitespace-nowrap">All-Time</button>
                            </div>
                        @endif

                        <div class="h-5 w-px bg-[#E8ECEF] hidden sm:block"></div>

                        <a class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-[#111111] bg-white border border-[#D5D9E0] rounded hover:border-neutral-900 hover:bg-[#FAFAFA] transition-all shadow-xs whitespace-nowrap" href="http://localhost:3000" target="_blank">
                            <svg class="w-3.5 h-3.5 text-neutral-600 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                            Visit Online Store
                        </a>
                        <a class="inline-flex items-center gap-2 px-3 py-1.5 text-xs font-semibold text-white bg-[#111111] rounded hover:bg-neutral-800 transition-colors shadow-xs whitespace-nowrap" href="/api/documentation" target="_blank">
                            <svg class="w-3.5 h-3.5 text-neutral-300 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                            API Docs
                        </a>
                    </div>
                </div>
                @endif
            </header>

            <!-- Flash Notifications -->
            @if(session('success'))
            <div class="mx-5 lg:mx-8 mt-5 p-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between text-xs">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
            </div>
            @endif

            @if(session('error'))
            <div class="mx-5 lg:mx-8 mt-5 p-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between text-xs">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                    <span class="font-medium">{{ session('error') }}</span>
                </div>
            </div>
            @endif

            <!-- Content Slot -->
            <div class="flex-1 p-5 lg:p-8 w-full">
                @yield('content')
            </div>
        </main>
    </div>

    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const bell = document.getElementById('admin-notif-bell');
            const dropdown = document.getElementById('admin-notif-dropdown');
            const wrapper = document.getElementById('admin-notif-wrapper');
            const badge = document.getElementById('admin-notif-badge');
            const listEl = document.getElementById('admin-notif-list');
            const readAllBtn = document.getElementById('admin-notif-read-all');
            const pushBar = document.getElementById('admin-notif-push-bar');
            const pushStatus = document.getElementById('admin-notif-push-status');
            const enablePushBtn = document.getElementById('admin-notif-enable-push');
            if (!bell || !dropdown) return;

            const ADMIN_FCM_STORAGE_KEY = 'wearday_admin_fcm_token';
            const firebaseWebConfig = @json(config('services.firebase.web', []));

            let lastUnread = -1;

            function updateBadge(count) {
                if (!badge) return;
                if (count > 0) {
                    badge.textContent = count > 9 ? '9+' : String(count);
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            }

            async function fetchUnreadCount() {
                try {
                    const res = await fetch(@json(route('admin.notifications.unread_count')), {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const count = Number(data.unread_count || 0);
                    updateBadge(count);
                    if (lastUnread !== -1 && count !== lastUnread && !dropdown.classList.contains('hidden')) {
                        await loadNotifications();
                    }
                    lastUnread = count;
                } catch {}
            }

            function escapeHtml(str) {
                return String(str || '').replace(/[&<>"']/g, (m) => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                }[m]));
            }

            async function loadNotifications() {
                try {
                    const res = await fetch(@json(route('admin.notifications.index')) + '?per_page=10', {
                        headers: { 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    if (!res.ok) return;
                    const payload = await res.json();
                    const items = Array.isArray(payload.data) ? payload.data : [];
                    updateBadge(Number(payload.meta?.unread_count || 0));

                    if (items.length === 0) {
                        listEl.innerHTML = '<div class="p-6 text-center text-xs text-neutral-500">No admin notifications yet.</div>';
                        return;
                    }

                    listEl.innerHTML = items.map((n) => {
                        const unreadCls = !n.read ? 'bg-[#F8FAFC]' : '';
                        const dot = !n.read ? '<span class="w-2 h-2 rounded-full bg-[#111111] shrink-0 mt-1"></span>' : '';
                        const linkHtml = n.link ? `<a href="${escapeHtml(n.link)}" class="inline-block mt-1 text-[11px] font-semibold text-[#111111] underline">Open</a>` : '';
                        return `<div data-notif-id="${escapeHtml(n.id)}" class="p-3 hover:bg-[#F8F9FA] cursor-pointer flex items-start gap-2.5 ${unreadCls}">
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-semibold text-[#111111]">${escapeHtml(n.title)}</div>
                                <div class="text-[11px] text-neutral-600 mt-0.5">${escapeHtml(n.message)}</div>
                                ${linkHtml}
                            </div>
                            ${dot}
                        </div>`;
                    }).join('');

                    listEl.querySelectorAll('[data-notif-id]').forEach((row) => {
                        row.addEventListener('click', async () => {
                            const id = row.getAttribute('data-notif-id');
                            if (!id) return;
                            const markUrl = @json(route('admin.notifications.read', ['id' => '__ID__'])).replace('__ID__', encodeURIComponent(id));
                            await fetch(markUrl, {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                                credentials: 'same-origin'
                            });
                            await loadNotifications();
                        });
                    });
                } catch {}
            }

            bell.addEventListener('click', async () => {
                dropdown.classList.toggle('hidden');
                if (!dropdown.classList.contains('hidden')) {
                    await loadNotifications();
                }
            });

            document.addEventListener('click', (e) => {
                if (wrapper && !wrapper.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });

            if (readAllBtn) {
                readAllBtn.addEventListener('click', async () => {
                    await fetch(@json(route('admin.notifications.read_all')), {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        credentials: 'same-origin'
                    });
                    await loadNotifications();
                });
            }

            // Visibility-aware polling (45s)
            fetchUnreadCount();
            setInterval(() => {
                if (document.visibilityState === 'visible') {
                    fetchUnreadCount();
                }
            }, 45000);
            window.addEventListener('focus', () => {
                if (document.visibilityState === 'visible') fetchUnreadCount();
            });
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') fetchUnreadCount();
            });

            // Optional Firebase Desktop Push Opt-In for Admin
            const pushConfigured = Boolean(
                firebaseWebConfig.apiKey &&
                firebaseWebConfig.projectId &&
                firebaseWebConfig.messagingSenderId &&
                firebaseWebConfig.appId &&
                firebaseWebConfig.vapidKey &&
                'Notification' in window &&
                'serviceWorker' in navigator
            );

            async function initFirebaseCompatAndRegister() {
                if (!window.firebase) {
                    await new Promise((resolve, reject) => {
                        const s1 = document.createElement('script');
                        s1.src = 'https://www.gstatic.com/firebasejs/11.0.0/firebase-app-compat.js';
                        s1.onload = () => {
                            const s2 = document.createElement('script');
                            s2.src = 'https://www.gstatic.com/firebasejs/11.0.0/firebase-messaging-compat.js';
                            s2.onload = resolve;
                            s2.onerror = reject;
                            document.head.appendChild(s2);
                        };
                        s1.onerror = reject;
                        document.head.appendChild(s1);
                    });
                }
                if (!window.firebase.apps.length) {
                    window.firebase.initializeApp({
                        apiKey: firebaseWebConfig.apiKey,
                        authDomain: firebaseWebConfig.authDomain || (firebaseWebConfig.projectId + '.firebaseapp.com'),
                        projectId: firebaseWebConfig.projectId,
                        messagingSenderId: firebaseWebConfig.messagingSenderId,
                        appId: firebaseWebConfig.appId,
                    });
                }
                const swReg = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
                const messaging = window.firebase.messaging();
                messaging.onMessage(() => {
                    fetchUnreadCount();
                });
                const token = await messaging.getToken({
                    vapidKey: firebaseWebConfig.vapidKey,
                    serviceWorkerRegistration: swReg,
                });
                if (token) {
                    localStorage.setItem(ADMIN_FCM_STORAGE_KEY, token);
                    await fetch(@json(route('admin.notifications.push_tokens.store')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ token, platform: 'web' })
                    });
                }
                return token;
            }

            if (pushConfigured && pushBar && enablePushBtn && pushStatus) {
                pushBar.classList.remove('hidden');
                if (Notification.permission === 'granted') {
                    pushStatus.textContent = 'Desktop push enabled';
                    enablePushBtn.classList.add('hidden');
                    initFirebaseCompatAndRegister().catch(() => {});
                } else if (Notification.permission === 'denied') {
                    pushStatus.textContent = 'Desktop push blocked in browser';
                    enablePushBtn.classList.add('hidden');
                }

                enablePushBtn.addEventListener('click', async () => {
                    const perm = await Notification.requestPermission();
                    if (perm === 'granted') {
                        await initFirebaseCompatAndRegister().catch(() => {});
                        pushStatus.textContent = 'Desktop push enabled';
                        enablePushBtn.classList.add('hidden');
                    } else if (perm === 'denied') {
                        pushStatus.textContent = 'Desktop push blocked in browser';
                        enablePushBtn.classList.add('hidden');
                    }
                });
            }

            // Cleanup admin FCM token on logout form submit
            document.querySelectorAll('form[action$="/admin/logout"]').forEach((form) => {
                form.addEventListener('submit', () => {
                    const token = localStorage.getItem(ADMIN_FCM_STORAGE_KEY);
                    if (token) {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'fcm_token';
                        input.value = token;
                        form.appendChild(input);
                        localStorage.removeItem(ADMIN_FCM_STORAGE_KEY);
                    }
                });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
