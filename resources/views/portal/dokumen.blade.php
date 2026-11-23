@extends('layouts.app')

@section('title', 'Dokumen Pegawai')

@section('content')
<div class="space-y-6">

    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Dokumen Pegawai</h1>
            <p class="text-sm text-slate-500 mt-1">
                Kelola dan lengkapi berkas kepegawaian Anda secara terstruktur.
            </p>
        </div>

        @if(Auth::user()->isAdmin() && $allPegawais->isNotEmpty())
            <!-- Filter Pegawai Khusus Admin -->
            <div class="flex items-center gap-2 bg-white px-3 py-2 rounded-xl border border-slate-200/90 shadow-2xs">
                <label for="filter_pegawai" class="text-xs font-semibold text-slate-600 shrink-0">Pegawai:</label>
                <select 
                    id="filter_pegawai"
                    onchange="window.location.href = this.value" 
                    class="text-xs font-medium rounded-lg border-0 bg-transparent text-slate-800 focus:ring-0 cursor-pointer pr-8"
                >
                    @foreach($allPegawais as $p)
                        <option 
                            value="{{ route('portal.dokumen', array_filter(['pegawai_id' => $p->id, 'tabel_id' => $selectedTable?->id])) }}" 
                            {{ ($targetPegawai && $targetPegawai->id == $p->id) ? 'selected' : '' }}
                        >
                            {{ $p->nama }} ({{ $p->nip }})
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    <!-- Alert Notifikasi Flash -->
    @if(session('success'))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-init="setTimeout(() => show = false, 4000)" 
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100 transform translate-y-0"
            x-transition:leave-end="opacity-0 transform -translate-y-2"
            class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-center justify-between shadow-2xs"
            role="alert"
        >
            <div class="flex items-center gap-2.5">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button 
                type="button" 
                @click="show = false" 
                class="text-emerald-500 hover:text-emerald-700 text-xs cursor-pointer p-1"
                title="Tutup"
            >✕</button>
        </div>
    @endif

    @if(session('error') || (isset($errors) && $errors->any()))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-init="setTimeout(() => show = false, 5000)" 
            x-transition:leave="transition ease-in duration-300"
            class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs sm:text-sm flex items-start justify-between shadow-2xs"
            role="alert"
        >
            <div class="space-y-1">
                @if(session('error'))
                    <p class="font-medium">{{ session('error') }}</p>
                @endif
                @if(isset($errors))
                    @foreach($errors->all() as $err)
                        <p class="text-xs">• {{ $err }}</p>
                    @endforeach
                @endif
            </div>
            <button 
                type="button" 
                @click="show = false" 
                class="text-rose-500 hover:text-rose-700 text-xs cursor-pointer p-1"
                title="Tutup"
            >✕</button>
        </div>
    @endif

    <!-- Main Grid: 2 Card (Card Kiri: Daftar Dokumen, Card Kanan: Detail & Form) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- ========================================== -->
        <!-- CARD KIRI (lg:col-span-4): Daftar Dokumen -->
        <!-- ========================================== -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-4 sm:p-5">
            <!-- Header Card Kiri -->
            <div class="mb-3.5 pb-3 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-[#0e578c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Daftar Dokumen</span>
                    </h2>
                    <p class="text-[11px] text-slate-400 mt-0.5">Kelengkapan berkas pegawai</p>
                </div>
                <span class="text-xs font-semibold text-slate-600 bg-slate-100 px-2.5 py-0.5 rounded-full">
                    {{ $tables->count() }} Tabel
                </span>
            </div>

            <!-- List Kategori Dokumen / Tabel -->
            <div class="space-y-1.5">
                @forelse($tables as $tIndex => $tbl)
                    @php
                        $tblRow = $rowsByTable->get($tbl->id)?->first();
                        $isSelected = $selectedTable && $selectedTable->id === $tbl->id;

                        // Evaluasi status pengisian tabel ini
                        $statusKey = 'belum';
                        if ($tblRow && !empty($tblRow->values) && is_array($tblRow->values)) {
                            $hasVal = false;
                            foreach ($tblRow->values as $v) {
                                if ($v !== null && $v !== '' && (!is_array($v) || !empty($v['file_path']))) {
                                    $hasVal = true;
                                    break;
                                }
                            }
                            if ($hasVal) {
                                $statusKey = $tblRow->status ?? 'menunggu';
                            }
                        }
                    @endphp

                    <a 
                        href="{{ route('portal.dokumen', array_filter(['tabel_id' => $tbl->id, 'pegawai_id' => ($targetPegawai && Auth::user()->isAdmin() ? $targetPegawai->id : null)])) }}"
                        class="group flex items-center justify-between p-3 rounded-xl text-xs transition border cursor-pointer {{ $isSelected ? 'bg-sky-50/80 border-[#0284c7] shadow-xs' : 'bg-white border-transparent hover:bg-slate-50 hover:border-slate-200' }}"
                        @if($isSelected) style="background-color: #f0f9ff; border-color: #0284c7;" @endif
                    >
                        <div class="flex items-center gap-2.5 flex-1 min-w-0 mr-2">
                            <span 
                                class="w-6 h-6 rounded-lg flex items-center justify-center text-[11px] font-bold shrink-0 {{ $isSelected ? 'text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-slate-200' }}"
                                @if($isSelected) style="background-color: #0e578c; color: #ffffff;" @endif
                            >
                                {{ $tIndex + 1 }}
                            </span>
                            <div class="truncate">
                                <p class="font-semibold truncate {{ $isSelected ? 'text-[#0284c7]' : 'text-slate-800' }}" @if($isSelected) style="color: #0284c7;" @endif>
                                    {{ $tbl->nama }}
                                </p>
                                <span class="text-[10px] text-slate-400">
                                    {{ $tbl->columns->count() }} kolom isian
                                </span>
                            </div>
                        </div>

                        <!-- Status Badge Ringkas di Card Kiri -->
                        <div class="shrink-0">
                            @if($statusKey === 'terverifikasi')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <svg class="w-2.5 h-2.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Selesai</span>
                                </span>
                            @elseif($statusKey === 'ditolak')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                    <svg class="w-2.5 h-2.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                    <span>Ditolak</span>
                                </span>
                            @elseif($statusKey === 'menunggu')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                    <span>Menunggu</span>
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 text-slate-500">
                                    Belum Diisi
                                </span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="p-8 text-center text-slate-400 text-xs">
                        Belum ada tabel dokumen aktif di sistem.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- CARD KANAN (lg:col-span-8): Detail Dokumen & Form Unggah -->
        <!-- ======================================================== -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-5 sm:p-7">
            @if($selectedTable)
                @php
                    $latestRow = $rowsByTable->get($selectedTable->id)?->first();
                    $hasSubmitted = false;
                    $unfilledColumnsCount = 0;

                    if ($latestRow && !empty($latestRow->values) && is_array($latestRow->values)) {
                        foreach ($latestRow->values as $savedVal) {
                            if ($savedVal !== null && $savedVal !== '' && (!is_array($savedVal) || !empty($savedVal['file_path']))) {
                                $hasSubmitted = true;
                                break;
                            }
                        }

                        // Hitung kolom yang masih kosong
                        foreach ($selectedTable->columns as $c) {
                            $v = $latestRow->values[$c->id] ?? null;
                            $isFilled = ($v !== null && $v !== '' && (!is_array($v) || !empty($v['file_path'])));
                            if (!$isFilled) {
                                $unfilledColumnsCount++;
                            }
                        }
                    }

                    // Mode edit aktif jika belum ada data sama sekali atau parameter ?edit=1 / edit_tabel_id diberikan
                    $isEditMode = request('edit') === '1' || request('edit_tabel_id') == $selectedTable->id || !$hasSubmitted;
                @endphp

                <!-- Header Card Kanan -->
                <div class="mb-5 pb-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-lg bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center text-xs font-bold shrink-0" style="background-color: rgba(14, 87, 140, 0.1); color: #0e578c;">
                                {{ $tables->search(fn($t) => $t->id === $selectedTable->id) + 1 }}
                            </span>
                            <h2 class="text-base font-bold text-slate-900">{{ $selectedTable->nama }}</h2>
                        </div>
                        @if($selectedTable->deskripsi)
                            <p class="text-xs text-slate-500 mt-1 pl-9">{{ $selectedTable->deskripsi }}</p>
                        @endif
                    </div>

                    <!-- Tombol Aksi di Header Kanan -->
                    <div class="flex items-center gap-2 self-start sm:self-auto pl-9 sm:pl-0">
                        @if($hasSubmitted && !$isEditMode)
                            @if($latestRow->status !== 'terverifikasi' || $unfilledColumnsCount > 0)
                                <!-- <a 
                                    href="{{ route('portal.dokumen', array_filter(['tabel_id' => $selectedTable->id, 'edit' => 1, 'pegawai_id' => ($targetPegawai && Auth::user()->isAdmin() ? $targetPegawai->id : null)])) }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-[#0e578c] bg-white hover:bg-[#0e578c]/5 rounded-lg border border-[#0e578c]/30 shadow-2xs transition"
                                >
                                    <svg class="w-3.5 h-3.5 text-[#0e578c]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    <span>{{ $unfilledColumnsCount > 0 ? 'Lengkapi Data' : 'Ubah Data' }}</span>
                                </a> -->
                            @endif
                        @elseif($hasSubmitted && $isEditMode)
                            <a 
                                href="{{ route('portal.dokumen', array_filter(['tabel_id' => $selectedTable->id, 'pegawai_id' => ($targetPegawai && Auth::user()->isAdmin() ? $targetPegawai->id : null)])) }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-slate-600 hover:text-slate-800 bg-white hover:bg-slate-50 rounded-lg border border-slate-200 shadow-2xs transition"
                            >
                                <span>Batal</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Alert jika dokumen ditolak -->
                @if($latestRow && $latestRow->status === 'ditolak')
                    <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-xl text-xs text-rose-800 flex items-start gap-2.5">
                        <svg class="w-4 h-4 text-rose-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div>
                            <span class="font-bold text-rose-900">Dokumen Berstatus Ditolak:</span>
                            @if($latestRow->catatan)
                                <p class="text-rose-700 mt-0.5">Catatan verifikator: "{{ $latestRow->catatan }}"</p>
                            @else
                                <p class="text-rose-700 mt-0.5">Silakan perbarui atau unggah ulang berkas yang diminta.</p>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- MODE 1: FORMULIR INPUT / UNGGAH DOKUMEN -->
                @if($isEditMode)
                    <form action="{{ route('portal.dokumen.upload') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                        @csrf
                        <input type="hidden" name="dynamic_table_id" value="{{ $selectedTable->id }}">
                        @if($targetPegawai && Auth::user()->isAdmin())
                            <input type="hidden" name="target_pegawai_id" value="{{ $targetPegawai->id }}">
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            @foreach($selectedTable->columns as $col)
                                @php
                                    $existingVal = $latestRow->values[$col->id] ?? null;
                                    $hasExistingFile = is_array($existingVal) && !empty($existingVal['file_path']);
                                @endphp

                                <div class="{{ $col->tipe === 'teks_panjang' ? 'md:col-span-2' : '' }} space-y-1.5">
                                    <!-- Label Kolom -->
                                    <div class="flex items-center justify-between">
                                        <label class="text-xs font-semibold text-slate-700 truncate" title="{{ $col->nama_kolom }}">
                                            {{ $col->nama_kolom }}
                                            @if($col->is_wajib && !$hasExistingFile)
                                                <span class="text-rose-500 font-bold">*</span>
                                            @endif
                                        </label>
                                        @if($col->tipe === 'upload_file' && !empty($col->opsi) && is_numeric($col->opsi) && (int)$col->opsi > 0)
                                            <span class="text-[10px] text-slate-400 font-medium">Maks. {{ (int)$col->opsi }} MB</span>
                                        @endif
                                    </div>

                                    <!-- Input Sesuai Tipe Kolom -->
                                    @if($col->tipe === 'upload_file')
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
                                            <div class="flex items-center gap-1.5 mt-1.5 text-[11px] text-slate-600 bg-emerald-50/70 px-2.5 py-1">
                                                <span class="text-emerald-700 font-semibold shrink-0">✓ File tersimpan:</span>
                                                <a href="{{ asset('storage/' . $existingVal['file_path']) }}" target="_blank" class="text-[#0e578c] hover:underline font-medium truncate max-w-[200px]" title="{{ $existingVal['original_name'] ?? 'Berkas' }}">
                                                    {{ $existingVal['original_name'] ?? 'Lihat file' }}
                                                </a>
                                                <span class="text-slate-400 text-[10px] shrink-0">(Pilih jika ingin mengganti)</span>
                                            </div>
                                        @endif

                                    @elseif($col->tipe === 'dropdown')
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
                                        <textarea 
                                            name="kolom[{{ $col->id }}]" 
                                            rows="2"
                                            {{ $col->is_wajib ? 'required' : '' }}
                                            placeholder="Masukkan {{ strtolower($col->nama_kolom) }}..."
                                            class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent bg-white text-slate-800 transition shadow-2xs"
                                        >{{ old('kolom.'.$col->id, is_string($existingVal) ? $existingVal : '') }}</textarea>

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
                        </div>

                        <!-- Tombol Submit Simpan -->
                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                            @if($hasSubmitted)
                                <a 
                                    href="{{ route('portal.dokumen', array_filter(['tabel_id' => $selectedTable->id, 'pegawai_id' => ($targetPegawai && Auth::user()->isAdmin() ? $targetPegawai->id : null)])) }}"
                                    class="px-4 py-2 text-xs font-semibold text-slate-600 hover:text-slate-800 rounded-lg border border-slate-200 hover:bg-slate-50 transition"
                                >
                                    Batal
                                </a>
                            @endif
                            <button 
                                type="submit" 
                                class="px-5 py-2.5 bg-[#0e578c] hover:bg-[#0b4670] text-white text-xs font-semibold rounded-lg shadow-xs hover:shadow transition inline-flex items-center gap-2 cursor-pointer"
                            >
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                </svg>
                                <span>Simpan Dokumen</span>
                            </button>
                        </div>
                    </form>

                <!-- MODE 2: TAMPILAN READ-ONLY / HASIL BERKAS -->
                @else
                    <div class="space-y-5">
                        <!-- Grid Kolom Isian & Berkas -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach($selectedTable->columns as $col)
                                @php
                                    $val = $latestRow->values[$col->id] ?? null;
                                @endphp

                                <div class="p-3.5 bg-slate-50/70 border border-slate-200/90 rounded-xl space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="block px-3 py-2 text-xs font-semibold text-slate-600 truncate" title="{{ $col->nama_kolom }}">
                                            {{ $col->nama_kolom }}
                                        </span>
                                        @if($col->is_wajib)
                                            <span class="text-[10px] text-slate-400 font-medium">Wajib</span>
                                        @endif
                                    </div>

                                    @if($col->tipe === 'upload_file')
                                        @if(is_array($val) && !empty($val['file_path']))
                                            <div class="flex items-center justify-between gap-2 p-2 bg-white rounded-lg border border-slate-200 shadow-2xs">
                                                <div class="flex items-center gap-2 min-w-0">
                                                    <div class="w-7 h-7 rounded-md bg-[#0e578c]/10 text-[#0e578c] flex items-center justify-center shrink-0">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                        </svg>
                                                    </div>
                                                    <div class="truncate">
                                                        <p class="text-xs font-semibold text-slate-800 truncate" title="{{ $val['original_name'] ?? 'Berkas' }}">
                                                            {{ $val['original_name'] ?? 'Lihat Berkas' }}
                                                        </p>
                                                        @if(!empty($val['file_size']))
                                                            <span class="text-[10px] text-slate-400">{{ $val['file_size'] }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <a 
                                                    href="{{ asset('storage/' . $val['file_path']) }}" 
                                                    target="_blank" 
                                                    class="px-2.5 py-1 text-[11px] font-semibold text-[#0e578c] bg-[#0e578c]/10 hover:bg-[#0e578c]/20 rounded-md transition shrink-0 inline-flex items-center gap-1"
                                                >
                                                    <span>Buka</span>
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                                    </svg>
                                                </a>
                                            </div>
                                        @else
                                            <a 
                                                href="{{ route('portal.dokumen', array_filter(['tabel_id' => $selectedTable->id, 'edit' => 1, 'pegawai_id' => ($targetPegawai && Auth::user()->isAdmin() ? $targetPegawai->id : null)])) }}" 
                                                class="h-9 flex items-center px-3 bg-white hover:bg-slate-100/70 border border-slate-200/90 rounded-lg text-xs text-slate-400 italic shadow-2xs transition cursor-pointer"
                                                title="Klik untuk melengkapi berkas"
                                            >
                                                klik untuk melengkapi berkas
                                            </a>
                                        @endif

                                    @elseif($col->tipe === 'tanggal')
                                        @if(!empty($val))
                                            <div class="h-9 flex items-center px-3 bg-white border border-slate-200/90 rounded-lg text-xs font-medium text-slate-800 shadow-2xs">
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
                                            <a 
                                                href="{{ route('portal.dokumen', array_filter(['tabel_id' => $selectedTable->id, 'edit' => 1, 'pegawai_id' => ($targetPegawai && Auth::user()->isAdmin() ? $targetPegawai->id : null)])) }}" 
                                                class="h-9 flex items-center px-3 bg-white hover:bg-slate-100/70 border border-slate-200/90 rounded-lg text-xs font-medium text-slate-400 shadow-2xs transition cursor-pointer"
                                                title="Klik untuk melengkapi data"
                                            >
                                                -
                                            </a>
                                        @endif

                                    @else
                                        @if(!empty($val))
                                            <div class="h-9 flex items-center px-3 bg-white border border-slate-200/90 rounded-lg text-xs font-medium text-slate-800 truncate shadow-2xs" title="{{ is_array($val) ? json_encode($val) : $val }}">
                                                {{ is_array($val) ? json_encode($val) : ($val ?: '-') }}
                                            </div>
                                        @else
                                            <a 
                                                href="{{ route('portal.dokumen', array_filter(['tabel_id' => $selectedTable->id, 'edit' => 1, 'pegawai_id' => ($targetPegawai && Auth::user()->isAdmin() ? $targetPegawai->id : null)])) }}" 
                                                class="h-9 flex items-center px-3 bg-white hover:bg-slate-100/70 border border-slate-200/90 rounded-lg text-xs font-medium text-slate-400 shadow-2xs transition cursor-pointer"
                                                title="Klik untuk melengkapi data"
                                            >
                                                -
                                            </a>
                                        @endif
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <!-- Footer Status Verifikasi & Tindakan -->
                        <div class="pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold text-slate-600">Status:</span>
                                @if($latestRow->status === 'terverifikasi')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>Terverifikasi</span>
                                    </span>
                                @elseif($latestRow->status === 'ditolak')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                        <span>Ditolak</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                        <span>Menunggu Verifikasi</span>
                                    </span>
                                @endif
                            </div>

                            @if(Auth::user()->isAdmin())
                                <!-- Quick Action Verifikasi Khusus Admin -->
                                <div class="flex items-center gap-2">
                                    @if($latestRow->status !== 'terverifikasi')
                                        <form action="{{ route('portal.dokumen.verifikasi', $latestRow->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="terverifikasi">
                                            <button 
                                                type="submit" 
                                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer"
                                                onclick="return confirm('Verifikasi dokumen ini?')"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                                class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg shadow-2xs transition inline-flex items-center gap-1.5 cursor-pointer"
                                                onclick="return confirm('Tolak dokumen ini?')"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
                                                class="px-2.5 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-medium rounded-lg shadow-2xs transition cursor-pointer"
                                            >
                                                Reset
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

            @else
                <!-- Kosong jika tidak ada tabel terpilih -->
                <div class="py-16 text-center text-slate-400">
                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <p class="text-sm font-semibold text-slate-600">Belum ada tabel dokumen</p>
                    <p class="text-xs text-slate-400 mt-1">Silakan tambahkan tabel terlebih dahulu melalui menu Tabel User.</p>
                </div>
            @endif
        </div>

    </div>

</div>
@endsection
