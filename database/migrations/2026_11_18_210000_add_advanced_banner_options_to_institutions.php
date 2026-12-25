<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->string('banner_layout')->default('single')->after('banner_media_path'); // single, collage, grid, carousel
            $table->string('banner_size')->default('medium')->after('banner_layout'); // compact, medium, large, xl
            $table->string('banner_style')->default('gradient_custom')->after('banner_size'); // gradient_custom, solid_custom, glass_dark, split_card, minimal_border
            $table->string('banner_bg_color')->default('#312e81')->after('banner_style');
            $table->string('banner_accent_color')->default('#6d28d9')->after('banner_bg_color');
            $table->string('banner_text_color')->default('#ffffff')->after('banner_accent_color');
            $table->json('banner_items')->nullable()->after('banner_text_color');
        });
    }

    public function down(): void
    {
        Schema::table('institutions', function (Blueprint $table) {
            $table->dropColumn([
                'banner_layout',
                'banner_size',
                'banner_style',
                'banner_bg_color',
                'banner_accent_color',
                'banner_text_color',
                'banner_items',
            ]);
        });
    }
};

