@php
$isAdminView = (bool) ($isAdminView ?? false);
$stageRoles = $stageRoles ?? \App\Models\NotaDinas::stageRoleNames();
$kopTemplate = $kopTemplate ?? [
    'has_custom' => false,
    'original_name' => '',
    'file_size' => '',
    'content_top_mm' => 44,
    'content_bottom_mm' => 22,
    'updated_at' => '',
    'updated_by' => '',
    'pdf_url' => null,
    'version' => 0,
];
$baseNotaUrl = $isAdminView ? '/persuratan/nota-dinas' : '/portal/nota-dinas';
$storeNotaRoute = $isAdminView ? route('persuratan.nota-dinas.store') : route('portal.nota-dinas.store');
@endphp
@extends('layouts.app', ['title' => $isAdminView ? 'Monitoring Surat Tugas' : 'Surat Tugas'])

@section('content')
<div
    x-data="portalNotaDinasApp(@js($submissions), @js($masterPegawais), @js($pegawai), {{ $maxFileMb }}, @js($isAdminView), @js($baseNotaUrl), @js($stageRoles), @js($kopTemplate))"
    class="space-y-6 max-w-7xl mx-auto">
    @include('partials.alerts')

    @if(isset($errors) && $errors->any())
    <div
        x-data="{ show: true }"
        x-show="show"
        class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start justify-between shadow-2xs"
        role="alert">
        <div class="space-y-1">
            <p class="font-semibold">Pengajuan Nota Dinas gagal disimpan:</p>
            @foreach($errors->all() as $err)
            <p>• {{ $err }}</p>
            @endforeach
        </div>
        <button type="button" @click="show = false" class="text-rose-500 hover:text-rose-700 text-xs cursor-pointer p-1">✕</button>
    </div>
    @endif

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[#0c6396]">Persuratan</p>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight mt-0.5">Surat Tugas</h1>
            <p class="text-xs text-slate-500 mt-1">
                {{ $isAdminView
                    ? 'Monitor pengajuan Nota Dinas seluruh pegawai, posisi TTD berjenjang 3 tahap, serta tambah atau hapus pengajuan.'
                    : 'Upload surat Nota Dinas, input daftar pegawai yang ditugaskan, dan pantau progres verifikasi 3 tahap.' }}
            </p>
        </div>

        <div class="flex items-center gap-2.5 flex-wrap self-start sm:self-auto">
            @if($isAdminView)
            <button
                type="button"
                @click="openKopModal()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#0c6396]/30 bg-white hover:bg-sky-50 text-[#0c6396] text-xs font-semibold shadow-xs transition cursor-pointer">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                <span>Upload / Ganti Kop PDF</span>
                @if(!empty($kopTemplate['has_custom']))
                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0" title="Template Kop PDF kustom aktif"></span>
                @endif
            </button>
            @endif

            <button
                type="button"
                @click="openAjukanModal()"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0c6396] hover:bg-[#084c74] text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Ajukan Surat Tugas</span>
            </button>
        </div>
    </div>

    @if($isAdminView)
    <!-- Ringkasan Posisi TTD Nota Dinas (Admin Monitoring) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <button
            type="button"
            @click="toggleStatusFilter('')"
            class="text-left p-3.5 rounded-2xl border bg-white shadow-xs transition cursor-pointer"
            :class="statusFilter === '' ? 'border-[#0c6396] ring-2 ring-[#0c6396]/15' : 'border-slate-200/80 hover:border-slate-300'">
            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Semua Surat</p>
            <p class="text-xl font-bold text-slate-900 mt-1" x-text="items.length"></p>
        </button>

        <button
            type="button"
            @click="toggleStatusFilter('menunggu_kepala_tim')"
            title="Tahap 1 · {{ $stageRoles[1] }}"
            class="text-left p-3.5 rounded-2xl border bg-white shadow-xs transition cursor-pointer"
            :class="statusFilter === 'menunggu_kepala_tim' ? 'border-amber-500 ring-2 ring-amber-200' : 'border-amber-200/80 hover:border-amber-300'">
            <p class="text-[10px] font-bold uppercase tracking-wider text-amber-600 truncate">Tahap 1 · {{ $stageRoles[1] }}</p>
            <p class="text-xl font-bold text-amber-700 mt-1" x-text="countByStatus('menunggu_kepala_tim')"></p>
        </button>

        <button
            type="button"
            @click="toggleStatusFilter('menunggu_kepala_bagian')"
            title="Tahap 2 · {{ $stageRoles[2] }}"
            class="text-left p-3.5 rounded-2xl border bg-white shadow-xs transition cursor-pointer"
            :class="statusFilter === 'menunggu_kepala_bagian' ? 'border-sky-500 ring-2 ring-sky-200' : 'border-sky-200/80 hover:border-sky-300'">
            <p class="text-[10px] font-bold uppercase tracking-wider text-sky-600 truncate">Tahap 2 · {{ $stageRoles[2] }}</p>
            <p class="text-xl font-bold text-sky-700 mt-1" x-text="countByStatus('menunggu_kepala_bagian')"></p>
        </button>

        <button
            type="button"
            @click="toggleStatusFilter('menunggu_kepala_pusat')"
            title="Tahap 3 · {{ $stageRoles[3] }}"
            class="text-left p-3.5 rounded-2xl border bg-white shadow-xs transition cursor-pointer"
            :class="statusFilter === 'menunggu_kepala_pusat' ? 'border-indigo-500 ring-2 ring-indigo-200' : 'border-indigo-200/80 hover:border-indigo-300'">
            <p class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 truncate">Tahap 3 · {{ $stageRoles[3] }}</p>
            <p class="text-xl font-bold text-indigo-700 mt-1" x-text="countByStatus('menunggu_kepala_pusat')"></p>
        </button>

        <button
            type="button"
            @click="toggleStatusFilter('selesai')"
            class="text-left p-3.5 rounded-2xl border bg-white shadow-xs transition cursor-pointer"
            :class="statusFilter === 'selesai' ? 'border-emerald-500 ring-2 ring-emerald-200' : 'border-emerald-200/80 hover:border-emerald-300'">
            <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-600">Selesai / TTD</p>
            <p class="text-xl font-bold text-emerald-700 mt-1" x-text="countByStatus('selesai')"></p>
        </button>

        <button
            type="button"
            @click="toggleStatusFilter('ditolak')"
            class="text-left p-3.5 rounded-2xl border bg-white shadow-xs transition cursor-pointer"
            :class="statusFilter === 'ditolak' ? 'border-rose-500 ring-2 ring-rose-200' : 'border-rose-200/80 hover:border-rose-300'">
            <p class="text-[10px] font-bold uppercase tracking-wider text-rose-600">Ditolak / Revisi</p>
            <p class="text-xl font-bold text-rose-700 mt-1" x-text="countByStatus('ditolak')"></p>
        </button>
    </div>
    @endif

    <!-- Search & Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
        <!-- Input Pencarian (Lebar penuh ke kanan) + Tombol Clear -->
        <div class="relative flex-1 min-w-0">
            <input
                type="text"
                x-model="search"
                placeholder="{{ $isAdminView ? 'Cari nomor nota, pengaju, hal, kepada, dari, atau nama pegawai...' : 'Cari nomor nota, hal, kepada, dari, atau nama pegawai...' }}"
                class="w-full pl-9 pr-8 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition shadow-2xs h-10">
            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <button
                type="button"
                x-show="search"
                x-cloak
                @click="search = ''"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5 cursor-pointer"
                title="Hapus pencarian"
                aria-label="Hapus pencarian">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Filter Status Verifikasi -->
        <div class="w-full sm:w-52 shrink-0">
            <select
                x-model="statusFilter"
                class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition shadow-2xs h-10 cursor-pointer">
                <option value="">Semua Status</option>
                <option value="menunggu_kepala_tim">Menunggu {{ $stageRoles[1] }}</option>
                <option value="menunggu_kepala_bagian">Menunggu {{ $stageRoles[2] }}</option>
                <option value="menunggu_kepala_pusat">Menunggu {{ $stageRoles[3] }}</option>
                <option value="selesai">Selesai / TTD</option>
                <option value="ditolak">Ditolak / Revisi</option>
            </select>
        </div>

        <!-- Tombol Reset Filter -->
        <button
            type="button"
            x-show="search || statusFilter"
            x-cloak
            @click="search = ''; statusFilter = ''"
            class="h-10 px-3.5 rounded-xl border border-rose-200 bg-rose-50/70 hover:bg-rose-100 text-rose-600 text-xs font-semibold transition cursor-pointer shrink-0 inline-flex items-center justify-center">
            Reset Filter
        </button>
    </div>

    <!-- Tabel Pengajuan Nota Dinas -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Daftar Pengajuan Nota Dinas</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">Alur verifikasi berjenjang: {{ $stageRoles[1] }} → {{ $stageRoles[2] }} → {{ $stageRoles[3] }}.</p>
            </div>
            <span class="text-xs font-medium text-slate-500" x-text="filteredItems.length + ' pengajuan'"></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/80 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        @if($isAdminView)
                        <th class="py-3.5 px-4 min-w-[180px]">Pengaju</th>
                        @endif
                        <th class="py-3.5 px-4 min-w-[160px]">Nomor & Tanggal</th>
                        <th class="py-3.5 px-4 min-w-[240px]">Perihal & Tugas Dinas</th>
                        <th class="py-3.5 px-4 min-w-[180px]">Pegawai Ditugaskan</th>
                        <th class="py-3.5 px-4 min-w-[230px]">Berkas Dasar</th>
                        <th class="py-3.5 px-4 min-w-[210px]">Progres Verifikasi</th>
                        <th class="py-3.5 px-4 min-w-[200px]">Status Saat Ini</th>
                        <th class="py-3.5 px-4 text-center min-w-[210px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <template x-for="(item, idx) in filteredItems" :key="item.id">
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4 text-center text-slate-400 font-medium" x-text="idx + 1"></td>

                            @if($isAdminView)
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-slate-900 block" x-text="item.pengaju_nama || '-'"></span>
                                <span class="text-[11px] text-slate-500 block mt-0.5" x-text="'NIP. ' + (item.pengaju_nip || '-')"></span>
                                <span class="text-[10px] text-slate-400 block mt-0.5" x-text="item.uploaded_at"></span>
                            </td>
                            @endif

                            <td class="py-3.5 px-4">
                                <span class="font-sans font-bold text-slate-900 block" x-text="item.nomor_nota || '-'"></span>
                                <span class="text-[11px] text-slate-500 block mt-0.5" x-text="item.tanggal_nota_label"></span>
                            </td>

                            <td class="py-3.5 px-4 max-w-xs">
                                <p class="font-semibold text-slate-900 truncate" :title="item.hal" x-text="item.hal"></p>
                                <template x-if="item.lokasi_dinas">
                                    <div>
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5" :title="item.lokasi_dinas" x-text="'Lokasi: ' + item.lokasi_dinas"></p>
                                        <p class="text-[11px] text-slate-400 truncate" x-text="(item.rentang_tanggal_short && item.rentang_tanggal_short !== '-' ? item.rentang_tanggal_short + ' • ' : '') + (item.berkendara || 'Umum')"></p>
                                    </div>
                                </template>
                                <template x-if="!item.lokasi_dinas">
                                    <div>
                                        <p x-show="item.kepada" class="text-[11px] text-slate-500 truncate mt-0.5" x-text="'Kepada: ' + item.kepada"></p>
                                        <p x-show="item.dari" class="text-[11px] text-slate-400 truncate" x-text="'Dari: ' + item.dari"></p>
                                    </div>
                                </template>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5">
                                    <!-- <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-700 border border-slate-200" x-text="item.pegawai_ditugaskan.length + ' orang'"></span> -->
                                    <span class="text-[11px] text-slate-500 truncate max-w-[120px]" x-text="item.pegawai_ditugaskan.map(p => p.nama).join(', ')"></span>
                                </div>
                            </td>

                            <!-- File Nota Dinas Tersimpan di Tabel (1 Tombol Gabungan Ikon + Nama File) -->
                            <td class="py-3.5 px-4">
                                <template x-if="item.file_url">
                                    <button
                                        type="button"
                                        @click="openPreviewModal(item.file_url, item.file_name, item.file_size, item.file_name)"
                                        class="inline-flex items-center gap-2 max-w-[230px] px-2.5 py-1.5 rounded-lg border border-[#0e578c]/25 bg-sky-50/80 text-[#0e578c] hover:bg-[#0e578c] hover:text-white hover:border-[#0e578c] text-xs font-medium transition duration-150 shadow-2xs cursor-pointer"
                                        :title="'Lihat ' + item.file_name"
                                        :aria-label="'Lihat ' + item.file_name">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="truncate" x-text="item.file_name"></span>
                                    </button>
                                </template>
                                <template x-if="!item.file_url">
                                    <span class="text-slate-400 italic text-[11px]">Belum ada berkas</span>
                                </template>
                            </td>

                            <td class="py-3.5 px-4">
                                @include('nota-dinas.partials.progres-stepper')
                                @if($isAdminView)
                                <p class="text-[11px] text-slate-500 mt-1.5 whitespace-normal max-w-[240px]" x-text="stageProgressSummary(item)"></p>
                                @endif
                            </td>

                            <td class="py-3.5 px-4">
                                <span
                                    class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold border"
                                    :class="statusBadgeClass(item.status_code)"
                                    x-text="item.status_label"></span>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="openPreviewModal(item.pdf_url, 'Surat Tugas' + (item.nomor_nota ? ' - ST-PPSDMAP ' + item.nomor_nota : ''), 'Ukuran F4 (215 × 330 mm)' + (item.pegawai_ditugaskan.length > 1 ? ' • 2 Halaman (Lampiran)' : ' • 1 Halaman'), 'surat-tugas-' + item.id + '.pdf')"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-700 font-semibold text-[11px] cursor-pointer transition"
                                        title="Preview / Cetak PDF Surat Tugas (F4)">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                        </svg>
                                        <span>PDF</span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="openDetailModal(item)"
                                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] cursor-pointer transition">
                                        Detail
                                    </button>
                                    <template x-if="item.status_code === 'ditolak'">
                                        <button
                                            type="button"
                                            @click="openRevisiModal(item)"
                                            class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-semibold text-[11px] cursor-pointer transition shadow-2xs">
                                            Revisi
                                        </button>
                                    </template>
                                    <template x-if="isAdminView || item.status_code === 'menunggu_kepala_tim' || item.status_code === 'ditolak'">
                                        <button
                                            type="button"
                                            @click="confirmDeleteNota(item)"
                                            class="p-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 cursor-pointer transition"
                                            title="Hapus pengajuan">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <template x-if="filteredItems.length === 0">
                        <tr>
                            <td colspan="{{ $isAdminView ? 9 : 8 }}" class="py-10 text-center text-slate-400 italic">
                                Belum ada data pengajuan Nota Dinas. Klik tombol "Ajukan Nota Dinas" untuk membuat pengajuan baru.
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Form Pengajuan Nota Dinas -->
    <div
        x-show="modalAjukan"
        x-cloak
        @keydown.escape.window="if (!previewModal.open) { modalAjukan = false; }"
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="modalAjukan = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                @click.stop
                class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all w-full sm:max-w-xl border border-slate-200">
                <form
                    :action="isRevisiMode ? (baseNotaUrl + '/' + editingNotaId) : '{{ $storeNotaRoute }}'"
                    method="POST"
                    enctype="multipart/form-data"
                    @submit="validateBeforeSubmit($event)">
                    @csrf
                    <input type="hidden" name="_method" value="PUT" :disabled="!isRevisiMode">

                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900" x-text="isRevisiMode ? 'Revisi Nota Dinas' : 'Ajukan Surat Tugas'"></h3>
                            <p class="text-[11px] text-slate-500 mt-0.5" x-text="isRevisiMode ? ('Perbaiki data atau upload ulang berkas, lalu kirim ulang ke Tahap 1 (' + stageRoleName(1) + ').') : 'Isi pengajuan Surat Tugas, upload dasar pengajuan dan daftarkan pegawai.'"></p>
                        </div>
                        <button type="button" @click="modalAjukan = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-4 text-xs text-slate-700 max-h-[72vh] overflow-y-auto">
                        <!-- Banner Feedback Revisi -->
                        <div
                            x-show="isRevisiMode && revisiFeedback"
                            x-cloak
                            class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                            <p class="font-bold text-[11px] uppercase tracking-wider text-rose-700">Feedback Verifikator</p>
                            <p class="text-xs leading-relaxed" x-text="revisiFeedback"></p>
                        </div>
                        <!-- Dasar Surat Tugas & Rincian Perjalanan Dinas -->
                        <div class="bg-slate-50/70 rounded-xl border border-slate-200/80 p-3.5 space-y-3">
                            <h4 class="font-bold uppercase tracking-wider text-[11px] text-[#0c6396]">Dasar Surat Tugas</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold mb-1">
                                        Nomor Surat
                                        <span class="text-slate-400 font-normal">(Opsional)</span>
                                    </label>
                                    <input type="text" name="nomor_nota" x-model="form.nomor_nota" placeholder="Contoh: 585 (kosongkan jika belum ada)" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Tanggal *</label>
                                    <input type="date" name="tanggal_nota" x-model="form.tanggal_nota" required class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-semibold mb-1">Perihal *</label>
                                    <textarea name="hal" x-model="form.hal" required rows="3" placeholder="Contoh: Nota Dinas Kepala Bidang ... Nomor: ... Tanggal ... Hal ... (Tekan Enter untuk menambah poin Dasar berikutnya, mis. DIPA)" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans focus:outline-none focus:ring-2 focus:ring-[#0e578c]"></textarea>
                                </div>

                                <!-- Pilih Berkas (Dasar Surat Tugas) -->
                                <div class="sm:col-span-2">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block font-semibold">
                                            Pilih Berkas
                                            <span x-show="!isRevisiMode">*</span>
                                        </label>
                                    </div>
                                    <div class="relative w-full h-10 flex items-center px-2.5 border border-slate-200 rounded-lg bg-white shadow-2xs focus-within:ring-2 focus-within:ring-[#0e578c] focus-within:border-transparent transition">
                                        <input
                                            type="file"
                                            name="file_nota"
                                            x-ref="fileNotaInput"
                                            :required="!isRevisiMode"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            @change="validateFileSize($event)"
                                            class="w-full text-xs text-slate-600 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-[#0e578c]/10 file:text-[#0e578c] hover:file:bg-[#0e578c]/20 file:cursor-pointer cursor-pointer focus:outline-none">
                                    </div>
                                    <p x-show="isRevisiMode && existingFileName" x-cloak class="text-[11px] text-slate-500 mt-1">
                                        Berkas saat ini: <strong class="text-slate-700" x-text="existingFileName"></strong> (kosongkan jika tidak ingin mengganti berkas)
                                    </p>
                                    <p x-show="fileSizeError" x-text="fileSizeError" class="text-[11px] font-semibold text-rose-600 mt-1"></p>
                                </div>

                                <!-- Rincian Tugas Dinas -->
                                <div class="sm:col-span-2 pt-2 border-t border-slate-200/80">
                                    <label class="block font-semibold mb-1">Lokasi Dinas *</label>
                                    <textarea name="lokasi_dinas" x-model="form.lokasi_dinas" required rows="2" placeholder="Contoh: Gedung Karsa Lt. 1&#10;Pusat Informasi Transportasi" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans focus:outline-none focus:ring-2 focus:ring-[#0e578c]"></textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-semibold mb-1">Keperluan *</label>
                                    <textarea name="keperluan" x-model="form.keperluan" required rows="2" placeholder="Contoh: Monitoring dan Evaluasi bagi Penerima Beasiswa..." class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans focus:outline-none focus:ring-2 focus:ring-[#0e578c]"></textarea>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-semibold mb-1">Berkendara *</label>
                                    <select name="berkendara" x-model="form.berkendara" required class="w-full px-3 py-2 h-9 rounded-lg border border-slate-200 bg-white text-xs font-sans text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#0e578c] cursor-pointer">
                                        <option value="Umum">Umum</option>
                                        <option value="Pribadi">Pribadi</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Tanggal Mulai *</label>
                                    <input type="date" name="tanggal_mulai" x-model="form.tanggal_mulai" required class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Tanggal Selesai *</label>
                                    <input type="date" name="tanggal_selesai" x-model="form.tanggal_selesai" :min="form.tanggal_mulai || ''" required class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                </div>
                            </div>
                        </div>

                        <!-- Daftar Pegawai Ditugaskan -->
                        <div class="bg-white rounded-xl border border-slate-200/80 p-3.5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h4 class="font-bold uppercase tracking-wider text-[11px] text-[#0c6396]">Daftar Nama Pegawai yang Ditugaskan *</h4>
                                    <p class="text-[11px] text-slate-400">Cari nama atau NIP pegawai lalu klik untuk langsung menambahkan ke daftar.</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-[#0c6396] border border-sky-200 text-[11px] font-semibold shrink-0" x-text="form.pegawai_ditugaskan.length + ' Orang'"></span>
                            </div>

                            <!-- Dropdown Pencarian Pegawai (Klik langsung otomatis tambah) -->
                            <div class="relative" @click.away="staffDropdownOpen = false">
                                <div class="relative">
                                    <input
                                        type="text"
                                        x-model="staffQuery"
                                        @focus="staffDropdownOpen = true"
                                        @input="staffDropdownOpen = true"
                                        @keydown.escape.stop="staffDropdownOpen = false"
                                        placeholder="Cari nama atau NIP pegawai..."
                                        autocomplete="off"
                                        class="w-full pl-9 pr-9 py-2 h-10 rounded-lg border border-slate-200 bg-white text-xs font-sans text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition">
                                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                    </svg>
                                    <button
                                        type="button"
                                        @click="staffDropdownOpen = !staffDropdownOpen"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5 cursor-pointer"
                                        title="Tampilkan daftar pegawai">
                                        <svg class="w-4 h-4 transition-transform duration-150" :class="staffDropdownOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                        </svg>
                                    </button>
                                </div>

                                <!-- Daftar Hasil Pencarian Dropdown -->
                                <div
                                    x-show="staffDropdownOpen"
                                    x-cloak
                                    class="mt-1.5 rounded-xl border border-slate-200 bg-white shadow-md max-h-48 overflow-y-auto divide-y divide-slate-100">
                                    <template x-for="mp in availableMasterPegawais" :key="mp.id">
                                        <button
                                            type="button"
                                            @click="selectMasterPegawai(mp)"
                                            class="w-full px-3.5 py-2.5 text-left hover:bg-sky-50/80 transition flex items-center justify-between gap-3 cursor-pointer">
                                            <div class="min-w-0">
                                                <p class="font-semibold text-slate-900 truncate" x-text="mp.nama"></p>
                                                <p class="text-[11px] text-slate-500 font-sans truncate" x-text="'NIP. ' + mp.nip + (mp.unit_kerja && mp.unit_kerja !== '-' ? ' • ' + mp.unit_kerja : '')"></p>
                                            </div>
                                            <span class="text-[11px] font-semibold text-[#0c6396] shrink-0">+ Pilih</span>
                                        </button>
                                    </template>

                                    <template x-if="availableMasterPegawais.length === 0">
                                        <div class="px-3.5 py-3 text-center text-[11px] text-slate-400 italic">
                                            Pegawai tidak ditemukan atau sudah ditambahkan ke daftar.
                                        </div>
                                    </template>
                                </div>
                            </div>

                            <!-- Daftar Pegawai Terpilih (Teks Nama & NIP + Hapus) -->
                            <div class="space-y-2">
                                <template x-for="(person, idx) in form.pegawai_ditugaskan" :key="person.pegawai_id">
                                    <div class="flex items-center justify-between gap-2.5 px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70">
                                        <input type="hidden" :name="'pegawai_ditugaskan[' + idx + '][pegawai_id]'" :value="person.pegawai_id">

                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-5 text-center font-bold text-slate-400 shrink-0" x-text="(idx + 1) + '.'"></span>
                                            <div class="min-w-0">
                                                <p class="font-semibold text-slate-900 truncate" x-text="person.nama"></p>
                                                <p class="text-[11px] text-slate-500 font-sans" x-text="'NIP. ' + (person.nip || '-')"></p>
                                            </div>
                                        </div>

                                        <button type="button" @click="removePerson(idx)" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg cursor-pointer shrink-0 transition" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </template>

                                <template x-if="form.pegawai_ditugaskan.length === 0">
                                    <p class="text-center py-3 text-[11px] text-slate-400 italic border border-dashed border-slate-200 rounded-xl">
                                        Belum ada pegawai dipilih. Cari dan klik nama pegawai pada kolom di atas.
                                    </p>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div class="px-5 py-3.5 border-t border-slate-100 flex items-center justify-between gap-2 bg-slate-50 flex-wrap">
                        <button
                            type="button"
                            @click="previewDraftPdf()"
                            :disabled="previewLoading"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-600 hover:text-white disabled:opacity-60 text-emerald-700 text-xs font-semibold cursor-pointer transition">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            <span x-text="previewLoading ? 'Membuat PDF...' : 'Preview PDF (F4)'"></span>
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="modalAjukan = false" class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" :disabled="!!fileSizeError" class="px-5 py-2 rounded-lg bg-[#0c6396] hover:bg-[#084c74] disabled:bg-slate-300 text-white text-xs font-semibold shadow-xs cursor-pointer" x-text="isRevisiMode ? 'Kirim Ulang Revisi' : 'Kirim Surat Tugas'"></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detail & Riwayat Verifikasi -->
    <div
        x-show="modalDetail"
        x-cloak
        @keydown.escape.window="if (!previewModal.open) { modalDetail = false; }"
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="modalDetail = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                @click.stop
                class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all w-full sm:max-w-xl border border-slate-200">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80 gap-3">
                    <div class="min-w-0">
                        <span class="text-[11px] font-sans font-bold text-slate-500" x-text="selectedItem?.nomor_nota || '-'"></span>
                        <h3 class="text-sm font-bold text-slate-900 mt-0.5 truncate" x-text="selectedItem?.hal || 'Detail Nota Dinas'"></h3>
                    </div>
                    <button type="button" @click="modalDetail = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-5 space-y-4 max-h-[72vh] overflow-y-auto text-xs text-slate-700">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 rounded-xl border border-slate-200/80 p-3.5">
                        <div>
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Nomor Surat</span>
                            <span class="font-sans font-bold text-slate-900" x-text="selectedItem?.nomor_nota || '-'"></span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Tanggal</span>
                            <span class="font-semibold text-slate-900" x-text="selectedItem?.tanggal_nota_label"></span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Perihal</span>
                            <span class="font-semibold text-slate-900 whitespace-pre-line" x-text="selectedItem?.hal"></span>
                        </div>
                        <template x-if="selectedItem?.lokasi_dinas || selectedItem?.keperluan">
                            <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 border-t border-slate-200/70">
                                <div class="sm:col-span-2">
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Lokasi Dinas</span>
                                    <span class="font-semibold text-slate-900 whitespace-pre-line" x-text="selectedItem?.lokasi_dinas || '-'"></span>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Keperluan</span>
                                    <span class="font-semibold text-slate-900 whitespace-pre-line" x-text="selectedItem?.keperluan || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Berkendara</span>
                                    <span class="font-semibold text-slate-900" x-text="selectedItem?.berkendara || 'Umum'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Mulai s/d Selesai</span>
                                    <span class="font-semibold text-slate-900" x-text="selectedItem?.rentang_tanggal_label || '-'"></span>
                                </div>
                            </div>
                        </template>
                        <template x-if="!selectedItem?.lokasi_dinas && !selectedItem?.keperluan && (selectedItem?.kepada || selectedItem?.dari)">
                            <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 border-t border-slate-200/70">
                                <div>
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Kepada</span>
                                    <span class="font-semibold text-slate-900" x-text="selectedItem?.kepada || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Dari</span>
                                    <span class="font-semibold text-slate-900" x-text="selectedItem?.dari || '-'"></span>
                                </div>
                            </div>
                        </template>
                        @if($isAdminView)
                        <div class="sm:col-span-2 pt-1 border-t border-slate-200/70">
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Pengaju</span>
                            <span class="font-semibold text-slate-900" x-text="(selectedItem?.pengaju_nama || '-') + ' (NIP. ' + (selectedItem?.pengaju_nip || '-') + ')'"></span>
                            <span class="text-[11px] text-slate-500 block mt-0.5" x-text="'Diajukan pada: ' + (selectedItem?.uploaded_at || '-')"></span>
                        </div>
                        @endif
                        <div class="sm:col-span-2 flex items-center justify-between gap-2 pt-1 border-t border-slate-200/70 flex-wrap">
                            <div class="min-w-0">
                                <span class="text-[10px] uppercase font-semibold text-slate-400 block">Berkas Dasar</span>
                                <span class="font-semibold text-[#0c6396] break-all" x-text="selectedItem?.file_name || '-'"></span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    x-show="selectedItem?.file_url"
                                    @click="openPreviewModal(selectedItem.file_url, selectedItem.file_name, selectedItem.file_size, selectedItem.file_name)"
                                    class="px-3 py-1.5 rounded-lg border border-[#0e578c]/30 bg-sky-50 hover:bg-[#0e578c] hover:text-white text-[#0e578c] font-semibold text-[11px] cursor-pointer transition">
                                    Lihat Berkas
                                </button>
                                <button
                                    type="button"
                                    x-show="selectedItem?.pdf_url"
                                    @click="openPreviewModal(selectedItem.pdf_url, 'Surat Tugas' + (selectedItem.nomor_nota ? ' - ST-PPSDMAP ' + selectedItem.nomor_nota : ''), 'Ukuran F4 (215 × 330 mm)', 'surat-tugas-' + selectedItem.id + '.pdf')"
                                    class="px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-700 font-semibold text-[11px] cursor-pointer transition">
                                    PDF Surat Tugas (F4)
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Daftar Pegawai Ditugaskan -->
                    <div class="bg-white rounded-xl border border-slate-200/80 overflow-hidden">
                        <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-100 font-bold text-[11px] uppercase tracking-wider text-[#0c6396]">
                            Pegawai yang Ditugaskan (<span x-text="selectedItem?.pegawai_ditugaskan?.length || 0"></span> Orang)
                        </div>
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50/70 text-[10px] text-slate-500 uppercase border-b border-slate-100">
                                <tr>
                                    <th class="py-2 px-3 w-10 text-center">No</th>
                                    <th class="py-2 px-3">Nama Pegawai</th>
                                    <th class="py-2 px-3">NIP</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(p, idx) in (selectedItem?.pegawai_ditugaskan || [])" :key="idx">
                                    <tr>
                                        <td class="py-2 px-3 text-center text-slate-400" x-text="idx + 1"></td>
                                        <td class="py-2 px-3 font-semibold text-slate-900" x-text="p.nama"></td>
                                        <td class="py-2 px-3 font-sans text-[11px] text-slate-600" x-text="p.nip || '-'"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- Riwayat Verifikasi 3 Tahap -->
                    <div class="space-y-2">
                        <h4 class="font-bold uppercase tracking-wider text-[11px] text-[#0c6396]">Riwayat Verifikasi 3 Tahap</h4>
                        <template x-for="log in (selectedItem?.riwayat || [])" :key="log.tahap">
                            <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/60 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900" x-text="'Tahap ' + log.tahap + ' — ' + log.peran"></p>
                                    <p class="text-[11px] text-slate-600 mt-0.5" x-text="'Verifikator: ' + (log.verifikator || '-') + (log.catatan ? ' • ' + log.catatan : '')"></p>
                                </div>
                                <div class="sm:text-right shrink-0">
                                    <span
                                        class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                                        :class="log.status === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (log.status === 'rejected' ? 'bg-rose-50 text-rose-700 border-rose-200' : (log.status === 'pending' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-500 border-slate-200'))"
                                        x-text="log.status_label"></span>
                                    <p class="text-[10px] text-slate-400 mt-1" x-text="log.waktu"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-slate-100 flex justify-end bg-slate-50">
                    <button type="button" @click="modalDetail = false" class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden Form Delete Nota Dinas -->
    <form id="deleteNotaDinasForm" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>

    @if($isAdminView)
    <!-- Modal Upload / Ganti Template Kop Surat PDF (Khusus Admin) -->
    <div
        x-show="modalKop"
        x-cloak
        @keydown.escape.window="if (!previewModal.open) { modalKop = false; }"
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="modalKop = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                @click.stop
                class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all w-full sm:max-w-lg border border-slate-200">
                <form
                    action="{{ route('persuratan.kop-surat.store') }}"
                    method="POST"
                    enctype="multipart/form-data"
                    @submit="validateKopBeforeSubmit($event)">
                    @csrf
                    <input type="file" name="kop_bg_image" x-ref="kopBgImageInput" class="hidden">

                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80 gap-3">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Template Kop Surat PDF (F4)</h3>
                            <p class="text-[11px] text-slate-500 mt-0.5">Upload 1 halaman PDF blangko kop surat ukuran F4 (bagian tengah kosong untuk isi Surat Tugas).</p>
                        </div>
                        <button type="button" @click="modalKop = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 cursor-pointer shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-4 text-xs text-slate-700 max-h-[72vh] overflow-y-auto">
                        <!-- Status Template Aktif -->
                        <div class="p-3.5 rounded-xl border bg-slate-50/80 border-slate-200/80 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#0c6396] block">Status Template Aktif</span>
                                    <template x-if="kopTemplate.has_custom">
                                        <div class="mt-1 space-y-0.5">
                                            <p class="font-bold text-slate-900 break-all" x-text="kopTemplate.original_name"></p>
                                            <p class="text-[11px] text-slate-500" x-text="(kopTemplate.file_size ? kopTemplate.file_size + ' • ' : '') + 'Diperbarui ' + (kopTemplate.updated_at || '-')"></p>
                                        </div>
                                    </template>
                                    <template x-if="!kopTemplate.has_custom">
                                        <p class="font-semibold text-slate-700 mt-1">Menggunakan Kop Default bawaan sistem (Kemenhub + Competency).</p>
                                    </template>
                                </div>
                                <span
                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0"
                                    :class="kopTemplate.has_custom ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200'"
                                    x-text="kopTemplate.has_custom ? 'Kop PDF Aktif' : 'Default'"></span>
                            </div>

                            <div class="flex items-center gap-2 pt-1.5 border-t border-slate-200/70 flex-wrap">
                                <button
                                    type="button"
                                    @click="openPreviewModal('{{ route('surat-tugas.preview-kop-pdf') }}' + '?v=' + (kopTemplate.version || 0), 'Preview Kop Surat Aktif (F4)', 'Ukuran F4 (215 × 330 mm)', 'kop-surat-tugas-f4.pdf')"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#0e578c]/30 bg-white hover:bg-[#0e578c] hover:text-white text-[#0e578c] font-semibold text-[11px] cursor-pointer transition">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                    <span>Preview Kop Aktif (F4)</span>
                                </button>

                                <template x-if="kopTemplate.has_custom">
                                    <button
                                        type="button"
                                        @click="confirmResetKopTemplate()"
                                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 font-semibold text-[11px] cursor-pointer transition">
                                        <span>Reset ke Kop Default</span>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- Input Upload File PDF -->
                        <div class="space-y-2">
                            <label class="block font-semibold text-slate-800">
                                <span x-text="kopTemplate.has_custom ? 'Ganti File PDF Kop Surat (Opsional jika hanya ubah jarak isi)' : 'Pilih File PDF Kop Surat (F4) *'"></span>
                            </label>
                            <div class="relative w-full h-10 flex items-center px-2.5 border border-slate-200 rounded-lg bg-white shadow-2xs focus-within:ring-2 focus-within:ring-[#0e578c] focus-within:border-transparent transition">
                                <input
                                    type="file"
                                    name="kop_pdf"
                                    x-ref="kopPdfInput"
                                    accept="application/pdf,.pdf"
                                    :required="!kopTemplate.has_custom"
                                    @change="onKopPdfSelected($event)"
                                    class="w-full text-xs text-slate-600 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-[#0e578c]/10 file:text-[#0e578c] hover:file:bg-[#0e578c]/20 file:cursor-pointer cursor-pointer focus:outline-none">
                            </div>

                            <p x-show="kopRendering" x-cloak class="text-[11px] font-semibold text-[#0c6396]">
                                Memproses halaman 1 PDF ke kualitas cetak F4...
                            </p>
                            <p x-show="kopRenderError" x-cloak x-text="kopRenderError" class="text-[11px] font-semibold text-rose-600"></p>

                            <!-- Pratinjau Thumbnail Halaman 1 PDF yang dipilih -->
                            <div x-show="kopPreviewThumb" x-cloak class="p-3 rounded-xl border border-emerald-200 bg-emerald-50/50 flex items-start gap-3">
                                <img :src="kopPreviewThumb" alt="Pratinjau Kop PDF" class="w-16 h-24 object-contain rounded-lg border border-slate-200 bg-white shadow-2xs shrink-0">
                                <div class="min-w-0 space-y-1 text-[11px]">
                                    <p class="font-bold text-emerald-800">Halaman 1 PDF siap digunakan</p>
                                    <p class="text-slate-600" x-text="'Ukuran terdeteksi: ' + kopDetectedSize"></p>
                                    <p x-show="kopDetectedPages > 1" class="text-amber-700 font-medium">
                                        PDF memiliki lebih dari 1 halaman; hanya halaman 1 yang dipakai sebagai blangko Kop Surat.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Pengaturan Posisi Isi Surat di Atas Template -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-100">
                            <div>
                                <label class="block font-semibold mb-1">Jarak Mulai Isi dari Atas (mm)</label>
                                <input
                                    type="number"
                                    name="content_top_mm"
                                    x-model="kopContentTopMm"
                                    min="15"
                                    max="120"
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                <p class="text-[10px] text-slate-400 mt-1">Default 44 mm (tepat di bawah garis kop surat).</p>
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">Batas Bawah Isi (mm)</label>
                                <input
                                    type="number"
                                    name="content_bottom_mm"
                                    x-model="kopContentBottomMm"
                                    min="10"
                                    max="80"
                                    class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                <p class="text-[10px] text-slate-400 mt-1">Default 22 mm (ruang aman di atas footer).</p>
                            </div>
                        </div>
                    </div>

                    <div class="px-5 py-3.5 border-t border-slate-100 flex items-center justify-end gap-2 bg-slate-50">
                        <button type="button" @click="modalKop = false" class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="kopRendering || !!kopRenderError || (!kopTemplate.has_custom && !kopReady)"
                            class="px-5 py-2 rounded-lg bg-[#0c6396] hover:bg-[#084c74] disabled:bg-slate-300 text-white text-xs font-semibold shadow-xs cursor-pointer transition">
                            Simpan Template Kop
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Hidden Form Reset Template Kop PDF -->
    <form id="resetKopTemplateForm" action="{{ route('persuratan.kop-surat.destroy') }}" method="POST" class="hidden">
        @csrf
        @method('DELETE')
    </form>
    @endif

    @include('partials.berkas-preview-modal')
</div>
@endsection

@push('scripts')
@include('nota-dinas.partials.scripts-shared')
<script>
    function portalNotaDinasApp(initialItems, masterPegawais, currentPegawai, maxFileMb = 10, isAdminView = false, baseNotaUrl = '/portal/nota-dinas', stageRoles = null, kopTemplate = null) {
        const todayDate = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        const resolvedKop = kopTemplate || {
            has_custom: false,
            original_name: '',
            file_size: '',
            content_top_mm: 44,
            content_bottom_mm: 22,
            updated_at: '',
            updated_by: '',
            pdf_url: null,
            version: 0,
        };

        return {
            ...createBerkasPreviewState(),
            ...window.createNotaDinasSharedHelpers(stageRoles),
            items: initialItems || [],
            masterPegawais: masterPegawais || [],
            currentPegawai: currentPegawai || null,
            maxFileMb: maxFileMb,
            isAdminView: Boolean(isAdminView),
            baseNotaUrl: baseNotaUrl || '/portal/nota-dinas',
            kopTemplate: resolvedKop,
            modalKop: false,
            kopRendering: false,
            kopReady: false,
            kopRenderError: '',
            kopPreviewThumb: '',
            kopDetectedSize: '',
            kopDetectedPages: 1,
            kopContentTopMm: resolvedKop.content_top_mm || 44,
            kopContentBottomMm: resolvedKop.content_bottom_mm || 22,
            search: '',
            statusFilter: '',
            modalAjukan: false,
            modalDetail: false,
            isRevisiMode: false,
            editingNotaId: null,
            existingFileName: '',
            revisiFeedback: '',
            selectedItem: null,
            staffQuery: '',
            staffDropdownOpen: false,
            fileSizeError: '',
            previewLoading: false,
            form: {
                nomor_nota: '',
                tanggal_nota: todayDate,
                hal: '',
                lokasi_dinas: '',
                keperluan: '',
                berkendara: 'Umum',
                tanggal_mulai: todayDate,
                tanggal_selesai: todayDate,
                pegawai_ditugaskan: [],
            },

            countByStatus(code) {
                return this.items.filter((item) => item.status_code === code).length;
            },

            toggleStatusFilter(code) {
                this.statusFilter = this.statusFilter === code ? '' : code;
            },

            get filteredItems() {
                const q = this.search.trim().toLowerCase();
                return this.items.filter((item) => {
                    if (this.statusFilter && item.status_code !== this.statusFilter) return false;
                    if (!q) return true;
                    const staff = (item.pegawai_ditugaskan || []).map(p => p.nama + ' ' + p.nip).join(' ').toLowerCase();
                    return (
                        (item.nomor_nota || '').toLowerCase().includes(q) ||
                        (item.pengaju_nama || '').toLowerCase().includes(q) ||
                        (item.pengaju_nip || '').toLowerCase().includes(q) ||
                        (item.hal || '').toLowerCase().includes(q) ||
                        (item.lokasi_dinas || '').toLowerCase().includes(q) ||
                        (item.keperluan || '').toLowerCase().includes(q) ||
                        (item.berkendara || '').toLowerCase().includes(q) ||
                        (item.kepada || '').toLowerCase().includes(q) ||
                        (item.dari || '').toLowerCase().includes(q) ||
                        (item.file_name || '').toLowerCase().includes(q) ||
                        (item.feedback_kepala_tim || '').toLowerCase().includes(q) ||
                        (item.feedback_terakhir || '').toLowerCase().includes(q) ||
                        staff.includes(q)
                    );
                });
            },

            get availableMasterPegawais() {
                const q = this.staffQuery.trim().toLowerCase();
                const cleanQ = q.replace(/[\s.-]/g, '');
                const selectedIds = new Set(this.form.pegawai_ditugaskan.map(p => String(p.pegawai_id)));

                return this.masterPegawais
                    .filter(p => !selectedIds.has(String(p.id)))
                    .filter(p => {
                        if (!q) return true;
                        const cleanNip = (p.nip || '').toLowerCase().replace(/[\s.-]/g, '');
                        return (
                            (p.nama || '').toLowerCase().includes(q) ||
                            (p.nip || '').toLowerCase().includes(q) ||
                            (cleanQ && cleanNip.includes(cleanQ)) ||
                            (p.unit_kerja || '').toLowerCase().includes(q)
                        );
                    });
            },

            openAjukanModal() {
                this.isRevisiMode = false;
                this.editingNotaId = null;
                this.existingFileName = '';
                this.revisiFeedback = '';
                this.staffQuery = '';
                this.staffDropdownOpen = false;
                this.fileSizeError = '';
                if (this.$refs.fileNotaInput) {
                    this.$refs.fileNotaInput.value = '';
                }
                this.form = {
                    nomor_nota: '',
                    tanggal_nota: todayDate,
                    hal: '',
                    lokasi_dinas: '',
                    keperluan: '',
                    berkendara: 'Umum',
                    tanggal_mulai: todayDate,
                    tanggal_selesai: todayDate,
                    pegawai_ditugaskan: this.currentPegawai ? [{
                        pegawai_id: this.currentPegawai.id,
                        nama: this.currentPegawai.nama,
                        nip: this.currentPegawai.nip || '-',
                    }] : [],
                };
                this.modalAjukan = true;
            },

            openRevisiModal(item) {
                this.isRevisiMode = true;
                this.editingNotaId = item.id;
                this.existingFileName = item.file_name || '';
                this.revisiFeedback = item.feedback_terakhir || item.feedback_kepala_tim || '';
                this.staffQuery = '';
                this.staffDropdownOpen = false;
                this.fileSizeError = '';
                if (this.$refs.fileNotaInput) {
                    this.$refs.fileNotaInput.value = '';
                }
                this.form = {
                    nomor_nota: item.nomor_nota || '',
                    tanggal_nota: item.tanggal_nota || todayDate,
                    hal: item.hal || '',
                    lokasi_dinas: item.lokasi_dinas || '',
                    keperluan: item.keperluan || '',
                    berkendara: item.berkendara || 'Umum',
                    tanggal_mulai: item.tanggal_mulai || todayDate,
                    tanggal_selesai: item.tanggal_selesai || item.tanggal_mulai || todayDate,
                    pegawai_ditugaskan: (item.pegawai_ditugaskan || []).map(p => ({
                        pegawai_id: p.pegawai_id,
                        nama: p.nama,
                        nip: p.nip || '-',
                    })),
                };
                this.modalAjukan = true;
            },

            async previewDraftPdf() {
                if (this.previewLoading) return;
                this.previewLoading = true;

                try {
                    const response = await fetch('{{ route('surat-tugas.preview-pdf') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/pdf',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({
                            nomor_nota: this.form.nomor_nota,
                            tanggal_nota: this.form.tanggal_nota,
                            hal: this.form.hal,
                            lokasi_dinas: this.form.lokasi_dinas,
                            keperluan: this.form.keperluan,
                            berkendara: this.form.berkendara,
                            tanggal_mulai: this.form.tanggal_mulai,
                            tanggal_selesai: this.form.tanggal_selesai,
                            pegawai_ditugaskan: (this.form.pegawai_ditugaskan || []).map(p => ({
                                pegawai_id: p.pegawai_id,
                            })),
                        }),
                    });

                    if (!response.ok) {
                        throw new Error('Gagal membuat pratinjau PDF Surat Tugas.');
                    }

                    const rawBlob = await response.blob();
                    const pdfBlob = new Blob([rawBlob], { type: 'application/pdf' });
                    const blobUrl = URL.createObjectURL(pdfBlob);
                    const totalStaff = (this.form.pegawai_ditugaskan || []).length;
                    const sizeNote = 'Ukuran F4 (215 × 330 mm)' + (totalStaff > 1 ? ' • 2 Halaman (Lampiran ' + totalStaff + ' Pegawai)' : ' • 1 Halaman');
                    this.openPreviewModal(blobUrl, 'Preview Surat Tugas (F4)', sizeNote, 'preview-surat-tugas-f4.pdf');
                } catch (err) {
                    alert(err.message || 'Gagal memuat pratinjau PDF Surat Tugas.');
                } finally {
                    this.previewLoading = false;
                }
            },

            validateFileSize(event) {
                this.fileSizeError = '';
                const file = event.target.files?.[0];
                if (file && file.size > this.maxFileMb * 1024 * 1024) {
                    this.fileSizeError = 'Ukuran berkas melebihi batas maksimal ' + this.maxFileMb + ' MB.';
                }
            },

            selectMasterPegawai(pegawai) {
                if (!pegawai) return;
                const exists = this.form.pegawai_ditugaskan.some(p => String(p.pegawai_id) === String(pegawai.id));
                if (!exists) {
                    this.form.pegawai_ditugaskan.push({
                        pegawai_id: pegawai.id,
                        nama: pegawai.nama,
                        nip: pegawai.nip || '-',
                    });
                }
                this.staffQuery = '';
                this.staffDropdownOpen = false;
            },

            removePerson(idx) {
                this.form.pegawai_ditugaskan.splice(idx, 1);
            },

            validateBeforeSubmit(event) {
                if (this.fileSizeError) {
                    event.preventDefault();
                    return;
                }
                if (this.form.tanggal_mulai && this.form.tanggal_selesai && this.form.tanggal_selesai < this.form.tanggal_mulai) {
                    event.preventDefault();
                    alert('Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai.');
                    return;
                }
                if (this.form.pegawai_ditugaskan.length === 0) {
                    event.preventDefault();
                    alert('Tambahkan minimal 1 pegawai yang ditugaskan.');
                }
            },

            openDetailModal(item) {
                this.selectedItem = item;
                this.modalDetail = true;
            },

            confirmDeleteNota(item) {
                const label = item.nomor_nota || item.hal || ('#' + item.id);
                if (confirm('Hapus pengajuan Surat Tugas "' + label + '" beserta berkasnya?')) {
                    const form = document.getElementById('deleteNotaDinasForm');
                    form.action = this.baseNotaUrl + '/' + item.id;
                    form.submit();
                }
            },

            openKopModal() {
                this.kopRendering = false;
                this.kopReady = false;
                this.kopRenderError = '';
                this.kopPreviewThumb = '';
                this.kopDetectedSize = '';
                this.kopDetectedPages = 1;
                this.kopContentTopMm = this.kopTemplate.content_top_mm || 44;
                this.kopContentBottomMm = this.kopTemplate.content_bottom_mm || 22;
                if (this.$refs.kopPdfInput) this.$refs.kopPdfInput.value = '';
                if (this.$refs.kopBgImageInput) this.$refs.kopBgImageInput.value = '';
                this.modalKop = true;
            },

            async onKopPdfSelected(event) {
                this.kopRenderError = '';
                this.kopReady = false;
                this.kopPreviewThumb = '';
                this.kopDetectedSize = '';
                this.kopDetectedPages = 1;
                if (this.$refs.kopBgImageInput) this.$refs.kopBgImageInput.value = '';

                const file = event.target.files?.[0];
                if (!file) return;

                if (file.size > this.maxFileMb * 1024 * 1024) {
                    this.kopRenderError = 'Ukuran file PDF melebihi batas maksimal ' + this.maxFileMb + ' MB.';
                    return;
                }
                if (!file.name.toLowerCase().endsWith('.pdf') && file.type !== 'application/pdf') {
                    this.kopRenderError = 'File template harus berformat PDF (.pdf).';
                    return;
                }

                this.kopRendering = true;
                try {
                    if (typeof window.renderKopPdfToImage !== 'function') {
                        throw new Error('Modul pembaca PDF belum siap. Muat ulang halaman lalu coba kembali.');
                    }
                    const result = await window.renderKopPdfToImage(file);
                    const bgFile = new File([result.blob], 'template-kop-bg.jpg', { type: 'image/jpeg' });
                    const dt = new DataTransfer();
                    dt.items.add(bgFile);
                    if (this.$refs.kopBgImageInput) {
                        this.$refs.kopBgImageInput.files = dt.files;
                    }
                    this.kopPreviewThumb = result.previewDataUrl;
                    this.kopDetectedSize = result.widthMm + ' × ' + result.heightMm + ' mm';
                    this.kopDetectedPages = result.pageCount || 1;
                    this.kopReady = true;
                } catch (err) {
                    this.kopRenderError = err?.message || 'Gagal membaca file PDF Kop Surat. Pastikan file PDF tidak terenkripsi password.';
                } finally {
                    this.kopRendering = false;
                }
            },

            validateKopBeforeSubmit(event) {
                if (this.kopRendering) {
                    event.preventDefault();
                    alert('Tunggu proses pembacaan halaman 1 PDF selesai terlebih dahulu.');
                    return;
                }
                const hasSelectedPdf = this.$refs.kopPdfInput && this.$refs.kopPdfInput.files && this.$refs.kopPdfInput.files.length > 0;
                if ((hasSelectedPdf || !this.kopTemplate.has_custom) && !this.kopReady) {
                    event.preventDefault();
                    alert(this.kopRenderError || 'Silakan pilih file PDF Kop Surat terlebih dahulu.');
                }
            },

            confirmResetKopTemplate() {
                if (confirm('Hapus Template Kop PDF kustom dan kembalikan ke Kop Default bawaan sistem?')) {
                    document.getElementById('resetKopTemplateForm').submit();
                }
            },
        };
    }
</script>
@endpush
