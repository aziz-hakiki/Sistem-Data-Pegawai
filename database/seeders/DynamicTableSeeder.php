<?php

namespace Database\Seeders;

use App\Models\DynamicTable;
use Illuminate\Database\Seeder;

class DynamicTableSeeder extends Seeder
{
    public function run(): void
    {
        $seeds = [
            [
                'slug' => 'berkas-sk',
                'nama' => 'Berkas SK',
                'deskripsi' => 'Unggah SK dan dokumen pendukung',
                'urutan' => 1,
                'documents' => [
                    'SK CPNS',
                    'SK PNS',
                    'SK Kenaikan Pangkat',
                    'SK Kenaikan Gaji Berkala',
                    'SK Jabatan',
                    'Dokumen Lainnya',
                ],
            ],
            [
                'slug' => 'riwayat-pendidikan',
                'nama' => 'Riwayat Pendidikan',
                'deskripsi' => 'Riwayat pendidikan formal pegawai',
                'urutan' => 2,
                'documents' => [
                    'Ijazah SMA/SMK',
                    'Ijazah D-III',
                    'Ijazah S-1 / D-IV',
                    'Ijazah S-2',
                    'Ijazah S-3',
                ],
            ],
            [
                'slug' => 'riwayat-diklat',
                'nama' => 'Riwayat Diklat',
                'deskripsi' => 'Sertifikat dan pelatihan yang pernah diikuti',
                'urutan' => 3,
                'documents' => [
                    'Sertifikat Diklat Struktural',
                    'Sertifikat Diklat Fungsional',
                    'Sertifikat Diklat Teknis',
                    'Sertifikat Pelatihan Lainnya',
                ],
            ],
        ];

        foreach ($seeds as $item) {
            $table = DynamicTable::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'nama' => $item['nama'],
                    'deskripsi' => $item['deskripsi'],
                    'is_active' => true,
                    'urutan' => $item['urutan'],
                ]
            );

            $table->syncCanonicalColumns($item['documents']);
        }
    }
}
