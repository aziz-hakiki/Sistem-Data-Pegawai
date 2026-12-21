<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Dashboard' }} - SIMPEG PPSDMAP</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-ppsdmap.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo-ppsdmap.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-[#f8fafc] text-slate-800 font-sans antialiased min-h-screen flex flex-col md:flex-row" x-data="{ sidebarOpen: false }">

    <!-- Mobile Sidebar Backdrop -->
    <div
        x-show="sidebarOpen"
        x-cloak
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs md:hidden transition-opacity"></div>

    <!-- Sidebar Navigation -->
    <aside
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
        class="fixed md:sticky top-0 left-0 z-50 h-screen w-64 bg-[#0f172a] text-slate-300 flex flex-col transition-transform duration-200 ease-in-out shrink-0 border-r border-slate-800/60">
        <!-- Brand Header -->
        <div class="px-6 py-6 flex items-center gap-3.5 border-b border-slate-800/50">
            <div class="w-10 h-10 rounded-xl bg-amber-500 flex items-center justify-center font-bold text-slate-950 text-base shadow-sm shrink-0 tracking-tight">
                SP
            </div>
            <div class="flex flex-col">
                <span class="text-white font-bold tracking-tight text-base leading-tight">SIMPEG</span>
                <span class="text-slate-400 text-xs font-normal">Sistem Data Pegawai</span>
            </div>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 px-4 py-6 space-y-1.5 overflow-y-auto">
            @if(auth()->check() && auth()->user()->isPegawai())
            <!-- Profil Saya Menu -->
            <a
                href="{{ route('portal.dashboard') }}"
                class="flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold transition duration-150 {{ request()->routeIs('portal.dashboard') || request()->routeIs('portal.profil') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <span>Profil Saya</span>
            </a>

            <!-- Dokumen Menu -->
            <a
                href="{{ route('portal.dokumen') }}"
                class="flex items-center px-4 py-2.5 rounded-lg text-sm font-semibold transition duration-150 {{ request()->routeIs('portal.dokumen*') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <span>Dokumen</span>
            </a>

                <!-- Persuratan Menu (Expandable Submenu) -->
                @php
                    $portalPegawaiRecord = auth()->user()->pegawai ?: \App\Models\Pegawai::where('nip', auth()->user()->nip)->first();
                    $verifierStage = $portalPegawaiRecord?->getVerifierStage();
                    $pendingVerifikasiNotaCount = $verifierStage
                        ? \App\Models\NotaDinas::where('status', \App\Models\NotaDinas::STAGE_PENDING_STATUS[$verifierStage])->count()
                        : 0;
                    $isNotaDinasMenuActive = request()->routeIs('portal.nota-dinas');
                    $isVerifikasiMenuActive = request()->routeIs('portal.nota-dinas.verifikasi*');
                    $isPersuratanActive = $isNotaDinasMenuActive || $isVerifikasiMenuActive || request()->routeIs('portal.persuratan*');
                @endphp
                <div x-data="{ open: {{ $isPersuratanActive ? 'true' : 'false' }} }" class="space-y-1">
                    <button
                        type="button"
                        @click="open = !open"
                        :aria-expanded="open.toString()"
                        class="w-full flex items-center justify-between px-4 py-2.5 rounded-lg text-sm font-semibold transition duration-150 cursor-pointer {{ $isPersuratanActive ? 'bg-slate-800/90 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
                    >
                        <span>Persuratan</span>
                        <svg
                            class="w-4 h-4 shrink-0 transition-transform duration-150"
                            :class="open ? 'rotate-180' : ''"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" x-cloak x-transition class="pl-4 space-y-1">
                        <!-- Submenu: Surat Tugas -->
                        <a
                            href="{{ route('portal.nota-dinas') }}"
                            class="flex items-center gap-2.5 px-4 py-2 rounded-lg text-xs font-semibold transition duration-150 {{ $isNotaDinasMenuActive ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
                        >
                            <span class="w-1.5 h-1.5 rounded-full {{ $isNotaDinasMenuActive ? 'bg-amber-400' : 'bg-slate-500' }}"></span>
                            <span>Surat Tugas</span>
                        </a>

                        @if($verifierStage)
                        <!-- Submenu: Verifikasi (Kepala Tim / Kepala Bagian / Kepala Pusat) -->
                        <a
                            href="{{ route('portal.nota-dinas.verifikasi') }}"
                            class="flex items-center justify-between gap-2 px-4 py-2 rounded-lg text-xs font-semibold transition duration-150 {{ $isVerifikasiMenuActive ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
                        >
                            <span class="flex items-center gap-2.5">
                                <span class="w-1.5 h-1.5 rounded-full {{ $isVerifikasiMenuActive ? 'bg-amber-400' : 'bg-slate-500' }}"></span>
                                <span>Verifikasi</span>
                            </span>
                            @if($pendingVerifikasiNotaCount > 0)
                            <span class="inline-flex items-center justify-center min-w-[20px] px-1.5 py-0.5 text-[10px] font-bold text-amber-950 bg-amber-400 rounded-full">
                                {{ $pendingVerifikasiNotaCount }}
                            </span>
                            @endif
                        </a>
                        @endif
                    </div>
                </div>
            @else
            <!-- Dashboard Menu -->
            <a
                href="{{ route('dashboard') }}"
                class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('dashboard') || (request()->is('/') && !auth()->check()) ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <!-- Dashboard Icon (4-square grid) -->
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="1.5" stroke-width="2" stroke-linejoin="round" />
                    <rect x="14" y="3" width="7" height="7" rx="1.5" stroke-width="2" stroke-linejoin="round" />
                    <rect x="14" y="14" width="7" height="7" rx="1.5" stroke-width="2" stroke-linejoin="round" />
                    <rect x="3" y="14" width="7" height="7" rx="1.5" stroke-width="2" stroke-linejoin="round" />
                </svg>
                <span>Dashboard</span>
            </a>

            <!-- Data Master Menu -->
            <a
                href="{{ route('master-data.index') }}"
                class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('master-data.*') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <!-- Master Data / Collection Icon -->
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
                <span>Data Master</span>
            </a>

            <!-- Data Pegawai Menu -->
            <a
                href="{{ route('pegawai.index') }}"
                class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('pegawai.*') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <!-- Users Icon -->
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span>Data Pegawai</span>
            </a>

            <!-- Administrasi Menu -->
            <a
                href="{{ route('tabel-user.index') }}"
                class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('tabel-user.*') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <!-- Table Grid Icon -->
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 4h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <span>Administrasi</span>
            </a>

            <!-- Verifikasi Dokumen Menu -->
            @php
            $pendingVerifikasiCount = \App\Models\DynamicTableRow::where('status', 'menunggu')->count();
            @endphp
            <a
                href="{{ route('verifikasi-dokumen.index') }}"
                class="flex items-center justify-between px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('verifikasi-dokumen.*') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <div class="flex items-center gap-3.5">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <span>Verifikasi</span>
                </div>
                <!-- @if($pendingVerifikasiCount > 0)
                        <span class="inline-flex items-center justify-center px-2 py-0.5 text-[11px] font-bold text-amber-900 bg-amber-400 rounded-full shadow-2xs">
                            {{ $pendingVerifikasiCount }}
                        </span>
                    @endif -->
            </a>

            <!-- Persuratan Menu (Expandable Submenu Admin) -->
            @php
                $isAdminNotaDinasActive = request()->routeIs('persuratan.nota-dinas*');
                $isAdminPersuratanActive = $isAdminNotaDinasActive || request()->routeIs('persuratan.*');
            @endphp
            <div x-data="{ open: {{ $isAdminPersuratanActive ? 'true' : 'false' }} }" class="space-y-1">
                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 cursor-pointer {{ $isAdminPersuratanActive ? 'bg-slate-800/90 text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                    <div class="flex items-center gap-3.5">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>Persuratan</span>
                    </div>
                    <svg
                        class="w-4 h-4 shrink-0 transition-transform duration-150"
                        :class="open ? 'rotate-180' : ''"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <div x-show="open" x-cloak x-transition class="pl-5 space-y-1">
                    <!-- Submenu: Surat Tugas -->
                    <a
                        href="{{ route('persuratan.nota-dinas') }}"
                        class="flex items-center gap-2.5 px-4 py-2 rounded-lg text-xs font-semibold transition duration-150 {{ $isAdminNotaDinasActive ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $isAdminNotaDinasActive ? 'bg-amber-400' : 'bg-slate-500' }}"></span>
                        <span>Surat Tugas</span>
                    </a>
                </div>
            </div>

            <!-- Akun Pegawai Menu -->
            <a
                href="{{ route('akun-pegawai.index') }}"
                class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('akun-pegawai.*') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <!-- Key / Identification Icon -->
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                <span>Akun Pegawai</span>
            </a>

            <!-- Pengguna Menu -->
            <a
                href="{{ route('pengguna.index') }}"
                class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('pengguna.*') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}">
                <!-- User settings / Cog icon -->
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <circle cx="12" cy="12" r="3" stroke-width="2" />
                </svg>
                <span>Pengguna</span>
            </a>
            @endif
        </nav>

        <!-- User Profile & Logout Section at bottom -->
        <div class="p-4 border-t border-slate-800/50">
            @if(auth()->check() && auth()->user()->isPegawai())
            <div class="flex items-center justify-between px-4 py-2.5 rounded-xl bg-[#1e293b] border border-slate-800 text-white shadow-xs">
                <span class="text-xs font-bold uppercase truncate tracking-wider">{{ auth()->user()->name }}</span>
                <form action="{{ route('logout') }}" method="POST" class="shrink-0 ml-2">
                    @csrf
                    <button type="submit" title="Keluar dari Sistem" class="p-1 text-slate-400 hover:text-rose-400 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
            @else
            <div class="flex items-center justify-between p-2 rounded-xl bg-slate-900/80 border border-slate-800/80">
                <div class="flex items-center gap-3 overflow-hidden">
                    <div class="w-9 h-9 rounded-lg bg-[#0e578c] text-white flex items-center justify-center font-semibold text-xs shrink-0">
                        {{ auth()->check() ? strtoupper(substr(auth()->user()->name, 0, 2)) : 'AP' }}
                    </div>
                    <div class="overflow-hidden">
                        <p class="text-xs font-semibold text-white truncate">{{ auth()->check() ? auth()->user()->name : 'Admin PPSDMAP' }}</p>
                        <p class="text-[11px] text-slate-400 truncate">
                            {{ auth()->check() ? (auth()->user()->email ?? auth()->user()->role) : 'admin@kemenhub.go.id' }}
                        </p>
                    </div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="shrink-0">
                    @csrf
                    <button type="submit" title="Keluar dari Sistem" class="p-1.5 text-slate-400 hover:text-rose-400 hover:bg-slate-800 rounded-lg transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                    </button>
                </form>
            </div>
            @endif
        </div>
    </aside>

    <!-- Main Content Body -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen">
        <!-- Top bar for Mobile -->
        <header class="md:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button
                    @click="sidebarOpen = true"
                    class="p-2 rounded-lg text-slate-600 hover:bg-slate-100 focus:outline-none"
                    aria-label="Open sidebar">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded bg-amber-500 flex items-center justify-center font-bold text-slate-950 text-xs">SP</div>
                    <span class="font-bold text-slate-900 text-sm">SIMPEG</span>
                </div>
            </div>
            <img src="{{ asset('images/logo-ppsdmap.png') }}" alt="PPSDMAP" class="h-7 w-auto">
        </header>

        <!-- Main Page View Content -->
        <main class="flex-1 p-5 md:p-8 lg:p-10">
            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>

</html>
