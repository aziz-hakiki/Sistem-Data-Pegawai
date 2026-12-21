<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pegawais', function (Blueprint $table) {
            if (!Schema::hasColumn('pegawais', 'jabatan_unit_kerja')) {
                $table->string('jabatan_unit_kerja', 100)->nullable()->index()->after('unit_kerja_id');
            }
        });

        // Seed pilihan default Jabatan Unit Kerja pada tabel master_data jika belum ada
        if (Schema::hasTable('master_data')) {
            $exists = DB::table('master_data')
                ->where('kategori', 'jabatan_unit_kerja')
                ->exists();

            if (!$exists) {
                $now = now();
                DB::table('master_data')->insert([
                    [
                        'kategori' => 'jabatan_unit_kerja',
                        'nama' => 'Kepala Tim',
                        'kode' => null,
                        'urutan' => 1,
                        'keterangan' => 'Pejabat verifikator tahap 1 di unit kerja',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'kategori' => 'jabatan_unit_kerja',
                        'nama' => 'Kepala Bagian',
                        'kode' => null,
                        'urutan' => 2,
                        'keterangan' => 'Pejabat verifikator tahap 2 di unit kerja',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'kategori' => 'jabatan_unit_kerja',
                        'nama' => 'Kepala Pusat',
                        'kode' => null,
                        'urutan' => 3,
                        'keterangan' => 'Pejabat verifikator tahap 3 (pimpinan pusat)',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pegawais', function (Blueprint $table) {
            if (Schema::hasColumn('pegawais', 'jabatan_unit_kerja')) {
                $table->dropIndex(['jabatan_unit_kerja']);
                $table->dropColumn('jabatan_unit_kerja');
            }
        });
    }
};
