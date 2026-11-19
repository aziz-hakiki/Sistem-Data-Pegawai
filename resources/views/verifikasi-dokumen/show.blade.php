@extends('layouts.app', ['title' => 'Dokumen Pegawai - ' . $pegawai->nama])

@section('content')
<div class="space-y-6 max-w-7xl mx-auto" x-data="verifikasiDokumenPegawaiManager()">
    
    <!-- Flash Messages (Sukses / Error) -->
    @include('partials.alerts')

    <!-- Breadcrumb & Navigasi Kembali -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs text-slate-500">
            <a href="{{ route('verifikasi-dokumen.index') }}" class="hover:text-[#0e578c] transition flex items-center gap-1 font-medium">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>Kembali ke Daftar Pegawai</span>
            </a>
            <span>/</span>
            <span class="text-slate-800 font-semibold truncate max-w-[200px]">{{ $pegawai->nama }}</span>
        </div>

        <a 
            href="{{ route('verifikasi-dokumen.index') }}" 
            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold shadow-2xs transition self-start sm:self-auto cursor-pointer"
        >
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>Daftar Pegawai</span>
        </a>
    </div>

    <!-- Kartu Profil Singkat Pegawai -->
    

    <!-- Filter & Toolbar Pencarian Dokumen Pegawai -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('verifikasi-dokumen.show', $pegawai->id) }}" class="flex items-center gap-3 w-full flex-wrap lg:flex-nowrap">
            <!-- Input Pencarian (Kategori Dokumen) -->
            <div class="relative flex-1 min-w-[200px]">
                <input 
                    type="text" 
                    name="q" 
                    value="{{ request('q') }}" 
                    placeholder="Cari nama tabel atau kategori dokumen..." 
                    class="w-full pl-9 pr-8 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition shadow-2xs h-10"
                >
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                @if(request('q'))
                    <a 
                        href="{{ route('verifikasi-dokumen.show', ['id' => $pegawai->id, 'tabel_id' => request('tabel_id'), 'status' => request('status')]) }}" 
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5"
                        title="Hapus pencarian teks"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </a>
                @endif
            </div>

            <!-- Filter Berdasarkan Status Verifikasi -->
            <div class="w-40 lg:w-48 shrink-0">
                <select 
                    name="status" 
                    onchange="this.form.submit()"
                    class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 text-slate-800 bg-white focus:outline-none focus:ring-2 focus:ring-[#0e578c] focus:border-transparent transition shadow-2xs cursor-pointer h-10"
                >
                    <option value="">Semua Status</option>
                    <option value="menunggu" {{ request('status') == 'menunggu' ? 'selected' : '' }}>⏳ Menunggu Verifikasi</option>
                    <option value="terverifikasi" {{ request('status') == 'terverifikasi' ? 'selected' : '' }}>✅ Disetujui</option>
                    <option value="ditolak" {{ request('status') == 'ditolak' ? 'selected' : '' }}>❌ Ditolak</option>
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
            @if(request('q') || request('tabel_id') || request('status'))
                <a 
                    href="{{ route('verifikasi-dokumen.show', $pegawai->id) }}" 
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

    <!-- Tabel Data Pengajuan Dokumen Pegawai Terpilih -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Daftar Dokumen Pegawai</h2>
                <p class="text-[11px] text-slate-400 mt-0.5">Tabel berkas dokumen khusus milik <strong>{{ $pegawai->nama }}</strong>.</p>
            </div>
            <span class="text-xs text-slate-500 font-medium">Total: {{ $rows->total() }} dokumen</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs whitespace-nowrap">
                <thead class="bg-slate-50/75 border-b border-slate-200/70 text-slate-500 uppercase tracking-wider font-semibold text-[11px]">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4 min-w-[170px]">Kategori Dokumen</th>
                        <th class="py-3 px-4 min-w-[280px]">Isian & Berkas Dokumen</th>
                        <th class="py-3 px-4 text-center min-w-[130px]">Waktu Kirim</th>
                        <th class="py-3 px-4 text-center min-w-[140px]">Status</th>
                        <th class="py-3 px-4 text-center min-w-[160px]">Aksi Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($rows as $idx => $row)
                        <tr class="hover:bg-slate-50/80 transition {{ $row->status === 'menunggu' ? 'bg-amber-50/20' : '' }}">
                            <!-- No -->
                            <td class="py-3.5 px-4 text-center text-slate-400 font-medium align-middle">
                                {{ $rows->firstItem() + $idx }}
                            </td>

                            <!-- Kategori Dokumen (DynamicTable) -->
                            <td class="py-3.5 px-4 align-middle">
                                <div class="font-semibold text-slate-800 text-xs tracking-tight">
                                    {{ $row->table?->nama ?? 'Tabel Dokumen' }}
                                </div>
                                @if($row->table?->deskripsi)
                                    <div class="text-[11px] text-slate-400 line-clamp-1 mt-0.5" title="{{ $row->table->deskripsi }}">
                                        {{ $row->table->deskripsi }}
                                    </div>
                                @endif
                            </td>

                            <!-- Isian Kolom & Berkas Dokumen -->
                            <td class="py-3.5 px-4 align-middle">
                                <div class="space-y-1.5 max-w-sm">
                                    @if($row->table && $row->table->columns->isNotEmpty())
                                        @foreach($row->table->columns as $col)
                                            @php
                                                $val = $row->values[$col->id] ?? null;
                                            @endphp
                                            <div class="flex items-start gap-2 text-xs">
                                                <div class="flex-1 text-slate-700 text-xs min-w-0">
                                                    @if($col->tipe === 'upload_file')
                                                        @if(is_array($val) && !empty($val['file_path']))
                                                            <a 
                                                                href="{{ asset('storage/' . $val['file_path']) }}" 
                                                                target="_blank" 
                                                                class="inline-flex items-center gap-1.5 text-[#0e578c] hover:text-[#0b4670] font-medium hover:underline transition max-w-full"
                                                                title="Buka / Unduh Berkas"
                                                            >
                                                                <svg class="w-3.5 h-3.5 text-[#0e578c] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                                </svg>
                                                                <span class="truncate max-w-[180px]">{{ $val['original_name'] ?? 'Lihat Berkas' }}</span>
                                                                @if(!empty($val['file_size']))
                                                                    <span class="text-[11px] text-slate-400 font-normal shrink-0">({{ $val['file_size'] }})</span>
                                                                @endif
                                                            </a>
                                                        @else
                                                            <span class="text-slate-400 italic text-[11px]">Tidak ada berkas</span>
                                                        @endif
                                                    @elseif($col->tipe === 'tanggal')
                                                        @php
                                                            $tgl = '-';
                                                            if (!empty($val)) {
                                                                try {
                                                                    $tgl = \Carbon\Carbon::parse($val)->translatedFormat('d M Y');
                                                                } catch (\Throwable $e) {
                                                                    $tgl = $val;
                                                                }
                                                            }
                                                        @endphp
                                                        <span class="font-medium text-slate-800">{{ $tgl }}</span>
                                                    @else
                                                        <span class="font-medium text-slate-800 break-words" title="{{ is_array($val) ? json_encode($val) : $val }}">
                                                            {{ is_array($val) ? json_encode($val) : ($val ?: '-') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">-</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Waktu Kirim -->
                            <td class="py-3.5 px-4 text-center text-slate-500 align-middle">
                                <div class="text-xs font-medium text-slate-700">
                                    {{ $row->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y') }}
                                </div>
                                <div class="text-[10px] text-slate-400 font-mono">
                                    {{ $row->created_at->timezone('Asia/Jakarta')->translatedFormat('H:i') }} WIB
                                </div>
                            </td>

                            <!-- Status Verifikasi -->
                            <td class="py-3.5 px-4 text-center align-middle">
                                @if($row->status === 'terverifikasi')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        <span>Terverifikasi</span>
                                    </span>
                                @elseif($row->status === 'ditolak')
                                    <div class="inline-flex flex-col items-center">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                            <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span>Ditolak</span>
                                        </span>
                                        @if($row->catatan)
                                            <span class="text-[10px] text-rose-600 truncate max-w-[140px] mt-0.5" title="{{ $row->catatan }}">
                                                "{{ $row->catatan }}"
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <svg class="w-3.5 h-3.5 text-amber-600 animate-pulse" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>Menunggu</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi Verifikasi -->
                            <td class="py-3.5 px-4 text-center align-middle">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <!-- Tombol Setujui / Verifikasi -->
                                    @if($row->status !== 'terverifikasi')
                                        <form action="{{ route('verifikasi-dokumen.update-status', $row->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="terverifikasi">
                                            <button 
                                                type="submit" 
                                                class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold shadow-2xs transition inline-flex items-center gap-1 cursor-pointer"
                                                title="Setujui dan Verifikasi Dokumen Ini"
                                                onclick="return confirm('Apakah Anda yakin ingin menyetujui (memverifikasi) dokumen ini?')"
                                            >
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>Setujui</span>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Tombol Tolak (Buka Modal Catatan) -->
                                    @if($row->status !== 'ditolak')
                                        <button 
                                            type="button" 
                                            @click="openRejectModal({{ json_encode($row->id) }}, {{ json_encode($pegawai->nama) }}, {{ json_encode($row->table?->nama ?? 'Dokumen') }})"
                                            class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold shadow-2xs transition inline-flex items-center gap-1 cursor-pointer"
                                            title="Tolak Dokumen dengan Catatan"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span>Tolak</span>
                                        </button>
                                    @endif

                                    <!-- Tombol Reset ke Menunggu jika sudah terverifikasi/ditolak -->
                                    @if($row->status !== 'menunggu')
                                        <form action="{{ route('verifikasi-dokumen.update-status', $row->id) }}" method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="status" value="menunggu">
                                            <button 
                                                type="submit" 
                                                class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-medium transition cursor-pointer"
                                                title="Kembalikan Status ke Menunggu"
                                            >
                                                Reset
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Tombol Hapus Dokumen -->
                                    <form action="{{ route('verifikasi-dokumen.destroy', $row->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data pengajuan berkas ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button 
                                            type="submit" 
                                            class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition cursor-pointer"
                                            title="Hapus Data Dokumen"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <p class="font-medium text-slate-600">Belum ada pengajuan dokumen untuk pegawai ini.</p>
                                <p class="text-xs text-slate-400 mt-1">Pegawai ini belum mengunggah dokumen atau filter pencarian tidak cocok.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($rows->hasPages())
            <div class="px-6 py-4 border-t border-slate-100">
                {{ $rows->links() }}
            </div>
        @endif
    </div>

    <!-- Modal: Tolak Dokumen (Dengan Alasan / Catatan) -->
    <div 
        x-show="showRejectModal" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 flex items-center justify-center p-4"
        @keydown.escape.window="showRejectModal = false"
    >
        <div 
            @click.away="showRejectModal = false" 
            class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-100 text-left relative z-10"
        >
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-rose-100 text-rose-600 flex items-center justify-center font-bold">
                        ✕
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">Tolak Dokumen</h3>
                        <p class="text-[11px] text-slate-400" x-text="rejectData.tableNama + ' - ' + rejectData.pegawaiNama"></p>
                    </div>
                </div>
                <button type="button" @click="showRejectModal = false" class="text-slate-400 hover:text-slate-600 transition p-1">✕</button>
            </div>

            <form :action="'{{ url('/verifikasi-dokumen') }}/' + rejectData.id + '/status'" method="POST" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="status" value="ditolak">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Alasan / Catatan Penolakan <span class="text-rose-500">*</span>
                    </label>
                    <textarea 
                        name="catatan" 
                        required 
                        rows="3" 
                        placeholder="Contoh: Berkas tidak terbaca jelas, silakan scan ulang dokumen asli dan unggah kembali." 
                        class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500/20 focus:border-rose-500 transition shadow-2xs"
                    ></textarea>
                    <span class="text-[10px] text-slate-400 block mt-1">Catatan ini akan tampil di menu dokumen pegawai agar pegawai mengetahui perbaikan yang diperlukan.</span>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button 
                        type="button" 
                        @click="showRejectModal = false" 
                        class="px-4 py-2 text-xs font-medium text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition cursor-pointer"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        class="px-5 py-2 text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 rounded-lg shadow-xs transition cursor-pointer inline-flex items-center gap-1.5"
                    >
                        <span>Ya, Tolak Dokumen</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
function verifikasiDokumenPegawaiManager() {
    return {
        showRejectModal: false,
        rejectData: {
            id: null,
            pegawaiNama: '',
            tableNama: ''
        },

        openRejectModal(id, pegawaiNama, tableNama) {
            this.rejectData = {
                id: id,
                pegawaiNama: pegawaiNama,
                tableNama: tableNama
            };
            this.showRejectModal = true;
        }
    };
}
</script>
@endsection
