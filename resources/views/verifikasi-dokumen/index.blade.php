@extends('layouts.app', ['title' => 'Verifikasi Dokumen Pegawai'])

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">
    
    <!-- Flash Messages (Sukses / Error) -->
    @include('partials.alerts')

    <!-- Header Judul -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Verifikasi Dokumen Pegawai</h1>
            <p class="text-xs text-slate-500 mt-1">Pilih pegawai untuk meninjau, menyetujui, atau menolak berkas dokumen yang diunggah.</p>
        </div>
    </div>

    <!-- Statistik Ringkasan -->
    <!-- <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-sky-50 text-[#0e578c] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Total Pegawai</p>
                <h3 class="text-lg font-bold text-slate-800">{{ number_format($stats['total_pegawai']) }}</h3>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-amber-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-medium text-amber-600 uppercase tracking-wider">Perlu Verifikasi</p>
                <h3 class="text-lg font-bold text-amber-700">{{ number_format($stats['perlu_verifikasi']) }} <span class="text-xs font-normal text-slate-400">Pegawai</span></h3>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-500 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Berkas Menunggu</p>
                <h3 class="text-lg font-bold text-amber-600">{{ number_format($stats['total_berkas_menunggu']) }} <span class="text-xs font-normal text-slate-400">Berkas</span></h3>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200/80 shadow-xs flex items-center gap-3.5">
            <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-[11px] font-medium text-slate-400 uppercase tracking-wider">Berkas Terverifikasi</p>
                <h3 class="text-lg font-bold text-emerald-600">{{ number_format($stats['total_berkas_terverifikasi']) }} <span class="text-xs font-normal text-slate-400">Berkas</span></h3>
            </div>
        </div>
    </div> -->

    <!-- Filter & Toolbar Pencarian -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('verifikasi-dokumen.index') }}" class="flex items-center gap-3 w-full flex-wrap lg:flex-nowrap">
            <!-- Input Pencarian (Nama, NIP, Jabatan) -->
            <div class="relative flex-1 min-w-[220px]">
                <input 
                    type="text" 
                    name="q" 
                    value="{{ request('q') }}" 
                    placeholder="Cari nama pegawai, NIP, jabatan..." 
                    class="w-full pl-9 pr-8 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition shadow-2xs h-10"
                >
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                @if(request('q'))
                    <a 
                        href="{{ route('verifikasi-dokumen.index', array_filter(['status_dokumen' => request('status_dokumen'), 'unit_kerja' => request('unit_kerja')])) }}" 
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5"
                        title="Hapus pencarian teks"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </a>
                @endif
            </div>

            <!-- Filter Status Dokumen -->
            <div class="w-52 lg:w-60 shrink-0">
                <select 
                    name="status_dokumen" 
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition shadow-2xs cursor-pointer h-10"
                >
                    <option value="">Semua Status Dokumen</option>
                    <option value="menunggu" {{ request('status_dokumen') == 'menunggu' ? 'selected' : '' }}>⏳ Ada Berkas Menunggu</option>
                    <option value="terverifikasi" {{ request('status_dokumen') == 'terverifikasi' ? 'selected' : '' }}>✅ Ada Berkas Terverifikasi</option>
                    <option value="ditolak" {{ request('status_dokumen') == 'ditolak' ? 'selected' : '' }}>❌ Ada Berkas Ditolak</option>
                    <option value="ada" {{ request('status_dokumen') == 'ada' ? 'selected' : '' }}>📁 Sudah Unggah Berkas</option>
                    <option value="belum" {{ request('status_dokumen') == 'belum' ? 'selected' : '' }}>⚪ Belum Unggah Berkas</option>
                </select>
            </div>

            <!-- Filter Unit Kerja -->
            <div class="w-48 lg:w-56 shrink-0">
                <select 
                    name="unit_kerja" 
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition shadow-2xs cursor-pointer h-10"
                >
                    <option value="">Semua Unit Kerja</option>
                    @foreach($unitKerjaList as $uk)
                        <option value="{{ $uk }}" {{ request('unit_kerja') == $uk ? 'selected' : '' }}>
                            {{ $uk }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Tombol Cari -->
            <button 
                type="submit" 
                class="shrink-0 h-10 px-4 bg-[#0e578c] hover:bg-[#0b4670] text-white text-xs font-semibold rounded-xl shadow-xs hover:shadow transition duration-150 inline-flex items-center justify-center gap-1.5 cursor-pointer whitespace-nowrap"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <span>Cari</span>
            </button>

            <!-- Tombol Reset Filter -->
            @if(request('q') || request('status_dokumen') || request('unit_kerja'))
                <a 
                    href="{{ route('verifikasi-dokumen.index') }}" 
                    class="shrink-0 h-10 px-3.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition cursor-pointer shadow-2xs whitespace-nowrap"
                    title="Reset semua filter"
                >
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    <span>Reset</span>
                </a>
            @endif
        </form>
    </div>

    <!-- Tabel Daftar Pegawai -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Daftar Pegawai</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">Pilih pegawai untuk melihat dan memverifikasi dokumen yang diunggah.</p>
            </div>
            <span class="text-xs text-slate-500 font-medium">Total: {{ $pegawais->total() }} pegawai</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/75 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4 min-w-[240px]">Pegawai</th>
                        <th class="py-3 px-4 min-w-[200px]">Jabatan & Unit Kerja</th>
                        <!-- <th class="py-3 px-4 text-center min-w-[130px]">Status Akun</th> -->
                        <th class="py-3 px-4 text-center min-w-[180px]">Status Berkas Dokumen</th>
                        <th class="py-3 px-4 text-center min-w-[160px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($pegawais as $idx => $pegawai)
                        <tr class="hover:bg-slate-50/80 transition {{ $pegawai->menunggu_count > 0 ? 'bg-amber-50/30' : '' }}">
                            <!-- No -->
                            <td class="py-3.5 px-4 text-center text-slate-400 font-medium align-middle">
                                {{ $pegawais->firstItem() + $idx }}
                            </td>

                            <!-- Info Pegawai -->
                            <td class="py-3.5 px-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <!-- <div class="w-9 h-9 rounded-full bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center font-bold text-xs shrink-0 border border-[#0e578c]/20">
                                        {{ strtoupper(substr($pegawai->nama ?? 'P', 0, 1)) }}
                                    </div> -->
                                    <div class="truncate max-w-[240px]">
                                        <div class="font-semibold text-slate-800 truncate" title="{{ $pegawai->nama }}">
                                            {{ $pegawai->nama }}
                                        </div>
                                        <!-- <div class="text-[11px] text-slate-400 font-mono flex items-center gap-1.5 mt-0.5">
                                            <span>NIP. {{ $pegawai->nip ?: '-' }}</span>
                                            @if($pegawai->status)
                                                <span class="inline-block px-1.5 py-0.2 rounded text-[10px] bg-slate-100 text-slate-600 font-sans font-medium">
                                                    {{ $pegawai->status }}
                                                </span>
                                            @endif
                                        </div> -->
                                    </div>
                                </div>
                            </td>

                            <!-- Jabatan & Unit Kerja -->
                            <td class="py-3.5 px-4 align-middle">
                                <div class="truncate max-w-[260px]">
                                    <div class="font-medium text-slate-700 truncate" title="{{ $pegawai->jabatan ?: '-' }}">
                                        {{ $pegawai->jabatan ?: '-' }}
                                    </div>
                                    <div class="text-[11px] text-slate-400 truncate mt-0.5" title="{{ $pegawai->unit_kerja ?: '-' }}">
                                        {{ $pegawai->unit_kerja ?: '-' }}
                                    </div>
                                </div>
                            </td>

                            <!-- Status Akun Portal -->
                            <!-- <td class="py-3.5 px-4 text-center align-middle">
                                @if($pegawai->user)
                                    @if($pegawai->user->status === 'aktif')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <span>Akun Aktif</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                            <span>Nonaktif</span>
                                        </span>
                                    @endif
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium bg-slate-100 text-slate-500 border border-slate-200">
                                        <span>Belum ada akun</span>
                                    </span>
                                @endif
                            </td> -->

                            <!-- Status Berkas Dokumen -->
                            <td class="py-3.5 px-4 text-center align-middle">
                                @if($pegawai->total_dokumen_count > 0)
                                    <div class="flex flex-col items-center gap-1">
                                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                            @if($pegawai->menunggu_count > 0)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200 shadow-2xs">
                                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                    <span>{{ $pegawai->menunggu_count }} Menunggu</span>
                                                </span>
                                            @endif
                                            @if($pegawai->terverifikasi_count > 0)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs">
                                                    <span>{{ $pegawai->terverifikasi_count }} Disetujui</span>
                                                </span>
                                            @endif
                                            @if($pegawai->ditolak_count > 0)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200 shadow-2xs">
                                                    <span>{{ $pegawai->ditolak_count }} Ditolak</span>
                                                </span>
                                            @endif
                                        </div>
                                        <span class="text-[10px] text-slate-400">Total: {{ $pegawai->total_dokumen_count }} dokumen</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 text-[11px] italic">Belum ada dokumen</span>
                                @endif
                            </td>

                            <!-- Aksi: Lihat Dokumen -->
                            <td class="py-3.5 px-4 text-center align-middle">
                                <a 
                                    href="{{ route('verifikasi-dokumen.show', $pegawai->id) }}" 
                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-xl font-semibold text-xs transition duration-150 shadow-2xs cursor-pointer {{ $pegawai->menunggu_count > 0 ? 'bg-[#0e578c] hover:bg-[#0b4670] text-white hover:shadow-xs' : 'bg-slate-100 hover:bg-slate-200 text-slate-700' }}"
                                    title="Lihat berkas dokumen milik {{ $pegawai->nama }}"
                                >
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Lihat Dokumen</span>
                                    <!-- @if($pegawai->menunggu_count > 0)
                                        <span class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-bold text-[#0e578c] bg-white rounded-full">
                                            {{ $pegawai->menunggu_count }}
                                        </span>
                                    @endif -->
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <p class="font-medium text-slate-600">Tidak ada data pegawai ditemukan.</p>
                                <p class="text-xs text-slate-400 mt-1">Coba sesuaikan kata kunci pencarian atau filter yang Anda pilih.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pegawais->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $pegawais->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
