<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use ZipArchive;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PegawaiController extends Controller
{
    public function index(Request $request)
    {
        $filters = [
            'search' => $request->query('search'),
            'unit_kerja' => $request->query('unit_kerja'),
            'golongan' => $request->query('golongan'),
            'status' => $request->query('status'),
            'pensiun' => $request->query('filter') === 'pensiun' ? '1' : $request->query('pensiun'),
        ];

        $query = Pegawai::filter($filters);

        $totalFiltered = (clone $query)->count();
        $pegawais = $query->orderBy('id', 'asc')->paginate(10)->withQueryString();
        $unitKerjas = UnitKerja::orderBy('nama_unit', 'asc')->get();

        // Also fetch all filtered as lightweight array for Alpine instant interaction if needed
        $allPegawai = (clone $query)->get();

        return view('pegawai.index', [
            'pegawais' => $pegawais,
            'totalFiltered' => $totalFiltered,
            'unitKerjas' => $unitKerjas,
            'filters' => $filters,
            'allPegawai' => $allPegawai,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nip' => 'required|string|max:50|unique:pegawais,nip',
            'nik' => 'nullable|string|max:50',
            'jabatan' => 'required|string|max:255',
            'gol' => 'nullable|string|max:20',
            'unit_kerja' => 'required|string|max:255',
            'status' => 'required|string|max:50',
            'usia' => 'nullable|integer|min:17|max:90',
            'tingkat_pendidikan' => 'nullable|string|max:50',
            'institusi' => 'nullable|string|max:255',
            'jurusan' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'no_hp' => 'nullable|string|max:50',
            'alamat' => 'nullable|string',
        ]);

        // Cari atau buat UnitKerja jika belum terdaftar
        $unit = UnitKerja::firstOrCreate(['nama_unit' => $validated['unit_kerja']]);
        $validated['unit_kerja_id'] = $unit->id;
        $validated['pendidikan'] = ($validated['tingkat_pendidikan'] ?? '') . ($validated['jurusan'] ? ' - ' . $validated['jurusan'] : '');

        Pegawai::create($validated);

        return redirect()->route('pegawai.index')
            ->with('success', 'Data pegawai ' . $validated['nama'] . ' berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $pegawai = Pegawai::findOrFail($id);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nip' => 'required|string|max:50|unique:pegawais,nip,' . $pegawai->id,
            'nik' => 'nullable|string|max:50',
            'jabatan' => 'required|string|max:255',
            'gol' => 'nullable|string|max:20',
            'unit_kerja' => 'required|string|max:255',
            'status' => 'required|string|max:50',
            'usia' => 'nullable|integer|min:17|max:90',
            'tingkat_pendidikan' => 'nullable|string|max:50',
            'institusi' => 'nullable|string|max:255',
            'jurusan' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'no_hp' => 'nullable|string|max:50',
            'alamat' => 'nullable|string',
        ]);

        $unit = UnitKerja::firstOrCreate(['nama_unit' => $validated['unit_kerja']]);
        $validated['unit_kerja_id'] = $unit->id;
        $validated['pendidikan'] = ($validated['tingkat_pendidikan'] ?? '') . ($validated['jurusan'] ? ' - ' . $validated['jurusan'] : '');

        $pegawai->update($validated);

        return redirect()->route('pegawai.index')
            ->with('success', 'Data pegawai ' . $pegawai->nama . ' berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $pegawai = Pegawai::findOrFail($id);
        $nama = $pegawai->nama;
        $pegawai->delete();

        return redirect()->route('pegawai.index')
            ->with('success', 'Data pegawai ' . $nama . ' berhasil dihapus.');
    }

    /**
     * Fitur Import Excel format DRH Kemenhub
     */
    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|mimes:xlsx,xls|max:15360',
        ]);

        $file = $request->file('file_excel');
        $zip = new ZipArchive();
        $importedCount = 0;

        if ($zip->open($file->getRealPath()) === true) {
            $sharedStrings = [];
            if (($index = $zip->locateName('xl/sharedStrings.xml')) !== false) {
                $xml = simplexml_load_string($zip->getFromIndex($index));
                foreach ($xml->si as $si) {
                    $sharedStrings[] = (string)($si->t ?? ($si->r ? implode('', array_map(fn($r) => (string)$r->t, iterator_to_array($si->r))) : ''));
                }
            }

            if (($index = $zip->locateName('xl/worksheets/sheet1.xml')) !== false) {
                $xml = simplexml_load_string($zip->getFromIndex($index));
                $rIdx = 0;

                foreach ($xml->sheetData->row as $row) {
                    $rIdx++;
                    if ($rIdx < 9) continue; // Melewati header baris 1-8

                    $rowData = [];
                    foreach ($row->c as $c) {
                        $attr = $c->attributes();
                        $colRef = preg_replace('/[0-9]/', '', (string)$attr['r']);
                        $type = (string)$attr['t'];
                        $val = (string)$c->v;
                        if ($type === 's') {
                            $rowData[$colRef] = $sharedStrings[(int)$val] ?? $val;
                        } else {
                            $rowData[$colRef] = $val;
                        }
                    }

                    $nama = trim($rowData['B'] ?? '');
                    $nip = trim($rowData['C'] ?? '');
                    if (empty($nama) || empty($nip)) continue;

                    $nik = ltrim(trim($rowData['D'] ?? ''), "'");
                    $idBkn = trim($rowData['E'] ?? '');
                    $karpeg = trim($rowData['F'] ?? '');
                    $jk = trim($rowData['G'] ?? '');
                    $agama = trim($rowData['H'] ?? '');
                    $gol = trim($rowData['I'] ?? '');
                    $tmtGol = trim($rowData['J'] ?? '');
                    $jabatan = trim($rowData['K'] ?? '');
                    $tmtJabatan = trim($rowData['L'] ?? '');
                    $unitKerja = trim($rowData['M'] ?? '');
                    $unitKantor = trim($rowData['N'] ?? '');
                    $eselon1 = trim($rowData['O'] ?? '');
                    $jenis = trim($rowData['P'] ?? 'PNS');
                    $statusPegawai = trim($rowData['Q'] ?? 'AKTIF');
                    $usia = (int)($rowData['R'] ?? 0);
                    $tingkatPendidikan = trim($rowData['S'] ?? '');
                    $institusi = trim($rowData['T'] ?? '');
                    $jurusan = trim($rowData['U'] ?? '');
                    $alamat = trim($rowData['V'] ?? '');
                    $email = trim($rowData['W'] ?? '');
                    $noHp = trim($rowData['X'] ?? '');
                    $statusAktif = trim($rowData['Y'] ?? 'Aktif');

                    $unit = UnitKerja::firstOrCreate(['nama_unit' => $unitKerja ?: 'Pusat PPSDMAP']);

                    Pegawai::updateOrCreate(
                        ['nip' => $nip],
                        [
                            'nama' => $nama,
                            'nik' => $nik,
                            'id_bkn' => $idBkn,
                            'karpeg' => $karpeg,
                            'jk' => $jk,
                            'agama' => $agama,
                            'gol' => $gol ?: ($jenis === 'PNS' ? 'III/a' : 'PPPK'),
                            'tmt_gol' => $tmtGol,
                            'jabatan' => $jabatan ?: 'Staf',
                            'tmt_jabatan' => $tmtJabatan,
                            'unit_kerja' => $unitKerja ?: 'Pusat PPSDMAP',
                            'unit_kerja_id' => $unit->id,
                            'unit_kantor' => $unitKantor,
                            'eselon_1' => $eselon1,
                            'status' => $jenis,
                            'status_kepegawaian' => $statusPegawai,
                            'usia' => $usia,
                            'tingkat_pendidikan' => $tingkatPendidikan,
                            'pendidikan' => $tingkatPendidikan . ($jurusan ? ' - ' . $jurusan : ''),
                            'institusi' => $institusi,
                            'jurusan' => $jurusan,
                            'alamat' => $alamat,
                            'email' => $email,
                            'no_hp' => $noHp,
                            'status_aktif' => $statusAktif,
                        ]
                    );
                    $importedCount++;
                }
            }
            $zip->close();

            return redirect()->route('pegawai.index')
                ->with('success', "Proses import berhasil! {$importedCount} data pegawai telah diperbarui/ditambahkan.");
        }

        return redirect()->route('pegawai.index')
            ->with('error', 'Gagal membaca file Excel. Pastikan format file adalah spreadsheet .xlsx yang valid.');
    }

    /**
     * Fitur Ekspor Data Pegawai ke file CSV / Excel kompatibel
     */
    public function export(Request $request): StreamedResponse
    {
        $filters = [
            'search' => $request->query('search'),
            'unit_kerja' => $request->query('unit_kerja'),
            'golongan' => $request->query('golongan'),
            'status' => $request->query('status'),
            'pensiun' => $request->query('filter') === 'pensiun' ? '1' : $request->query('pensiun'),
        ];

        $pegawais = Pegawai::filter($filters)->orderBy('id', 'asc')->get();
        $fileName = 'Data_Pegawai_PPSDMAP_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($pegawais) {
            $handle = fopen('php://output', 'w');
            // Menambahkan BOM UTF-8 agar karakter bahasa Indonesia terbuka rapi di Microsoft Excel
            fputs($handle, "\xEF\xBB\xBF");

            // Header Kolom
            fputcsv($handle, [
                'No', 'Nama', 'NIP', 'NIK', 'ID BKN', 'Karpeg', 'Jenis Kelamin', 'Agama',
                'Golongan', 'TMT Golongan', 'Nama Jabatan', 'TMT Jabatan', 'Unit Kerja',
                'Jenis Pegawai', 'Status Kepegawaian', 'Usia', 'Pendidikan', 'Institusi',
                'Jurusan', 'Alamat', 'Email', 'No HP', 'Status'
            ]);

            foreach ($pegawais as $idx => $p) {
                fputcsv($handle, [
                    $idx + 1,
                    $p->nama,
                    "'" . $p->nip,
                    "'" . $p->nik,
                    $p->id_bkn,
                    $p->karpeg,
                    $p->jk,
                    $p->agama,
                    $p->gol,
                    $p->tmt_gol,
                    $p->jabatan,
                    $p->tmt_jabatan,
                    $p->unit_kerja,
                    $p->status,
                    $p->status_kepegawaian,
                    $p->usia,
                    $p->tingkat_pendidikan,
                    $p->institusi,
                    $p->jurusan,
                    $p->alamat,
                    $p->email,
                    "'" . $p->no_hp,
                    $p->status_aktif
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
