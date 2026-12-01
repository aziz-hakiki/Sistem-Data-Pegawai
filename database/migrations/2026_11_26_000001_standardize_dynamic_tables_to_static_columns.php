<?php

use App\Models\DynamicTable;
use App\Models\DynamicTableColumn;
use App\Models\DynamicTableRow;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Standarisasi semua tabel dinamis yang sudah ada ke format kanonik:
     * - Nama Dokumen (dropdown)
     * - Deskripsi (teks_panjang statik)
     * - File (upload_file statik, maks 10 MB)
     */
    public function up(): void
    {
        $tables = DynamicTable::with('columns')->get();

        foreach ($tables as $table) {
            $namaCol = $table->getNamaDokumenColumn();
            $initialNames = [];

            if ($namaCol) {
                $initialNames = DynamicTableColumn::parseOptions($namaCol->opsi);

                // Jika kolom nama dokumen sebelumnya berupa teks bebas, ambil nilai yang sudah pernah diinput pegawai
                if (empty($initialNames)) {
                    $rows = DynamicTableRow::where('dynamic_table_id', $table->id)->get();
                    foreach ($rows as $row) {
                        if (is_array($row->values) && !empty($row->values[$namaCol->id]) && !is_array($row->values[$namaCol->id])) {
                            $initialNames[] = (string) $row->values[$namaCol->id];
                        }
                    }
                }
            }

            $table->syncCanonicalColumns($initialNames);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tidak merusak data atau struktur kolom saat rollback
    }
};
