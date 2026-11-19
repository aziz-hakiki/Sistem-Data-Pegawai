@extends('layouts.app', ['title' => 'Dokumen Pegawai'])

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">

    <!-- Flash Messages (Sukses / Error) -->
    @include('partials.alerts')

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dokumen Pegawai</h1>
            <p class="text-xs text-slate-500 mt-1">Unggah dan kelola berkas atau kelengkapan data kepegawaian Anda.</p>
        </div>

        @if(Auth::user()->isAdmin() && isset($allPegawais) && $allPegawais->isNotEmpty())
            <!-- Filter Pilih Pegawai untuk Admin -->
            <form method="GET" action="{{ route('portal.dokumen') }}" class="flex items-center gap-2">
                @if(request('tabel_id'))
                    <input type="hidden" name="tabel_id" value="{{ request('tabel_id') }}">
                @endif
                <label for="pegawai_id" class="text-xs font-semibold text-slate-600 whitespace-nowrap">Pilih Pegawai:</label>
                <select 
                    name="pegawai_id" 
                    id="pegawai_id" 
                    onchange="this.form.submit()"
                    class="text-xs px-3 py-2 bg-white border border-slate-300 rounded-lg text-slate-800 shadow-2xs focus:ring-2 focus:ring-[#0e578c] focus:outline-none"
                >
                    @foreach($allPegawais as $p)
                        <option value="{{ $p->id }}" {{ (optional($targetPegawai)->id === $p->id) ? 'selected' : '' }}>
                            {{ $p->nama }} ({{ $p->nip }})
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if($tables->isEmpty())
        <!-- State Jika Belum Ada Tabel User yang Dikonfigurasi -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-xs">
            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <h3 class="text-base font-bold text-slate-800">Belum Ada Formulir Dokumen</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                Administrator belum mengaktifkan tabel dokumen dinamis di menu Tabel User. Silakan hubungi admin kepegawaian.
            </p>
        </div>
    @else
        <!-- Card Utama Dokumen Pegawai (Satu Card Tunggal) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <!-- Header Card Utama -->
            <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-[#0e578c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Kelengkapan Berkas & Dokumen</span>
                    </h2>
                    <p class="text-[11px] text-slate-500 mt-0.5">Daftar formulir berkas yang wajib dilengkapi oleh pegawai.</p>
                </div>
                <div class="text-[11px] font-medium text-slate-500 bg-white px-2.5 py-1 rounded-lg border border-slate-200 shadow-2xs self-start sm:self-auto">
                    Total: <strong class="text-slate-700">{{ $tables->count() }}</strong> Tabel Dokumen
                </div>
            </div>

            <!-- Daftar Baris Tabel Dokumen (Hanya Menambah Baris ke Bawah) -->
            <div class="divide-y divide-slate-100">
                @foreach($tables as $tableIndex => $table)
                    @php
                        $latestRow = isset($rowsByTable) ? $rowsByTable->get($table->id)?->first() : null;
                        $hasSubmitted = false;
                        $unfilledColumnsCount = 0;
                        $unfilledRequiredCount = 0;

                        if ($latestRow && !empty($latestRow->values) && is_array($latestRow->values)) {
                            foreach ($latestRow->values as $savedVal) {
                                if ($savedVal !== null && $savedVal !== '' && (!is_array($savedVal) || !empty($savedVal['file_path']))) {
                                    $hasSubmitted = true;
                                    break;
                                }
                            }

                            // Cek apakah ada kolom aktif yang belum terisi oleh pegawai (misal baru ditambahkan admin)
                            foreach ($table->columns as $c) {
                                $v = $latestRow->values[$c->id] ?? null;
                                $isFilled = ($v !== null && $v !== '' && (!is_array($v) || !empty($v['file_path'])));
                                if (!$isFilled) {
                                    $unfilledColumnsCount++;
                                    if ($c->is_wajib) {
                                        $unfilledRequiredCount++;
                                    }
                                }
                            }
                        }

                        // Cek apakah tabel ini sedang mode edit / unggah ulang
                        $isEditMode = request('edit_tabel_id') == $table->id;
                        $showForm = !$hasSubmitted || $isEditMode;
                    @endphp

                    <div class="p-5 sm:p-6 transition hover:bg-slate-50/30">
                        @if($showForm)
                            <!-- Form Input Dokumen Secara Horizontal (Tampil Jika Belum Menginputkan Data atau Sedang Unggah Ulang) -->
                            <div class="mb-4 pb-3 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center text-xs font-bold shrink-0">
                                        {{ $tableIndex + 1 }}
                                    </span>
                                    <span>Formulir {{ $table->nama }}</span>
                                    @if($table->deskripsi)
                                        <span class="text-xs font-normal text-slate-400">({{ $table->deskripsi }})</span>
                                    @endif
                                </h2>
                                <!-- <p class="text-[11px] text-slate-500 mt-0.5">Lengkapi isian kolom di bawah ini lalu tekan tombol simpan.</p> -->
                            </div>
                            @if($isEditMode && $hasSubmitted)
                                <a 
                                    href="{{ route('portal.dokumen') }}" 
                                    class="text-xs text-slate-500 hover:text-slate-700 font-medium px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-50 transition"
                                >
                                    Batal
                                </a>
                            @endif
                        </div>

                        {{-- Alert jika ada kolom baru yang perlu dilengkapi --}}
                        @if($hasSubmitted && $unfilledColumnsCount > 0)
                            <div class="mb-4 p-3.5 bg-amber-50 border border-amber-200/90 rounded-xl flex items-center gap-2.5 text-xs text-amber-900 shadow-2xs">
                                <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                    </svg>
                                </div>
                                <div>
                                    <span class="font-semibold text-amber-950">Lengkapi Kolom Baru:</span>
                                    <span class="text-amber-800">Terdapat {{ $unfilledColumnsCount }} kolom baru yang ditambahkan oleh admin. Kolom dan berkas yang sudah pernah diisi sebelumnya tetap tersimpan aman.</span>
                                </div>
                            </div>
                        @endif

                        <form action="{{ route('portal.dokumen.upload') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="dynamic_table_id" value="{{ $table->id }}">

                            <!-- Container Inputan Kolom Dinamis & Tombol Simpan Sejajar Horizontal -->
                            <div class="flex flex-col lg:flex-row items-stretch lg:items-end gap-3.5 flex-wrap">
                                @foreach($table->columns as $col)
                                    @php
                                        $existingVal = $latestRow->values[$col->id] ?? null;
                                        $hasExistingFile = is_array($existingVal) && !empty($existingVal['file_path']);
                                    @endphp
                                    <div class="flex-1 min-w-[170px]">
                                        <div class="flex items-center justify-between mb-1.5 h-5">
                                            <label class="block text-xs font-semibold text-slate-700 truncate" title="{{ $col->nama_kolom }}">
                                                {{ $col->nama_kolom }}
                                                @if($col->is_wajib && !$hasExistingFile)
                                                    <span class="text-rose-500 font-bold">*</span>
                                                @endif
                                            </label>
                                            @if($col->tipe === 'upload_file' && !empty($col->opsi) && is_numeric($col->opsi) && (int)$col->opsi > 0)
                                                <span class="text-[10px] text-slate-400 font-medium shrink-0 ml-1">Maks. {{ (int)$col->opsi }} MB</span>
                                            @endif
                                        </div>

                                        @if($col->tipe === 'dropdown')
                                            @php
                                                $rawOpsi = explode(',', $col->opsi ?? '');
                                                $opsiList = array_values(array_filter(array_map('trim', $rawOpsi), fn($o) => $o !== ''));
                                            @endphp
                                            <select 
                                                name="kolom[{{ $col->id }}]" 
                                                {{ $col->is_wajib ? 'required' : '' }}
                                                class="w-full h-10 px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 transition shadow-2xs"
                                            >
                                                <option value="">-- Pilih {{ $col->nama_kolom }} --</option>
                                                @foreach($opsiList as $opt)
                                                    <option value="{{ $opt }}" {{ old('kolom.'.$col->id, is_string($existingVal) ? $existingVal : '') == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                                @endforeach
                                            </select>

                                        @elseif($col->tipe === 'upload_file')
                                            <div class="relative w-full h-10 flex items-center px-2.5 border border-slate-200 rounded-lg bg-white shadow-2xs focus-within:ring-2 focus-within:ring-[#0e578c] focus-within:border-transparent transition">
                                                <input 
                                                    type="file" 
                                                    name="kolom_file_{{ $col->id }}" 
                                                    {{ ($col->is_wajib && !$hasExistingFile) ? 'required' : '' }}
                                                    accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                                                    class="w-full text-xs text-slate-600 file:mr-2.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-[#0e578c]/10 file:text-[#0e578c] hover:file:bg-[#0e578c]/20 file:cursor-pointer cursor-pointer focus:outline-none"
                                                >
                                            </div>
                                            @if($hasExistingFile)
                                                <div class="flex items-center gap-1.5 mt-1.5 text-[11px] text-slate-500 bg-emerald-50/70 px-2 py-0.5 rounded border border-emerald-200/60">
                                                    <span class="text-emerald-700 font-semibold shrink-0">✓ File tersimpan:</span>
                                                    <a href="{{ asset('storage/' . $existingVal['file_path']) }}" target="_blank" class="text-[#0e578c] hover:underline font-medium truncate max-w-[130px]" title="{{ $existingVal['original_name'] ?? 'Berkas' }}">
                                                        {{ $existingVal['original_name'] ?? 'Lihat file' }}
                                                    </a>
                                                    <span class="text-slate-400 text-[10px] shrink-0">(Pilih jika ingin mengganti)</span>
                                                </div>
                                            @endif

                                        @elseif($col->tipe === 'tanggal')
                                            <input 
                                                type="date" 
                                                name="kolom[{{ $col->id }}]" 
                                                {{ $col->is_wajib ? 'required' : '' }}
                                                value="{{ old('kolom.'.$col->id, is_string($existingVal) ? $existingVal : '') }}"
                                                class="w-full h-10 px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 transition shadow-2xs"
                                            >

                                        @elseif($col->tipe === 'angka')
                                            <input 
                                                type="number" 
                                                name="kolom[{{ $col->id }}]" 
                                                {{ $col->is_wajib ? 'required' : '' }}
                                                placeholder="0"
                                                value="{{ old('kolom.'.$col->id, (is_numeric($existingVal) || is_string($existingVal)) ? $existingVal : '') }}"
                                                class="w-full h-10 px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 transition shadow-2xs"
                                            >

                                        @elseif($col->tipe === 'teks_panjang')
                                            <input 
                                                type="text" 
                                                name="kolom[{{ $col->id }}]" 
                                                {{ $col->is_wajib ? 'required' : '' }}
                                                placeholder="Masukkan {{ strtolower($col->nama_kolom) }}..."
                                                value="{{ old('kolom.'.$col->id, is_string($existingVal) ? $existingVal : '') }}"
                                                class="w-full h-10 px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 transition shadow-2xs"
                                            >

                                        @else
                                            <input 
                                                type="text" 
                                                name="kolom[{{ $col->id }}]" 
                                                {{ $col->is_wajib ? 'required' : '' }}
                                                placeholder="Masukkan {{ strtolower($col->nama_kolom) }}..."
                                                value="{{ old('kolom.'.$col->id, is_string($existingVal) ? $existingVal : '') }}"
                                                class="w-full h-10 px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 transition shadow-2xs"
                                            >
                                        @endif
                                    </div>
                                @endforeach

                                <!-- Tombol Submit Simpan -->
                                <div class="shrink-0 self-end">
                                    <div class="hidden lg:block mb-1.5 h-5"></div>
                                    <button 
                                        type="submit" 
                                        class="w-full lg:w-auto px-5 bg-[#0e578c] hover:bg-[#0b4670] text-white text-xs font-semibold rounded-lg shadow-xs hover:shadow transition duration-150 inline-flex items-center justify-center gap-2 cursor-pointer h-10"
                                    >
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                        </svg>
                                        <span>Simpan</span>
                                    </button>
                                </div>
                            </div>
                        </form>

                        @else
                            <!-- Tampilan Hasil Data & Kolom Verifikasi -->
                            <div class="mb-4 pb-3 border-b border-slate-100 flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-lg bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center text-xs font-bold shrink-0">
                                        {{ $tableIndex + 1 }}
                                    </span>
                                    <span>{{ $table->nama }}</span>
                                    @if($table->deskripsi)
                                        <span class="text-xs font-normal text-slate-400">({{ $table->deskripsi }})</span>
                                    @endif
                                </h2>
                            </div>
                        </div>

                        {{-- Alert jika ada kolom baru yang belum dilengkapi --}}
                        @if($hasSubmitted && $unfilledColumnsCount > 0)
                            <div class="mb-4 p-3.5 bg-amber-50 border border-amber-200/90 rounded-xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-xs text-amber-900 shadow-2xs">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <span class="font-semibold text-amber-950">Terdapat {{ $unfilledColumnsCount }} kolom baru yang belum Anda lengkapi.</span>
                                        <p class="text-[11px] text-amber-800/80 mt-0.5">Admin telah menambahkan kolom baru pada tabel dokumen ini. Silakan lengkapi berkas Anda.</p>
                                    </div>
                                </div>
                                <!-- <a 
                                    href="{{ route('portal.dokumen', ['edit_tabel_id' => $table->id]) }}" 
                                    class="px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-lg text-xs shadow-2xs transition inline-flex items-center justify-center gap-1.5 shrink-0 self-start sm:self-auto"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>Lengkapi Sekarang</span>
                                </a> -->
                            </div>
                        @endif

                        <!-- Baris Horizontal: Hasil Data/Berkas & Kolom Verifikasi -->
                        <div class="flex flex-col lg:flex-row items-stretch lg:items-end gap-3.5 flex-wrap">
                            @foreach($table->columns as $col)
                                @php
                                    $val = $latestRow->values[$col->id] ?? null;
                                @endphp

                                @if($col->tipe === 'upload_file')
                                    <div class="flex-1 min-w-[200px]">
                                        <div class="flex items-center justify-between mb-1.5 h-5">
                                            <span class="text-xs font-semibold text-slate-700 truncate" title="{{ $col->nama_kolom }}">
                                                {{ $col->nama_kolom }}
                                            </span>
                                        </div>
                                        @if(is_array($val) && !empty($val['file_path']))
                                            <div class="h-10 flex items-center px-3 bg-slate-50 border border-slate-200/90 rounded-lg gap-2 text-xs text-slate-700 shadow-2xs">
                                                <div class="w-6 h-6 rounded-md bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center shrink-0">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                    </svg>
                                                </div>
                                                <span class="font-medium text-slate-800 truncate max-w-[160px] sm:max-w-[200px]" title="{{ $val['original_name'] ?? 'Berkas' }}">
                                                    {{ $val['original_name'] ?? 'Lihat Berkas' }}
                                                </span>
                                                @if(!empty($val['file_size']))
                                                    <span class="text-[10px] text-slate-400 font-normal shrink-0">({{ $val['file_size'] }})</span>
                                                @endif
                                                <a 
                                                    href="{{ asset('storage/' . $val['file_path']) }}" 
                                                    target="_blank" 
                                                    class="ml-auto text-[11px] font-semibold text-[#0e578c] hover:underline inline-flex items-center gap-1 bg-white px-2 py-0.5 rounded border border-slate-200 shadow-2xs hover:bg-[#0e578c]/5 hover:border-[#0e578c]/30 transition shrink-0 cursor-pointer"
                                                    title="Buka / Unduh Berkas"
                                                >
                                                    <span>Lihat</span>
                                                    <svg class="w-3 h-3 text-[#0e578c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                                    </svg>
                                                </a>
                                            </div>
                                        @else
                                            <div class="h-10 flex items-center justify-between px-3 bg-amber-50/60 border border-dashed border-amber-300 rounded-lg text-xs text-amber-800 shadow-2xs">
                                                <span class="italic text-[11px] text-amber-700 font-medium">Belum diunggah</span>
                                                <a 
                                                    href="{{ route('portal.dokumen', ['edit_tabel_id' => $table->id]) }}" 
                                                    class="text-[#0e578c] hover:underline font-semibold text-[11px] inline-flex items-center gap-1 ml-auto"
                                                    title="Klik untuk mengunggah berkas kolom ini"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                    </svg>
                                                    <span>Upload</span>
                                                </a>
                                            </div>
                                        @endif
                                    </div>

                                @elseif($col->tipe === 'tanggal')
                                    <div class="flex-1 min-w-[160px]">
                                        <div class="flex items-center justify-between mb-1.5 h-5">
                                            <span class="text-xs font-semibold text-slate-700 truncate" title="{{ $col->nama_kolom }}">
                                                {{ $col->nama_kolom }}
                                            </span>
                                        </div>
                                        @if(!empty($val))
                                            <div class="h-10 flex items-center px-3.5 bg-slate-50 border border-slate-200/90 rounded-lg text-xs font-medium text-slate-800 shadow-2xs">
                                                @php
                                                    $displayDate = '-';
                                                    try {
                                                        $displayDate = \Carbon\Carbon::parse($val)->translatedFormat('d M Y');
                                                    } catch (\Throwable $e) {
                                                        $displayDate = $val;
                                                    }
                                                @endphp
                                                <span>{{ $displayDate }}</span>
                                            </div>
                                        @else
                                            <div class="h-10 flex items-center justify-between px-3 bg-amber-50/60 border border-dashed border-amber-300 rounded-lg text-xs text-amber-800 shadow-2xs">
                                                <span class="italic text-[11px] text-amber-700 font-medium">Belum diisi</span>
                                                <a 
                                                    href="{{ route('portal.dokumen', ['edit_tabel_id' => $table->id]) }}" 
                                                    class="text-[#0e578c] hover:underline font-semibold text-[11px] inline-flex items-center gap-1 ml-auto"
                                                >
                                                    <span>Isi</span>
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                                </a>
                                            </div>
                                        @endif
                                    </div>

                                @else
                                    <div class="flex-1 min-w-[160px]">
                                        <div class="flex items-center justify-between mb-1.5 h-5">
                                            <span class="text-xs font-semibold text-slate-700 truncate" title="{{ $col->nama_kolom }}">
                                                {{ $col->nama_kolom }}
                                            </span>
                                        </div>
                                        @if(!empty($val))
                                            <div class="h-10 flex items-center px-3.5 bg-slate-50 border border-slate-200/90 rounded-lg text-xs font-medium text-slate-800 truncate shadow-2xs" title="{{ is_array($val) ? json_encode($val) : $val }}">
                                                {{ is_array($val) ? json_encode($val) : ($val ?: '-') }}
                                            </div>
                                        @else
                                            <div class="h-10 flex items-center justify-between px-3 bg-amber-50/60 border border-dashed border-amber-300 rounded-lg text-xs text-amber-800 shadow-2xs">
                                                <span class="italic text-[11px] text-amber-700 font-medium">Belum diisi</span>
                                                <a 
                                                    href="{{ route('portal.dokumen', ['edit_tabel_id' => $table->id]) }}" 
                                                    class="text-[#0e578c] hover:underline font-semibold text-[11px] inline-flex items-center gap-1 ml-auto"
                                                >
                                                    <span>Isi</span>
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            @endforeach

                            <!-- Kolom Verifikasi -->
                            <div class="shrink-0 self-end">
                                <div class="flex items-center justify-between mb-1.5 h-5">
                                    <span class="text-xs font-bold text-slate-700 uppercase tracking-wider text-[10px]">Kolom Verifikasi</span>
                                </div>
                                <div class="h-10 flex items-center gap-2 px-3 bg-slate-50 border border-slate-200/90 rounded-lg shadow-2xs">
                                    @if($latestRow->status === 'terverifikasi')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>Terverifikasi</span>
                                        </span>
                                    @elseif($latestRow->status === 'ditolak')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span>Ditolak</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                            <svg class="w-3.5 h-3.5 text-amber-600 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span>Menunggu Verifikasi</span>
                                        </span>
                                    @endif

                                    {{-- Aksi Verifikasi Khusus Admin / Superadmin --}}
                                    @if(Auth::user()->isAdmin())
                                        <div class="flex items-center gap-1.5 pl-2 border-l border-slate-200">
                                            @if($latestRow->status !== 'terverifikasi')
                                                <form action="{{ route('portal.dokumen.verifikasi', $latestRow->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="status" value="terverifikasi">
                                                    <button 
                                                        type="submit" 
                                                        class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold rounded-md shadow-2xs transition inline-flex items-center gap-1 cursor-pointer"
                                                        title="Setujui dan Verifikasi Dokumen"
                                                        onclick="return confirm('Apakah Anda yakin ingin memverifikasi dokumen ini?')"
                                                    >
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                        </svg>
                                                        <span>Verifikasi</span>
                                                    </button>
                                                </form>
                                            @endif

                                            @if($latestRow->status !== 'ditolak')
                                                <form action="{{ route('portal.dokumen.verifikasi', $latestRow->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="status" value="ditolak">
                                                    <button 
                                                        type="submit" 
                                                        class="px-2.5 py-1 bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold rounded-md shadow-2xs transition inline-flex items-center gap-1 cursor-pointer"
                                                        title="Tolak Dokumen"
                                                        onclick="return confirm('Apakah Anda yakin ingin menolak dokumen ini?')"
                                                    >
                                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                                        </svg>
                                                        <span>Tolak</span>
                                                    </button>
                                                </form>
                                            @endif

                                            @if($latestRow->status !== 'menunggu')
                                                <form action="{{ route('portal.dokumen.verifikasi', $latestRow->id) }}" method="POST" class="inline">
                                                    @csrf
                                                    <input type="hidden" name="status" value="menunggu">
                                                    <button 
                                                        type="submit" 
                                                        class="px-2 py-1 bg-slate-200 hover:bg-slate-300 text-slate-700 text-[11px] font-medium rounded-md shadow-2xs transition cursor-pointer"
                                                        title="Kembalikan status ke Menunggu Verifikasi"
                                                    >
                                                        Reset
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Tombol Aksi untuk Pegawai: Edit / Lengkapi Berkas / Unggah Ulang --}}
                        <div class="mt-4 pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="text-[11px] text-slate-400">
                                Diinput: {{ $latestRow->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                @if($latestRow->updated_at->gt($latestRow->created_at))
                                    • Diperbarui: {{ $latestRow->updated_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                                @endif
                            </div>

                            <div class="flex items-center gap-2">
                                @if($latestRow->status === 'ditolak')
                                    <a 
                                        href="{{ route('portal.dokumen', ['edit_tabel_id' => $table->id]) }}" 
                                        class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-xs font-semibold shadow-2xs transition inline-flex items-center justify-center gap-1.5"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                        <span>Unggah Ulang (Revisi)</span>
                                    </a>
                                @elseif($unfilledColumnsCount > 0)
                                    <!-- <a 
                                        href="{{ route('portal.dokumen', ['edit_tabel_id' => $table->id]) }}" 
                                        class="px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-semibold shadow-2xs transition inline-flex items-center justify-center gap-1.5"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>Lengkapi Kolom Baru ({{ $unfilledColumnsCount }})</span>
                                    </a> -->
                                @else
                                    @if($latestRow->status !== 'terverifikasi' || Auth::user()->isAdmin())
                                        <!-- <a 
                                            href="{{ route('portal.dokumen', ['edit_tabel_id' => $table->id]) }}" 
                                            class="px-3 py-1.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 rounded-lg text-xs font-medium shadow-2xs transition inline-flex items-center justify-center gap-1.5"
                                            title="Ubah berkas atau isian dokumen"
                                        >
                                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                            <span>Ubah / Edit Dokumen</span>
                                        </a> -->
                                    @endif
                                @endif
                            </div>
                        </div>

                        {{-- Alert jika status dokumen ditolak --}}
                        @if($latestRow->status === 'ditolak' && $latestRow->catatan)
                            <div class="mt-3 p-3 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-800 flex items-start gap-2">
                                <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <div>
                                    <span class="font-semibold">Catatan Verifikator:</span>
                                    <p class="text-[11px] text-rose-700 mt-0.5">"{{ $latestRow->catatan }}"</p>
                                </div>
                            </div>
                        @endif
                    @endif
                </div>
            @endforeach
            </div>
        </div>
    @endif

</div>
@endsection
