<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (!Schema::hasColumn('courses', 'cover_fit')) {
                $table->string('cover_fit', 20)->default('contain')->after('cover_image');
            }
            if (!Schema::hasColumn('courses', 'cover_height')) {
                $table->string('cover_height', 20)->default('240px')->after('cover_fit');
            }
            if (!Schema::hasColumn('courses', 'cover_width')) {
                $table->string('cover_width', 20)->default('100%')->after('cover_height');
            }
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            foreach (['cover_width', 'cover_height', 'cover_fit'] as $col) {
                if (Schema::hasColumn('courses', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
