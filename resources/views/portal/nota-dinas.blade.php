@php
$isAdminView = (bool) ($isAdminView ?? false);
$stageRoles = $stageRoles ?? \App\Models\NotaDinas::stageRoleNames();
$baseNotaUrl = $isAdminView ? '/persuratan/nota-dinas' : '/portal/nota-dinas';
$storeNotaRoute = $isAdminView ? route('persuratan.nota-dinas.store') : route('portal.nota-dinas.store');
@endphp
@extends('layouts.app', ['title' => $isAdminView ? 'Monitoring Surat Tugas' : 'Surat Tugas'])

@section('content')
<div
    x-data="portalNotaDinasApp(@js($submissions), @js($masterPegawais), @js($pegawai), {{ $maxFileMb }}, @js($isAdminView), @js($baseNotaUrl), @js($stageRoles))"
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

        <button
            type="button"
            @click="openAjukanModal()"
            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0c6396] hover:bg-[#084c74] text-white text-xs font-semibold shadow-xs transition cursor-pointer self-start sm:self-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
            </svg>
            <span>Ajukan Surat Tugas</span>
        </button>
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
                        <th class="py-3.5 px-4 min-w-[240px]">Hal & Tujuan Surat</th>
                        <th class="py-3.5 px-4 min-w-[180px]">Pegawai Ditugaskan</th>
                        <th class="py-3.5 px-4 min-w-[230px]">Nota Dinas</th>
                        <th class="py-3.5 px-4 min-w-[210px]">Progres Verifikasi</th>
                        <th class="py-3.5 px-4 min-w-[200px]">Status Saat Ini</th>
                        <th class="py-3.5 px-4 min-w-[220px]">Catatan</th>
                        <th class="py-3.5 px-4 text-center min-w-[160px]">Aksi</th>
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
                                <span class="font-sans font-bold text-slate-900 block" x-text="item.nomor_nota"></span>
                                <span class="text-[11px] text-slate-500 block mt-0.5" x-text="item.tanggal_nota_label"></span>
                            </td>

                            <td class="py-3.5 px-4 max-w-xs">
                                <p class="font-semibold text-slate-900 truncate" :title="item.hal" x-text="item.hal"></p>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="'Kepada: ' + item.kepada"></p>
                                <p class="text-[11px] text-slate-400 truncate" x-text="'Dari: ' + item.dari"></p>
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

                            <!-- Feedback Kepala Tim (dan catatan penolakan jika dikembalikan) -->
                            <td class="py-3.5 px-4 whitespace-normal max-w-[260px]">
                                <template x-if="item.feedback_kepala_tim">
                                    <div
                                        class="text-xs leading-relaxed px-2.5 py-1.5 rounded-lg border"
                                        :class="item.status_code === 'ditolak' && (Number(item.rejected_by_stage) === 1 || item.rejected_by_role === stageRoleName(1)) ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-slate-50 text-slate-700 border-slate-200'"
                                        x-text="item.feedback_kepala_tim"></div>
                                </template>
                                <template x-if="!item.feedback_kepala_tim && item.status_code === 'ditolak' && item.rejected_catatan">
                                    <div class="text-xs leading-relaxed px-2.5 py-1.5 rounded-lg border bg-rose-50 text-rose-700 border-rose-200">
                                        <span class="font-semibold" x-text="item.rejected_by_role + ': '"></span>
                                        <span x-text="item.rejected_catatan"></span>
                                    </div>
                                </template>
                                <template x-if="!item.feedback_kepala_tim && !(item.status_code === 'ditolak' && item.rejected_catatan)">
                                    <span class="text-slate-400">-</span>
                                </template>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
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
                            <td colspan="{{ $isAdminView ? 10 : 9 }}" class="py-10 text-center text-slate-400 italic">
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
                        <!-- Atribut Utama Surat -->
                        <div class="bg-slate-50/70 rounded-xl border border-slate-200/80 p-3.5 space-y-3">
                            <h4 class="font-bold uppercase tracking-wider text-[11px] text-[#0c6396]">Atribut Surat Nota Dinas</h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-semibold mb-1">Nomor Nota *</label>
                                    <input type="text" name="nomor_nota" x-model="form.nomor_nota" required placeholder="Contoh: 50/Bag.1/X/2023" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Tanggal *</label>
                                    <input type="date" name="tanggal_nota" x-model="form.tanggal_nota" required class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block font-semibold mb-1">Hal *</label>
                                    <input type="text" name="hal" x-model="form.hal" required placeholder="Contoh: Permohonan Penerbitan Surat Tugas" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Kepada *</label>
                                    <input type="text" name="kepada" x-model="form.kepada" required placeholder="Plt. Kepala Pusat..." class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                </div>
                                <div>
                                    <label class="block font-semibold mb-1">Dari *</label>
                                    <input type="text" name="dari" x-model="form.dari" required placeholder="Contoh: Kepala Bagian Umum" class="w-full px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-sans">
                                </div>

                                <!-- Upload File Nota Dinas (1 Kolom di bawah Kepada) -->
                                <div class="sm:col-span-2">
                                    <div class="flex items-center justify-between mb-1">
                                        <label class="block font-semibold">
                                            Upload File Surat Nota Dinas
                                            <span x-show="!isRevisiMode">*</span>
                                        </label>
                                        <!-- <span class="text-[10px] text-slate-500 font-semibold">PDF / JPG / PNG (Maks. {{ $maxFileMb }} MB)</span> -->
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

                    <div class="px-5 py-3.5 border-t border-slate-100 flex items-center justify-end gap-2 bg-slate-50">
                        <button type="button" @click="modalAjukan = false" class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" :disabled="!!fileSizeError" class="px-5 py-2 rounded-lg bg-[#0c6396] hover:bg-[#084c74] disabled:bg-slate-300 text-white text-xs font-semibold shadow-xs cursor-pointer" x-text="isRevisiMode ? 'Kirim Ulang Revisi' : 'Kirim Nota Dinas'"></button>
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
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Nomor Nota</span>
                            <span class="font-sans font-bold text-slate-900" x-text="selectedItem?.nomor_nota"></span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Tanggal</span>
                            <span class="font-semibold text-slate-900" x-text="selectedItem?.tanggal_nota_label"></span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Kepada</span>
                            <span class="font-semibold text-slate-900" x-text="selectedItem?.kepada"></span>
                        </div>
                        <div>
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Dari</span>
                            <span class="font-semibold text-slate-900" x-text="selectedItem?.dari"></span>
                        </div>
                        @if($isAdminView)
                        <div class="sm:col-span-2 pt-1 border-t border-slate-200/70">
                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Pengaju</span>
                            <span class="font-semibold text-slate-900" x-text="(selectedItem?.pengaju_nama || '-') + ' (NIP. ' + (selectedItem?.pengaju_nip || '-') + ')'"></span>
                            <span class="text-[11px] text-slate-500 block mt-0.5" x-text="'Diajukan pada: ' + (selectedItem?.uploaded_at || '-')"></span>
                        </div>
                        @endif
                        <div class="sm:col-span-2 flex items-center justify-between gap-2 pt-1 border-t border-slate-200/70">
                            <div class="min-w-0">
                                <span class="text-[10px] uppercase font-semibold text-slate-400 block">Berkas Nota Dinas</span>
                                <span class="font-semibold text-[#0c6396] break-all" x-text="selectedItem?.file_name || '-'"></span>
                            </div>
                            <button
                                type="button"
                                x-show="selectedItem?.file_url"
                                @click="openPreviewModal(selectedItem.file_url, selectedItem.file_name, selectedItem.file_size, selectedItem.file_name)"
                                class="px-3 py-1.5 rounded-lg border border-[#0e578c]/30 bg-sky-50 hover:bg-[#0e578c] hover:text-white text-[#0e578c] font-semibold text-[11px] cursor-pointer shrink-0 transition">
                                Lihat File
                            </button>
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

    @include('partials.berkas-preview-modal')
</div>
@endsection

@push('scripts')
@include('nota-dinas.partials.scripts-shared')
<script>
    function portalNotaDinasApp(initialItems, masterPegawais, currentPegawai, maxFileMb = 10, isAdminView = false, baseNotaUrl = '/portal/nota-dinas', stageRoles = null) {
        const todayDate = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);

        return {
            ...createBerkasPreviewState(),
            ...window.createNotaDinasSharedHelpers(stageRoles),
            items: initialItems || [],
            masterPegawais: masterPegawais || [],
            currentPegawai: currentPegawai || null,
            maxFileMb: maxFileMb,
            isAdminView: Boolean(isAdminView),
            baseNotaUrl: baseNotaUrl || '/portal/nota-dinas',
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
            form: {
                nomor_nota: '',
                tanggal_nota: todayDate,
                hal: 'Permohonan Penerbitan Surat Tugas',
                kepada: 'Kepala Pusat Pengembangan SDM Aparatur Perhubungan',
                dari: currentPegawai?.unit_kerja ? ('Kepala ' + currentPegawai.unit_kerja) : 'Kepala Bagian Umum',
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
                    hal: 'Permohonan Penerbitan Surat Tugas',
                    kepada: 'Kepala Pusat Pengembangan SDM Aparatur Perhubungan',
                    dari: this.currentPegawai?.unit_kerja ? ('Kepala ' + this.currentPegawai.unit_kerja) : 'Kepala Bagian Umum',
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
                    kepada: item.kepada || '',
                    dari: item.dari || '',
                    pegawai_ditugaskan: (item.pegawai_ditugaskan || []).map(p => ({
                        pegawai_id: p.pegawai_id,
                        nama: p.nama,
                        nip: p.nip || '-',
                    })),
                };
                this.modalAjukan = true;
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
                if (confirm('Hapus pengajuan Nota Dinas "' + item.nomor_nota + '" beserta berkasnya?')) {
                    const form = document.getElementById('deleteNotaDinasForm');
                    form.action = this.baseNotaUrl + '/' + item.id;
                    form.submit();
                }
            },
        };
    }
</script>
@endpush
