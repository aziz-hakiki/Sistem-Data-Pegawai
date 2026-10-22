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
        Schema::create('pegawais', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('nip', 50)->unique()->index();
            $table->string('nik', 50)->nullable()->index();
            $table->string('id_bkn', 100)->nullable();
            $table->string('karpeg', 50)->nullable();
            $table->string('jk', 10)->nullable(); // L / P
            $table->string('agama', 50)->nullable();
            $table->string('gol', 20)->nullable()->index(); // IV/c, III/a, IX, dll
            $table->string('tmt_gol', 50)->nullable();
            $table->string('jabatan')->index();
            $table->string('tmt_jabatan', 50)->nullable();
            $table->string('unit_kerja')->index();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerjas')->nullOnDelete();
            $table->string('unit_kantor')->nullable();
            $table->string('eselon_1')->nullable();
            $table->string('status', 50)->default('PNS')->index(); // PNS, PPPK, PPPK PARUH WAKTU
            $table->string('status_kepegawaian', 50)->default('AKTIF');
            $table->integer('usia')->default(0)->index();
            $table->string('tingkat_pendidikan', 50)->nullable();
            $table->string('pendidikan')->nullable();
            $table->string('institusi')->nullable();
            $table->string('jurusan')->nullable();
            $table->text('alamat')->nullable();
            $table->string('email')->nullable();
            $table->string('no_hp', 50)->nullable();
            $table->string('status_aktif', 50)->default('Aktif');
            $table->string('foto')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pegawais');
    }
};
