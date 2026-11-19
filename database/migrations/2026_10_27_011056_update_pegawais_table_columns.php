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
        Schema::table('pegawais', function (Blueprint $table) {
            if (Schema::hasColumn('pegawais', 'jenis') && !Schema::hasColumn('pegawais', 'status')) {
                $table->renameColumn('jenis', 'status');
            } elseif (!Schema::hasColumn('pegawais', 'status')) {
                $table->string('status', 50)->default('PNS')->index()->after('eselon_1');
            }

            if (Schema::hasColumn('pegawais', 'pendidikan')) {
                $table->dropColumn('pendidikan');
            }

            if (Schema::hasColumn('pegawais', 'foto')) {
                $table->dropColumn('foto');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pegawais', function (Blueprint $table) {
            if (Schema::hasColumn('pegawais', 'status') && !Schema::hasColumn('pegawais', 'jenis')) {
                $table->renameColumn('status', 'jenis');
            }
        });
    }
};
