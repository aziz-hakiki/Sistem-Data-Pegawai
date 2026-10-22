<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\UnitKerja;
use App\Models\Pegawai;
use ZipArchive;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Default Users
        $users = [
            [
                'name' => 'Administrator Kepegawaian',
                'email' => 'admin@kemenhub.go.id',
                'password' => Hash::make('password'),
                'role' => 'superadmin',
                'status' => 'aktif',
            ],
            [
                'name' => 'Operator Subbag Kepegawaian',
                'email' => 'kepegawaian@ppsdmap.go.id',
                'password' => Hash::make('password'),
                'role' => 'operator',
                'status' => 'aktif',
            ],
            [
                'name' => 'Pimpinan PPSDMAP',
                'email' => 'pimpinan@ppsdmap.go.id',
                'password' => Hash::make('password'),
                'role' => 'viewer',
                'status' => 'aktif',
            ],
        ];

        foreach ($users as $u) {
            User::updateOrCreate(['email' => $u['email']], $u);
        }

        // 2. Seed 5 Master Unit Kerja PPSDMAP
        $unitList = [
            'Pusat Pengembangan Sumber Daya Manusia Aparatur Perhubungan' => 'PUSAT',
            'Bagian Umum' => 'BU',
            'Bidang Pendidikan dan Pelatihan Manajerial' => 'BDM',
            'Bidang Pendidikan dan Pelatihan Struktural dan Fungsional' => 'BDSF',
            'Bidang Perencanaan Pengembangan Kompetensi Sumber Daya Manusia Aparatur' => 'BPKSDMA',
        ];

        $unitMap = [];
        foreach ($unitList as $namaUnit => $singkatan) {
            $uk = UnitKerja::updateOrCreate(
                ['nama_unit' => $namaUnit],
                ['singkatan' => $singkatan]
            );
            $unitMap[$namaUnit] = $uk->id;
        }

        // 3. Import 146 Data Pegawai Riil langsung dari DRH_ALL_*.xlsx
        $excelFile = base_path('assets/DRH_ALL_Pusat Pengembangan Sumber Daya Manusia Aparatur Perhubungan_20261021.xlsx');
        if (file_exists($excelFile)) {
            $zip = new ZipArchive();
            if ($zip->open($excelFile) === true) {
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
                    $importedCount = 0;

                    foreach ($xml->sheetData->row as $row) {
                        $rIdx++;
                        if ($rIdx < 9) continue; // Skip header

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

                        $fullPendidikan = $tingkatPendidikan . ($jurusan ? ' - ' . $jurusan : '');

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
                                'jabatan' => $jabatan ?: 'Staff Kepegawaian',
                                'tmt_jabatan' => $tmtJabatan,
                                'unit_kerja' => $unitKerja ?: 'Pusat Pengembangan Sumber Daya Manusia Aparatur Perhubungan',
                                'unit_kerja_id' => $unitMap[$unitKerja] ?? null,
                                'unit_kantor' => $unitKantor,
                                'eselon_1' => $eselon1,
                                'status' => $jenis,
                                'status_kepegawaian' => $statusPegawai,
                                'usia' => $usia,
                                'tingkat_pendidikan' => $tingkatPendidikan,
                                'pendidikan' => $fullPendidikan,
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
                    $this->command->info("Berhasil mengimpor {$importedCount} data pegawai dari file Excel DRH ke database.");
                }
                $zip->close();
            }
        }
    }
}
