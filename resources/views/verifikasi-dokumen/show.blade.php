@extends('layouts.app', ['title' => 'Berkas Dokumen - ' . $pegawai->nama])

@section('content')
<div
    x-data="verifikasiDokumenShowManager(@js($tablePayloads), {{ $tables->first() ? $tables->first()->id : 'null' }}, '{{ rtrim(asset('storage'), '/') }}', {{ $maxFileMb }})"
    class="space-y-6 max-w-7xl mx-auto">
    <!-- Flash Messages (Sukses / Error) -->
    @include('partials.alerts')

    @if(isset($errors) && $errors->any())
    <div
        x-data="{ show: true }"
        x-show="show"
        class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start justify-between shadow-2xs"
        role="alert">
        <div class="space-y-1">
            <p class="font-semibold">Gagal memperbarui dokumen:</p>
            @foreach($errors->all() as $err)
            <p>• {{ $err }}</p>
            @endforeach
        </div>
        <button type="button" @click="show = false" class="text-rose-500 hover:text-rose-700 text-xs cursor-pointer p-1">✕</button>
    </div>
    @endif

    <!-- Breadcrumb & Navigasi Kembali -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('verifikasi-dokumen.index') }}" class="hover:text-[#0e578c] transition flex items-center gap-1 font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>Kembali ke Daftar Pegawai</span>
            </a>
            <span>/</span>
            <span class="text-slate-800 font-semibold truncate max-w-[200px]">{{ $pegawai->nama }}</span>
        </div>

        <a
            href="{{ route('verifikasi-dokumen.index') }}"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold shadow-2xs transition self-start sm:self-auto cursor-pointer">
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span>Daftar Pegawai</span>
        </a>
    </div>

    <!-- Header Dokumen Pegawai -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center font-bold text-lg shrink-0 border border-[#0e578c]/20">
                {{ strtoupper(substr($pegawai->nama, 0, 2)) }}
            </div>
            <div>
                <h1 class="text-lg font-bold text-slate-900 tracking-tight">{{ $pegawai->nama }}</h1>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 mt-0.5">
                    <span>NIP: <strong class="text-slate-700 font-medium">{{ $pegawai->nip ?? '-' }}</strong></span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-auto">
            <span class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-semibold">
                <svg class="w-4 h-4 text-[#0e578c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Total {{ $totalFilesCount }} Berkas</span>
            </span>
        </div>
    </div>

    <!-- Filter & Toolbar Pencarian Dokumen Pegawai -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div class="relative flex-1">
            <input
                type="text"
                x-model="search"
                placeholder="Cari nama tabel, nama dokumen, deskripsi, atau berkas..."
                class="w-full pl-9 pr-8 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition shadow-2xs h-10">
            <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <button
                type="button"
                x-show="search"
                @click="search = ''"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5 cursor-pointer"
                title="Hapus pencarian">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <button
            type="button"
            @click="openAddModal()"
            @if($tables->isEmpty()) disabled @endif
            class="h-10 px-5 bg-[#0e578c] hover:bg-[#0b4670] disabled:bg-slate-300 text-white text-xs font-semibold rounded-xl shadow-xs hover:shadow transition duration-150 inline-flex items-center justify-center gap-1.5 cursor-pointer shrink-0"
            >
            <span class="text-base font-bold leading-none">+</span>
            <span>Tambah Dokumen</span>
        </button>
    </div>

    <!-- Tabel Data Dokumen Pegawai -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Daftar Berkas Dokumen</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">Daftar berkas dokumen khusus milik <strong>{{ $pegawai->nama }}</strong> per kategori tabel.</p>
            </div>
            <span class="text-xs text-slate-500 font-medium">Total: {{ $tables->count() }} Tabel ({{ $totalFilesCount }} Berkas)</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/75 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        <th class="py-3.5 px-4 min-w-[180px]">Kategori / Tabel</th>
                        <th class="py-3.5 px-4 min-w-[180px]">Nama Dokumen</th>
                        <th class="py-3.5 px-4 min-w-[240px]">Deskripsi</th>
                        <th class="py-3.5 px-4 min-w-[260px]">Berkas Dokumen</th>
                        <th colspan="2" class="py-3.5 px-4 text-center w-24">Aksi</th>
                    </tr>
                </thead>

                @forelse($tables as $tableIdx => $table)
                @php
                $tableRows = $rowsByTable->get($table->id) ?? collect();
                $namaCol = $table->getNamaDokumenColumn();
                $deskripsiCol = $table->getDeskripsiColumn();
                $fileCol = $table->getFileColumn();
                $docOptionsCount = count($table->getDocumentNames());
                $rowCount = $tableRows->count();
                @endphp

                <tbody
                    x-show="!search || $el.innerText.toLowerCase().includes(search.toLowerCase())"
                    class="text-slate-700 {{ $tableIdx > 0 ? 'border-t border-slate-200' : '' }} hover:bg-slate-50/40 transition">
                    @if($rowCount > 0)
                    @foreach($tableRows as $subIdx => $r)
                    @php
                    $vals = is_array($r->values) ? $r->values : [];
                    $valNamaDok = $namaCol && !empty($vals[$namaCol->id])
                    ? (is_array($vals[$namaCol->id]) ? implode(', ', $vals[$namaCol->id]) : (string) $vals[$namaCol->id])
                    : '-';
                    $valDeskripsi = $deskripsiCol && isset($vals[$deskripsiCol->id]) && trim((string) $vals[$deskripsiCol->id]) !== ''
                    ? (string) $vals[$deskripsiCol->id]
                    : '-';
                    $rowFiles = $fileCol ? \App\Models\DynamicTableRow::extractFilesList($vals[$fileCol->id] ?? null) : [];
                    $subRowClass = 'py-4' . ($subIdx > 0 ? ' border-t border-slate-200' : '');
                    @endphp
                    <tr>
                        @if($subIdx === 0)
                        <!-- 1. No (1 per Kategori / Tabel) -->
                        <td rowspan="{{ $rowCount }}" class="py-4 px-4 text-center text-slate-400 font-medium align-top">
                            {{ $tableIdx + 1 }}
                        </td>

                        <!-- 2. Kategori / Tabel Dokumen (1 per Kategori / Tabel) -->
                        <td rowspan="{{ $rowCount }}" class="py-4 px-4 align-top">
                            <div class="font-semibold text-slate-800 text-xs tracking-tight">
                                {{ $table->nama }}
                            </div>
                            @if($table->deskripsi)
                            <div class="text-[11px] text-slate-400 truncate max-w-[200px] mt-0.5" title="{{ $table->deskripsi }}">
                                {{ $table->deskripsi }}
                            </div>
                            @endif
                        </td>
                        @endif

                        <!-- 3. Nama Dokumen -->
                        <td class="p-0 align-top">
                            <div class="px-4 {{ $subRowClass }}">
                                <div class="font-medium text-slate-800 text-xs leading-8">
                                    {{ $valNamaDok }}
                                </div>
                            </div>
                        </td>

                        <!-- 4. Deskripsi -->
                        <td class="p-0 align-top" style="white-space: normal; word-wrap: break-word; min-width: 240px; max-width: 442px;">
                            <div class="px-4 {{ $subRowClass }}">
                                <div
                                    class="text-xs text-slate-600 text-justify whitespace-normal break-words leading-relaxed pt-1.5"
                                    style="width: 100%; max-width: 410px; white-space: normal; word-wrap: break-word; overflow-wrap: anywhere; text-align: justify;">
                                    {!! nl2br(e($valDeskripsi)) !!}
                                </div>
                            </div>
                        </td>

                        <!-- 5. Berkas Dokumen -->
                        <td class="p-0 pr-4 align-top">
                            <div class="w-full max-w-[316px] pl-4 {{ $subRowClass }}">
                                @include('partials.berkas-list', ['files' => $rowFiles])
                            </div>
                        </td>

                        @if($subIdx === 0)
                        <!-- 6a. Tombol Edit (1 per Kategori / Tabel, Icon-only) -->
                        <td rowspan="{{ $rowCount }}" class="py-4 pl-4 pr-1 text-center align-top w-10">
                            <button
                                type="button"
                                @click="openEditTable({{ $table->id }})"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-[#0e578c]/30 text-[#0e578c] bg-sky-50 hover:bg-sky-100 hover:text-[#0b4670] transition duration-150 cursor-pointer shadow-2xs"
                                title="Edit {{ $table->nama }}"
                                aria-label="Edit {{ $table->nama }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </button>
                        </td>
                        @endif

                        <!-- 6b. Tombol Hapus (Sejajar per Nama Dokumen, Icon-only dengan Pop-up Konfirmasi) -->
                        <td class="py-4 pl-1 pr-4 text-center align-top w-10">
                            @php
                            $firstFileName = !empty($rowFiles) ? \App\Models\DynamicTableRow::resolveFileDisplayName($rowFiles[0]) : '';
                            @endphp
                            <button
                                type="button"
                                @click="confirmDeleteRow({{ Js::from(route('verifikasi-dokumen.destroy', $r->id)) }}, {{ Js::from($valNamaDok) }}, {{ Js::from($firstFileName) }})"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-rose-200 text-rose-600 bg-rose-50 hover:bg-rose-100 hover:text-rose-700 transition duration-150 cursor-pointer shadow-2xs"
                                title="Hapus {{ $valNamaDok }}"
                                aria-label="Hapus {{ $valNamaDok }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                    @else
                    <tr>
                        <td class="py-4 px-4 text-center text-slate-400 font-medium align-top">
                            {{ $tableIdx + 1 }}
                        </td>
                        <td class="py-4 px-4 align-top">
                            <div class="font-semibold text-slate-800 text-xs tracking-tight">
                                {{ $table->nama }}
                            </div>
                            <div class="text-[11px] text-slate-400 mt-0.5">
                                {{ $docOptionsCount }} pilihan dokumen tersedia
                            </div>
                        </td>
                        <td class="py-4 px-4 align-top text-slate-400 italic">-</td>
                        <td class="py-4 px-4 align-top text-slate-400">-</td>
                        <td class="py-4 px-4 align-top">
                            <span class="text-slate-400 italic text-[11px]">Belum ada berkas</span>
                        </td>
                        <td colspan="2" class="py-4 px-4 text-center align-top">
                            <button
                                type="button"
                                @click="openAddModal({{ $table->id }})"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-[#0e578c]/30 text-[#0e578c] bg-sky-50 hover:bg-sky-100 hover:text-[#0b4670] transition duration-150 cursor-pointer shadow-2xs"
                                title="Tambah dokumen {{ $table->nama }}"
                                aria-label="Tambah dokumen {{ $table->nama }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                </svg>
                            </button>
                        </td>
                    </tr>
                    @endif
                </tbody>
                @empty
                <tbody>
                    <tr>
                        <td colspan="7" class="py-12 text-center text-slate-400">
                            <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <p class="font-medium text-slate-600">Belum ada kategori dokumen yang tersedia.</p>
                        </td>
                    </tr>
                </tbody>
                @endforelse
            </table>
        </div>

        <div class="px-6 py-3.5 bg-slate-50/50 border-t border-slate-100 text-xs text-slate-500">
            Menampilkan {{ $tables->count() }} kategori tabel, {{ $totalFilesCount }} berkas
        </div>
    </div>

    @include('partials.berkas-preview-modal')

    <!-- ======================================================== -->
    <!-- MODAL POP-UP TAMBAH / EDIT DOKUMEN PEGAWAI (ADMIN)       -->
    <!-- ======================================================== -->
    <div
        x-show="openEditModalFlag"
        x-cloak
        @keydown.escape.window="if (!previewModal.open) { openEditModalFlag = false; }"
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true">
        <!-- Backdrop -->
        <div
            x-show="openEditModalFlag"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity"
            @click="openEditModalFlag = false"></div>

        <!-- Konten Dialog Modal -->
        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
            <div
                x-show="openEditModalFlag"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-xl border border-slate-200">
                <!-- Header Modal -->
                <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900" x-text="modalMode === 'edit' ? 'Edit Dokumen Pegawai' : 'Tambah Dokumen Pegawai'"></h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            <span class="font-semibold text-[#0e578c]" x-text="currentTable()?.table_nama || ''"></span> — {{ $pegawai->nama }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="openEditModalFlag = false"
                        class="text-slate-400 hover:text-slate-600 rounded-lg p-1.5 hover:bg-slate-100 transition cursor-pointer"
                        title="Tutup">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Form Edit / Tambah Dokumen -->
                <form x-ref="editForm" action="{{ route('verifikasi-dokumen.update', $pegawai->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="row_id" :value="editRowId || ''">

                    <div class="p-6 space-y-4 max-h-[70vh] overflow-y-auto">
                        <!-- 1. Kategori / Tabel -->
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                                Kategori / Tabel Dokumen <span class="text-rose-500">*</span>
                            </label>
                            <select
                                name="dynamic_table_id"
                                x-model="editTableId"
                                @change="onTableChange()"
                                required
                                class="w-full h-10 px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 transition">
                                @foreach($tables as $t)
                                <option value="{{ $t->id }}">{{ $t->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 2. Dropdown Nama Dokumen -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700">
                                Nama Dokumen <span class="text-rose-500 font-bold">*</span>
                            </label>
                            <select
                                :name="currentNamaColId() ? ('kolom[' + currentNamaColId() + ']') : ''"
                                x-model="editNamaDokumen"
                                @change="onNamaDokumenChange()"
                                required
                                :disabled="!currentNamaColId() || currentOptions().length === 0"
                                class="w-full h-10 px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 transition shadow-2xs">
                                <option value="">-- Pilih Nama Dokumen --</option>
                                <template x-for="opt in currentOptions()" :key="modalMode + '-' + editTableId + '-' + opt">
                                    <option :value="opt" :selected="opt === editNamaDokumen" x-text="opt"></option>
                                </template>
                            </select>
                            <p x-show="(currentTable()?.options || []).length === 0" class="text-[11px] text-amber-600">
                                Belum ada daftar nama dokumen pada tabel ini. Atur melalui menu Administrasi.
                            </p>
                            <p x-show="modalMode === 'edit' && (currentTable()?.options || []).length > 0 && currentOptions().length === 0" class="text-[11px] text-amber-600">
                                Belum ada dokumen yang diunggah pada tabel ini. Gunakan tombol + Tambah Dokumen untuk mengisi dokumen baru.
                            </p>
                            <p x-show="modalMode === 'add' && editRowId" class="text-[11px] text-[#0e578c] font-medium">
                                Nama dokumen ini sudah memiliki berkas — berkas baru akan ditambahkan ke daftar berkas dokumen ini.
                            </p>
                            <p x-show="modalMode === 'edit' && editRowId" class="text-[11px] text-[#0e578c] font-medium">
                                Menampilkan dokumen yang sudah tersimpan — pilih nama dokumen lain di dropdown untuk mengedit dokumen lainnya.
                            </p>
                        </div>

                        <!-- 3. Deskripsi (Statik) -->
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-700">
                                Deskripsi
                            </label>
                            <textarea
                                :name="currentDeskripsiColId() ? ('kolom[' + currentDeskripsiColId() + ']') : ''"
                                x-model="editDeskripsi"
                                :disabled="!currentDeskripsiColId()"
                                rows="3"
                                placeholder="Masukkan deskripsi dokumen..."
                                class="w-full px-3 py-2 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 transition shadow-2xs"></textarea>
                        </div>

                        <!-- 4. File (Statik Maks 10 MB, Bertambah Saat Edit) -->
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between">
                                <label class="block text-xs font-semibold text-slate-700">
                                    File
                                </label>
                                <span x-show="modalMode === 'add'" class="text-[10px] text-slate-500 font-semibold">Maks. {{ $maxFileMb }} MB</span>
                            </div>

                            <!-- Berkas Terunggah Saat Ini (Dengan Rename, Preview Icon & Tombol Hapus) -->
                            <template x-if="editFiles.length > 0">
                                <div class="space-y-2 mb-3">
                                    <p class="text-[11px] font-medium text-slate-500">Berkas terunggah saat ini:</p>
                                    <template x-for="(file, idx) in editFiles" :key="file.file_path + '-' + idx">
                                        <div
                                            class="flex items-center justify-between gap-2.5 px-3 py-2 rounded-lg border transition duration-150"
                                            :class="file.markedForDelete ? 'border-rose-200 bg-rose-50/70' : 'border-slate-200/90 bg-slate-50/70'">
                                            <div class="min-w-0 flex-1 space-y-1">
                                                <input
                                                    type="hidden"
                                                    :name="currentFileColId() ? ('existing_file_paths[' + currentFileColId() + '][' + idx + ']') : ''"
                                                    :value="file.file_path"
                                                    :disabled="!currentFileColId()">
                                                <input
                                                    type="text"
                                                    :name="currentFileColId() ? ('existing_file_names[' + currentFileColId() + '][' + idx + ']') : ''"
                                                    x-model="file.custom_name"
                                                    :disabled="!currentFileColId() || file.markedForDelete"
                                                    maxlength="255"
                                                    :placeholder="file.original_name"
                                                    class="w-full h-8 px-2.5 text-xs rounded-md border border-slate-200 bg-white text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition"
                                                    :class="file.markedForDelete ? 'line-through text-rose-500 bg-rose-50/50' : ''">
                                                <!-- <div class="flex items-center gap-2 text-[10px]">
                                                    <span class="text-slate-400 truncate" :title="file.original_name" x-text="'File: ' + file.original_name"></span>
                                                    <span x-show="file.file_size" class="text-slate-400 shrink-0" x-text="'(' + file.file_size + ')'"></span>
                                                    <span x-show="file.markedForDelete" class="font-semibold text-rose-600 shrink-0">Akan dihapus saat disimpan</span>
                                                </div> -->
                                            </div>

                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button
                                                    type="button"
                                                    @click="openPreviewModal(storageBaseUrl + '/' + file.file_path, file.custom_name || file.original_name, file.file_size || '', file.original_name)"
                                                    class="w-8 h-8 rounded-lg border border-[#0e578c]/25 bg-sky-50/80 text-[#0e578c] hover:bg-[#0e578c] hover:text-white hover:border-[#0e578c] flex items-center justify-center transition cursor-pointer"
                                                    :title="'Lihat ' + (file.custom_name || file.original_name)">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                    </svg>
                                                </button>

                                                <button
                                                    type="button"
                                                    @click="file.markedForDelete = !file.markedForDelete"
                                                    class="w-8 h-8 inline-flex items-center justify-center rounded-lg border transition cursor-pointer"
                                                    :class="file.markedForDelete ? 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100' : 'border-rose-200 bg-rose-50 text-rose-600 hover:bg-rose-100'"
                                                    :title="file.markedForDelete ? 'Batalkan hapus berkas' : 'Hapus berkas ini'">
                                                    <svg x-show="!file.markedForDelete" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                    <svg x-show="file.markedForDelete" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                                    </svg>
                                                </button>
                                            </div>

                                            <input
                                                type="hidden"
                                                :name="currentFileColId() ? ('remove_files[' + currentFileColId() + '][]') : ''"
                                                :value="file.file_path"
                                                :disabled="!currentFileColId() || !file.markedForDelete">
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <p x-show="modalMode === 'edit' && editFiles.length === 0" class="text-[11px] text-slate-400 italic">
                                Belum ada berkas terunggah untuk dokumen ini.
                            </p>

                            <!-- Input Nama File (Kiri) & Choose File (Kanan) Hanya Saat Tambah Dokumen -->
                            <template x-if="modalMode === 'add'">
                                <div class="space-y-1.5">
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 items-end">
                                        <div>
                                            <label class="block text-[11px] font-medium text-slate-600 mb-1">
                                                Nama File <span class="text-slate-400 font-normal">(opsional)</span>
                                            </label>
                                            <input
                                                type="text"
                                                :name="currentFileColId() ? ('kolom_file_name_' + currentFileColId()) : ''"
                                                x-model="newFileName"
                                                :disabled="!currentFileColId()"
                                                maxlength="255"
                                                placeholder="Masukkan nama file (opsional)..."
                                                class="w-full h-10 px-3 text-xs rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 placeholder:text-slate-400 transition shadow-2xs">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-medium text-slate-600 mb-1">
                                                Pilih Berkas
                                            </label>
                                            <div class="relative w-full h-10 flex items-center px-2.5 border border-slate-300 rounded-lg bg-white shadow-2xs focus-within:ring-2 focus-within:ring-[#0e578c] focus-within:border-transparent transition">
                                                <input
                                                    type="file"
                                                    :name="currentFileColId() ? ('kolom_file_' + currentFileColId()) : ''"
                                                    :disabled="!currentFileColId()"
                                                    @change="validateFileSize($event)"
                                                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                                    class="w-full text-xs text-slate-600 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-[#0e578c]/10 file:text-[#0e578c] hover:file:bg-[#0e578c]/20 file:cursor-pointer cursor-pointer focus:outline-none">
                                            </div>
                                        </div>
                                    </div>
                                    <p x-show="fileSizeError" x-text="fileSizeError" class="text-[11px] font-semibold text-rose-600"></p>
                                    <p class="text-[11px] text-slate-400">Pilih 1 berkas (PDF, JPG, PNG, DOC/DOCX, XLS/XLSX, maks. {{ $maxFileMb }} MB). Jika Nama File dikosongkan, otomatis memakai nama asli file yang diunggah.</p>
                                </div>
                            </template>
                        </div>
                    </div>

                    <!-- Footer Tombol Modal -->
                    <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button
                            type="button"
                            @click="openEditModalFlag = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 transition cursor-pointer">
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!editNamaDokumen || currentOptions().length === 0"
                            class="px-5 py-2 bg-[#0e578c] hover:bg-[#0b4670] disabled:bg-slate-300 text-white text-xs font-semibold rounded-lg shadow-xs hover:shadow transition inline-flex items-center gap-1.5 cursor-pointer">
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL POP-UP KONFIRMASI HAPUS DOKUMEN / FILE (ADMIN)     -->
    <!-- ======================================================== -->
    <div
        x-show="openDeleteModalFlag"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
        @keydown.escape.window="if (!previewModal.open) { openDeleteModalFlag = false; }"
        role="dialog"
        aria-modal="true">
        <div
            @click.away="openDeleteModalFlag = false"
            class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-100 text-left relative z-10">
            <div class="flex items-start gap-4">
                <div class="p-2.5 rounded-full bg-rose-100 text-rose-600 shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800">
                        Apakah file dokumen ini mau dihapus?
                    </h3>
                    <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                        Dokumen "<strong class="text-slate-700" x-text="deleteTarget.namaDokumen"></strong>"<span x-show="deleteTarget.fileName"> (file: <strong class="text-slate-700" x-text="deleteTarget.fileName"></strong>)</span> akan dihapus secara permanen.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    @click="openDeleteModalFlag = false"
                    class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition cursor-pointer">
                    Batal
                </button>
                <form :action="deleteTarget.action" method="POST">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="px-4 py-2 text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-xs transition cursor-pointer">
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function verifikasiDokumenShowManager(tablePayloads, defaultTableId, storageBaseUrl, maxFileMb) {
        return {
            ...createBerkasPreviewState(),
            search: '',
            tablePayloads: tablePayloads || {},
            defaultTableId: defaultTableId,
            storageBaseUrl: storageBaseUrl || '',
            maxFileMb: maxFileMb || 10,
            openEditModalFlag: false,
            modalMode: 'add',
            openDeleteModalFlag: false,
            deleteTarget: {
                action: '',
                namaDokumen: '',
                fileName: '',
            },
            editTableId: defaultTableId,
            editRowId: null,
            editNamaDokumen: '',
            editDeskripsi: '',
            editFiles: [],
            newFileName: '',
            fileSizeError: '',

            confirmDeleteRow(actionUrl, namaDokumen, fileName = '') {
                this.deleteTarget.action = actionUrl;
                this.deleteTarget.namaDokumen = namaDokumen || '';
                this.deleteTarget.fileName = fileName || '';
                this.openDeleteModalFlag = true;
            },

            currentTable() {
                return this.tablePayloads[this.editTableId] || null;
            },

            currentNamaColId() {
                return this.currentTable()?.nama_col_id || null;
            },

            currentDeskripsiColId() {
                return this.currentTable()?.deskripsi_col_id || null;
            },

            currentFileColId() {
                return this.currentTable()?.file_col_id || null;
            },

            currentOptions() {
                const tbl = this.currentTable();
                if (!tbl) return [];
                const allOpts = Array.isArray(tbl.options) ? tbl.options : [];
                const filledMap = tbl.rows_by_doc || {};

                if (this.modalMode === 'edit') {
                    const filledInOrder = allOpts.filter(opt => Boolean(filledMap[opt]));
                    for (const key of Object.keys(filledMap)) {
                        if (!filledInOrder.includes(key)) {
                            filledInOrder.push(key);
                        }
                    }
                    return filledInOrder;
                }

                const addOpts = [...allOpts];
                if (this.editNamaDokumen && !addOpts.includes(this.editNamaDokumen)) {
                    addOpts.push(this.editNamaDokumen);
                }
                return addOpts;
            },

            resetFileInputs() {
                this.fileSizeError = '';
                this.newFileName = '';
                this.$nextTick(() => {
                    if (this.$refs.editForm) {
                        this.$refs.editForm.querySelectorAll('input[type="file"]').forEach(el => {
                            el.value = '';
                        });
                    }
                });
            },

            openAddModal(tableId = null) {
                this.modalMode = 'add';
                this.editTableId = tableId || this.defaultTableId;
                this.editRowId = null;
                this.editNamaDokumen = '';
                this.editDeskripsi = '';
                this.editFiles = [];
                this.openEditModalFlag = true;
                this.resetFileInputs();
            },

            openEditTable(tableId) {
                this.modalMode = 'edit';
                this.editTableId = tableId;
                const tbl = this.tablePayloads[tableId] || null;
                this.openEditModalFlag = true;
                this.$nextTick(() => {
                    const firstDoc = tbl?.first_doc_name || this.currentOptions()[0] || '';
                    this.editNamaDokumen = firstDoc;
                    this.loadExistingForSelectedDoc();
                    this.resetFileInputs();
                });
            },

            onTableChange() {
                if (this.modalMode === 'edit') {
                    const tbl = this.currentTable();
                    this.$nextTick(() => {
                        const firstDoc = tbl?.first_doc_name || this.currentOptions()[0] || '';
                        this.editNamaDokumen = firstDoc;
                        this.loadExistingForSelectedDoc();
                        this.resetFileInputs();
                    });
                    return;
                }

                this.editRowId = null;
                this.editNamaDokumen = '';
                this.editDeskripsi = '';
                this.editFiles = [];
                this.resetFileInputs();
            },

            onNamaDokumenChange() {
                this.loadExistingForSelectedDoc();
                this.resetFileInputs();
            },

            loadExistingForSelectedDoc() {
                const tbl = this.currentTable();
                const existing = tbl && tbl.rows_by_doc ? tbl.rows_by_doc[this.editNamaDokumen] : null;
                if (existing) {
                    this.editRowId = existing.row_id;
                    this.editDeskripsi = existing.deskripsi || '';
                    this.editFiles = JSON.parse(JSON.stringify(existing.files || []));
                } else {
                    this.editRowId = null;
                    this.editDeskripsi = '';
                    this.editFiles = [];
                }
            },

            validateFileSize(event) {
                const maxBytes = this.maxFileMb * 1024 * 1024;
                const files = event.target.files || [];
                for (const file of files) {
                    if (file.size > maxBytes) {
                        this.fileSizeError = `Ukuran berkas "${file.name}" melebihi batas maksimal ${this.maxFileMb} MB.`;
                        event.target.value = '';
                        return;
                    }
                }
                this.fileSizeError = '';
            }
        };
    }
</script>
@endpush
