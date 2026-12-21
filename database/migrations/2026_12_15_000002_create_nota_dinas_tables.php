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
        Schema::create('nota_dinas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('nomor_nota', 100)->index();
            $table->string('hal');
            $table->string('kepada');
            $table->string('dari');
            $table->date('tanggal_nota');
            $table->string('unit_kerja')->nullable();

            // Informasi berkas surat Nota Dinas yang diupload
            $table->string('file_path', 500);
            $table->string('file_original_name');
            $table->string('file_size', 50)->nullable();

            // Status & pelacakan verifikasi berjenjang 3 tahap
            $table->string('status', 50)->default('menunggu_kepala_tim')->index();
            $table->unsignedTinyInteger('current_stage')->default(1);

            $table->string('tahap_1_status', 20)->default('pending');
            $table->foreignId('tahap_1_verifikator_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('tahap_1_verifikator_nama')->nullable();
            $table->timestamp('tahap_1_at')->nullable();
            $table->text('tahap_1_catatan')->nullable();

            $table->string('tahap_2_status', 20)->default('waiting');
            $table->foreignId('tahap_2_verifikator_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('tahap_2_verifikator_nama')->nullable();
            $table->timestamp('tahap_2_at')->nullable();
            $table->text('tahap_2_catatan')->nullable();

            $table->string('tahap_3_status', 20)->default('waiting');
            $table->foreignId('tahap_3_verifikator_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('tahap_3_verifikator_nama')->nullable();
            $table->timestamp('tahap_3_at')->nullable();
            $table->text('tahap_3_catatan')->nullable();

            $table->timestamps();
        });

        Schema::create('nota_dinas_pegawais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nota_dinas_id')->constrained('nota_dinas')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->nullable()->constrained('pegawais')->nullOnDelete();
            $table->string('nama');
            $table->string('nip', 50)->default('-');
            $table->string('sumber', 20)->default('master');
            $table->unsignedInteger('urutan')->default(1);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nota_dinas_pegawais');
        Schema::dropIfExists('nota_dinas');
    }
};
