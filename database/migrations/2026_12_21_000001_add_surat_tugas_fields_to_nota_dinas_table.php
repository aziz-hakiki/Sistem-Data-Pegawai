<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nota_dinas', function (Blueprint $table) {
            $table->string('kepada')->nullable()->change();
            $table->string('dari')->nullable()->change();

            $table->string('lokasi_dinas', 500)->nullable()->after('tanggal_nota');
            $table->text('keperluan')->nullable()->after('lokasi_dinas');
            $table->string('berkendara', 50)->nullable()->after('keperluan');
            $table->date('tanggal_mulai')->nullable()->after('berkendara');
            $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
        });
    }

    public function down(): void
    {
        Schema::table('nota_dinas', function (Blueprint $table) {
            $table->dropColumn([
                'lokasi_dinas',
                'keperluan',
                'berkendara',
                'tanggal_mulai',
                'tanggal_selesai',
            ]);
        });
    }
};
