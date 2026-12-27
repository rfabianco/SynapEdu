<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (!Schema::hasColumn('courses', 'show_participants_to_students')) {
                $table->boolean('show_participants_to_students')->default(false)->after('is_published');
            }
            if (!Schema::hasColumn('courses', 'show_grades_to_students')) {
                $table->boolean('show_grades_to_students')->default(false)->after('show_participants_to_students');
            }
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            if (!Schema::hasColumn('quiz_attempts', 'recognition_download_enabled')) {
                $table->boolean('recognition_download_enabled')->default(false)->after('reauthorize_count');
            }
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            if (Schema::hasColumn('courses', 'show_grades_to_students')) {
                $table->dropColumn('show_grades_to_students');
            }
            if (Schema::hasColumn('courses', 'show_participants_to_students')) {
                $table->dropColumn('show_participants_to_students');
            }
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            if (Schema::hasColumn('quiz_attempts', 'recognition_download_enabled')) {
                $table->dropColumn('recognition_download_enabled');
            }
        });
    }
};
