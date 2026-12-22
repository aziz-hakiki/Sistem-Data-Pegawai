@php
    $stageRoles = $stageRoles ?? \App\Models\NotaDinas::stageRoleNames();
@endphp
@extends('layouts.app', ['title' => 'Verifikasi Nota Dinas'])

@section('content')
<div
    x-data="verifikasiNotaDinasApp(@js($pendingItems), @js($historyItems), {{ $stage }}, @js($roleLabel), @js($stageRoles))"
    class="space-y-6 max-w-7xl mx-auto">
    @include('partials.alerts')

    @if(isset($errors) && $errors->any())
    <div
        x-data="{ show: true }"
        x-show="show"
        class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start justify-between shadow-2xs"
        role="alert">
        <div class="space-y-1">
            <p class="font-semibold">Verifikasi gagal diproses:</p>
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
            <div class="flex items-center gap-2.5 flex-wrap mt-0.5">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Verifikasi Nota Dinas</h1>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                    Tahap {{ $stage }} — {{ $roleLabel }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                Periksa kelengkapan surat Nota Dinas, kirim feedback perbaikan bila ada kesalahan penulisan, atau setujui ke tahap berikutnya.
            </p>
        </div>
    </div>

    <!-- Tab Antrean & Riwayat -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 border-b border-slate-200 text-xs font-semibold">
        <button
            type="button"
            @click="activeTab = 'pending'"
            class="flex items-center gap-2 px-4 py-2.5 rounded-t-xl border-b-2 transition cursor-pointer whitespace-nowrap"
            :class="activeTab === 'pending' ? 'border-[#0c6396] text-[#0c6396] bg-white font-bold shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100/60'">
            <span>Menunggu Verifikasi</span>
            <span
                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                :class="activeTab === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600'"
                x-text="pendingItems.length"></span>
        </button>

        <button
            type="button"
            @click="activeTab = 'history'"
            class="flex items-center gap-2 px-4 py-2.5 rounded-t-xl border-b-2 transition cursor-pointer whitespace-nowrap"
            :class="activeTab === 'history' ? 'border-[#0c6396] text-[#0c6396] bg-white font-bold shadow-xs' : 'border-transparent text-slate-500 hover:text-slate-800 hover:bg-slate-100/60'">
            <span>Riwayat Verifikasi</span>
            <span
                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                :class="activeTab === 'history' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-600'"
                x-text="historyItems.length"></span>
        </button>
    </div>

    <!-- Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
        <div class="relative flex-1 min-w-0">
            <input
                type="text"
                x-model="search"
                placeholder="Cari nomor nota, hal, pengaju, kepada, dari, atau nama pegawai..."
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
                title="Hapus pencarian">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Tabel Antrean / Riwayat Verifikasi -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900" x-text="activeTab === 'pending' ? 'Antrean Menunggu Verifikasi (' + roleLabel + ')' : 'Riwayat Verifikasi (' + roleLabel + ')'"></h2>
                <p class="text-[11px] text-slate-400 mt-0.5" x-text="activeTab === 'pending' ? 'Menampilkan seluruh pengajuan Nota Dinas yang sedang menunggu verifikasi pada tahap Anda.' : 'Daftar Nota Dinas yang sudah Anda setujui atau kembalikan untuk revisi.'"></p>
            </div>
            <span class="text-xs font-medium text-slate-500" x-text="filteredItems.length + ' surat'"></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/80 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        <th class="py-3.5 px-4 min-w-[160px]">Nomor & Tanggal</th>
                        <th class="py-3.5 px-4 min-w-[240px]">Hal & Pengaju</th>
                        <th class="py-3.5 px-4 min-w-[170px]">Pegawai Ditugaskan</th>
                        <th class="py-3.5 px-4 min-w-[220px]">Nota Dinas</th>
                        <th class="py-3.5 px-4 min-w-[210px]">Progres Verifikasi</th>
                        <th class="py-3.5 px-4 min-w-[210px]" x-text="activeTab === 'pending' ? 'Status Saat Ini' : 'Keputusan & Feedback'"></th>
                        <th class="py-3.5 px-4 text-center min-w-[130px]">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <template x-for="(item, idx) in filteredItems" :key="item.id">
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-4 text-center text-slate-400 font-medium" x-text="idx + 1"></td>

                            <td class="py-3.5 px-4">
                                <span class="font-sans font-bold text-slate-900 block" x-text="item.nomor_nota || '-'"></span>
                                <span class="text-[11px] text-slate-500 block mt-0.5" x-text="item.tanggal_nota_label"></span>
                            </td>

                            <td class="py-3.5 px-4 max-w-xs">
                                <p class="font-semibold text-slate-900 truncate" :title="item.hal" x-text="item.hal"></p>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="'Pengaju: ' + item.pengaju_nama"></p>
                                <p x-show="item.lokasi_dinas" class="text-[11px] text-slate-400 truncate" x-text="'Lokasi: ' + item.lokasi_dinas"></p>
                                <p x-show="!item.lokasi_dinas && item.dari" class="text-[11px] text-slate-400 truncate" x-text="'Dari: ' + item.dari"></p>
                            </td>

                            <td class="py-3.5 px-4">
                                <span class="text-[11px] text-slate-600 truncate block max-w-[180px]" :title="item.pegawai_ditugaskan.map(p => p.nama).join(', ')" x-text="item.pegawai_ditugaskan.map(p => p.nama).join(', ')"></span>
                            </td>

                            <!-- Tombol Gabungan Ikon + Nama File -->
                            <td class="py-3.5 px-4">
                                <template x-if="item.file_url">
                                    <button
                                        type="button"
                                        @click="openPreviewModal(item.file_url, item.file_name, item.file_size, item.file_name)"
                                        class="inline-flex items-center gap-2 max-w-[220px] px-2.5 py-1.5 rounded-lg border border-[#0e578c]/25 bg-sky-50/80 text-[#0e578c] hover:bg-[#0e578c] hover:text-white hover:border-[#0e578c] text-xs font-medium transition duration-150 shadow-2xs cursor-pointer"
                                        :title="'Lihat ' + item.file_name">
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <span class="truncate" x-text="item.file_name"></span>
                                    </button>
                                </template>
                            </td>

                            <td class="py-3.5 px-4">
                                @include('nota-dinas.partials.progres-stepper')
                            </td>

                            <td class="py-3.5 px-4 whitespace-normal max-w-[240px]">
                                <template x-if="activeTab === 'pending'">
                                    <span
                                        class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold border"
                                        :class="statusBadgeClass(item.status_code)"
                                        x-text="item.status_label"></span>
                                </template>
                                <template x-if="activeTab === 'history'">
                                    <div class="space-y-1">
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold border"
                                            :class="stageStatus(item, stage) === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
                                            x-text="stageStatus(item, stage) === 'approved' ? 'Disetujui (' + stageTime(item, stage) + ')' : 'Ditolak / Revisi (' + stageTime(item, stage) + ')'"></span>
                                        <p x-show="stageNote(item, stage)" class="text-[11px] text-slate-600" x-text="stageNote(item, stage)"></p>
                                    </div>
                                </template>
                            </td>

                            <td class="py-3.5 px-4 text-center">
                                <template x-if="activeTab === 'pending'">
                                    <button
                                        type="button"
                                        @click="openVerifyModal(item)"
                                        class="px-3.5 py-1.5 rounded-lg bg-[#0c6396] hover:bg-[#084c74] text-white font-semibold text-[11px] cursor-pointer shadow-2xs transition">
                                        Verifikasi
                                    </button>
                                </template>
                                <template x-if="activeTab === 'history'">
                                    <button
                                        type="button"
                                        @click="openDetailModal(item)"
                                        class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-semibold text-[11px] cursor-pointer transition">
                                        Detail
                                    </button>
                                </template>
                            </td>
                        </tr>
                    </template>

                    <template x-if="filteredItems.length === 0">
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-400 italic" x-text="activeTab === 'pending' ? 'Tidak ada antrean Nota Dinas yang menunggu verifikasi pada tahap Anda.' : 'Belum ada riwayat verifikasi Nota Dinas.'"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Verifikasi & Kirim Feedback -->
    <div
        x-show="modalVerify"
        x-cloak
        @keydown.escape.window="if (!previewModal.open) { modalVerify = false; }"
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="modalVerify = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                @click.stop
                class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all w-full sm:max-w-xl border border-slate-200">
                <form
                    :action="'/portal/verifikasi-nota-dinas/' + (verifyItem?.id || '')"
                    method="POST">
                    @csrf

                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80 gap-3">
                        <div class="min-w-0">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#0c6396]" x-text="'Verifikasi Tahap ' + stage + ' — ' + roleLabel"></span>
                            <h3 class="text-sm font-bold text-slate-900 mt-0.5 truncate" x-text="(verifyItem?.nomor_nota || '-') + ' • ' + (verifyItem?.hal || '')"></h3>
                        </div>
                        <button type="button" @click="modalVerify = false" class="p-1.5 text-slate-400 hover:text-slate-700 rounded-lg hover:bg-slate-100 cursor-pointer shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-4 max-h-[72vh] overflow-y-auto text-xs text-slate-700">
                        <!-- Ringkasan Surat & File -->
                        <div class="bg-slate-50 rounded-xl border border-slate-200/80 p-3.5 space-y-2.5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Nomor Surat</span>
                                    <span class="font-bold text-slate-900" x-text="verifyItem?.nomor_nota || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Tanggal</span>
                                    <span class="font-semibold text-slate-900" x-text="verifyItem?.tanggal_nota_label"></span>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Perihal</span>
                                    <span class="font-semibold text-slate-900 whitespace-pre-line" x-text="verifyItem?.hal"></span>
                                </div>
                                <template x-if="verifyItem?.lokasi_dinas || verifyItem?.keperluan">
                                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 border-t border-slate-200/70">
                                        <div class="sm:col-span-2">
                                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Lokasi Dinas</span>
                                            <span class="font-semibold text-slate-900 whitespace-pre-line" x-text="verifyItem?.lokasi_dinas || '-'"></span>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Keperluan</span>
                                            <span class="font-semibold text-slate-900 whitespace-pre-line" x-text="verifyItem?.keperluan || '-'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Berkendara</span>
                                            <span class="font-semibold text-slate-900" x-text="verifyItem?.berkendara || 'Umum'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Mulai s/d Selesai</span>
                                            <span class="font-semibold text-slate-900" x-text="verifyItem?.rentang_tanggal_label || '-'"></span>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!verifyItem?.lokasi_dinas && !verifyItem?.keperluan && (verifyItem?.kepada || verifyItem?.dari)">
                                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 border-t border-slate-200/70">
                                        <div>
                                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Kepada</span>
                                            <span class="font-semibold text-slate-900" x-text="verifyItem?.kepada || '-'"></span>
                                        </div>
                                        <div>
                                            <span class="text-[10px] uppercase font-semibold text-slate-400 block">Dari</span>
                                            <span class="font-semibold text-slate-900" x-text="verifyItem?.dari || '-'"></span>
                                        </div>
                                    </div>
                                </template>
                                <div class="sm:col-span-2">
                                    <span class="text-[10px] uppercase font-semibold text-slate-400 block">Pengaju</span>
                                    <span class="font-semibold text-slate-900" x-text="(verifyItem?.pengaju_nama || '-') + ' (NIP. ' + (verifyItem?.pengaju_nip || '-') + ')'"></span>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-slate-200/70 flex items-center justify-between gap-2 flex-wrap">
                                <span class="font-semibold text-[#0c6396] truncate" x-text="verifyItem?.file_name || '-'"></span>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        x-show="verifyItem?.file_url"
                                        @click="openPreviewModal(verifyItem.file_url, verifyItem.file_name, verifyItem.file_size, verifyItem.file_name)"
                                        class="px-3 py-1.5 rounded-lg border border-[#0e578c]/30 bg-white hover:bg-[#0e578c] hover:text-white text-[#0e578c] font-semibold text-[11px] cursor-pointer transition">
                                        Lihat Berkas
                                    </button>
                                    <button
                                        type="button"
                                        x-show="verifyItem?.pdf_url"
                                        @click="openPreviewModal(verifyItem.pdf_url, 'Surat Tugas - ' + verifyItem.nomor_nota, 'Ukuran F4 (215 × 330 mm)', 'surat-tugas-' + verifyItem.id + '.pdf')"
                                        class="px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-700 font-semibold text-[11px] cursor-pointer transition">
                                        PDF Surat Tugas
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Pegawai Ditugaskan -->
                        <div class="bg-white rounded-xl border border-slate-200/80 overflow-hidden">
                            <div class="px-3.5 py-2 bg-slate-50 border-b border-slate-100 font-bold text-[11px] uppercase tracking-wider text-[#0c6396]">
                                Pegawai yang Ditugaskan (<span x-text="verifyItem?.pegawai_ditugaskan?.length || 0"></span> Orang)
                            </div>
                            <table class="w-full text-left text-xs">
                                <tbody class="divide-y divide-slate-100">
                                    <template x-for="(p, idx) in (verifyItem?.pegawai_ditugaskan || [])" :key="idx">
                                        <tr>
                                            <td class="py-2 px-3 w-10 text-center text-slate-400" x-text="idx + 1"></td>
                                            <td class="py-2 px-3 font-semibold text-slate-900" x-text="p.nama"></td>
                                            <td class="py-2 px-3 text-[11px] text-slate-500" x-text="p.nip || '-'"></td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Catatan Tahap Sebelumnya -->
                        <template x-if="(verifyItem?.riwayat || []).some(r => r.status === 'approved')">
                            <div class="space-y-1.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Verifikasi Sebelumnya</p>
                                <template x-for="r in (verifyItem?.riwayat || []).filter(x => x.status === 'approved')" :key="r.tahap">
                                    <div class="p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200/80 text-[11px] flex items-start justify-between gap-2">
                                        <div>
                                            <span class="font-bold text-emerald-800" x-text="r.peran + ' (' + r.verifikator + ')'"></span>
                                            <p x-show="r.catatan" class="text-emerald-700 mt-0.5" x-text="r.catatan"></p>
                                        </div>
                                        <span class="text-emerald-700 shrink-0" x-text="r.waktu"></span>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <!-- Pilihan Keputusan Verifikasi -->
                        <div class="bg-slate-50/80 rounded-xl border border-slate-200/80 p-3.5 space-y-3">
                            <h4 class="font-bold uppercase tracking-wider text-[11px] text-[#0c6396]">Keputusan & Feedback</h4>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <label
                                    class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition bg-white"
                                    :class="verifyDecision === 'approve' ? 'border-emerald-500 ring-2 ring-emerald-100' : 'border-slate-200 hover:border-slate-300'">
                                    <input type="radio" name="keputusan" value="approve" x-model="verifyDecision" class="mt-0.5 accent-emerald-600">
                                    <div>
                                        <span class="font-bold text-emerald-700 block">Setujui</span>
                                        <span class="text-[11px] text-slate-500" x-text="stage === 1 ? ('Lanjut ke ' + stageRoleName(2)) : (stage === 2 ? ('Lanjut ke ' + stageRoleName(3)) : ('Selesai / Disetujui ' + stageRoleName(3)))"></span>
                                    </div>
                                </label>

                                <label
                                    class="flex items-start gap-2.5 p-3 rounded-xl border cursor-pointer transition bg-white"
                                    :class="verifyDecision === 'reject' ? 'border-rose-500 ring-2 ring-rose-100' : 'border-slate-200 hover:border-slate-300'">
                                    <input type="radio" name="keputusan" value="reject" x-model="verifyDecision" class="mt-0.5 accent-rose-600">
                                    <div>
                                        <span class="font-bold text-rose-700 block">Kembalikan / Revisi</span>
                                        <span class="text-[11px] text-slate-500">Kirim feedback ke pembuat Nota Dinas</span>
                                    </div>
                                </label>
                            </div>

                            <div>
                                <label class="block font-semibold mb-1">
                                    Catatan
                                    <span x-show="verifyDecision === 'reject'" class="text-rose-600">* (Wajib diisi untuk revisi)</span>
                                    <span x-show="verifyDecision === 'approve'" class="text-slate-400 font-normal">(Opsional)</span>
                                </label>
                                <textarea
                                    name="catatan"
                                    x-model="verifyNote"
                                    :required="verifyDecision === 'reject'"
                                    rows="3"
                                    placeholder="Tuliskan feedback kesalahan penulisan surat, nomor nota, atau catatan persetujuan..."
                                    class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-sans focus:outline-none focus:ring-2 focus:ring-[#0e578c]"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="px-5 py-3.5 border-t border-slate-100 flex items-center justify-end gap-2 bg-slate-50">
                        <button type="button" @click="modalVerify = false" class="px-4 py-2 rounded-lg border border-slate-200 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-100 cursor-pointer">
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-lg text-white text-xs font-semibold shadow-xs cursor-pointer transition"
                            :class="verifyDecision === 'approve' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
                            x-text="verifyDecision === 'approve' ? 'Setujui & Simpan' : 'Kirim Feedback Revisi'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detail (Tab Riwayat) -->
    <div
        x-show="modalDetail"
        x-cloak
        @keydown.escape.window="if (!previewModal.open) { modalDetail = false; }"
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true">
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity" @click="modalDetail = false"></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div @click.stop class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all w-full sm:max-w-xl border border-slate-200">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/80 gap-3">
                    <div class="min-w-0">
                        <span class="text-[11px] font-bold text-slate-500" x-text="selectedItem?.nomor_nota || '-'"></span>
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
                            <span class="font-bold text-slate-900" x-text="selectedItem?.nomor_nota || '-'"></span>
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
                        <div class="sm:col-span-2 flex items-center justify-between gap-2 pt-1 border-t border-slate-200/70 flex-wrap">
                            <span class="font-semibold text-[#0c6396] truncate" x-text="selectedItem?.file_name || '-'"></span>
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
                                    @click="openPreviewModal(selectedItem.pdf_url, 'Surat Tugas - ' + selectedItem.nomor_nota, 'Ukuran F4 (215 × 330 mm)', 'surat-tugas-' + selectedItem.id + '.pdf')"
                                    class="px-3 py-1.5 rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-700 font-semibold text-[11px] cursor-pointer transition">
                                    PDF Surat Tugas
                                </button>
                            </div>
                        </div>
                    </div>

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

    @include('partials.berkas-preview-modal')
</div>
@endsection

@push('scripts')
@include('nota-dinas.partials.scripts-shared')
<script>
    function verifikasiNotaDinasApp(pendingItems, historyItems, stage, roleLabel, stageRoles = null) {
        return {
            ...createBerkasPreviewState(),
            ...window.createNotaDinasSharedHelpers(stageRoles),
            pendingItems: pendingItems || [],
            historyItems: historyItems || [],
            stage: Number(stage) || 1,
            roleLabel: roleLabel || ((stageRoles && stageRoles[Number(stage) || 1]) || 'Tahap ' + (Number(stage) || 1)),
            activeTab: 'pending',
            search: '',
            modalVerify: false,
            modalDetail: false,
            verifyItem: null,
            selectedItem: null,
            verifyDecision: 'approve',
            verifyNote: '',

            get filteredItems() {
                const list = this.activeTab === 'pending' ? this.pendingItems : this.historyItems;
                const q = this.search.trim().toLowerCase();
                if (!q) return list;

                return list.filter((item) => {
                    const staff = (item.pegawai_ditugaskan || []).map(p => p.nama + ' ' + p.nip).join(' ').toLowerCase();
                    return (
                        (item.nomor_nota || '').toLowerCase().includes(q) ||
                        (item.hal || '').toLowerCase().includes(q) ||
                        (item.pengaju_nama || '').toLowerCase().includes(q) ||
                        (item.kepada || '').toLowerCase().includes(q) ||
                        (item.dari || '').toLowerCase().includes(q) ||
                        staff.includes(q)
                    );
                });
            },

            stageTime(item, stageNum) {
                const entry = (item?.riwayat || []).find(r => Number(r.tahap) === Number(stageNum));
                return entry ? entry.waktu : '-';
            },

            stageNote(item, stageNum) {
                const entry = (item?.riwayat || []).find(r => Number(r.tahap) === Number(stageNum));
                return entry ? entry.catatan : '';
            },

            openVerifyModal(item) {
                this.verifyItem = item;
                this.verifyDecision = 'approve';
                this.verifyNote = '';
                this.modalVerify = true;
            },

            openDetailModal(item) {
                this.selectedItem = item;
                this.modalDetail = true;
            },
        };
    }
</script>
@endpush
