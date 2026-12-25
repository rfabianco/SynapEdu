<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE quiz_attempts DROP CONSTRAINT IF EXISTS quiz_attempts_status_check');
        }

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->string('status', 40)->default('in_progress')->change();
        });
    }

    public function down(): void
    {
        // Mantener columna string flexible
    }
};
