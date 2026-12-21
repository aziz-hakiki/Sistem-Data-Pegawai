<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\MasterData;
use ZipArchive;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use OpenSpout\Writer\XLSX\Writer;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;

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

        // 1. Data Golongan dari Master Data
        $golonganPns = MasterData::where('kategori', 'golongan')
            ->where('kode', 'PNS')
            ->orderBy('urutan', 'asc')
            ->pluck('nama')
            ->toArray();
        if (empty($golonganPns)) {
            $golonganPns = [
                'IV/e', 'IV/d', 'IV/c', 'IV/b', 'IV/a',
                'III/d', 'III/c', 'III/b', 'III/a',
                'II/d', 'II/c', 'II/b', 'II/a',
                'I/d', 'I/c', 'I/b', 'I/a'
            ];
        }

        $golonganPppk = MasterData::where('kategori', 'golongan')
            ->where('kode', 'PPPK')
            ->orderBy('urutan', 'asc')
            ->pluck('nama')
            ->toArray();
        if (empty($golonganPppk)) {
            $golonganPppk = [
                'XVII', 'XVI', 'XV', 'XIV', 'XIII', 'XII', 'XI', 'X',
                'IX', 'VIII', 'VII', 'VI', 'V', 'IV', 'III', 'II', 'I'
            ];
        }

        $golonganByStatus = MasterData::where('kategori', 'golongan')
            ->orderBy('urutan', 'asc')
            ->get(['nama', 'kode'])
            ->groupBy('kode')
            ->map(fn($group) => $group->pluck('nama')->toArray())
            ->toArray();

        // 2. Data Jabatan dari Master Data + DB fallback
        $masterJabatans = MasterData::where('kategori', 'jabatan')
            ->orderBy('nama', 'asc')
            ->pluck('nama')
            ->toArray();

        $dbJabatans = Pegawai::whereNotNull('jabatan')
            ->where('jabatan', '!=', '')
            ->distinct()
            ->pluck('jabatan')
            ->toArray();

        $jabatans = collect(array_unique(array_merge($masterJabatans, $dbJabatans)))->sort()->values();

        // 3. Data Status Kepegawaian dari Master Data
        $statusKepegawaian = MasterData::where('kategori', 'status_kepegawaian')
            ->orderBy('urutan', 'asc')
            ->pluck('nama')
            ->toArray();
        if (empty($statusKepegawaian)) {
            $statusKepegawaian = ['PNS', 'PPPK', 'PPPK PARUH WAKTU'];
        }

        // 4. Data Jenjang Pendidikan dari Master Data
        $jenjangPendidikan = MasterData::where('kategori', 'jenjang_pendidikan')
            ->orderBy('urutan', 'asc')
            ->pluck('nama')
            ->toArray();
        if (empty($jenjangPendidikan)) {
            $jenjangPendidikan = ['S-3', 'S-2', 'S-1', 'D-IV', 'D-III', 'SLTA'];
        }

        // 5. Data Jabatan Unit Kerja dari Master Data (opsional per pegawai)
        $jabatanUnitKerjaList = MasterData::where('kategori', 'jabatan_unit_kerja')
            ->orderBy('urutan', 'asc')
            ->orderBy('nama', 'asc')
            ->pluck('nama')
            ->toArray();

        return view('pegawai.index', [
            'pegawais' => $pegawais,
            'totalFiltered' => $totalFiltered,
            'unitKerjas' => $unitKerjas,
            'jabatans' => $jabatans,
            'jabatanUnitKerjaList' => $jabatanUnitKerjaList,
            'golonganPns' => $golonganPns,
            'golonganPppk' => $golonganPppk,
            'golonganByStatus' => $golonganByStatus,
            'statusKepegawaian' => $statusKepegawaian,
            'jenjangPendidikan' => $jenjangPendidikan,
            'filters' => $filters,
            'allPegawai' => $allPegawai,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePegawai($request);

        Pegawai::create($validated);

        return redirect()->route('pegawai.index')
            ->with('success', 'Data pegawai ' . $validated['nama'] . ' berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $pegawai = Pegawai::findOrFail($id);
        $validated = $this->validatePegawai($request, $pegawai->id);

        $pegawai->update($validated);

        return redirect()->route('pegawai.index')
            ->with('success', 'Data pegawai ' . $pegawai->nama . ' berhasil diperbarui.');
    }

    /**
     * Validasi dan normalisasi payload tambah/ubah pegawai.
     */
    private function validatePegawai(Request $request, ?int $ignoreId = null): array
    {
        $nipRule = $ignoreId
            ? 'required|string|max:50|unique:pegawais,nip,' . $ignoreId
            : 'required|string|max:50|unique:pegawais,nip';

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'nip' => $nipRule,
            'nik' => 'nullable|string|max:50',
            'jabatan' => 'required|string|max:255',
            'gol' => 'nullable|string|max:20',
            'unit_kerja' => 'required|string|max:255',
            'jabatan_unit_kerja' => 'nullable|string|max:100',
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
        $validated['jabatan_unit_kerja'] = !empty($validated['jabatan_unit_kerja'])
            ? trim($validated['jabatan_unit_kerja'])
            : null;

        return $validated;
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
     * Fitur Ekspor Data Pegawai sesuai format resmi DRH Excel PPSDMAP
     */
    public function export(Request $request): BinaryFileResponse
    {
        $filters = [
            'search' => $request->query('search'),
            'unit_kerja' => $request->query('unit_kerja'),
            'golongan' => $request->query('golongan'),
            'status' => $request->query('status'),
            'pensiun' => $request->query('filter') === 'pensiun' ? '1' : $request->query('pensiun'),
        ];

        $pegawais = Pegawai::filter($filters)->orderBy('id', 'asc')->get();
        $fileName = 'DRH_ALL_Pusat_Pengembangan_Sumber_Daya_Manusia_Aparatur_Perhubungan_' . date('Ymd_His') . '.xlsx';
        $tempFile = tempnam(sys_get_temp_dir(), 'pegawai_export_') . '.xlsx';

        $templateFile = base_path('assets/DRH_ALL_Pusat Pengembangan Sumber Daya Manusia Aparatur Perhubungan_20261021.xlsx');

        if (file_exists($templateFile) && copy($templateFile, $tempFile)) {
            $zip = new ZipArchive();
            if ($zip->open($tempFile) === true) {
                $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');

                // Update tanggal cetak di cell N1
                $bulanIndo = [
                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                    7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                ];
                $tanggalCetak = 'Tanggal : ' . date('j') . ' ' . ($bulanIndo[(int)date('n')] ?? date('F')) . ' ' . date('Y');
                $sheetXml = preg_replace(
                    '/<c r="N1"[^>]*>.*?<\/c>/',
                    '<c r="N1" s="13" t="inlineStr"><is><t>' . htmlspecialchars($tanggalCetak, ENT_XML1, 'UTF-8') . '</t></is></c>',
                    $sheetXml
                );

                $posRow10 = strpos($sheetXml, '<row r="10"');
                $posEndSheet = strpos($sheetXml, '</sheetData>');

                if ($posRow10 !== false && $posEndSheet !== false) {
                    $headerPart = substr($sheetXml, 0, $posRow10);
                    $footerPart = substr($sheetXml, $posEndSheet);

                    $makeCell = function ($col, $row, $val, $style, $isNumber = false) {
                        $cellRef = $col . $row;
                        if ($val === null || $val === '') {
                            return '<c r="' . $cellRef . '" s="' . $style . '"/>';
                        }
                        if ($isNumber && is_numeric($val)) {
                            return '<c r="' . $cellRef . '" s="' . $style . '"><v>' . $val . '</v></c>';
                        }
                        return '<c r="' . $cellRef . '" s="' . $style . '" t="inlineStr"><is><t>' . htmlspecialchars((string)$val, ENT_XML1, 'UTF-8') . '</t></is></c>';
                    };

                    $rowsXml = '';
                    $rowIdx = 10;

                    foreach ($pegawais as $idx => $p) {
                        $r = $rowIdx++;
                        $nikVal = $p->nik ? "'" . ltrim($p->nik, "'") : '';

                        $row = '<row r="' . $r . '" spans="1:25" ht="36" x14ac:dyDescent="0.25">';
                        $row .= $makeCell('A', $r, $idx + 1, 23, true);
                        $row .= $makeCell('B', $r, $p->nama, 25);
                        $row .= $makeCell('C', $r, $p->nip, 25);
                        $row .= $makeCell('D', $r, $nikVal, 23);
                        $row .= $makeCell('E', $r, $p->id_bkn, 23);
                        $row .= $makeCell('F', $r, $p->karpeg, 23);
                        $row .= $makeCell('G', $r, $p->jk, 23);
                        $row .= $makeCell('H', $r, $p->agama, 23);
                        $row .= $makeCell('I', $r, $p->gol, 23);
                        $row .= $makeCell('J', $r, $p->tmt_gol, 26);
                        $row .= $makeCell('K', $r, $p->jabatan, 25);
                        $row .= $makeCell('L', $r, $p->tmt_jabatan, 23);
                        $row .= $makeCell('M', $r, $p->unit_kerja, 25);
                        $row .= $makeCell('N', $r, $p->unit_kantor ?: $p->unit_kerja, 27);
                        $row .= $makeCell('O', $r, $p->eselon_1 ?: 'Badan Pengembangan Sumber Daya Manusia Perhubungan', 27);
                        $row .= $makeCell('P', $r, $p->status, 23);
                        $row .= $makeCell('Q', $r, $p->status_kepegawaian ?: 'AKTIF', 23);
                        $row .= $makeCell('R', $r, $p->usia, 23, true);
                        $row .= $makeCell('S', $r, $p->tingkat_pendidikan, 27);
                        $row .= $makeCell('T', $r, $p->institusi, 27);
                        $row .= $makeCell('U', $r, $p->jurusan, 27);
                        $row .= $makeCell('V', $r, $p->alamat, 27);
                        $row .= $makeCell('W', $r, $p->email, 27);
                        $row .= $makeCell('X', $r, $p->no_hp, 27);
                        $row .= $makeCell('Y', $r, $p->status_aktif ?: 'Aktif', 43);
                        $row .= '</row>';

                        $rowsXml .= $row;
                    }

                    $newSheetXml = $headerPart . $rowsXml . $footerPart;
                    $lastRow = max(10, $rowIdx - 1);
                    $newSheetXml = preg_replace('/<dimension ref="[^"]*"/', '<dimension ref="A1:Y' . $lastRow . '"', $newSheetXml);

                    $zip->addFromString('xl/worksheets/sheet1.xml', $newSheetXml);
                }
                $zip->close();

                return response()->download($tempFile, $fileName, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ])->deleteFileAfterSend(true);
            }
        }

        // Fallback generator menggunakan OpenSpout jika template tidak tersedia
        $options = new Options();
        $writer = new Writer($options);
        $writer->openToFile($tempFile);

        $headerStyle = (new Style())
            ->setFontBold()
            ->setFontSize(11)
            ->setBackgroundColor('0E578C')
            ->setFontColor('FFFFFF');

        $headers = [
            'No', 'Nama', 'NIP', 'NIK', 'ID BKN', 'Karpeg', 'Jenis Kelamin', 'Agama',
            'Golongan', 'TMT Golongan', 'Nama Jabatan', 'TMT Jabatan', 'Unit Kerja',
            'Unit Kantor', 'Eselon I', 'Jenis Pegawai', 'Status Kepegawaian', 'Usia',
            'Pendidikan', 'Institusi', 'Jurusan', 'Alamat', 'Email', 'No HP', 'Status'
        ];

        $writer->addRow(Row::fromValues($headers, $headerStyle));

        foreach ($pegawais as $idx => $p) {
            $writer->addRow(Row::fromValues([
                $idx + 1,
                (string) $p->nama,
                (string) $p->nip,
                (string) $p->nik,
                (string) $p->id_bkn,
                (string) $p->karpeg,
                (string) $p->jk,
                (string) $p->agama,
                (string) $p->gol,
                (string) $p->tmt_gol,
                (string) $p->jabatan,
                (string) $p->tmt_jabatan,
                (string) $p->unit_kerja,
                (string) ($p->unit_kantor ?: $p->unit_kerja),
                (string) ($p->eselon_1 ?: 'Badan Pengembangan Sumber Daya Manusia Perhubungan'),
                (string) $p->status,
                (string) ($p->status_kepegawaian ?: 'AKTIF'),
                $p->usia ? (int) $p->usia : '',
                (string) $p->tingkat_pendidikan,
                (string) $p->institusi,
                (string) $p->jurusan,
                (string) $p->alamat,
                (string) $p->email,
                (string) $p->no_hp,
                (string) ($p->status_aktif ?: 'Aktif'),
            ]));
        }

        $writer->close();

        return response()->download($tempFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
