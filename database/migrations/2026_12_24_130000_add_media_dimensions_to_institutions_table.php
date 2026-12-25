<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            if (!Schema::hasColumn('institutions', 'banner_media_width')) {
                $table->string('banner_media_width', 30)->nullable()->default('100%')->after('banner_size');
            }
            if (!Schema::hasColumn('institutions', 'banner_media_height')) {
                $table->string('banner_media_height', 30)->nullable()->default('280px')->after('banner_media_width');
            }
            if (!Schema::hasColumn('institutions', 'banner_media_fit')) {
                $table->string('banner_media_fit', 20)->nullable()->default('cover')->after('banner_media_height');
            }
        });
    }

    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $cols = [];
            foreach (['banner_media_width', 'banner_media_height', 'banner_media_fit'] as $col) {
                if (Schema::hasColumn('institutions', $col)) {
                    $cols[] = $col;
                }
            }
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
