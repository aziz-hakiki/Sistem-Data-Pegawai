@extends('layouts.app')

@section('title', 'Administrasi')

@section('content')
<script>
function tabelUserPage(config) {
    let uidCounter = 1;
    const withUid = (items) => (items || []).map(item => ({ ...item, _uid: uidCounter++ }));

    return {
        openCreateModal: false,
        openDeleteModal: false,
        deleteTarget: {
            id: config.selectedId,
            nama: config.nama
        },
        selectedId: config.selectedId,
        nama: config.nama,
        deskripsi: config.deskripsi,
        isActive: config.isActive,
        documents: (config.documents && config.documents.length > 0)
            ? withUid(config.documents)
            : withUid([{ nama: '', old_nama: '' }]),

        confirmDeleteTable(id, nama) {
            this.deleteTarget.id = id;
            this.deleteTarget.nama = nama;
            this.openDeleteModal = true;
        },

        addDocument() {
            this.documents.push({
                _uid: uidCounter++,
                nama: '',
                old_nama: ''
            });
        },

        removeDocument(index) {
            if (this.documents.length <= 1) {
                alert('Minimal tabel harus memiliki 1 nama dokumen.');
                return;
            }
            this.documents.splice(index, 1);
        }
    };
}
window.tabelUserPage = tabelUserPage;
if (window.Alpine) {
    Alpine.data('tabelUserPage', tabelUserPage);
} else {
    document.addEventListener('alpine:init', () => {
        Alpine.data('tabelUserPage', tabelUserPage);
    });
}
</script>

<div 
    x-data="tabelUserPage({
        selectedId: {{ $selectedTable ? $selectedTable->id : 'null' }},
        nama: {{ json_encode($selectedTable ? $selectedTable->nama : '') }},
        deskripsi: {{ json_encode($selectedTable ? ($selectedTable->deskripsi ?? '') : '') }},
        isActive: {{ $selectedTable && $selectedTable->is_active ? 'true' : 'false' }},
        documents: {{ Js::from(collect($selectedDocumentNames)->map(fn($name) => [
            'nama' => $name,
            'old_nama' => $name,
        ])->values()) }}
    })" 
    class="space-y-6"
>
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-800 tracking-tight">Administrasi</h1>
            <p class="text-sm text-slate-500 mt-1">Atur nama tabel dan daftar nama dokumen yang tampil sebagai dropdown di portal pegawai.</p>
        </div>
        <div class="flex items-center gap-3">
            <button 
                type="button" 
                @click="openCreateModal = true"
                class="inline-flex items-center gap-2 px-4 py-2 bg-[#0e578c] hover:bg-[#0b4670] text-white text-sm font-semibold rounded-lg shadow-xs transition duration-150 cursor-pointer"
            >
                <span class="text-base font-bold leading-none">+</span>
                <span>Tambah Tabel</span>
            </button>
        </div>
    </div>

    <!-- Alert Notifikasi dengan Auto-Dismiss -->
    @if(session('success'))
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-init="setTimeout(() => show = false, 3000)" 
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100 transform translate-y-0"
            x-transition:leave-end="opacity-0 transform -translate-y-2"
            class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between shadow-xs transition"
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

    @if(session('error') || $errors->any())
        <div 
            x-data="{ show: true }" 
            x-show="show" 
            x-init="setTimeout(() => show = false, 5000)" 
            x-transition:leave="transition ease-in duration-300"
            x-transition:leave-start="opacity-100 transform translate-y-0"
            x-transition:leave-end="opacity-0 transform -translate-y-2"
            class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm space-y-1 shadow-xs transition"
            role="alert"
        >
            <div class="flex items-center justify-between">
                <div class="space-y-1">
                    @if(session('error'))
                        <p class="font-medium">{{ session('error') }}</p>
                    @endif
                    @foreach($errors->all() as $err)
                        <p>• {{ $err }}</p>
                    @endforeach
                </div>
                <button 
                    type="button" 
                    @click="show = false" 
                    class="text-rose-500 hover:text-rose-700 text-xs cursor-pointer p-1 self-start"
                    title="Tutup"
                >✕</button>
            </div>
        </div>
    @endif

    <!-- Main Content Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- Left: Daftar Tabel -->
        <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200/90 shadow-2xs p-5">
            <div class="mb-4">
                <h2 class="text-sm font-bold text-slate-800">Daftar Tabel</h2>
            </div>

            <div class="space-y-1">
                @forelse($tables as $tbl)
                    @php
                        $isSelected = $selectedTable && $selectedTable->id === $tbl->id;
                        $docCount = count($tbl->getDocumentNames());
                    @endphp
                    <div class="group flex items-center justify-between px-4 py-2.5 rounded-lg text-sm transition {{ $isSelected ? 'bg-[#e0f2fe]' : 'hover:bg-slate-50' }}">
                        <a 
                            href="{{ route('tabel-user.index', ['tabel_id' => $tbl->id]) }}"
                            class="flex-1 flex items-center justify-between mr-2 py-0.5 min-w-0 gap-2"
                        >
                            <span class="truncate {{ $isSelected ? 'text-[#0284c7] font-semibold' : 'text-slate-800 font-medium' }}">{{ $tbl->nama }}</span>
                            <span class="text-xs shrink-0 {{ $isSelected ? 'text-[#0284c7] font-semibold' : 'text-slate-400 font-medium' }}">{{ $docCount }} dokumen</span>
                        </a>

                        <!-- Tombol Hapus Tabel pada item daftar -->
                        <button 
                            type="button" 
                            @click.prevent.stop="confirmDeleteTable({{ $tbl->id }}, '{{ addslashes($tbl->nama) }}')"
                            title="Hapus tabel {{ $tbl->nama }}"
                            class="p-1 text-slate-400 hover:text-rose-600 rounded transition cursor-pointer shrink-0"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>
                @empty
                    <div class="p-6 text-center text-slate-400 text-sm">
                        Belum ada tabel yang dibuat.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Right: Editor Nama Tabel & Daftar Nama Dokumen -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/90 shadow-2xs p-6 sm:p-7">
            @if($selectedTable)
                <form action="{{ route('tabel-user.update', $selectedTable->id) }}" method="POST" id="form-update-tabel">
                    @csrf
                    @method('PUT')

                    <!-- Nama Tabel -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Tabel <span class="text-rose-500">*</span></label>
                            <input 
                                type="text" 
                                name="nama" 
                                x-model="nama" 
                                required
                                placeholder="Contoh: Dokumen Tahun 2026"
                                class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition"
                            >
                        </div>
                    </div>

                    <!-- Toggle Tampil di menu pegawai -->
                    <div class="mt-4 mb-6">
                        <label class="inline-flex items-center gap-2 cursor-pointer text-sm font-medium text-slate-700">
                            <input 
                                type="checkbox" 
                                name="is_active" 
                                value="1" 
                                x-model="isActive" 
                                class="w-4 h-4 text-sky-600 rounded border-slate-300 focus:ring-sky-500 cursor-pointer"
                            >
                            <span>Tampil di menu pegawai</span>
                        </label>
                    </div>

                    <!-- Daftar Nama Dokumen (Pilihan Dropdown Pegawai) -->
                    <div class="mb-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">Daftar Nama Dokumen</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Daftar ini menjadi pilihan <strong>dropdown</strong> di akun pegawai. Masing-masing nama dokumen otomatis memiliki kolom statik <strong>Deskripsi</strong> dan <strong>File (maks. {{ $maxFileMb }} MB)</strong>.
                            </p>
                        </div>
                    </div>

                    <div class="overflow-x-auto border border-slate-200/80 rounded-xl">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50/80">
                                <tr class="text-xs font-bold text-slate-500 border-b border-slate-200/80">
                                    <th class="py-2.5 px-3 text-center w-14 font-bold">URUT</th>
                                    <th class="py-2.5 px-3 text-left font-bold">NAMA DOKUMEN (DROPDOWN PEGAWAI)</th>
                                    <th class="py-2.5 px-3 text-left w-60 font-bold">KOLOM STATIK PEGAWAI</th>
                                    <th class="py-2.5 px-3 text-center w-20 font-bold">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(doc, index) in documents" :key="doc._uid">
                                    <tr class="hover:bg-slate-50/50">
                                        <!-- Urut -->
                                        <td class="py-3 px-3 text-center text-slate-600 font-medium text-sm align-middle">
                                            <span x-text="index + 1"></span>
                                        </td>

                                        <!-- Nama Dokumen -->
                                        <td class="py-3 px-3 align-middle">
                                            <input type="hidden" :name="'documents[' + index + '][old_nama]'" :value="doc.old_nama">
                                            <input 
                                                type="text" 
                                                :name="'documents[' + index + '][nama]'" 
                                                x-model="doc.nama"
                                                required
                                                placeholder="Contoh: SK CPNS, SK PNS, Ijazah..."
                                                class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition"
                                            >
                                        </td>

                                        <!-- Info Kolom Statik per Nama Dokumen -->
                                        <td class="py-3 px-3 align-middle">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                                    Deskripsi
                                                </span>
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                                    File (Maks. {{ $maxFileMb }} MB)
                                                </span>
                                            </div>
                                        </td>

                                        <!-- Aksi Hapus -->
                                        <td class="py-3 px-3 text-center align-middle">
                                            <button 
                                                type="button" 
                                                @click="removeDocument(index)" 
                                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-rose-200 text-rose-600 bg-rose-50 hover:bg-rose-100 hover:text-rose-700 transition duration-150 cursor-pointer shadow-2xs"
                                                title="Hapus nama dokumen"
                                                aria-label="Hapus nama dokumen"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- Tombol Tambah Nama Dokumen -->
                    <div class="mt-4">
                        <button 
                            type="button" 
                            @click="addDocument()" 
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition cursor-pointer shadow-2xs"
                        >
                            <span class="font-bold">+</span> Tambah Nama Dokumen
                        </button>
                    </div>

                    <!-- Info Kolom Statik Bawaan -->
                    <!-- <div class="mt-6 p-4 bg-sky-50/50 border border-sky-200/80 rounded-xl">
                        <div class="flex items-center justify-between gap-2 mb-2.5">
                            <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Struktur Kolom Statik di Akun Pegawai</span>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-sky-100 text-[#0e578c]">Statik</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                            <div class="p-2.5 bg-white rounded-lg border border-slate-200/80">
                                <div class="font-semibold text-slate-800">1. Nama Dokumen</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">Tipe: Dropdown (dari daftar di atas)</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-lg border border-slate-200/80">
                                <div class="font-semibold text-slate-800">2. Deskripsi</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">Tipe: Teks Panjang (per nama dokumen)</div>
                            </div>
                            <div class="p-2.5 bg-white rounded-lg border border-slate-200/80">
                                <div class="font-semibold text-slate-800">3. File</div>
                                <div class="text-[11px] text-amber-700 font-medium mt-0.5">Tipe: Upload File (Maks. {{ $maxFileMb }} MB)</div>
                            </div>
                        </div>
                    </div> -->

                    <!-- Pratinjau Tampilan Sisi Pegawai -->
                    <!-- <div class="mt-5 p-4 bg-slate-50/80 border border-slate-200/80 rounded-xl space-y-3">
                        <div class="text-xs font-semibold text-slate-500">
                            Pratinjau tampilan dropdown di sisi pegawai
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama Dokumen (Dropdown)</label>
                                <select class="w-full h-9 px-2.5 text-xs rounded-lg border border-slate-300 bg-white text-slate-700">
                                    <option value="">-- Pilih Nama Dokumen --</option>
                                    <template x-for="(doc, index) in documents" :key="'preview-opt-' + index">
                                        <option x-show="doc.nama && doc.nama.trim().length > 0" x-text="doc.nama"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Deskripsi (Statik)</label>
                                <div class="h-9 px-2.5 rounded-lg border border-dashed border-slate-300 bg-white/80 flex items-center text-[11px] text-slate-400">
                                    Isian deskripsi dokumen...
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">File (Statik, Maks. {{ $maxFileMb }} MB)</label>
                                <div class="h-9 px-2.5 rounded-lg border border-dashed border-slate-300 bg-white/80 flex items-center text-[11px] text-slate-400">
                                    Unggah berkas (maks. {{ $maxFileMb }} MB)
                                </div>
                            </div>
                        </div>
                    </div> -->

                    <!-- Footer Action Buttons -->
                    <div class="mt-6 pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-end gap-4">
                        <div class="w-full sm:w-auto flex justify-end">
                            <button 
                                type="submit" 
                                class="w-full sm:w-auto px-6 py-2.5 bg-[#0e578c] hover:bg-[#0b4670] text-white text-sm font-semibold rounded-lg shadow-xs transition duration-150 cursor-pointer"
                            >
                                Simpan Tabel
                            </button>
                        </div>
                    </div>
                </form>
            @else
                <div class="p-12 text-center text-slate-400">
                    <p class="text-base font-medium text-slate-600 mb-3">Belum ada tabel yang dipilih atau dibuat.</p>
                    <button 
                        type="button" 
                        @click="openCreateModal = true"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-[#0e578c] hover:bg-[#0b4670] text-white text-sm font-semibold rounded-lg shadow-xs transition cursor-pointer"
                    >
                        <span>+ Buat Tabel Baru</span>
                    </button>
                </div>
            @endif
        </div>
    </div>

    <!-- Modal: Tambah Tabel Baru -->
    <div 
        x-show="openCreateModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
        @keydown.escape.window="openCreateModal = false"
    >
        <div 
            @click.away="openCreateModal = false" 
            class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-100 text-left relative z-10"
        >
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="text-base font-bold text-slate-800">Tambah Tabel Baru</h3>
                <button type="button" @click="openCreateModal = false" class="text-slate-400 hover:text-slate-600 transition cursor-pointer p-1">✕</button>
            </div>

            <form action="{{ route('tabel-user.store') }}" method="POST" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Nama Tabel <span class="text-rose-500">*</span></label>
                    <input 
                        type="text" 
                        name="nama" 
                        required 
                        placeholder="Contoh: Riwayat Kepangkatan" 
                        class="w-full px-3.5 py-2 text-sm rounded-lg border border-slate-300 text-slate-800 focus:outline-hidden focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition"
                    >
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button 
                        type="button" 
                        @click="openCreateModal = false" 
                        class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-5 py-2 text-sm font-semibold text-white bg-[#0e578c] hover:bg-[#0b4670] rounded-lg shadow-xs transition cursor-pointer"
                    >
                        Simpan Tabel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Konfirmasi Hapus Tabel -->
    <div 
        x-show="openDeleteModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
        @keydown.escape.window="openDeleteModal = false"
    >
        <div 
            @click.away="openDeleteModal = false" 
            class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-100 text-left relative z-10"
        >
            <div class="flex items-start gap-4">
                <div class="p-2.5 rounded-full bg-rose-100 text-rose-600 shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-800">
                        Hapus Tabel "<span x-text="deleteTarget.nama"></span>"?
                    </h3>
                    <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">
                        Tabel dan seluruh konfigurasi dokumen di dalamnya akan dihapus secara permanen. Tindakan ini tidak dapat dibatalkan.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2.5">
                <button 
                    type="button" 
                    @click="openDeleteModal = false" 
                    class="px-4 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition cursor-pointer"
                >
                    Batal
                </button>
                <form :action="'{{ url('/tabel-user') }}/' + deleteTarget.id" method="POST">
                    @csrf
                    @method('DELETE')
                    <button 
                        type="submit" 
                        class="px-4 py-2 text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-xs transition cursor-pointer"
                    >
                        Ya, Hapus Tabel
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
