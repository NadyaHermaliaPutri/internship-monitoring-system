<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#015987">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="WANTRACE">
    <title>@yield('title', 'Dashboard') - WANTRACE | PT WAN Teknologi Internasional</title>

    <!-- PWA Manifest, Favicon & Icons -->
    <link rel="icon" type="image/png" href="{{ asset('images/wi-logo.png') }}?v={{ filemtime(public_path('images/wi-logo.png')) }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/wi-logo.png') }}?v={{ filemtime(public_path('images/wi-logo.png')) }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">

    <!-- Google Fonts: Plus Jakarta Sans & Quando -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Quando&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (CDN Standalone Setup) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        quando: ['Quando', 'serif'],
                    },
                    colors: {
                        wantrace: {
                            blue: '#015987',
                            dark: '#014467',
                            canvas: '#eef4f8',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js (Lightweight UI Interactions & Modals) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
        * {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .font-quando {
            font-family: 'Quando', serif;
        }
        ::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        ::-webkit-scrollbar-track {
            background: #eef4f8;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        .sidebar-scroll {
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .sidebar-scroll::-webkit-scrollbar {
            display: none;
            width: 0;
            height: 0;
        }
    </style>
    @stack('styles')
</head>
<body x-data="{ mobileSidebarOpen: false }" @keydown.escape.window="mobileSidebarOpen = false" class="bg-[#eef4f8] text-slate-800 antialiased w-full max-w-full h-screen flex overflow-hidden overflow-x-hidden">

    <!-- Backdrop Sidebar Mobile (Alpine.js) -->
    <div
        x-show="mobileSidebarOpen"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="mobileSidebarOpen = false"
        x-cloak
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-30 lg:hidden"
        aria-hidden="true"
    ></div>

    <!-- ============================================================== -->
    <!-- SIDEBAR KIRI (OFF-CANVAS DRAWER DI MOBILE, STICKY DI DESKTOP)  -->
    <!-- ============================================================== -->
    <aside
        id="app-sidebar"
        :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 w-64 bg-[#015987] text-white flex flex-col shrink-0 h-full z-40 transform -translate-x-full transition-transform duration-200 ease-in-out lg:static lg:translate-x-0 lg:z-30 overflow-hidden"
    >

        <!-- 1. Header Logo WANTRACE (Tetap di Atas) -->
        <div class="flex-shrink-0 flex items-center justify-between gap-2 px-5 pt-6 pb-5 border-b border-white/10">
            <div class="flex items-center gap-3 min-w-0">
                <img
                    src="{{ asset('images/wi-logo.png') }}?v={{ filemtime(public_path('images/wi-logo.png')) }}"
                    alt="Logo WANTRACE"
                    class="h-[52px] w-auto max-w-[54px] object-contain flex-shrink-0 drop-shadow-md"
                    style="height: 52px; width: auto; max-width: 54px;"
                >
                <div class="min-w-0">
                    <span class="font-quando text-lg font-bold tracking-wider text-white uppercase block leading-none">WANTRACE</span>
                    <span class="font-quando text-[10px] text-sky-200 tracking-wide block mt-1">Internship System</span>
                </div>
            </div>
            <button type="button" @click="mobileSidebarOpen = false" class="lg:hidden p-1.5 rounded-lg text-sky-100 hover:bg-white/10 cursor-pointer" aria-label="Tutup menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <!-- Area Scroll Mandiri Sidebar (Profil + Menu Navigasi) -->
        <div class="flex-1 overflow-y-auto sidebar-scroll py-5">

            <!-- 2. Profil Singkat Pengguna -->
            <div class="px-6 mb-6 flex flex-col items-center text-center">
                <div class="relative inline-block">
                    <div class="w-20 h-20 rounded-full ring-4 ring-white/20 shadow-lg overflow-hidden bg-gradient-to-tr from-sky-400 to-indigo-600 flex items-center justify-center text-white font-bold text-xl">
                        {{ strtoupper(substr(auth()->user()->name ?? 'SA', 0, 2)) }}
                    </div>

                    @if(auth()->user()?->is_active)
                        <span class="absolute bottom-0 right-0 w-5 h-5 rounded-full bg-emerald-500 ring-4 ring-[#015987] shadow-xs" title="Status: Aktif"></span>
                    @else
                        <span class="absolute bottom-0 right-0 w-5 h-5 rounded-full bg-rose-500 ring-4 ring-[#015987] shadow-xs" title="Status: Nonaktif / Selesai"></span>
                    @endif
                </div>

                <h3 class="font-bold text-white text-base mt-3.5 tracking-tight leading-snug truncate max-w-[180px]" title="{{ auth()->user()->name ?? 'User' }}">
                    {{ auth()->user()->name ?? 'User' }}
                </h3>
                <p class="text-xs text-sky-200 font-medium mt-0.5">
                    @if(auth()->user()?->role === 'admin')
                        Admin HR
                    @elseif(auth()->user()?->role === 'pic')
                        PIC
                    @else
                        Peserta Magang
                    @endif
                </p>

                @if(! (auth()->user()?->is_active))
                    <span class="inline-flex items-center gap-1.5 mt-2 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/30">
                        <span class="w-1.5 h-1.5 rounded-full bg-rose-400"></span>
                        Nonaktif / Selesai
                    </span>
                @endif
            </div>

            <!-- 3. Navigasi Sidebar Hierarkis -->
            @php
                $userRole = auth()->user()?->role ?? 'intern';

                $isDashboardActive = request()->routeIs('*.dashboard');
                $isLogbookActive = request()->routeIs('*.logbooks.*');
                $isTaskActive = request()->routeIs('*.tasks.*');

                // Status Aktif Admin
                $isAdminAttendanceActive = request()->routeIs('admin.attendance.*');
                $isAdminLeaveActive = request()->routeIs('admin.leave.*');
                $isAdminCalendarActive = request()->routeIs('admin.calendar.*');
                $isAdminAbsensiOpen = $isAdminAttendanceActive || $isAdminLeaveActive || $isAdminCalendarActive;
                $isEwsActive = request()->routeIs('admin.ews.*');
                $isInternProfileActive = request()->routeIs('admin.intern-profiles.*');
                $isUserManagementActive = request()->routeIs('admin.users.*');
                $isReportsActive = request()->routeIs('admin.reports.*');
                $isAuditLogsActive = request()->routeIs('admin.audit-logs.*');

                // Status Aktif Intern
                $isInternAttendanceActive = request()->routeIs('intern.attendance.*');
                $isInternLeaveActive = request()->routeIs('intern.leave.*');
                $isInternAbsensiOpen = $isInternAttendanceActive || $isInternLeaveActive;
            @endphp

            <nav class="w-full space-y-1.5 pb-6" aria-label="Menu Utama">

                {{-- ====================================================== --}}
                {{-- A. MENU ROLE ADMIN                                     --}}
                {{-- ====================================================== --}}
                @if($userRole === 'admin')
                    <!-- 1. Beranda -->
                    <div class="relative w-full pl-5 {{ $isDashboardActive ? 'z-10' : '' }}">
                        <a href="{{ route('admin.dashboard') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isDashboardActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isDashboardActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isDashboardActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                            </svg>
                            <span>Beranda</span>
                            @if($isDashboardActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 2. Absensi (Menu Beranak / Accordion Alpine.js) -->
                    <div x-data="{ open: @json($isAdminAbsensiOpen) }" class="w-full">
                        <div class="pl-5 pr-3">
                            <button
                                type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                class="w-full flex items-center justify-between gap-3 py-3 pl-4 pr-3.5 rounded-xl text-xs transition cursor-pointer {{ $isAdminAbsensiOpen ? 'bg-white/15 text-white font-bold shadow-2xs' : 'text-sky-100 hover:bg-white/10 font-medium' }}"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    <svg class="w-4 h-4 {{ $isAdminAbsensiOpen ? 'text-white' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span class="truncate">Absensi</span>
                                </span>
                                <svg
                                    class="w-3.5 h-3.5 text-sky-200 flex-shrink-0 transition-transform duration-200"
                                    :class="{ 'rotate-180': open }"
                                    fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                        </div>

                        <div
                            x-show="open"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1"
                            @if(! $isAdminAbsensiOpen) x-cloak @endif
                            class="mt-1 space-y-1"
                        >
                            <!-- Sub-menu 2.1: Presensi Peserta -->
                            <div class="relative w-full pl-5 {{ $isAdminAttendanceActive ? 'z-10' : '' }}">
                                <a href="{{ route('admin.attendance.index') }}" class="relative flex items-center gap-2.5 py-2.5 pl-9 pr-6 {{ $isAdminAttendanceActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100/85 hover:text-white hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                                    @if($isAdminAttendanceActive)
                                        <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                    <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $isAdminAttendanceActive ? 'bg-[#015987]' : 'bg-sky-300/60' }}"></span>
                                    <span>Presensi Peserta</span>
                                    @if($isAdminAttendanceActive)
                                        <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                </a>
                            </div>

                            <!-- Sub-menu 2.2: Verifikasi Izin/Sakit -->
                            <div class="relative w-full pl-5 {{ $isAdminLeaveActive ? 'z-10' : '' }}">
                                <a href="{{ route('admin.leave.index') }}" class="relative flex items-center gap-2.5 py-2.5 pl-9 pr-6 {{ $isAdminLeaveActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100/85 hover:text-white hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                                    @if($isAdminLeaveActive)
                                        <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                    <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $isAdminLeaveActive ? 'bg-[#015987]' : 'bg-sky-300/60' }}"></span>
                                    <span>Verifikasi Izin/Sakit</span>
                                    @if($isAdminLeaveActive)
                                        <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                </a>
                            </div>

                            <!-- Sub-menu 2.3: Kalender Kerja -->
                            <div class="relative w-full pl-5 {{ $isAdminCalendarActive ? 'z-10' : '' }}">
                                <a href="{{ route('admin.calendar.index') }}" class="relative flex items-center gap-2.5 py-2.5 pl-9 pr-6 {{ $isAdminCalendarActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100/85 hover:text-white hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                                    @if($isAdminCalendarActive)
                                        <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                    <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $isAdminCalendarActive ? 'bg-[#015987]' : 'bg-sky-300/60' }}"></span>
                                    <span>Kalender Kerja</span>
                                    @if($isAdminCalendarActive)
                                        <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Logbook Peserta -->
                    <div class="relative w-full pl-5 {{ $isLogbookActive ? 'z-10' : '' }}">
                        <a href="{{ route('admin.logbooks.index') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isLogbookActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isLogbookActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isLogbookActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Logbook Peserta</span>
                            @if($isLogbookActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 4. Kelola Penugasan -->
                    <div class="relative w-full pl-5 {{ $isTaskActive ? 'z-10' : '' }}">
                        <a href="{{ route('admin.tasks.index') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isTaskActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isTaskActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isTaskActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                            <span>Kelola Penugasan</span>
                            @if($isTaskActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 4. Early Warning System (EWS) -->
                    <div class="relative w-full pl-5 {{ $isEwsActive ? 'z-10' : '' }}">
                        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.ews.index') ? route('admin.ews.index') : '#' }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isEwsActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isEwsActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isEwsActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            <span>Early Warning (EWS)</span>
                            @if($isEwsActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 5. Profil Peserta -->
                    <div class="relative w-full pl-5 {{ $isInternProfileActive ? 'z-10' : '' }}">
                        <a href="{{ route('admin.intern-profiles.index') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isInternProfileActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isInternProfileActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isInternProfileActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                            </svg>
                            <span>Profil Peserta</span>
                            @if($isInternProfileActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 6. Kelola Akun -->
                    <div class="relative w-full pl-5 {{ $isUserManagementActive ? 'z-10' : '' }}">
                        <a href="{{ route('admin.users.index') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isUserManagementActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isUserManagementActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isUserManagementActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                            </svg>
                            <span>Kelola Akun</span>
                            @if($isUserManagementActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 7. Laporan & Rekap -->
                    <div class="relative w-full pl-5 {{ $isReportsActive ? 'z-10' : '' }}">
                        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.reports.index') ? route('admin.reports.index') : '#' }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isReportsActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isReportsActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isReportsActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Laporan &amp; Rekap</span>
                            @if($isReportsActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 8. Audit Log -->
                    <div class="relative w-full pl-5 {{ $isAuditLogsActive ? 'z-10' : '' }}">
                        <a href="{{ route('admin.audit-logs.index') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isAuditLogsActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isAuditLogsActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isAuditLogsActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span>Audit Log</span>
                            @if($isAuditLogsActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                {{-- ====================================================== --}}
                {{-- B. MENU ROLE PIC                                       --}}
                {{-- ====================================================== --}}
                @elseif($userRole === 'pic')
                    <!-- 1. Beranda -->
                    <div class="relative w-full pl-5 {{ $isDashboardActive ? 'z-10' : '' }}">
                        <a href="{{ route('pic.dashboard') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isDashboardActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isDashboardActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isDashboardActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                            </svg>
                            <span>Beranda</span>
                            @if($isDashboardActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 2. Logbook Peserta -->
                    <div class="relative w-full pl-5 {{ $isLogbookActive ? 'z-10' : '' }}">
                        <a href="{{ route('pic.logbooks.index') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isLogbookActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isLogbookActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isLogbookActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Logbook Peserta</span>
                            @if($isLogbookActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 3. Kelola Penugasan -->
                    <div class="relative w-full pl-5 {{ $isTaskActive ? 'z-10' : '' }}">
                        <a href="{{ route('pic.tasks.index') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isTaskActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isTaskActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isTaskActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                            <span>Kelola Penugasan</span>
                            @if($isTaskActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                {{-- ====================================================== --}}
                {{-- C. MENU ROLE PESERTA (INTERN)                          --}}
                {{-- ====================================================== --}}
                @else
                    <!-- 1. Beranda -->
                    <div class="relative w-full pl-5 {{ $isDashboardActive ? 'z-10' : '' }}">
                        <a href="{{ route('intern.dashboard') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isDashboardActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isDashboardActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isDashboardActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                                <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                                <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                                <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                            </svg>
                            <span>Beranda</span>
                            @if($isDashboardActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 2. Absensi (Menu Beranak / Accordion Alpine.js) -->
                    <div x-data="{ open: @json($isInternAbsensiOpen) }" class="w-full">
                        <div class="pl-5 pr-3">
                            <button
                                type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                class="w-full flex items-center justify-between gap-3 py-3 pl-4 pr-3.5 rounded-xl text-xs transition cursor-pointer {{ $isInternAbsensiOpen ? 'bg-white/15 text-white font-bold shadow-2xs' : 'text-sky-100 hover:bg-white/10 font-medium' }}"
                            >
                                <span class="flex items-center gap-3 min-w-0">
                                    <svg class="w-4 h-4 {{ $isInternAbsensiOpen ? 'text-white' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    <span class="truncate">Absensi</span>
                                </span>
                                <svg
                                    class="w-3.5 h-3.5 text-sky-200 flex-shrink-0 transition-transform duration-200"
                                    :class="{ 'rotate-180': open }"
                                    fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                        </div>

                        <div
                            x-show="open"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 -translate-y-1"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 translate-y-0"
                            x-transition:leave-end="opacity-0 -translate-y-1"
                            @if(! $isInternAbsensiOpen) x-cloak @endif
                            class="mt-1 space-y-1"
                        >
                            <!-- Sub-menu 2.1: Presensi Masuk -->
                            <div class="relative w-full pl-5 {{ $isInternAttendanceActive ? 'z-10' : '' }}">
                                <a href="{{ route('intern.attendance.index') }}" class="relative flex items-center gap-2.5 py-2.5 pl-9 pr-6 {{ $isInternAttendanceActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100/85 hover:text-white hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                                    @if($isInternAttendanceActive)
                                        <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                    <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $isInternAttendanceActive ? 'bg-[#015987]' : 'bg-sky-300/60' }}"></span>
                                    <span>Presensi Masuk</span>
                                    @if($isInternAttendanceActive)
                                        <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                </a>
                            </div>

                            <!-- Sub-menu 2.2: Pengajuan Izin -->
                            <div class="relative w-full pl-5 {{ $isInternLeaveActive ? 'z-10' : '' }}">
                                <a href="{{ route('intern.leave.index') }}" class="relative flex items-center gap-2.5 py-2.5 pl-9 pr-6 {{ $isInternLeaveActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100/85 hover:text-white hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                                    @if($isInternLeaveActive)
                                        <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                    <span class="w-1.5 h-1.5 rounded-full flex-shrink-0 {{ $isInternLeaveActive ? 'bg-[#015987]' : 'bg-sky-300/60' }}"></span>
                                    <span>Pengajuan Izin</span>
                                    @if($isInternLeaveActive)
                                        <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                            <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                        </span>
                                    @endif
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Logbook Harian -->
                    <div class="relative w-full pl-5 {{ $isLogbookActive ? 'z-10' : '' }}">
                        <a href="{{ route('intern.logbooks.index') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isLogbookActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isLogbookActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isLogbookActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>Logbook Harian</span>
                            @if($isLogbookActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>

                    <!-- 4. Penugasan Saya -->
                    <div class="relative w-full pl-5 {{ $isTaskActive ? 'z-10' : '' }}">
                        <a href="{{ route('intern.tasks.index') }}" class="relative flex items-center gap-3 py-3 pl-4 pr-6 {{ $isTaskActive ? 'bg-[#eef4f8] text-[#015987] font-bold' : 'text-sky-100 hover:bg-white/10 font-medium' }} text-xs rounded-l-full w-full transition">
                            @if($isTaskActive)
                                <span class="hidden lg:block absolute -top-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 0 L20 20 L0 20 A20 20 0 0 0 20 0 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                            <svg class="w-4 h-4 {{ $isTaskActive ? 'text-[#015987]' : 'text-sky-200' }} flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                            </svg>
                            <span>Penugasan Saya</span>
                            @if($isTaskActive)
                                <span class="hidden lg:block absolute -bottom-[19px] right-0 w-5 h-5 pointer-events-none">
                                    <svg viewBox="0 0 20 20" fill="none" class="w-full h-full"><path d="M20 20 L20 0 L0 0 A20 20 0 0 1 20 20 Z" fill="#eef4f8"/></svg>
                                </span>
                            @endif
                        </a>
                    </div>
                @endif

            </nav>
        </div>

        <!-- 4. Tombol Keluar Sistem (Tetap di Bawah) -->
        <div class="flex-shrink-0 px-6 py-5 border-t border-white/10 bg-[#015987]">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex items-center gap-2.5 text-xs font-semibold text-rose-300 hover:text-white transition group py-1 cursor-pointer">
                    <svg class="w-4 h-4 text-rose-300 group-hover:text-white transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>

    </aside>

    <!-- ============================================================== -->
    <!-- AREA KANAN: TOP HEADER & KONTEN UTAMA -->
    <!-- ============================================================== -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden bg-[#eef4f8]">
        
        <!-- Banner Peringatan Offline (PWA Network Check) -->
        <div id="network-offline-banner" class="hidden bg-rose-600 text-white text-xs font-medium px-4 py-2.5 text-center flex-shrink-0">
            Koneksi internet terputus. Presensi, pengajuan izin, logbook, dan pengiriman tugas memerlukan koneksi internet aktif.
        </div>

        <!-- Top Header Navbar (Flex item normal di atas main agar konten tidak terpotong) -->
        <header class="relative px-4 sm:px-6 lg:px-8 pt-5 lg:pt-7 pb-4 lg:pb-5 flex flex-col md:flex-row md:items-center justify-between gap-4 z-30 bg-[#eef4f8] border-b border-slate-200/60 shadow-2xs flex-shrink-0">
            <!-- Judul Halaman + Tombol Hamburger Mobile -->
            <div class="flex items-start gap-3 min-w-0 flex-1">
                <button type="button" @click="mobileSidebarOpen = true" class="lg:hidden min-w-[40px] min-h-[40px] p-2.5 rounded-xl bg-white border border-slate-200/80 text-[#015987] shadow-xs mt-0.5 flex items-center justify-center flex-shrink-0 cursor-pointer" aria-label="Buka menu navigasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="text-lg sm:text-xl lg:text-2xl font-bold text-slate-900 tracking-tight">
                            @yield('page-title', 'Dashboard Monitoring Magang')
                        </h1>
                        @yield('page-badge')
                    </div>
                    <p class="text-xs text-[#015987] font-semibold mt-1.5 leading-relaxed">
                        @yield('page-subtitle', 'PT WAN Teknologi Internasional')
                    </p>
                </div>
            </div>

            <!-- Sisi Kanan: Install PWA, Widget Tanggal, Search Bar, & Tombol Aksi -->
            <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2.5 sm:gap-3 w-full md:w-auto flex-shrink-0">
                <!-- Tombol Install PWA (muncul otomatis jika browser mendukung) -->
                <button type="button" id="pwa-install-btn" class="hidden items-center gap-1.5 text-xs font-semibold text-white bg-[#015987] hover:bg-[#014467] px-3 py-2.5 rounded-xl shadow-xs transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                    <span>Pasang Aplikasi</span>
                </button>

                @if(auth()->user()?->isIntern() && filled(config('webpush.vapid.public_key')))
                    <!-- Tombol Aktivasi Web Push Notification (khusus Intern) -->
                    <button
                        type="button"
                        id="push-enable-btn"
                        class="hidden items-center gap-1.5 text-xs font-semibold text-[#015987] bg-sky-50 hover:bg-sky-100 border border-sky-200 px-3 py-2.5 rounded-xl shadow-xs transition cursor-pointer"
                        title="Aktifkan notifikasi tugas langsung di perangkat ini"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span>Aktifkan Notifikasi</span>
                    </button>
                @endif

                @if(View::hasSection('custom-header-right'))
                    @yield('custom-header-right')
                @else
                    <!-- Widget Tanggal -->
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-600 bg-white px-3.5 py-2.5 rounded-xl border border-slate-200/80 shadow-xs">
                        <svg class="w-3.5 h-3.5 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span>{{ \Carbon\Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('l, d F Y') }}</span>
                    </div>

                    <!-- Search Input (Hanya untuk Admin & PIC — terhubung ke filter pencarian tugas) -->
                    @if(in_array(auth()->user()?->role, ['admin', 'pic'], true))
                        <form
                            method="GET"
                            action="{{ auth()->user()->isPic() ? route('pic.tasks.index') : route('admin.tasks.index') }}"
                            class="relative hidden sm:block"
                        >
                            <input
                                type="text"
                                name="search"
                                value="{{ request('search') }}"
                                placeholder="@yield('search-placeholder', 'Cari tugas...')"
                                class="w-48 lg:w-64 pl-9 pr-3.5 py-2.5 text-xs bg-white border border-slate-200/80 rounded-xl text-slate-700 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 shadow-xs transition"
                            >
                            <button type="submit" aria-label="Cari" class="absolute left-3 top-3 text-slate-400 hover:text-[#015987] cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </button>
                        </form>
                    @endif

                    @yield('header-actions')

                    <!-- Tombol & Dropdown Notifikasi Real-Time -->
                    @php
                        $notifCount = $headerNotifications['count'] ?? 0;
                        $unreadDbCount = $headerNotifications['unread_db_count'] ?? 0;
                        $notifItems = $headerNotifications['items'] ?? [];
                    @endphp
                    <div id="header-notification-wrapper" class="sm:relative">
                        <button
                            type="button"
                            id="header-notification-btn"
                            aria-haspopup="true"
                            aria-expanded="false"
                            aria-label="Buka notifikasi"
                            class="p-2.5 rounded-xl bg-white border border-slate-200/80 text-slate-600 hover:text-[#015987] hover:border-sky-300 shadow-xs transition relative cursor-pointer"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span
                                id="header-notification-badge"
                                class="{{ $notifCount > 0 ? '' : 'hidden' }} absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center ring-2 ring-white leading-none"
                            >
                                {{ $notifCount > 9 ? '9+' : $notifCount }}
                            </span>
                        </button>

                        <div
                            id="header-notification-dropdown"
                            class="hidden absolute inset-x-4 top-full mt-2 max-h-[70vh] overflow-y-auto sm:inset-x-auto sm:left-auto sm:right-0 sm:w-96 sm:max-w-none sm:max-h-none sm:overflow-hidden bg-white rounded-2xl border border-slate-200 shadow-xl z-50"
                        >
                            <div class="px-4 py-3 bg-[#015987]/5 border-b border-slate-100 flex items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#015987]">Notifikasi</span>
                                <div class="flex items-center gap-2">
                                    <form id="header-notification-readall-form" method="POST" action="{{ route('notifications.read-all') }}" class="{{ $unreadDbCount > 0 ? '' : 'hidden' }}">
                                        @csrf
                                        <button type="submit" class="text-[10px] font-bold text-[#015987] hover:underline">
                                            Tandai Semua Dibaca
                                        </button>
                                    </form>
                                    <span id="header-notification-count-pill" class="{{ $notifCount > 0 ? 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200' : 'text-[11px] text-slate-400' }}">
                                        {{ $notifCount > 0 ? "{$notifCount} perlu perhatian" : 'Semua beres' }}
                                    </span>
                                </div>
                            </div>

                            <div id="header-notification-list" class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                            @if (empty($notifItems))
                                <div class="px-5 py-8 text-center">
                                    <p class="text-xs font-semibold text-slate-500">Tidak ada notifikasi baru</p>
                                    <p class="text-[11px] text-slate-400 mt-1">Semua tugas dan catatan Anda sudah terpantau.</p>
                                </div>
                            @else
                                    @foreach ($notifItems as $notif)
                                        @php
                                            $iconBg = match ($notif['type']) {
                                                'danger' => 'bg-rose-50 text-rose-500',
                                                'warning' => 'bg-amber-50 text-amber-600',
                                                default => 'bg-sky-50 text-[#015987]',
                                            };
                                            $isDbNotif = $notif['is_database'] ?? false;
                                        @endphp
                                        @if ($isDbNotif)
                                            <form method="POST" action="{{ route('notifications.read', $notif['id']) }}">
                                                @csrf
                                                <button type="submit" class="w-full text-left flex items-start gap-3 px-4 py-3 bg-sky-50/30 hover:bg-slate-50 transition cursor-pointer">
                                                    <span class="w-8 h-8 rounded-xl {{ $iconBg }} flex items-center justify-center shrink-0 mt-0.5">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            @if ($notif['type'] === 'danger')
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                            @elseif ($notif['type'] === 'warning')
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                            @else
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                            @endif
                                                        </svg>
                                                    </span>
                                                    <div class="min-w-0 flex-1">
                                                        <div class="flex items-center justify-between gap-2">
                                                            <p class="text-xs font-bold text-slate-800">{{ $notif['title'] }}</p>
                                                            <span class="w-2 h-2 rounded-full bg-[#015987] shrink-0" title="Belum dibaca"></span>
                                                        </div>
                                                        <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $notif['message'] }}</p>
                                                        @if (! empty($notif['meta']))
                                                            <p class="text-[10px] font-semibold text-slate-400 mt-1">{{ $notif['meta'] }}</p>
                                                        @endif
                                                    </div>
                                                </button>
                                            </form>
                                        @else
                                            <a
                                                href="{{ $notif['url'] }}"
                                                class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 transition"
                                            >
                                                <span class="w-8 h-8 rounded-xl {{ $iconBg }} flex items-center justify-center shrink-0 mt-0.5">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        @if ($notif['type'] === 'danger')
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                                        @elseif ($notif['type'] === 'warning')
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                        @else
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                        @endif
                                                    </svg>
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-xs font-bold text-slate-800">{{ $notif['title'] }}</p>
                                                    <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $notif['message'] }}</p>
                                                    @if (! empty($notif['meta']))
                                                        <p class="text-[10px] font-semibold text-slate-400 mt-1">{{ $notif['meta'] }}</p>
                                                    @endif
                                                </div>
                                            </a>
                                        @endif
                                    @endforeach
                            @endif
                            </div>

                            <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-100 text-center">
                                <a href="{{ route('notifications.index') }}" class="text-[11px] font-bold text-[#015987] hover:underline">
                                    Lihat Semua Notifikasi &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </header>

        <!-- Konten Utama Halaman -->
        <main class="flex-1 w-full max-w-full overflow-y-auto overflow-x-hidden px-4 sm:px-6 lg:px-8 pb-12 pt-4 lg:pt-6">
            @yield('content')
        </main>

    </div>

    <!-- Stack Modal Root-Level (di atas sidebar & topbar) -->
    @stack('modals')

    <!-- Toast Notifikasi Live Polling -->
    <div id="live-notification-toast" class="fixed bottom-5 right-5 z-50 max-w-sm w-[calc(100vw-2.5rem)] space-y-2 pointer-events-none"></div>

    <!-- Modal Pop-up Alert Sukses & Error Sesuai Figma WANTRACE -->
    @include('partials.alert-modal')

    <script>
        (function () {
            // 1. Indikator Koneksi Offline
            const offlineBanner = document.getElementById('network-offline-banner');
            function syncNetworkStatus() {
                if (!navigator.onLine) {
                    offlineBanner?.classList.remove('hidden');
                } else {
                    offlineBanner?.classList.add('hidden');
                }
            }
            window.addEventListener('online', syncNetworkStatus);
            window.addEventListener('offline', syncNetworkStatus);
            syncNetworkStatus();

            // 3. Registrasi Service Worker PWA
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js').catch((err) => {
                        console.warn('Registrasi Service Worker gagal:', err);
                    });
                });
            }

            // 3b. Aktivasi & Sinkronisasi Web Push Notification (khusus Intern)
            @if(auth()->user()?->isIntern() && filled(config('webpush.vapid.public_key')))
            (function initWebPush() {
                const vapidPublicKey = @json(config('webpush.vapid.public_key'));
                const pushStoreUrl = @json(route('push-subscriptions.store'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const enableBtn = document.getElementById('push-enable-btn');

                if (!vapidPublicKey || !('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) {
                    return;
                }

                function urlBase64ToUint8Array(base64String) {
                    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
                    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
                    const rawData = window.atob(base64);
                    const outputArray = new Uint8Array(rawData.length);
                    for (let i = 0; i < rawData.length; ++i) {
                        outputArray[i] = rawData.charCodeAt(i);
                    }
                    return outputArray;
                }

                async function sendSubscriptionToServer(subscription) {
                    const subJson = subscription.toJSON();
                    if (!subJson || !subJson.endpoint || !subJson.keys?.p256dh || !subJson.keys?.auth) {
                        return;
                    }

                    const encoding = (PushManager.supportedContentEncodings && PushManager.supportedContentEncodings[0]) || 'aes128gcm';

                    await fetch(pushStoreUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            endpoint: subJson.endpoint,
                            keys: {
                                p256dh: subJson.keys.p256dh,
                                auth: subJson.keys.auth
                            },
                            content_encoding: encoding
                        })
                    });
                }

                async function ensurePushSubscription() {
                    try {
                        const registration = await navigator.serviceWorker.ready;
                        let subscription = await registration.pushManager.getSubscription();
                        if (!subscription) {
                            subscription = await registration.pushManager.subscribe({
                                userVisibleOnly: true,
                                applicationServerKey: urlBase64ToUint8Array(vapidPublicKey)
                            });
                        }
                        await sendSubscriptionToServer(subscription);
                    } catch (err) {
                        console.warn('Sinkronisasi Web Push gagal:', err);
                    }
                }

                if (Notification.permission === 'granted') {
                    ensurePushSubscription();
                } else if (Notification.permission !== 'denied' && enableBtn) {
                    enableBtn.classList.remove('hidden');
                    enableBtn.classList.add('inline-flex');

                    enableBtn.addEventListener('click', async () => {
                        try {
                            const permission = await Notification.requestPermission();
                            if (permission === 'granted') {
                                await ensurePushSubscription();
                                enableBtn.classList.add('hidden');
                                enableBtn.classList.remove('inline-flex');
                            }
                        } catch (err) {
                            console.warn('Aktivasi notifikasi gagal:', err);
                        }
                    });
                }
            })();
            @endif

            // 4. Prompt Instalasi PWA (beforeinstallprompt)
            let deferredPrompt = null;
            const installBtn = document.getElementById('pwa-install-btn');

            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                deferredPrompt = event;
                installBtn?.classList.remove('hidden');
                installBtn?.classList.add('inline-flex');
            });

            installBtn?.addEventListener('click', async () => {
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                await deferredPrompt.userChoice;
                deferredPrompt = null;
                installBtn.classList.add('hidden');
                installBtn.classList.remove('inline-flex');
            });

            // 5. Pengaman Form Submit Saat Offline (Mencegah Kehilangan Data / Gagal Request Tanpa Feedback)
            document.addEventListener('submit', (event) => {
                if (!navigator.onLine) {
                    event.preventDefault();
                    event.stopPropagation();
                    if (typeof window.showErrorAlert === 'function') {
                        window.showErrorAlert(
                            'Koneksi Internet Terputus',
                            'Aktivitas ini membutuhkan koneksi internet aktif. Transaksi tidak dapat diproses secara offline. Pastikan perangkat Anda terhubung kembali ke internet.'
                        );
                    } else {
                        alert('Koneksi Internet Terputus: Aktivitas ini membutuhkan koneksi internet aktif.');
                    }
                }
            }, true);

            // 6. Dropdown Notifikasi Real-Time Header
            const wrapper = document.getElementById('header-notification-wrapper');
            const btn = document.getElementById('header-notification-btn');
            const dropdown = document.getElementById('header-notification-dropdown');
            if (wrapper && btn && dropdown) {
                const closeDropdown = () => {
                    dropdown.classList.add('hidden');
                    btn.setAttribute('aria-expanded', 'false');
                };

                btn.addEventListener('click', (event) => {
                    event.stopPropagation();
                    const isHidden = dropdown.classList.contains('hidden');
                    if (isHidden) {
                        dropdown.classList.remove('hidden');
                        btn.setAttribute('aria-expanded', 'true');
                    } else {
                        closeDropdown();
                    }
                });

                document.addEventListener('click', (event) => {
                    if (!wrapper.contains(event.target)) {
                        closeDropdown();
                    }
                });

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && !dropdown.classList.contains('hidden')) {
                        closeDropdown();
                    }
                });

                // Live Polling Notifikasi In-App (setiap 5 detik saat tab aktif)
                const feedUrl = @json(route('notifications.feed'));
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const badgeEl = document.getElementById('header-notification-badge');
                const pillEl = document.getElementById('header-notification-count-pill');
                const readAllForm = document.getElementById('header-notification-readall-form');
                const listEl = document.getElementById('header-notification-list');
                const toastContainer = document.getElementById('live-notification-toast');

                const initialItems = @json($headerNotifications['items'] ?? []);
                const knownDbIds = new Set(
                    (initialItems || []).filter(i => i.is_database && i.id).map(i => String(i.id))
                );

                function escapeHtml(str) {
                    return String(str ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                }

                function iconSvg(type) {
                    if (type === 'danger') {
                        return '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>';
                    }
                    if (type === 'warning') {
                        return '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>';
                    }
                    return '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>';
                }

                function iconBgClass(type) {
                    if (type === 'danger') return 'bg-rose-50 text-rose-500';
                    if (type === 'warning') return 'bg-amber-50 text-amber-600';
                    return 'bg-sky-50 text-[#015987]';
                }

                function showToast(item) {
                    if (!toastContainer) return;
                    const toast = document.createElement('div');
                    toast.className = 'pointer-events-auto bg-white border border-sky-200 shadow-xl rounded-2xl p-4 flex items-start gap-3 transition-all';
                    toast.innerHTML = `
                        <span class="w-8 h-8 rounded-xl ${iconBgClass(item.type)} flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">${iconSvg(item.type)}</svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <a href="${escapeHtml(item.action_url || item.url || '#')}" class="block group">
                                <p class="text-xs font-bold text-[#015987] group-hover:underline">${escapeHtml(item.title)}</p>
                                <p class="text-[11px] text-slate-600 mt-0.5 leading-snug">${escapeHtml(item.message)}</p>
                            </a>
                        </div>
                        <button type="button" class="text-slate-400 hover:text-slate-600 text-sm leading-none px-1" aria-label="Tutup">&times;</button>
                    `;
                    toast.querySelector('button')?.addEventListener('click', () => toast.remove());
                    toastContainer.appendChild(toast);
                    setTimeout(() => toast.remove(), 6000);
                }

                function renderDropdown(data) {
                    const count = Number(data.unread_count || 0);
                    const unreadDb = Number(data.unread_db_count || 0);
                    const items = Array.isArray(data.items) ? data.items : [];

                    if (badgeEl) {
                        if (count > 0) {
                            badgeEl.textContent = count > 9 ? '9+' : String(count);
                            badgeEl.classList.remove('hidden');
                        } else {
                            badgeEl.classList.add('hidden');
                        }
                    }

                    if (pillEl) {
                        if (count > 0) {
                            pillEl.textContent = `${count} perlu perhatian`;
                            pillEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-600 border border-rose-200';
                        } else {
                            pillEl.textContent = 'Semua beres';
                            pillEl.className = 'text-[11px] text-slate-400';
                        }
                    }

                    if (readAllForm) {
                        readAllForm.classList.toggle('hidden', unreadDb <= 0);
                    }

                    if (listEl) {
                        if (items.length === 0) {
                            listEl.innerHTML = `
                                <div class="px-5 py-8 text-center">
                                    <p class="text-xs font-semibold text-slate-500">Tidak ada notifikasi baru</p>
                                    <p class="text-[11px] text-slate-400 mt-1">Semua tugas dan catatan Anda sudah terpantau.</p>
                                </div>
                            `;
                        } else {
                            listEl.innerHTML = items.map(item => {
                                const bg = iconBgClass(item.type);
                                const svg = iconSvg(item.type);
                                const metaHtml = item.meta ? `<p class="text-[10px] font-semibold text-slate-400 mt-1">${escapeHtml(item.meta)}</p>` : '';
                                if (item.is_database && item.read_url) {
                                    return `
                                        <form method="POST" action="${escapeHtml(item.read_url)}">
                                            <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                                            <button type="submit" class="w-full text-left flex items-start gap-3 px-4 py-3 bg-sky-50/30 hover:bg-slate-50 transition cursor-pointer">
                                                <span class="w-8 h-8 rounded-xl ${bg} flex items-center justify-center shrink-0 mt-0.5">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">${svg}</svg>
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <p class="text-xs font-bold text-slate-800">${escapeHtml(item.title)}</p>
                                                        <span class="w-2 h-2 rounded-full bg-[#015987] shrink-0" title="Belum dibaca"></span>
                                                    </div>
                                                    <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">${escapeHtml(item.message)}</p>
                                                    ${metaHtml}
                                                </div>
                                            </button>
                                        </form>
                                    `;
                                }
                                return `
                                    <a href="${escapeHtml(item.url || '#')}" class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 transition">
                                        <span class="w-8 h-8 rounded-xl ${bg} flex items-center justify-center shrink-0 mt-0.5">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">${svg}</svg>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-slate-800">${escapeHtml(item.title)}</p>
                                            <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">${escapeHtml(item.message)}</p>
                                            ${metaHtml}
                                        </div>
                                    </a>
                                `;
                            }).join('');
                        }
                    }
                }

                async function pollNotifications() {
                    if (document.visibilityState !== 'visible') return;
                    try {
                        const res = await fetch(feedUrl, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            credentials: 'same-origin'
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        const items = Array.isArray(data.items) ? data.items : [];
                        items.forEach(item => {
                            if (item.is_database && item.id && !knownDbIds.has(String(item.id))) {
                                knownDbIds.add(String(item.id));
                                showToast(item);
                            }
                        });
                        renderDropdown(data);
                    } catch (err) {
                        // Abaikan error jaringan sementara saat polling
                    }
                }

                setInterval(pollNotifications, 5000);
                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'visible') {
                        pollNotifications();
                    }
                });
            }
        })();
    </script>

    @stack('scripts')
</body>
</html>