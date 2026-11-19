<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dynamic_tables', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('slug')->unique();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('urutan')->default(1);
            $table->timestamps();
        });

        Schema::create('dynamic_table_columns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dynamic_table_id')->constrained('dynamic_tables')->onDelete('cascade');
            $table->string('nama_kolom');
            $table->string('tipe')->default('teks'); // dropdown, teks, teks_panjang, tanggal, upload_file, angka
            $table->boolean('is_wajib')->default(false);
            $table->integer('urutan')->default(1);
            $table->text('opsi')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dynamic_table_columns');
        Schema::dropIfExists('dynamic_tables');
    }
};
