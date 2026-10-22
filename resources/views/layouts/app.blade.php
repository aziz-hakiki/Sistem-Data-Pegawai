<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Dashboard' }} - SIMPEG PPSDMAP</title>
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
        class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs md:hidden transition-opacity"
    ></div>

    <!-- Sidebar Navigation -->
    <aside 
        :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'" 
        class="fixed md:sticky top-0 left-0 z-50 h-screen w-64 bg-[#0f172a] text-slate-300 flex flex-col transition-transform duration-200 ease-in-out shrink-0 border-r border-slate-800/60"
    >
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
            <!-- Dashboard Menu -->
            <a 
                href="{{ route('dashboard') }}" 
                class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('dashboard') || request()->is('/') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
            >
                <!-- Dashboard Icon (4-square grid) -->
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <rect x="3" y="3" width="7" height="7" rx="1.5" stroke-width="2" stroke-linejoin="round"/>
                    <rect x="14" y="3" width="7" height="7" rx="1.5" stroke-width="2" stroke-linejoin="round"/>
                    <rect x="14" y="14" width="7" height="7" rx="1.5" stroke-width="2" stroke-linejoin="round"/>
                    <rect x="3" y="14" width="7" height="7" rx="1.5" stroke-width="2" stroke-linejoin="round"/>
                </svg>
                <span>Dashboard</span>
            </a>

            <!-- Data Pegawai Menu -->
            <a 
                href="{{ route('pegawai.index') }}" 
                class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('pegawai.*') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
            >
                <!-- Users Icon -->
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <span>Data Pegawai</span>
            </a>

            <!-- Pengguna Menu -->
            <a 
                href="{{ route('pengguna.index') }}" 
                class="flex items-center gap-3.5 px-3.5 py-2.5 rounded-lg text-sm font-medium transition duration-150 {{ request()->routeIs('pengguna.*') ? 'bg-[#0e578c] text-white shadow-xs' : 'text-slate-400 hover:text-white hover:bg-slate-800/60' }}"
            >
                <!-- User settings / Cog icon -->
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                    <circle cx="12" cy="12" r="3" stroke-width="2"/>
                </svg>
                <span>Pengguna</span>
            </a>
        </nav>

        <!-- User Profile & Logout Section at bottom -->
        <div class="p-4 border-t border-slate-800/50">
            <div class="flex items-center justify-between p-2 rounded-xl bg-slate-900/80 border border-slate-800/80">
                <div class="flex items-center gap-3 overflow-hidden">
                    <div class="w-9 h-9 rounded-lg bg-[#0e578c] text-white flex items-center justify-center font-semibold text-xs shrink-0">
                        {{ auth()->check() ? strtoupper(substr(auth()->user()->name, 0, 2)) : 'AP' }}
                    </div>
                    <div class="overflow-hidden">
                        <p class="text-xs font-semibold text-white truncate">{{ auth()->check() ? auth()->user()->name : 'Admin PPSDMAP' }}</p>
                        <p class="text-[11px] text-slate-400 truncate">{{ auth()->check() ? auth()->user()->email : 'admin@kemenhub.go.id' }}</p>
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
                    aria-label="Open sidebar"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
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
