@extends('layouts.app', ['title' => 'Manajemen Akun Pegawai'])

@section('content')
<div class="space-y-6 max-w-7xl mx-auto" x-data="akunPegawaiManager()">
    
    <!-- Flash Messages -->
    @include('partials.alerts')

    <!-- Header Title & Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Manajemen Akun Pegawai</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola akun login mandiri pegawai menggunakan NIP dan password</p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap">
            <button 
                @click="openGenerateModal()" 
                type="button" 
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-[#0c6396] hover:bg-[#084c74] text-white text-xs font-semibold shadow-xs transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
                <span>Generate Password</span>
            </button>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('akun-pegawai.index') }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full">
            <!-- Search Input (Mengisi ruang sisa rata kiri ke kanan) -->
            <div class="relative flex-1 w-full">
                <input 
                    type="text" 
                    name="q" 
                    value="{{ request('q') }}" 
                    placeholder="Cari Nama, NIP, Jabatan, Unit Kerja..." 
                    class="w-full pl-9 pr-3.5 py-2.5 rounded-lg border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100 transition"
                >
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <!-- Filter Status Akun -->
            <div class="w-full sm:w-64 lg:w-72 shrink-0">
                <select 
                    name="status_akun" 
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2.5 rounded-lg border border-slate-200 text-xs text-slate-800 bg-white focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100 transition cursor-pointer"
                >
                    <option value="">Semua Status Akun</option>
                    <option value="ada" {{ request('status_akun') == 'ada' ? 'selected' : '' }}>Sudah Punya Akun</option>
                    <option value="aktif" {{ request('status_akun') == 'aktif' ? 'selected' : '' }}>Akun Aktif</option>
                    <option value="nonaktif" {{ request('status_akun') == 'nonaktif' ? 'selected' : '' }}>Akun Nonaktif</option>
                    <option value="belum" {{ request('status_akun') == 'belum' ? 'selected' : '' }}>Belum Punya Akun</option>
                </select>
            </div>

            <!-- Reset Filter Button -->
            @if(request()->hasAny(['q', 'status_akun', 'per_page']))
                <a 
                    href="{{ route('akun-pegawai.index') }}" 
                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-lg border border-slate-200 hover:border-rose-200 text-slate-500 hover:text-rose-600 hover:bg-rose-50 text-xs font-medium transition shrink-0"
                    title="Reset Filter"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    <span>Reset</span>
                </a>
            @endif
        </form>
    </div>

    <!-- Table Akun Pegawai -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Daftar Akun Pegawai</h2>
            <span class="text-xs text-slate-500">Menampilkan {{ $pegawais->firstItem() ?? 0 }} - {{ $pegawais->lastItem() ?? 0 }} dari {{ $pegawais->total() }} data</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/75 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">NIP (Username)</th>
                        <th class="py-3 px-4">Nama Pegawai</th>
                        <th class="py-3 px-4">Jabatan & Unit Kerja</th>
                        <th class="py-3 px-4 text-center">Status Akun</th>
                        <th class="py-3 px-4 text-center">Terakhir Login</th>
                        <th class="py-3 px-4 text-center">Aksi Akun</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($pegawais as $idx => $pegawai)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4 text-center text-slate-400 font-medium">
                                {{ $pegawais->firstItem() + $idx }}
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-900">
                                {{ $pegawai->nip }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2.5">
                                    <!-- <div class="w-7 h-7 rounded-full bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center font-bold text-[10px] shrink-0">
                                        {{ strtoupper(substr($pegawai->nama, 0, 2)) }}
                                    </div> -->
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $pegawai->nama }}</p>
                                        <!-- <p class="text-[10px] text-slate-400 font-mono">{{ $pegawai->email ?: '-' }}</p> -->
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="text-slate-800 font-medium truncate max-w-xs" title="{{ $pegawai->jabatan }}">{{ $pegawai->jabatan ?: '-' }}</p>
                                <p class="text-[11px] text-slate-400 truncate max-w-xs" title="{{ $pegawai->unit_kerja }}">{{ $pegawai->unit_kerja ?: '-' }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($pegawai->user)
                                    @if($pegawai->user->status === 'aktif')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            Nonaktif
                                        </span>
                                    @endif
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        Belum Ada Akun
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center text-slate-500">
                                @if($pegawai->user && $pegawai->user->last_login_at)
                                    <span class="text-slate-600 font-medium" title="{{ $pegawai->user->last_login_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y, H:i:s') }} WIB">
                                        {{ $pegawai->user->last_login_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                @else
                                    <span class="text-slate-400 italic">Belum pernah</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($pegawai->user)
                                    <div class="flex items-center justify-center gap-1.5">
                                        <!-- Edit / Reset Password Modal Button -->
                                        <button 
                                            @click="openResetModal({{ $pegawai->user->id }}, '{{ addslashes($pegawai->nama) }}', '{{ $pegawai->nip }}')"
                                            type="button" 
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 hover:border-slate-300 bg-white text-slate-700 text-[11px] font-medium transition cursor-pointer hover:bg-slate-50 shadow-2xs"
                                            title="Ubah Password Akun"
                                        >
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                            </svg>
                                            <!-- <span>Password</span> -->
                                        </button>

                                        <!-- Toggle Status Modal Button -->
                                        <button 
                                            @click="openStatusModal({{ $pegawai->user->id }}, '{{ addslashes($pegawai->nama) }}', '{{ $pegawai->user->status }}')"
                                            type="button" 
                                            class="p-1.5 rounded-lg border {{ $pegawai->user->status === 'aktif' ? 'border-amber-200 hover:bg-amber-50 text-amber-600' : 'border-emerald-200 hover:bg-emerald-50 text-emerald-600' }} transition cursor-pointer"
                                            title="{{ $pegawai->user->status === 'aktif' ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}"
                                        >
                                            @if($pegawai->user->status === 'aktif')
                                                <!-- Pause / Lock icon -->
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                                </svg>
                                            @else
                                                <!-- Unlock / Check icon -->
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" />
                                                </svg>
                                            @endif
                                        </button>

                                        <!-- Delete Account (User only, not pegawai) -->
                                        <button 
                                            @click="openDeleteModal({{ $pegawai->user->id }}, '{{ addslashes($pegawai->nama) }}')"
                                            type="button" 
                                            class="p-1.5 rounded-lg border border-rose-200 text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition cursor-pointer"
                                            title="Hapus Akun Login (Data Pegawai Tetap Aman)"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                @else
                                    <!-- Quick Create Single Account -->
                                    <button 
                                        @click="openCreateModal({{ $pegawai->id }}, '{{ addslashes($pegawai->nama) }}', '{{ $pegawai->nip }}')"
                                        type="button" 
                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold transition cursor-pointer shadow-2xs"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                        </svg>
                                        <span>Buat Akun</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400">
                                <svg class="w-10 h-10 mx-auto text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <p class="text-xs font-semibold text-slate-600">Tidak ada data pegawai yang cocok</p>
                                <p class="text-[11px] text-slate-400 mt-0.5">Silakan sesuaikan kata kunci pencarian atau filter status akun Anda.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($pegawais->hasPages())
            <div class="px-6 py-4 border-t border-slate-100 bg-slate-50/50">
                {{ $pegawais->links() }}
            </div>
        @endif
    </div>

    <!-- MODAL 1: Generate / Sinkronkan Massal dengan Password Sama -->
    <div 
        x-show="showGenerateModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div 
            @click.away="showGenerateModal = false" 
            class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-100 transition-all transform"
        >
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#0c6396]/10 text-[#0c6396] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Generate Password Massal</h3>
                        <p class="text-xs text-slate-500">Set password default yang sama untuk semua pegawai</p>
                    </div>
                </div>
                <button @click="showGenerateModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <form action="{{ route('akun-pegawai.generate-all') }}" method="POST" class="mt-5 space-y-4">
                @csrf

                <!-- Default Password Input -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Password Default Untuk Pegawai
                    </label>
                    <div class="relative">
                        <input 
                            type="text" 
                            name="default_password" 
                            x-model="generateForm.defaultPassword"
                            required 
                            minlength="6"
                            placeholder="Masukkan password..."
                            class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 text-slate-800 text-sm font-mono focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                        >
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">
                        Password terakhir: <strong class="font-mono text-slate-700" x-text="lastPassword"></strong>. Seluruh pegawai dapat login menggunakan <strong>NIP masing-masing</strong> dan password ini.
                    </p>
                </div>

                <!-- Mode Selection -->
                <div class="space-y-2 pt-2">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                        Pilihan Tindakan
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                        <input 
                            type="radio" 
                            name="mode" 
                            value="all" 
                            x-model="generateForm.mode"
                            class="mt-0.5 text-[#0c6396] focus:ring-[#0c6396]"
                        >
                        <div>
                            <span class="text-xs font-bold text-slate-900 block">Samakan Password SEMUA Pegawai (Disarankan)</span>
                            <span class="text-[11px] text-slate-500 block mt-0.5">
                                Membuat akun bagi yang belum punya, dan mereset password seluruh akun pegawai yang sudah ada ke password default di atas.
                            </span>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer transition">
                        <input 
                            type="radio" 
                            name="mode" 
                            value="new_only" 
                            x-model="generateForm.mode"
                            class="mt-0.5 text-[#0c6396] focus:ring-[#0c6396]"
                        >
                        <div>
                            <span class="text-xs font-bold text-slate-900 block">Hanya untuk pegawai yang belum punya akun</span>
                            <span class="text-[11px] text-slate-500 block mt-0.5">
                                Pegawai yang sudah memiliki akun tidak akan diubah password-nya.
                            </span>
                        </div>
                    </label>
                </div>

                <div class="bg-amber-50 border border-amber-200 p-3 rounded-xl text-amber-800 text-[11px] flex gap-2">
                    <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke-width="2"/>
                        <line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/>
                        <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"/>
                    </svg>
                    <span>
                        Setelah digenerate, beritahukan kepada pegawai untuk login ke sistem menggunakan <strong>NIP</strong> dan password yang Anda tentukan di atas.
                    </span>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button 
                        @click="showGenerateModal = false" 
                        type="button" 
                        class="px-4 py-2 rounded-lg border border-slate-200 text-slate-700 text-xs font-medium hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-5 py-2 rounded-lg bg-[#0c6396] hover:bg-[#084c74] text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        Proses Massal Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: Buat Akun Satuan -->
    <div 
        x-show="showCreateModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div 
            @click.away="showCreateModal = false" 
            class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-100 transition-all transform"
        >
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Buat Akun Pegawai</h3>
                    <p class="text-xs text-slate-500">Aktifkan akses login mandiri pegawai</p>
                </div>
                <button @click="showCreateModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <form :action="'{{ url('/akun-pegawai/buat') }}/' + createForm.pegawaiId" method="POST" class="mt-5 space-y-4">
                @csrf

                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 space-y-1">
                    <p class="text-[11px] text-slate-400">Pegawai:</p>
                    <p class="text-xs font-bold text-slate-900" x-text="createForm.nama"></p>
                    <p class="text-xs font-semibold text-[#0c6396]" x-text="'NIP: ' + createForm.nip"></p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Password Awal
                    </label>
                    <input 
                        type="text" 
                        name="password" 
                        x-model="createForm.password"
                        required 
                        minlength="6"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 text-slate-800 text-xs font-mono focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                    >
                    <p class="text-[11px] text-slate-400 mt-1">Default terakhir: <strong class="font-mono text-slate-600" x-text="lastPassword"></strong></p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                        Status Akun
                    </label>
                    <select 
                        name="status" 
                        x-model="createForm.status"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 text-slate-800 text-xs focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                    >
                        <option value="aktif">Aktif (Langsung bisa login)</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button 
                        @click="showCreateModal = false" 
                        type="button" 
                        class="px-4 py-2 rounded-lg border border-slate-200 text-slate-700 text-xs font-medium hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        Simpan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: Reset / Ubah Password Pegawai -->
    <div 
        x-show="showResetModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div 
            @click.away="showResetModal = false" 
            class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-100 transition-all transform"
        >
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Ubah Password Pegawai</h3>
                    <p class="text-xs text-slate-500">Atur password baru untuk akun ini</p>
                </div>
                <button @click="showResetModal = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
            </div>

            <form :action="'{{ url('/akun-pegawai') }}/' + resetForm.userId + '/reset-password'" method="POST" class="mt-5 space-y-4">
                @csrf

                <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 space-y-1">
                    <p class="text-xs font-bold text-slate-900" x-text="resetForm.nama"></p>
                    <p class="text-xs font-semibold text-[#0c6396]" x-text="'NIP: ' + resetForm.nip"></p>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                            Password Baru
                        </label>
                        <button 
                            type="button" 
                            @click="resetForm.password = lastPassword" 
                            class="text-[11px] text-[#0c6396] hover:underline font-semibold"
                        >
                            Pakai '<span x-text="lastPassword"></span>'
                        </button>
                    </div>
                    <input 
                        type="text" 
                        name="password" 
                        x-model="resetForm.password"
                        required 
                        minlength="6"
                        :placeholder="'Password terakhir: ' + lastPassword"
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-200 text-slate-800 text-xs font-mono focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100"
                    >
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button 
                        @click="showResetModal = false" 
                        type="button" 
                        class="px-4 py-2 rounded-lg border border-slate-200 text-slate-700 text-xs font-medium hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-2 rounded-lg bg-[#0c6396] hover:bg-[#084c74] text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        Simpan Password Baru
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 4: Toggle Status Akun (Aktif/Nonaktif) -->
    <div 
        x-show="showStatusModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div 
            @click.away="showStatusModal = false" 
            class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-xl border border-slate-100 transition-all transform text-center"
        >
            <div class="w-12 h-12 rounded-full mx-auto flex items-center justify-center mb-4" :class="statusForm.currentStatus === 'aktif' ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600'">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>

            <h3 class="text-base font-bold text-slate-900" x-text="statusForm.currentStatus === 'aktif' ? 'Nonaktifkan Akun Pegawai?' : 'Aktifkan Akun Pegawai?'"></h3>
            <p class="text-xs text-slate-500 mt-1.5">
                Akun untuk <strong x-text="statusForm.nama"></strong> akan diubah statusnya menjadi 
                <span class="font-bold" x-text="statusForm.currentStatus === 'aktif' ? 'Nonaktif (tidak bisa login)' : 'Aktif (dapat login kembali)'"></span>.
            </p>

            <form :action="'{{ url('/akun-pegawai') }}/' + statusForm.userId" method="POST" class="mt-6">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" :value="statusForm.currentStatus === 'aktif' ? 'nonaktif' : 'aktif'">

                <div class="flex items-center justify-center gap-2.5">
                    <button 
                        @click="showStatusModal = false" 
                        type="button" 
                        class="px-4 py-2 rounded-lg border border-slate-200 text-slate-700 text-xs font-medium hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-2 rounded-lg text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                        :class="statusForm.currentStatus === 'aktif' ? 'bg-amber-600 hover:bg-amber-700' : 'bg-emerald-600 hover:bg-emerald-700'"
                        x-text="statusForm.currentStatus === 'aktif' ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'"
                    >
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 5: Hapus Akun Pegawai -->
    <div 
        x-show="showDeleteModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div 
            @click.away="showDeleteModal = false" 
            class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-xl border border-slate-100 transition-all transform text-center"
        >
            <div class="w-12 h-12 rounded-full bg-rose-100 text-rose-600 mx-auto flex items-center justify-center mb-4">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>

            <h3 class="text-base font-bold text-slate-900">Hapus Akun Login?</h3>
            <p class="text-xs text-slate-500 mt-1.5">
                Menghapus akun login pegawai <strong x-text="deleteForm.nama"></strong>. 
                <br><span class="text-emerald-600 font-medium">Catatan: Data profil pegawai tetap tersimpan aman di database.</span>
            </p>

            <form :action="'{{ url('/akun-pegawai') }}/' + deleteForm.userId" method="POST" class="mt-6">
                @csrf
                @method('DELETE')

                <div class="flex items-center justify-center gap-2.5">
                    <button 
                        @click="showDeleteModal = false" 
                        type="button" 
                        class="px-4 py-2 rounded-lg border border-slate-200 text-slate-700 text-xs font-medium hover:bg-slate-50 cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        Ya, Hapus Akun
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

@push('scripts')
<script>
function akunPegawaiManager() {
    const lastPassword = @json($lastPassword);

    return {
        lastPassword: lastPassword,
        showGenerateModal: false,
        showCreateModal: false,
        showResetModal: false,
        showStatusModal: false,
        showDeleteModal: false,

        generateForm: {
            defaultPassword: lastPassword,
            mode: 'all'
        },

        createForm: {
            pegawaiId: '',
            nama: '',
            nip: '',
            password: lastPassword,
            status: 'aktif'
        },

        resetForm: {
            userId: '',
            nama: '',
            nip: '',
            password: lastPassword
        },

        statusForm: {
            userId: '',
            nama: '',
            currentStatus: 'aktif'
        },

        deleteForm: {
            userId: '',
            nama: ''
        },

        openGenerateModal() {
            this.generateForm.defaultPassword = this.lastPassword;
            this.showGenerateModal = true;
        },

        openCreateModal(pegawaiId, nama, nip) {
            this.createForm.pegawaiId = pegawaiId;
            this.createForm.nama = nama;
            this.createForm.nip = nip;
            this.createForm.password = this.lastPassword;
            this.createForm.status = 'aktif';
            this.showCreateModal = true;
        },

        openResetModal(userId, nama, nip) {
            this.resetForm.userId = userId;
            this.resetForm.nama = nama;
            this.resetForm.nip = nip;
            this.resetForm.password = this.lastPassword;
            this.showResetModal = true;
        },

        openStatusModal(userId, nama, currentStatus) {
            this.statusForm.userId = userId;
            this.statusForm.nama = nama;
            this.statusForm.currentStatus = currentStatus;
            this.showStatusModal = true;
        },

        openDeleteModal(userId, nama) {
            this.deleteForm.userId = userId;
            this.deleteForm.nama = nama;
            this.showDeleteModal = true;
        }
    }
}
</script>
@endpush
@endsection

