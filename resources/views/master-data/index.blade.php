@extends('layouts.app', ['title' => 'Data Master'])

@section('content')
<div class="space-y-6 max-w-7xl mx-auto" x-data="masterDataManager()">
    
    <!-- Flash Messages -->
    @include('partials.alerts')

    <!-- Header Title & Action Buttons -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Data Master</h1>
            <p class="text-xs text-slate-500 mt-1">Kelola daftar pilihan dropdown formulir pegawai</p>
        </div>

        <button 
            @click="openCreateModal('{{ $activeTab }}')" 
            type="button" 
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-[#0c6396] hover:bg-[#084c74] text-white text-xs font-semibold shadow-xs transition cursor-pointer self-start sm:self-auto"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>
                @if($activeTab === 'golongan') Tambah Golongan
                @elseif($activeTab === 'jabatan') Tambah Jabatan
                @elseif($activeTab === 'unit_kerja') Tambah Unit Kerja
                @elseif($activeTab === 'jabatan_unit_kerja') Tambah Jabatan Unit Kerja
                @elseif($activeTab === 'status_kepegawaian') Tambah Status
                @else Tambah Jenjang Pendidikan
                @endif
            </span>
        </button>
    </div>

    <!-- Tab Navigasi Kategori Dropdown -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 border-b border-slate-200 text-xs font-semibold">
        <!-- Tab 1: Golongan -->
        <a 
            href="{{ route('master-data.index', ['tab' => 'golongan']) }}" 
            class="flex items-center gap-2 px-4 py-2.5 rounded-t-xl transition border-b-2 {{ $activeTab === 'golongan' ? 'border-[#0c6396] text-[#0c6396] bg-white font-bold shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100/60' }}"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
            </svg>
            <span>Pangkat / Golongan</span>
            <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'golongan' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-600' }}">
                {{ $tabCounts['golongan'] }}
            </span>
        </a>

        <!-- Tab 2: Jabatan -->
        <a 
            href="{{ route('master-data.index', ['tab' => 'jabatan']) }}" 
            class="flex items-center gap-2 px-4 py-2.5 rounded-t-xl transition border-b-2 {{ $activeTab === 'jabatan' ? 'border-[#0c6396] text-[#0c6396] bg-white font-bold shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100/60' }}"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
            </svg>
            <span>Nama Jabatan</span>
            <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'jabatan' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-600' }}">
                {{ $tabCounts['jabatan'] }}
            </span>
        </a>

        <!-- Tab 3: Unit Kerja -->
        <a 
            href="{{ route('master-data.index', ['tab' => 'unit_kerja']) }}" 
            class="flex items-center gap-2 px-4 py-2.5 rounded-t-xl transition border-b-2 {{ $activeTab === 'unit_kerja' ? 'border-[#0c6396] text-[#0c6396] bg-white font-bold shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100/60' }}"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
            </svg>
            <span>Unit Kerja</span>
            <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'unit_kerja' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-600' }}">
                {{ $tabCounts['unit_kerja'] }}
            </span>
        </a>

        <!-- Tab 4: Jabatan Unit Kerja -->
        <a 
            href="{{ route('master-data.index', ['tab' => 'jabatan_unit_kerja']) }}" 
            class="flex items-center gap-2 px-4 py-2.5 rounded-t-xl transition border-b-2 {{ $activeTab === 'jabatan_unit_kerja' ? 'border-[#0c6396] text-[#0c6396] bg-white font-bold shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100/60' }}"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span>Jabatan Unit Kerja</span>
            <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'jabatan_unit_kerja' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-600' }}">
                {{ $tabCounts['jabatan_unit_kerja'] }}
            </span>
        </a>

        <!-- Tab 4: Status Kepegawaian -->
        <a 
            href="{{ route('master-data.index', ['tab' => 'status_kepegawaian']) }}" 
            class="flex items-center gap-2 px-4 py-2.5 rounded-t-xl transition border-b-2 {{ $activeTab === 'status_kepegawaian' ? 'border-[#0c6396] text-[#0c6396] bg-white font-bold shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100/60' }}"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
            </svg>
            <span>Status Kepegawaian</span>
            <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'status_kepegawaian' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-600' }}">
                {{ $tabCounts['status_kepegawaian'] }}
            </span>
        </a>

        <!-- Tab 5: Jenjang Pendidikan -->
        <a 
            href="{{ route('master-data.index', ['tab' => 'jenjang_pendidikan']) }}" 
            class="flex items-center gap-2 px-4 py-2.5 rounded-t-xl transition border-b-2 {{ $activeTab === 'jenjang_pendidikan' ? 'border-[#0c6396] text-[#0c6396] bg-white font-bold shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100/60' }}"
        >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path d="M12 14l9-5-9-5-9 5 9 5z"/>
                <path d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"/>
            </svg>
            <span>Jenjang Pendidikan</span>
            <span class="ml-1 px-1.5 py-0.5 rounded-full text-[10px] {{ $activeTab === 'jenjang_pendidikan' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-600' }}">
                {{ $tabCounts['jenjang_pendidikan'] }}
            </span>
        </a>
    </div>

    <!-- Content Table Container -->
    <div class="bg-white rounded-xl border border-slate-200/80 shadow-xs overflow-hidden">
        
        <!-- Filter & Search Bar -->
        <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 bg-slate-50/50">
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold text-slate-800 uppercase tracking-wider">
                    @if($activeTab === 'golongan') Daftar Pangkat / Golongan Ruang
                    @elseif($activeTab === 'jabatan') Daftar Nama Jabatan
                    @elseif($activeTab === 'unit_kerja') Daftar Satuan / Unit Kerja
                    @elseif($activeTab === 'jabatan_unit_kerja') Daftar Jabatan Unit Kerja (Verifikator)
                    @elseif($activeTab === 'status_kepegawaian') Daftar Status Kepegawaian
                    @else Daftar Jenjang Pendidikan
                    @endif
                </span>
                <span class="text-xs text-slate-400">({{ count($items) }} data)</span>
            </div>

            <!-- Search Form -->
            <form method="GET" action="{{ route('master-data.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
                <div class="relative w-full sm:w-64">
                    <input 
                    type="text" 
                    name="search"
                    value="{{ request('search') }}" 
                    placeholder="Cari data pilihan.." 
                    class="w-full pl-9 pr-3.5 py-2 rounded-lg border border-slate-200 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-slate-400 focus:ring-2 focus:ring-slate-100 transition"
                    onchange="this.form.submit()"
                >
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                </div>
                @if($search)
                    <a href="{{ route('master-data.index', ['tab' => $activeTab]) }}" class="text-xs text-rose-600 hover:underline px-2 py-1 font-medium whitespace-nowrap">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Table Display -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/75 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        @if($activeTab === 'unit_kerja')
                            <th class="py-3 px-4">Nama Unit Kerja</th>
                            <th class="py-3 px-4 text-center">Singkatan / Kode</th>
                        @elseif($activeTab === 'golongan')
                            <th class="py-3 px-4">Pangkat / Golongan</th>
                            <th class="py-3 px-4 text-center">Kategori Kepegawaian</th>
                            <th class="py-3 px-4 text-center">Urutan</th>
                        @elseif($activeTab === 'jabatan')
                            <th class="py-3 px-4">Nama Jabatan</th>
                        @else
                            <th class="py-3 px-4">Nama Pilihan (Dropdown)</th>
                            <th class="py-3 px-4 text-center">Urutan</th>
                        @endif
                        <th class="py-3 px-4">Keterangan</th>
                        <th class="py-3 px-4 text-center">Digunakan Pegawai</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($items as $idx => $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3 px-4 text-center text-slate-400 font-medium">{{ $idx + 1 }}</td>
                            
                            @if($activeTab === 'unit_kerja')
                                <td class="py-3 px-4 font-semibold text-slate-900">{{ $item->nama_unit }}</td>
                                <td class="py-3 px-4 text-center font-mono">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px] font-semibold">
                                        {{ $item->singkatan ?: '-' }}
                                    </span>
                                </td>
                            @elseif($activeTab === 'golongan')
                                <td class="py-3 px-4 font-bold text-slate-900 font-mono text-sm">{{ $item->nama }}</td>
                                <td class="py-3 px-4 text-center">
                                    @if($item->kode === 'PNS' || !str_contains(strtoupper($item->kode ?? ''), 'PPPK'))
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                            PNS & Status Lainnya
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            PPPK / PPPK Paruh Waktu
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center text-slate-500 font-mono">{{ $item->urutan }}</td>
                            @elseif($activeTab === 'jabatan')
                                <td class="py-3 px-4 font-semibold text-slate-900">{{ $item->nama }}</td>
                            @else
                                <td class="py-3 px-4 font-semibold text-slate-900">{{ $item->nama }}</td>
                                <td class="py-3 px-4 text-center text-slate-500 font-mono">{{ $item->urutan }}</td>
                            @endif

                            <td class="py-3 px-4 text-slate-500 max-w-xs truncate" title="{{ $item->keterangan }}">
                                {{ $item->keterangan ?: '-' }}
                            </td>

                            <td class="py-3 px-4 text-center">
                                @if(($item->pegawai_count ?? 0) > 0)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        {{ $item->pegawai_count }} pegawai
                                    </span>
                                @else
                                    <span class="text-slate-400 text-[11px]">0 pegawai</span>
                                @endif
                            </td>

                            <td class="py-3 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button 
                                        @click="openEditModal({{ json_encode($item) }}, '{{ $activeTab }}')" 
                                        type="button" 
                                        class="p-1.5 text-slate-500 hover:text-sky-700 hover:bg-sky-50 rounded-lg transition cursor-pointer" 
                                        title="Ubah data master"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>
                                    
                                    <button 
                                        @click="confirmDelete({{ $item->id }}, '{{ $activeTab === 'unit_kerja' ? addslashes($item->nama_unit) : addslashes($item->nama) }}', '{{ $activeTab }}', {{ $item->pegawai_count ?? 0 }})" 
                                        type="button" 
                                        class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer" 
                                        title="Hapus data master"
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
                            <td colspan="7" class="py-8 text-center text-slate-400 italic">
                                Belum ada data pada kategori ini. Klik tombol Tambah di atas untuk menambahkan pilihan baru.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form (Tambah / Edit) -->
    <div 
        x-show="modalForm" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4"
    >
        <div @click.away="modalForm = false" class="bg-white rounded-2xl max-w-lg w-full shadow-2xl border border-slate-100 overflow-hidden">
            <form :action="formAction" method="POST">
                @csrf
                <input type="hidden" name="_method" :value="formMethod">
                <input type="hidden" name="kategori" :value="currentCategory">
                
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <h3 class="text-sm font-bold text-slate-900" x-text="formTitle"></h3>
                    <button type="button" @click="modalForm = false" class="p-1 text-slate-400 hover:text-slate-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 space-y-4 text-xs text-slate-700">
                    <!-- Form untuk Unit Kerja -->
                    <template x-if="currentCategory === 'unit_kerja'">
                        <div class="space-y-4">
                            <div>
                                <label class="block font-semibold mb-1">Nama Satuan / Unit Kerja *</label>
                                <input 
                                    type="text" 
                                    name="nama_unit" 
                                    x-model="formData.nama_unit" 
                                    required 
                                    placeholder="Contoh: Bagian Umum / Bidang Perencanaan" 
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-400"
                                >
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">Singkatan / Kode Unit</label>
                                <input 
                                    type="text" 
                                    name="singkatan" 
                                    x-model="formData.singkatan" 
                                    placeholder="Contoh: BU / BDM / BPKSDMA" 
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs font-mono uppercase focus:outline-none focus:border-slate-400"
                                >
                            </div>
                        </div>
                    </template>

                    <!-- Form untuk Golongan, Jabatan, Status, dan Pendidikan -->
                    <template x-if="currentCategory !== 'unit_kerja'">
                        <div class="space-y-4">
                            <div>
                                <label class="block font-semibold mb-1">
                                    <span x-text="getNamaLabel()"></span> *
                                </label>
                                <input 
                                    type="text" 
                                    name="nama" 
                                    x-model="formData.nama" 
                                    required 
                                    :placeholder="getNamaPlaceholder()" 
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-400"
                                >
                            </div>

                            <!-- Opsi Khusus Golongan (PNS & Lainnya vs PPPK) -->
                            <div x-show="currentCategory === 'golongan'">
                                <label class="block font-semibold mb-1">Kategori Status Golongan *</label>
                                <select 
                                    name="kode" 
                                    x-model="formData.kode" 
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs bg-white focus:outline-none focus:border-slate-400"
                                >
                                    <option value="">-- Pilih Kategori Status --</option>
                                    @foreach($golonganOptions as $opt)
                                        <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                                <span class="text-[10px] text-slate-400 mt-0.5 block">Status selain PPPK (seperti TNI dan status lainnya) otomatis masuk ke daftar golongan PNS.</span>
                            </div>

                            <!-- Urutan Tampilan -->
                            <div x-show="currentCategory !== 'jabatan'">
                                <label class="block font-semibold mb-1">Urutan Tampilan</label>
                                <input 
                                    type="number" 
                                    name="urutan" 
                                    x-model="formData.urutan" 
                                    min="1" 
                                    placeholder="Otomatis urutan terakhir jika kosong" 
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-400"
                                >
                                <span class="text-[10px] text-slate-400 mt-0.5 block">Jika memasukkan nomor urutan di tengah, urutan data di bawahnya akan otomatis bergeser (tidak akan dobel).</span>
                            </div>

                            <div>
                                <label class="block font-semibold mb-1">Keterangan / Deskripsi Singkat</label>
                                <input 
                                    type="text" 
                                    name="keterangan" 
                                    x-model="formData.keterangan" 
                                    placeholder="Catatan tambahan (opsional)" 
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 text-xs focus:outline-none focus:border-slate-400"
                                >
                            </div>
                        </div>
                    </template>
                </div>

                <div class="px-6 py-3.5 border-t border-slate-100 flex items-center justify-end gap-2 bg-slate-50">
                    <button @click="modalForm = false" type="button" class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-4 py-2 rounded-lg bg-[#0c6396] hover:bg-[#084c74] text-white text-xs font-semibold shadow-xs cursor-pointer">
                        Simpan Data Master
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Hidden Form for Delete -->
    <form id="deleteMasterForm" method="POST" class="hidden">
        @csrf
        @method('DELETE')
        <input type="hidden" name="kategori" id="deleteKategoriInput">
    </form>

</div>
@endsection

@push('scripts')
<script>
function masterDataManager() {
    return {
        modalForm: false,
        formTitle: 'Tambah Data Master',
        formAction: '{{ route('master-data.store') }}',
        formMethod: 'POST',
        currentCategory: '{{ $activeTab }}',
        formData: {
            nama: '',
            nama_unit: '',
            singkatan: '',
            kode: 'PNS',
            urutan: 0,
            keterangan: ''
        },

        getNamaLabel() {
            if (this.currentCategory === 'golongan') return 'Pangkat / Golongan Ruang';
            if (this.currentCategory === 'jabatan') return 'Nama Jabatan';
            if (this.currentCategory === 'jabatan_unit_kerja') return 'Nama Jabatan Unit Kerja';
            if (this.currentCategory === 'status_kepegawaian') return 'Nama Status Kepegawaian';
            return 'Nama Jenjang Pendidikan';
        },

        getNamaPlaceholder() {
            if (this.currentCategory === 'golongan') return 'Contoh: III/a atau XVII';
            if (this.currentCategory === 'jabatan') return 'Contoh: Analis Kebijakan Ahli Muda';
            if (this.currentCategory === 'jabatan_unit_kerja') return 'Contoh: Kepala Tim, Kepala Bagian, Kepala Pusat';
            if (this.currentCategory === 'status_kepegawaian') return 'Contoh: PNS, PPPK, dll.';
            return 'Contoh: S-1, D-IV, SLTA, dll.';
        },

        openCreateModal(category) {
            this.currentCategory = category;
            this.formTitle = 'Tambah ' + this.getCategoryTitle(category);
            this.formAction = '{{ route('master-data.store') }}';
            this.formMethod = 'POST';
            this.formData = {
                nama: '',
                nama_unit: '',
                singkatan: '',
                kode: category === 'golongan' ? 'PNS' : '',
                urutan: '',
                keterangan: ''
            };
            this.modalForm = true;
        },

        openEditModal(item, category) {
            this.currentCategory = category;
            this.formTitle = 'Ubah ' + this.getCategoryTitle(category) + ': ' + (item.nama || item.nama_unit);
            this.formAction = '/master-data/' + item.id;
            this.formMethod = 'PUT';
            let itemKode = item.kode || '';
            if (category === 'golongan') {
                if (itemKode.includes('PPPK')) {
                    itemKode = 'PPPK';
                } else if (!itemKode) {
                    itemKode = 'PNS';
                }
            }
            this.formData = {
                nama: item.nama || '',
                nama_unit: item.nama_unit || '',
                singkatan: item.singkatan || '',
                kode: itemKode,
                urutan: item.urutan ?? 0,
                keterangan: item.keterangan || ''
            };
            this.modalForm = true;
        },

        getCategoryTitle(category) {
            if (category === 'golongan') return 'Pangkat / Golongan';
            if (category === 'jabatan') return 'Nama Jabatan';
            if (category === 'unit_kerja') return 'Unit Kerja';
            if (category === 'jabatan_unit_kerja') return 'Jabatan Unit Kerja';
            if (category === 'status_kepegawaian') return 'Status Kepegawaian';
            return 'Jenjang Pendidikan';
        },

        confirmDelete(id, nama, category, inUseCount) {
            if (inUseCount > 0) {
                alert('Peringatan: Data "' + nama + '" sedang digunakan oleh ' + inUseCount + ' pegawai. Hapus atau pindahkan pegawai terkait terlebih dahulu.');
                return;
            }

            if (confirm('Apakah Anda yakin ingin menghapus data master: "' + nama + '"?')) {
                const form = document.getElementById('deleteMasterForm');
                form.action = '/master-data/' + id;
                document.getElementById('deleteKategoriInput').value = category;
                form.submit();
            }
        }
    };
}
</script>
@endpush

