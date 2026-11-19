<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\DynamicTable;
use App\Models\DynamicTableColumn;

class DynamicTableSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Berkas SK
        $t1 = DynamicTable::updateOrCreate(
            ['slug' => 'berkas-sk'],
            [
                'nama' => 'Berkas SK',
                'deskripsi' => 'Unggah SK dan dokumen pendukung',
                'is_active' => true,
                'urutan' => 1,
            ]
        );

        $t1->columns()->delete();
        $cols1 = [
            ['nama_kolom' => 'Jenis Dokumen', 'tipe' => 'dropdown', 'is_wajib' => true, 'urutan' => 1, 'opsi' => 'SK CPNS, SK PNS, SK Kenaikan Pangkat, SK Kenaikan Gaji Berkala, SK Jabatan, Dokumen Lainnya'],
            ['nama_kolom' => 'Nomor Dokumen', 'tipe' => 'teks', 'is_wajib' => true, 'urutan' => 2, 'opsi' => null],
            ['nama_kolom' => 'Tanggal Dokumen', 'tipe' => 'tanggal', 'is_wajib' => true, 'urutan' => 3, 'opsi' => null],
            ['nama_kolom' => 'File', 'tipe' => 'upload_file', 'is_wajib' => true, 'urutan' => 4, 'opsi' => '5'],
            ['nama_kolom' => 'Keterangan', 'tipe' => 'teks_panjang', 'is_wajib' => false, 'urutan' => 5, 'opsi' => null],
        ];
        foreach ($cols1 as $c) {
            $t1->columns()->create($c);
        }

        // 2. Riwayat Pendidikan
        $t2 = DynamicTable::updateOrCreate(
            ['slug' => 'riwayat-pendidikan'],
            [
                'nama' => 'Riwayat Pendidikan',
                'deskripsi' => 'Riwayat pendidikan formal pegawai',
                'is_active' => true,
                'urutan' => 2,
            ]
        );

        $t2->columns()->delete();
        $cols2 = [
            ['nama_kolom' => 'Jenjang Pendidikan', 'tipe' => 'dropdown', 'is_wajib' => true, 'urutan' => 1, 'opsi' => 'SMA/SMK, D-III, S-1 / D-IV, S-2, S-3'],
            ['nama_kolom' => 'Nama Sekolah / Kampus', 'tipe' => 'teks', 'is_wajib' => true, 'urutan' => 2, 'opsi' => null],
            ['nama_kolom' => 'Tahun Lulus', 'tipe' => 'angka', 'is_wajib' => true, 'urutan' => 3, 'opsi' => null],
            ['nama_kolom' => 'Scan Ijazah', 'tipe' => 'upload_file', 'is_wajib' => true, 'urutan' => 4, 'opsi' => '5'],
        ];
        foreach ($cols2 as $c) {
            $t2->columns()->create($c);
        }

        // 3. Riwayat Diklat
        $t3 = DynamicTable::updateOrCreate(
            ['slug' => 'riwayat-diklat'],
            [
                'nama' => 'Riwayat Diklat',
                'deskripsi' => 'Sertifikat dan pelatihan yang pernah diikuti',
                'is_active' => true,
                'urutan' => 3,
            ]
        );

        $t3->columns()->delete();
        $cols3 = [
            ['nama_kolom' => 'Nama Diklat / Kursus', 'tipe' => 'teks', 'is_wajib' => true, 'urutan' => 1, 'opsi' => null],
            ['nama_kolom' => 'Penyelenggara', 'tipe' => 'teks', 'is_wajib' => true, 'urutan' => 2, 'opsi' => null],
            ['nama_kolom' => 'Tanggal Selesai', 'tipe' => 'tanggal', 'is_wajib' => true, 'urutan' => 3, 'opsi' => null],
            ['nama_kolom' => 'Jumlah Jam (JP)', 'tipe' => 'angka', 'is_wajib' => false, 'urutan' => 4, 'opsi' => null],
            ['nama_kolom' => 'Sertifikat', 'tipe' => 'upload_file', 'is_wajib' => true, 'urutan' => 5, 'opsi' => '5'],
            ['nama_kolom' => 'Keterangan', 'tipe' => 'teks_panjang', 'is_wajib' => false, 'urutan' => 6, 'opsi' => null],
        ];
        foreach ($cols3 as $c) {
            $t3->columns()->create($c);
        }
    }
}

