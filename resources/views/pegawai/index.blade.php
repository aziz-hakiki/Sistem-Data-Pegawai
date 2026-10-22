@extends('layouts.app', ['title' => 'Data Pegawai'])

@section('content')
<div class="space-y-6 max-w-7xl mx-auto" x-data="pegawaiApp()">
    
    <!-- Flash Messages -->
    @if(session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 text-base">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10" stroke-width="2"/>
                    <line x1="12" y1="8" x2="12" y2="12" stroke-width="2"/>
                    <line x1="12" y1="16" x2="12.01" y2="16" stroke-width="2"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 text-base">&times;</button>
        </div>
    @endif

    <!-- Header Title & Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Data Pegawai</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola data aparatur sipil negara di lingkungan PPSDM Aparatur Perhubungan</p>
        </div>

        <!-- Action Toolbar -->
        <div class="flex items-center gap-2.5 flex-wrap">
            <!-- Dropdown Import -->
            <div class="relative" x-data="{ open: false }">
                <button 
                    @click="open = !open" 
                    type="button" 
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer"
                >
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    <span>Import</span>
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div 
                    x-show="open" 
                    x-cloak 
                    @click.away="open = false" 
                    class="absolute right-0 mt-1.5 w-60 rounded-xl bg-white border border-slate-100 shadow-lg py-1.5 z-20 text-xs text-slate-700"
                >
                    <button @click="open = false; modalImport = true" class="w-full text-left px-4 py-2 hover:bg-slate-50 flex items-center gap-2 text-slate-800 cursor-pointer">
                        <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Upload File Excel DRH</span>
                    </button>
                    <a href="{{ route('pegawai.export') }}" class="block px-4 py-2 hover:bg-slate-50 text-slate-600">
                        Unduh Template Format DRH
                    </a>
                </div>
            </div>

            <!-- Dropdown Ekspor -->
            <div class="relative" x-data="{ open: false }">
                <button 
                    @click="open = !open" 
                    type="button" 
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-2xs transition cursor-pointer"
                >
                    <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Ekspor</span>
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div 
                    x-show="open" 
                    x-cloak 
                    @click.away="open = false" 
                    class="absolute right-0 mt-1.5 w-52 rounded-xl bg-white border border-slate-100 shadow-lg py-1.5 z-20 text-xs text-slate-700"
                >
                    <a href="{{ route('pegawai.export', request()->query()) }}" class="block px-4 py-2 hover:bg-slate-50 flex items-center gap-2 text-slate-800">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Ekspor ke Excel / CSV</span>
                    </a>
                    <button @click="open = false; window.print()" class="w-full text-left px-4 py-2 hover:bg-slate-50 flex items-center gap-2 text-slate-800 cursor-pointer">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        <span>Cetak Laporan (PDF)</span>
                    </button>
                </div>
            </div>

            <!-- Tambah Pegawai Button -->
            <button 
                @click="openTambahModal()" 
                type="button" 
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0c6396] hover:bg-[#084c74] active:bg-[#073d5d] text-white text-xs font-semibold shadow-xs transition cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Pegawai</span>
            </button>
        </div>
    </div>

    <!-- Filter & Search Bar Row Form -->
    <form method="GET" action="{{ route('pegawai.index') }}" class="bg-white rounded-xl p-4 border border-slate-200/80 shadow-xs flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 flex-1 flex-wrap">
            <!-- Search Input -->
            <div class="relative min-w-[240px] flex-1 max-w-sm">
                <input 
                    type="text" 
                    name="search"
                    value="{{ request('search') }}" 
                    placeholder="Cari nama, NIP, atau NIK" 
                    class="w-full pl-9 pr-3.5 py-2 rounded-lg border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100 transition"
                    onchange="this.form.submit()"
                >
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>

            <!-- Filter Unit Kerja -->
            <div class="min-w-[200px]">
                <select 
                    name="unit_kerja" 
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100 transition cursor-pointer"
                    onchange="this.form.submit()"
                >
                    <option value="">Semua Unit Kerja</option>
                    @foreach($unitKerjas as $unit)
                        <option value="{{ $unit->nama_unit }}" {{ request('unit_kerja') === $unit->nama_unit ? 'selected' : '' }}>
                            {{ $unit->nama_unit }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Golongan -->
            <div class="min-w-[140px]">
                <select 
                    name="golongan" 
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100 transition cursor-pointer"
                    onchange="this.form.submit()"
                >
                    <option value="">Semua Golongan</option>
                    <option value="IV" {{ request('golongan') === 'IV' ? 'selected' : '' }}>Golongan IV</option>
                    <option value="III" {{ request('golongan') === 'III' ? 'selected' : '' }}>Golongan III</option>
                    <option value="II" {{ request('golongan') === 'II' ? 'selected' : '' }}>Golongan II</option>
                    <option value="I" {{ request('golongan') === 'I' ? 'selected' : '' }}>Golongan I</option>
                    <option value="PPPK" {{ request('golongan') === 'PPPK' ? 'selected' : '' }}>Golongan PPPK</option>
                </select>
            </div>

            <!-- Filter Status -->
            <div class="min-w-[130px]">
                <select 
                    name="status" 
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs text-slate-700 bg-white focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100 transition cursor-pointer"
                    onchange="this.form.submit()"
                >
                    <option value="">Semua Status</option>
                    <option value="PNS" {{ request('status') === 'PNS' ? 'selected' : '' }}>PNS</option>
                    <option value="PPPK" {{ request('status') === 'PPPK' ? 'selected' : '' }}>PPPK</option>
                    <option value="PARUH WAKTU" {{ request('status') === 'PARUH WAKTU' ? 'selected' : '' }}>PPPK Paruh Waktu</option>
                </select>
            </div>

            @if(request()->anyFilled(['search', 'unit_kerja', 'golongan', 'status', 'pensiun']))
                <a href="{{ route('pegawai.index') }}" class="text-xs text-rose-600 hover:underline px-2 py-1 font-medium">
                    Reset Filter
                </a>
            @endif
        </div>

        <!-- Total Count Badge -->
        <div class="text-xs font-medium text-slate-500 whitespace-nowrap self-end lg:self-center">
            <span class="font-bold text-slate-800">{{ number_format($totalFiltered, 0, ',', '.') }}</span> pegawai
        </div>
    </form>

    <!-- Data Table Card -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        <!-- Table Top Header -->
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Daftar Pegawai</h2>
            <span class="text-xs text-slate-500">
                Menampilkan {{ $pegawais->firstItem() ?? 0 }}–{{ $pegawais->lastItem() ?? 0 }} dari {{ number_format($pegawais->total(), 0, ',', '.') }}
            </span>
        </div>

        <!-- Table Responsive Container -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/75 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Nama</th>
                        <th class="py-3 px-4">NIP</th>
                        <th class="py-3 px-4">Jabatan</th>
                        <th class="py-3 px-4 text-center">Gol</th>
                        <th class="py-3 px-4">Unit Kerja</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Usia</th>
                        <th class="py-3 px-4">Pendidikan</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($pegawais as $index => $pegawai)
                        <tr class="hover:bg-slate-50/80 transition duration-75">
                            <td class="py-3.5 px-4 text-center text-slate-400 font-medium">
                                {{ $pegawais->firstItem() + $index }}
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-900">
                                {{ $pegawai->nama }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 font-mono text-[11px]">
                                {{ $pegawai->nip }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-700 max-w-xs truncate" title="{{ $pegawai->jabatan }}">
                                {{ $pegawai->jabatan }}
                            </td>
                            <td class="py-3.5 px-4 text-center font-medium text-slate-600">
                                {{ $pegawai->gol }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 max-w-xs truncate" title="{{ $pegawai->unit_kerja }}">
                                {{ $pegawai->unit_kerja }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if(str_contains(strtoupper($pegawai->status), 'PNS'))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                        PNS
                                    </span>
                                @elseif(str_contains(strtoupper($pegawai->status), 'PARUH WAKTU'))
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200">
                                        PPPK PW
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        PPPK
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center font-medium text-slate-600">
                                {{ $pegawai->usia }}
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 max-w-xs truncate" title="{{ $pegawai->pendidikan }}">
                                {{ $pegawai->pendidikan }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Detail Button -->
                                    <button 
                                        @click="openDetailModal({{ json_encode($pegawai) }})" 
                                        type="button"
                                        class="p-1 text-[#0c6396] hover:bg-sky-50 rounded transition cursor-pointer" 
                                        title="Lihat Detail Profil"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    <!-- Edit Button -->
                                    <button 
                                        @click="openEditModal({{ json_encode($pegawai) }})" 
                                        type="button"
                                        class="p-1 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded transition cursor-pointer" 
                                        title="Edit Data Pegawai"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </button>

                                    <!-- Delete Button -->
                                    <button 
                                        @click="confirmDelete('{{ $pegawai->id }}', '{{ addslashes($pegawai->nama) }}')" 
                                        type="button"
                                        class="p-1 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded transition cursor-pointer" 
                                        title="Hapus Data Pegawai"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-12 text-center text-slate-400">
                                Tidak ditemukan data pegawai dengan kriteria filter tersebut.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Pagination Footer -->
        <div class="px-6 py-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-white">
            <span class="text-xs text-slate-500">
                Halaman <span class="font-bold text-slate-800">{{ $pegawais->currentPage() }}</span> dari <span class="font-bold text-slate-800">{{ $pegawais->lastPage() }}</span>
            </span>
            <div class="flex items-center gap-2">
                @if($pegawais->onFirstPage())
                    <span class="px-4 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-400 opacity-60 cursor-not-allowed">
                        Sebelumnya
                    </span>
                @else
                    <a href="{{ $pegawais->previousPageUrl() }}" class="px-4 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                        Sebelumnya
                    </a>
                @endif

                @if($pegawais->hasMorePages())
                    <a href="{{ $pegawais->nextPageUrl() }}" class="px-4 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50 transition">
                        Berikutnya
                    </a>
                @else
                    <span class="px-4 py-1.5 rounded-lg border border-slate-200 text-xs font-medium text-slate-400 opacity-60 cursor-not-allowed">
                        Berikutnya
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal 1: Detail Profil Pegawai -->
    <div 
        x-show="modalDetail" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div 
            @click.away="modalDetail = false" 
            class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-100 overflow-hidden transform transition-all"
        >
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-[#0c6396] text-white flex items-center justify-center font-bold text-sm">
                        <span x-text="selectedPegawai?.nama ? selectedPegawai.nama.substring(0, 2).toUpperCase() : 'PG'"></span>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-900" x-text="selectedPegawai?.nama"></h3>
                        <p class="text-xs text-slate-500 font-mono" x-text="selectedPegawai?.nip"></p>
                    </div>
                </div>
                <button @click="modalDetail = false" class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-6 space-y-5 text-xs text-slate-700 max-h-[75vh] overflow-y-auto">
                <div>
                    <h4 class="font-bold text-slate-900 uppercase tracking-wider text-[11px] mb-3 text-[#0c6396]">Informasi Kepegawaian</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Nama Jabatan</span>
                            <span class="font-semibold text-slate-800" x-text="selectedPegawai?.jabatan || '-'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Unit Kerja</span>
                            <span class="font-semibold text-slate-800" x-text="selectedPegawai?.unit_kerja || '-'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Pangkat / Golongan</span>
                            <span class="font-semibold text-slate-800" x-text="selectedPegawai?.gol || '-'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Status / Jenis</span>
                            <span class="font-semibold text-slate-800" x-text="selectedPegawai?.status || '-'"></span>
                        </div>
                    </div>
                </div>

                <div>
                    <h4 class="font-bold text-slate-900 uppercase tracking-wider text-[11px] mb-3 text-[#0c6396]">Biodata Diri & Pendidikan</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 p-4 rounded-xl border border-slate-100">
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">NIK</span>
                            <span class="font-mono text-slate-800" x-text="selectedPegawai?.nik || '-'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Usia Saat Ini</span>
                            <span class="font-semibold text-slate-800" x-text="(selectedPegawai?.usia || '-') + ' tahun'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Jenjang Pendidikan</span>
                            <span class="font-semibold text-slate-800" x-text="selectedPegawai?.pendidikan || '-'"></span>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-semibold">Institusi / Kampus</span>
                            <span class="font-semibold text-slate-800" x-text="selectedPegawai?.institusi || '-'"></span>
                        </div>
                    </div>
                </div>

                <div>
                    <h4 class="font-bold text-slate-900 uppercase tracking-wider text-[11px] mb-3 text-[#0c6396]">Kontak & Alamat Domisili</h4>
                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 space-y-2">
                        <div class="flex items-center gap-2">
                            <span class="text-slate-400 w-24 shrink-0 font-medium">Email:</span>
                            <span class="text-slate-800 font-mono" x-text="selectedPegawai?.email || '-'"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-slate-400 w-24 shrink-0 font-medium">No Handphone:</span>
                            <span class="text-slate-800 font-mono" x-text="selectedPegawai?.no_hp || '-'"></span>
                        </div>
                        <div class="flex items-start gap-2">
                            <span class="text-slate-400 w-24 shrink-0 font-medium">Alamat:</span>
                            <span class="text-slate-800" x-text="selectedPegawai?.alamat || '-'"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-6 py-3.5 border-t border-slate-100 flex items-center justify-end bg-slate-50">
                <button @click="modalDetail = false" type="button" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    <!-- Modal 2: Import File Excel DRH -->
    <div 
        x-show="modalImport" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div @click.away="modalImport = false" class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-100 overflow-hidden">
            <form action="{{ route('pegawai.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-slate-900">Import Data Pegawai (Format DRH)</h3>
                    <button type="button" @click="modalImport = false" class="p-1 text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="p-6 space-y-4 text-xs text-slate-600">
                    <p>Unggah file spreadsheet resmi format DRH BKN/Kemenhub (<code class="bg-slate-100 px-1 py-0.5 rounded text-slate-800">DRH_ALL_*.xlsx</code>).</p>
                    
                    <div class="border-2 border-dashed border-slate-200 rounded-xl p-8 text-center hover:border-sky-400 transition cursor-pointer relative">
                        <input 
                            type="file" 
                            name="file_excel" 
                            accept=".xlsx,.xls" 
                            required 
                            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer"
                            @change="fileName = $event.target.files[0]?.name"
                        >
                        <svg class="w-10 h-10 text-slate-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                        <p class="font-semibold text-slate-700" x-text="fileName || 'Tarik & lepas file di sini atau klik untuk memilih file'"></p>
                        <p class="text-[11px] text-slate-400 mt-1">Format Excel (.XLSX atau .XLS, Maksimal 15MB)</p>
                    </div>
                </div>
                <div class="px-6 py-3.5 border-t border-slate-100 flex items-center justify-end gap-2 bg-slate-50">
                    <button @click="modalImport = false" type="button" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0c6396] text-white text-xs font-semibold hover:bg-[#084c74] cursor-pointer">
                        Mulai Import Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 3: Form Tambah / Edit Pegawai (Backend Connected) -->
    <div 
        x-show="modalForm" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div @click.away="modalForm = false" class="bg-white rounded-2xl max-w-2xl w-full shadow-2xl border border-slate-100 overflow-hidden">
            <form :action="formAction" method="POST">
                @csrf
                <input type="hidden" name="_method" :value="formMethod">
                
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <h3 class="text-sm font-bold text-slate-900" x-text="formTitle"></h3>
                    <button type="button" @click="modalForm = false" class="p-1 text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-4 text-xs text-slate-700 max-h-[75vh] overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold mb-1">Nama Lengkap *</label>
                            <input type="text" name="nama" x-model="formData.nama" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">NIP (18 Karakter) *</label>
                            <input type="text" name="nip" x-model="formData.nip" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">NIK (16 Digit)</label>
                            <input type="text" name="nik" x-model="formData.nik" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Pangkat / Golongan</label>
                            <input type="text" name="gol" x-model="formData.gol" placeholder="Contoh: IV/c, III/a, atau IX" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold mb-1">Nama Jabatan *</label>
                            <input type="text" name="jabatan" x-model="formData.jabatan" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold mb-1">Unit Kerja *</label>
                            <select name="unit_kerja" x-model="formData.unit_kerja" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs bg-white">
                                @foreach($unitKerjas as $unit)
                                    <option value="{{ $unit->nama_unit }}">{{ $unit->nama_unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Status Kepegawaian *</label>
                            <select name="status" x-model="formData.status" required class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs bg-white">
                                <option value="PNS">PNS</option>
                                <option value="PPPK">PPPK</option>
                                <option value="PPPK PARUH WAKTU">PPPK PARUH WAKTU</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Usia Saat Ini</label>
                            <input type="number" name="usia" x-model="formData.usia" min="18" max="90" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Jenjang Pendidikan</label>
                            <select name="tingkat_pendidikan" x-model="formData.tingkat_pendidikan" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs bg-white">
                                <option value="S-3">S-3</option>
                                <option value="S-2">S-2</option>
                                <option value="S-1">S-1</option>
                                <option value="D-IV">D-IV</option>
                                <option value="D-III">D-III</option>
                                <option value="SLTA">SLTA / SMA</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Jurusan Pendidikan</label>
                            <input type="text" name="jurusan" x-model="formData.jurusan" placeholder="Ilmu Hukum / Manajemen" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Email Resmi</label>
                            <input type="email" name="email" x-model="formData.email" placeholder="nama@kemenhub.go.id" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                        </div>
                        <div>
                            <label class="block font-semibold mb-1">Nomor WhatsApp / HP</label>
                            <input type="text" name="no_hp" x-model="formData.no_hp" placeholder="081234567890" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold mb-1">Alamat Domisili</label>
                            <textarea name="alamat" x-model="formData.alamat" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs"></textarea>
                        </div>
                    </div>
                </div>

                <div class="px-6 py-3.5 border-t border-slate-100 flex items-center justify-end gap-2 bg-slate-50">
                    <button @click="modalForm = false" type="button" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0c6396] text-white text-xs font-semibold hover:bg-[#084c74] cursor-pointer">
                        Simpan Data Pegawai
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden Form for Delete -->
    <form id="deletePegawaiForm" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>

</div>
@endsection

@push('scripts')
<script>
function pegawaiApp() {
    return {
        modalDetail: false,
        modalImport: false,
        modalForm: false,
        fileName: '',
        formTitle: 'Tambah Pegawai Baru',
        formAction: '{{ route('pegawai.store') }}',
        formMethod: 'POST',
        selectedPegawai: null,
        formData: {
            nama: '',
            nip: '',
            nik: '',
            jabatan: '',
            gol: 'III/a',
            unit_kerja: 'Bagian Umum',
            status: 'PNS',
            usia: 30,
            tingkat_pendidikan: 'S-1',
            jurusan: '',
            email: '',
            no_hp: '',
            alamat: ''
        },

        openDetailModal(item) {
            this.selectedPegawai = item;
            this.modalDetail = true;
        },

        openTambahModal() {
            this.formTitle = 'Tambah Pegawai Baru';
            this.formAction = '{{ route('pegawai.store') }}';
            this.formMethod = 'POST';
            this.formData = {
                nama: '',
                nip: '',
                nik: '',
                jabatan: '',
                gol: 'III/a',
                unit_kerja: 'Bagian Umum',
                status: 'PNS',
                usia: 30,
                tingkat_pendidikan: 'S-1',
                jurusan: '',
                email: '',
                no_hp: '',
                alamat: ''
            };
            this.modalForm = true;
        },

        openEditModal(item) {
            this.formTitle = 'Edit Data Pegawai: ' + item.nama;
            this.formAction = '/pegawai/' + item.id;
            this.formMethod = 'PUT';
            this.formData = {
                nama: item.nama || '',
                nip: item.nip || '',
                nik: item.nik || '',
                jabatan: item.jabatan || '',
                gol: item.gol || '',
                unit_kerja: item.unit_kerja || 'Bagian Umum',
                status: item.status || 'PNS',
                usia: item.usia || '',
                tingkat_pendidikan: item.tingkat_pendidikan || 'S-1',
                jurusan: item.jurusan || '',
                email: item.email || '',
                no_hp: item.no_hp || '',
                alamat: item.alamat || ''
            };
            this.modalForm = true;
        },

        confirmDelete(id, nama) {
            if (confirm('Apakah Anda yakin ingin menghapus data pegawai: ' + nama + '?')) {
                const form = document.getElementById('deletePegawaiForm');
                form.action = '/pegawai/' + id;
                form.submit();
            }
        }
    };
}
</script>
@endpush
