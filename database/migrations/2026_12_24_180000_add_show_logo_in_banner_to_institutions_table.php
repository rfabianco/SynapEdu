<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            if (!Schema::hasColumn('institutions', 'show_logo_in_banner')) {
                $table->boolean('show_logo_in_banner')->default(true)->after('logo_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            if (Schema::hasColumn('institutions', 'show_logo_in_banner')) {
                $table->dropColumn('show_logo_in_banner');
            }
        });
    }
};
