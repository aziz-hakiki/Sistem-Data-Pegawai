<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\MasterData;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Golongan PNS
        $pnsGols = [
            'IV/e', 'IV/d', 'IV/c', 'IV/b', 'IV/a',
            'III/d', 'III/c', 'III/b', 'III/a',
            'II/d', 'II/c', 'II/b', 'II/a',
            'I/d', 'I/c', 'I/b', 'I/a',
        ];
        foreach ($pnsGols as $idx => $gol) {
            MasterData::updateOrCreate(
                ['kategori' => 'golongan', 'nama' => $gol, 'kode' => 'PNS'],
                ['urutan' => $idx + 1, 'keterangan' => 'Golongan Pegawai Negeri Sipil']
            );
        }

        // 2. Golongan PPPK
        $pppkGols = [
            'XVII', 'XVI', 'XV', 'XIV', 'XIII', 'XII', 'XI', 'X',
            'IX', 'VIII', 'VII', 'VI', 'V', 'IV', 'III', 'II', 'I',
        ];
        foreach ($pppkGols as $idx => $gol) {
            MasterData::updateOrCreate(
                ['kategori' => 'golongan', 'nama' => $gol, 'kode' => 'PPPK'],
                ['urutan' => $idx + 1, 'keterangan' => 'Golongan Pegawai Pemerintah dengan Perjanjian Kerja']
            );
        }

        // 3. Nama Jabatan
        $jabatans = [
            'Analis Pengelolaan Keuangan APBN Ahli Pertama',
            'Analis Sumber Daya Manusia Aparatur Ahli Muda',
            'Arsiparis Ahli Muda',
            'Arsiparis Terampil',
            'Dokter Ahli Madya',
            'Dokter Ahli Muda',
            'Dokter Gigi Ahli Muda',
            'Kepala Bagian Umum',
            'Kepala Bidang Pendidikan dan Pelatihan Manajerial',
            'Kepala Bidang Pendidikan dan Pelatihan Struktural dan Fungsional',
            'Kepala Bidang Perencanaan Pengembangan Kompetensi Sumber Daya Manusia Aparatur',
            'Kepala Pusat Pengembangan Sumber Daya Manusia Aparatur Perhubungan',
            'Operator Layanan Operasional',
            'Penata Layanan Operasional',
            'Penelaah Teknis Kebijakan',
            'Pengadministrasi Perkantoran',
            'Pengelola Umum Operasional',
            'Pengembang Teknologi Pembelajaran Ahli Muda',
            'Pengembang Teknologi Pembelajaran Ahli Pertama',
            'Perawat Ahli Pertama',
            'Perawat Mahir',
            'Perawat Penyelia',
            'Perawat Terampil',
            'Perencana Ahli Pertama',
            'Pranata Hubungan Masyarakat Ahli Muda',
            'Pranata Hubungan Masyarakat Ahli Pertama',
            'Pranata Keuangan APBN Mahir',
            'Pranata Komputer Ahli Pertama',
            'Pranata Komputer Penyelia',
            'Pranata Komputer Terampil',
            'Pustakawan Ahli Pertama',
            'Statistisi Ahli Pertama',
            'Terapis Gigi dan Mulut Mahir',
            'Terapis Gigi dan Mulut Terampil',
            'Widyaiswara Ahli Madya',
            'Widyaiswara Ahli Muda',
            'Widyaiswara Ahli Pertama',
            'Widyaiswara Ahli Utama',
        ];
        foreach ($jabatans as $idx => $jabatan) {
            MasterData::updateOrCreate(
                ['kategori' => 'jabatan', 'nama' => $jabatan],
                ['urutan' => $idx + 1, 'keterangan' => 'Jabatan PPSDMAP']
            );
        }

        // 4. Status Kepegawaian
        $statusList = [
            'PNS' => 'Pegawai Negeri Sipil',
            'PPPK' => 'Pegawai Pemerintah dengan Perjanjian Kerja',
            'PPPK PARUH WAKTU' => 'PPPK Paruh Waktu',
        ];
        $sIdx = 1;
        foreach ($statusList as $status => $desc) {
            MasterData::updateOrCreate(
                ['kategori' => 'status_kepegawaian', 'nama' => $status],
                ['urutan' => $sIdx++, 'keterangan' => $desc]
            );
        }

        // 5. Jenjang Pendidikan
        $pendidikanList = [
            'S-3' => 'Doktor (Strata 3)',
            'S-2' => 'Magister (Strata 2)',
            'S-1' => 'Sarjana (Strata 1)',
            'D-IV' => 'Diploma IV',
            'D-III' => 'Diploma III',
            'SLTA' => 'Sekolah Lanjutan Tingkat Atas / SMA / SMK',
        ];
        $pIdx = 1;
        foreach ($pendidikanList as $pend => $desc) {
            MasterData::updateOrCreate(
                ['kategori' => 'jenjang_pendidikan', 'nama' => $pend],
                ['urutan' => $pIdx++, 'keterangan' => $desc]
            );
        }

        // 6. Jabatan Unit Kerja (Peran Verifikator Berjenjang)
        $jabatanUnitKerjaList = [
            'Kepala Tim' => 'Pejabat verifikator tahap 1 di unit kerja',
            'Kepala Bagian' => 'Pejabat verifikator tahap 2 di unit kerja',
            'Kepala Pusat' => 'Pejabat verifikator tahap 3 (pimpinan pusat)',
        ];
        $jukIdx = 1;
        foreach ($jabatanUnitKerjaList as $jabatanUnit => $desc) {
            MasterData::updateOrCreate(
                ['kategori' => 'jabatan_unit_kerja', 'nama' => $jabatanUnit],
                ['urutan' => $jukIdx++, 'keterangan' => $desc]
            );
        }
    }
}
