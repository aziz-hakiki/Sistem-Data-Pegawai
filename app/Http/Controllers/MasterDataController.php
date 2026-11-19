<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MasterData;
use App\Models\UnitKerja;
use App\Models\Pegawai;

class MasterDataController extends Controller
{
    /**
     * Tampilkan halaman Data Master dengan kategori / tab yang aktif
     */
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'golongan');
        $validTabs = ['golongan', 'jabatan', 'unit_kerja', 'status_kepegawaian', 'jenjang_pendidikan'];
        if (!in_array($activeTab, $validTabs)) {
            $activeTab = 'golongan';
        }

        $search = trim($request->query('search', ''));

        // Hitung total data di tiap tab untuk badge
        $tabCounts = [
            'golongan' => MasterData::where('kategori', 'golongan')->count(),
            'jabatan' => MasterData::where('kategori', 'jabatan')->count(),
            'unit_kerja' => UnitKerja::count(),
            'status_kepegawaian' => MasterData::where('kategori', 'status_kepegawaian')->count(),
            'jenjang_pendidikan' => MasterData::where('kategori', 'jenjang_pendidikan')->count(),
        ];

        // Ambil data untuk tab aktif
        if ($activeTab === 'unit_kerja') {
            $query = UnitKerja::query();
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_unit', 'like', "%{$search}%")
                      ->orWhere('singkatan', 'like', "%{$search}%");
                });
            }
            $items = $query->orderBy('nama_unit', 'asc')->get();

            // Hitung pegawai per unit kerja
            $pegawaiCounts = Pegawai::selectRaw('unit_kerja, count(*) as total')
                ->groupBy('unit_kerja')
                ->pluck('total', 'unit_kerja')
                ->toArray();

            foreach ($items as $item) {
                $item->pegawai_count = $pegawaiCounts[$item->nama_unit] ?? 0;
            }
        } else {
            $query = MasterData::where('kategori', $activeTab);
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                      ->orWhere('kode', 'like', "%{$search}%")
                      ->orWhere('keterangan', 'like', "%{$search}%");
                });
            }

            if ($activeTab === 'golongan') {
                $items = $query->orderBy('kode', 'asc')->orderBy('urutan', 'asc')->orderBy('nama', 'asc')->get();
                $pegawaiCounts = Pegawai::selectRaw('gol, count(*) as total')
                    ->whereNotNull('gol')
                    ->groupBy('gol')
                    ->pluck('total', 'gol')
                    ->toArray();

                foreach ($items as $item) {
                    $item->pegawai_count = $pegawaiCounts[$item->nama] ?? 0;
                }
            } elseif ($activeTab === 'jabatan') {
                $items = $query->orderBy('nama', 'asc')->get();
                $pegawaiCounts = Pegawai::selectRaw('jabatan, count(*) as total')
                    ->whereNotNull('jabatan')
                    ->groupBy('jabatan')
                    ->pluck('total', 'jabatan')
                    ->toArray();

                foreach ($items as $item) {
                    $item->pegawai_count = $pegawaiCounts[$item->nama] ?? 0;
                }
            } elseif ($activeTab === 'status_kepegawaian') {
                $items = $query->orderBy('urutan', 'asc')->orderBy('nama', 'asc')->get();
                $pegawaiCounts = Pegawai::selectRaw('status, count(*) as total')
                    ->whereNotNull('status')
                    ->groupBy('status')
                    ->pluck('total', 'status')
                    ->toArray();

                foreach ($items as $item) {
                    $item->pegawai_count = $pegawaiCounts[$item->nama] ?? 0;
                }
            } else { // jenjang_pendidikan
                $items = $query->orderBy('urutan', 'asc')->orderBy('nama', 'asc')->get();
                $pegawaiCounts = Pegawai::selectRaw('tingkat_pendidikan, count(*) as total')
                    ->whereNotNull('tingkat_pendidikan')
                    ->groupBy('tingkat_pendidikan')
                    ->pluck('total', 'tingkat_pendidikan')
                    ->toArray();

                foreach ($items as $item) {
                    $item->pegawai_count = $pegawaiCounts[$item->nama] ?? 0;
                }
            }
        }

        // Ambil daftar status kepegawaian
        $statusKepegawaianList = MasterData::where('kategori', 'status_kepegawaian')
            ->orderBy('urutan', 'asc')
            ->pluck('nama')
            ->toArray();

        if (empty($statusKepegawaianList)) {
            $statusKepegawaianList = ['PNS', 'PPPK', 'PPPK PARUH WAKTU'];
        }

        // Kategori khusus golongan: Hanya 2 kelompok (PNS & Lainnya vs PPPK & PPPK Paruh Waktu)
        $golonganOptions = [
            ['value' => 'PNS', 'label' => 'PNS & Status Lainnya'],
            ['value' => 'PPPK', 'label' => 'PPPK / PPPK Paruh Waktu'],
        ];

        return view('master-data.index', [
            'activeTab' => $activeTab,
            'items' => $items,
            'tabCounts' => $tabCounts,
            'search' => $search,
            'statusKepegawaianList' => $statusKepegawaianList,
            'golonganOptions' => $golonganOptions,
        ]);
    }

    /**
     * Tambah data master baru
     */
    public function store(Request $request)
    {
        $kategori = $request->input('kategori');

        if ($kategori === 'unit_kerja') {
            $validated = $request->validate([
                'nama_unit' => 'required|string|max:255|unique:unit_kerjas,nama_unit',
                'singkatan' => 'nullable|string|max:50',
            ], [
                'nama_unit.required' => 'Nama unit kerja wajib diisi.',
                'nama_unit.unique' => 'Nama unit kerja sudah terdaftar.',
            ]);

            UnitKerja::create($validated);

            return redirect()->route('master-data.index', ['tab' => 'unit_kerja'])
                ->with('success', 'Unit Kerja "' . $validated['nama_unit'] . '" berhasil ditambahkan.');
        }

        $validated = $request->validate([
            'kategori' => 'required|string|in:golongan,jabatan,status_kepegawaian,jenjang_pendidikan',
            'nama' => 'required|string|max:255',
            'kode' => 'nullable|string|max:50',
            'urutan' => 'nullable|integer',
            'keterangan' => 'nullable|string|max:255',
        ], [
            'nama.required' => 'Nama pilihan dropdown wajib diisi.',
        ]);

        $kategori = $validated['kategori'];
        if ($kategori === 'golongan') {
            $rawKode = !empty($validated['kode']) ? trim($validated['kode']) : 'PNS';
            $kode = (stripos($rawKode, 'PPPK') !== false) ? 'PPPK' : 'PNS';
        } else {
            $kode = null;
        }

        // Cek duplikasi nama pada kategori dan kode yang sama
        $exists = MasterData::where('kategori', $kategori)
            ->where('nama', trim($validated['nama']))
            ->when(!empty($kode), function ($q) use ($kode) {
                return $q->where('kode', $kode);
            })
            ->exists();

        if ($exists) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Data master "' . $validated['nama'] . '" sudah ada di kategori ini.');
        }

        $targetUrutan = !empty($validated['urutan']) ? (int) $validated['urutan'] : null;

        // Atur pergeseran urutan otomatis (auto-shift) untuk kategori yang memiliki urutan
        if (in_array($kategori, ['golongan', 'status_kepegawaian', 'jenjang_pendidikan'])) {
            $maxUrutan = (int) $this->getOrderedQuery($kategori, $kode)->max('urutan');

            if ($targetUrutan === null || $targetUrutan <= 0 || $targetUrutan > $maxUrutan + 1) {
                $targetUrutan = $maxUrutan + 1;
            } else {
                // Geser ke bawah (+1) semua item yang urutannya >= targetUrutan agar tidak dobel
                $this->getOrderedQuery($kategori, $kode)
                    ->where('urutan', '>=', $targetUrutan)
                    ->increment('urutan');
            }
        } else {
            $targetUrutan = 0;
        }

        MasterData::create([
            'kategori' => $kategori,
            'nama' => trim($validated['nama']),
            'kode' => $kode,
            'urutan' => $targetUrutan,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        // Normalisasi urutan agar 1, 2, 3, 4, ... konsisten
        if (in_array($kategori, ['golongan', 'status_kepegawaian', 'jenjang_pendidikan'])) {
            $this->reindexUrutan($kategori, $kode);
        }

        return redirect()->route('master-data.index', ['tab' => $kategori])
            ->with('success', 'Data master "' . $validated['nama'] . '" berhasil ditambahkan pada urutan ke-' . $targetUrutan . '.');
    }

    /**
     * Perbarui data master
     */
    public function update(Request $request, $id)
    {
        $kategori = $request->input('kategori');

        if ($kategori === 'unit_kerja') {
            $unit = UnitKerja::findOrFail($id);
            $validated = $request->validate([
                'nama_unit' => 'required|string|max:255|unique:unit_kerjas,nama_unit,' . $unit->id,
                'singkatan' => 'nullable|string|max:50',
            ]);

            $oldNama = $unit->nama_unit;
            $unit->update($validated);

            // Jika nama unit kerja berubah, sinkronkan juga nama string di pegawais
            if ($oldNama !== $validated['nama_unit']) {
                Pegawai::where('unit_kerja', $oldNama)->update(['unit_kerja' => $validated['nama_unit']]);
            }

            return redirect()->route('master-data.index', ['tab' => 'unit_kerja'])
                ->with('success', 'Unit Kerja "' . $unit->nama_unit . '" berhasil diperbarui.');
        }

        $item = MasterData::findOrFail($id);
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'nullable|string|max:50',
            'urutan' => 'nullable|integer',
            'keterangan' => 'nullable|string|max:255',
        ]);

        $oldNama = $item->nama;
        $newNama = trim($validated['nama']);
        $cat = $item->kategori;

        $oldKode = $item->kode;
        if ($cat === 'golongan') {
            $rawKode = !empty($validated['kode']) ? trim($validated['kode']) : 'PNS';
            $newKode = (stripos($rawKode, 'PPPK') !== false) ? 'PPPK' : 'PNS';
        } else {
            $newKode = null;
        }

        $oldUrutan = (int) $item->urutan;
        $newUrutan = !empty($validated['urutan']) ? (int) $validated['urutan'] : $oldUrutan;

        // Atur pergeseran urutan otomatis saat diedit
        if (in_array($cat, ['golongan', 'status_kepegawaian', 'jenjang_pendidikan'])) {
            if ($oldKode !== $newKode) {
                // Berpindah kelompok/kode: tutup celah pada kelompok lama
                $this->getOrderedQuery($cat, $oldKode)
                    ->where('id', '!=', $item->id)
                    ->where('urutan', '>', $oldUrutan)
                    ->decrement('urutan');
                $this->reindexUrutan($cat, $oldKode);

                // Buat ruang pada kelompok baru
                $maxNew = (int) $this->getOrderedQuery($cat, $newKode)->where('id', '!=', $item->id)->max('urutan');
                if ($newUrutan <= 0 || $newUrutan > $maxNew + 1) {
                    $newUrutan = $maxNew + 1;
                } else {
                    $this->getOrderedQuery($cat, $newKode)
                        ->where('id', '!=', $item->id)
                        ->where('urutan', '>=', $newUrutan)
                        ->increment('urutan');
                }
            } else {
                // Berada pada kelompok yang sama
                $maxUrutan = (int) $this->getOrderedQuery($cat, $newKode)->where('id', '!=', $item->id)->max('urutan') + 1;
                if ($newUrutan <= 0) {
                    $newUrutan = 1;
                } elseif ($newUrutan > $maxUrutan) {
                    $newUrutan = $maxUrutan;
                }

                if ($newUrutan < $oldUrutan) {
                    // Geser ke bawah (+1) item di antara [newUrutan, oldUrutan - 1]
                    $this->getOrderedQuery($cat, $newKode)
                        ->where('id', '!=', $item->id)
                        ->whereBetween('urutan', [$newUrutan, $oldUrutan - 1])
                        ->increment('urutan');
                } elseif ($newUrutan > $oldUrutan) {
                    // Geser ke atas (-1) item di antara [oldUrutan + 1, newUrutan]
                    $this->getOrderedQuery($cat, $newKode)
                        ->where('id', '!=', $item->id)
                        ->whereBetween('urutan', [$oldUrutan + 1, $newUrutan])
                        ->decrement('urutan');
                }
            }
        } else {
            $newUrutan = 0;
        }

        $item->update([
            'nama' => $newNama,
            'kode' => $newKode,
            'urutan' => $newUrutan,
            'keterangan' => $validated['keterangan'] ?? null,
        ]);

        // Normalisasi urutan agar 1, 2, 3, 4, ... rapi
        if (in_array($cat, ['golongan', 'status_kepegawaian', 'jenjang_pendidikan'])) {
            $this->reindexUrutan($cat, $newKode);
        }

        // Sinkronkan ke data Pegawai jika namanya berubah
        if ($oldNama !== $newNama) {
            if ($item->kategori === 'jabatan') {
                Pegawai::where('jabatan', $oldNama)->update(['jabatan' => $newNama]);
            } elseif ($item->kategori === 'golongan') {
                Pegawai::where('gol', $oldNama)->update(['gol' => $newNama]);
            } elseif ($item->kategori === 'status_kepegawaian') {
                Pegawai::where('status', $oldNama)->update(['status' => $newNama]);
                MasterData::where('kategori', 'golongan')->where('kode', $oldNama)->update(['kode' => $newNama]);
            } elseif ($item->kategori === 'jenjang_pendidikan') {
                Pegawai::where('tingkat_pendidikan', $oldNama)->update(['tingkat_pendidikan' => $newNama]);
            }
        }

        return redirect()->route('master-data.index', ['tab' => $item->kategori])
            ->with('success', 'Data master "' . $item->nama . '" berhasil diperbarui pada urutan ke-' . $newUrutan . '.');
    }

    /**
     * Hapus data master
     */
    public function destroy(Request $request, $id)
    {
        $kategori = $request->input('kategori');

        if ($kategori === 'unit_kerja') {
            $unit = UnitKerja::findOrFail($id);
            $inUseCount = Pegawai::where('unit_kerja_id', $unit->id)
                ->orWhere('unit_kerja', $unit->nama_unit)
                ->count();

            if ($inUseCount > 0) {
                return redirect()->route('master-data.index', ['tab' => 'unit_kerja'])
                    ->with('error', 'Unit Kerja "' . $unit->nama_unit . '" tidak dapat dihapus karena masih digunakan oleh ' . $inUseCount . ' data pegawai.');
            }

            $nama = $unit->nama_unit;
            $unit->delete();

            return redirect()->route('master-data.index', ['tab' => 'unit_kerja'])
                ->with('success', 'Unit Kerja "' . $nama . '" berhasil dihapus.');
        }

        $item = MasterData::findOrFail($id);
        $tab = $item->kategori;
        $itemCat = $item->kategori;
        $itemKode = $item->kode;
        $itemUrutan = (int) $item->urutan;

        // Cek keterkaitan dengan tabel Pegawai
        $inUseCount = 0;
        if ($item->kategori === 'jabatan') {
            $inUseCount = Pegawai::where('jabatan', $item->nama)->count();
        } elseif ($item->kategori === 'golongan') {
            $inUseCount = Pegawai::where('gol', $item->nama)->count();
        } elseif ($item->kategori === 'status_kepegawaian') {
            $inUseCount = Pegawai::where('status', $item->nama)->count();
            $inGolonganCount = MasterData::where('kategori', 'golongan')->where('kode', $item->nama)->count();
            if ($inGolonganCount > 0) {
                return redirect()->route('master-data.index', ['tab' => $tab])
                    ->with('error', 'Status kepegawaian "' . $item->nama . '" tidak dapat dihapus karena masih digunakan pada ' . $inGolonganCount . ' data pangkat/golongan.');
            }
        } elseif ($item->kategori === 'jenjang_pendidikan') {
            $inUseCount = Pegawai::where('tingkat_pendidikan', $item->nama)->count();
        }

        if ($inUseCount > 0) {
            return redirect()->route('master-data.index', ['tab' => $tab])
                ->with('error', 'Data master "' . $item->nama . '" tidak dapat dihapus karena masih digunakan oleh ' . $inUseCount . ' data pegawai.');
        }

        $nama = $item->nama;
        $item->delete();

        // Rapikan nomor urutan setelah penghapusan agar tidak ada nomor yang bolong
        if (in_array($itemCat, ['golongan', 'status_kepegawaian', 'jenjang_pendidikan'])) {
            $this->getOrderedQuery($itemCat, $itemKode)
                ->where('urutan', '>', $itemUrutan)
                ->decrement('urutan');

            $this->reindexUrutan($itemCat, $itemKode);
        }

        return redirect()->route('master-data.index', ['tab' => $tab])
            ->with('success', 'Data master "' . $nama . '" berhasil dihapus.');
    }

    /**
     * Query helper untuk data yang memiliki urutan
     */
    private function getOrderedQuery(string $kategori, ?string $kode = null)
    {
        $query = MasterData::where('kategori', $kategori);
        if ($kategori === 'golongan') {
            $kode = !empty($kode) ? trim($kode) : 'PNS';
            $kode = (stripos($kode, 'PPPK') !== false) ? 'PPPK' : 'PNS';
            $query->where('kode', $kode);
        }
        return $query;
    }

    /**
     * Normalisasi nomor urutan agar berurutan 1, 2, 3, 4, ... tanpa jeda atau nomor ganda
     */
    private function reindexUrutan(string $kategori, ?string $kode = null)
    {
        if (!in_array($kategori, ['golongan', 'status_kepegawaian', 'jenjang_pendidikan'])) {
            return;
        }

        $items = $this->getOrderedQuery($kategori, $kode)
            ->orderBy('urutan', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $seq = 1;
        foreach ($items as $item) {
            if ($item->urutan !== $seq) {
                $item->update(['urutan' => $seq]);
            }
            $seq++;
        }
    }
}

