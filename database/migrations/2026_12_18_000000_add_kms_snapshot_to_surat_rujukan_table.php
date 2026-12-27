<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('surat_rujukan', function (Blueprint $table) {
            $table->json('kms_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('surat_rujukan', function (Blueprint $table) {
            $table->dropColumn('kms_snapshot');
        });
    }
};
