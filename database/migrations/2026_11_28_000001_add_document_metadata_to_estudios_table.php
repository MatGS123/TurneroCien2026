<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->string('archivo_original')->nullable()->after('archivo_pdf');
            $table->string('archivo_mime', 150)->nullable()->after('archivo_original');
            $table->string('archivo_extension', 20)->nullable()->after('archivo_mime');
            $table->string('archivo_disk', 50)->nullable()->after('archivo_extension');
        });
    }

    public function down(): void
    {
        Schema::table('estudios', function (Blueprint $table) {
            $table->dropColumn([
                'archivo_original',
                'archivo_mime',
                'archivo_extension',
                'archivo_disk',
            ]);
        });
    }
};
