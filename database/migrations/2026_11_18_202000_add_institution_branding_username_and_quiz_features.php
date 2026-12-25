<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Personalización de Área Personal por Institución (Logo, Banner, Imagen, GIF, Video)
        Schema::table('institutions', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('address');
            $table->string('banner_title')->nullable()->after('logo_path');
            $table->text('banner_subtitle')->nullable()->after('banner_title');
            $table->string('banner_media_type')->default('none')->after('banner_subtitle'); // none, image, gif, video
            $table->string('banner_media_path')->nullable()->after('banner_media_type');
        });

        // 2. Usuario de acceso (username) sin depender de correo electrónico para estudiantes
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->string('document_id')->nullable()->after('username');
            $table->string('email')->nullable()->change();
        });

        // Autocompletar username para usuarios existentes
        $existingUsers = DB::table('users')->whereNull('username')->get();
        foreach ($existingUsers as $u) {
            $base = $u->email ? explode('@', $u->email)[0] : Str::slug($u->name, '.');
            $base = Str::lower(preg_replace('/[^a-zA-Z0-9._-]/', '', $base)) ?: ('usuario' . $u->id);
            $candidate = $base;
            $i = 1;
            while (DB::table('users')->where('username', $candidate)->where('id', '!=', $u->id)->exists()) {
                $candidate = $base . $i++;
            }
            DB::table('users')->where('id', $u->id)->update(['username' => $candidate]);
        }

        // 3. Imagen de comprobante de pago del examen subida por el estudiante
        Schema::table('student_quiz_payments', function (Blueprint $table) {
            $table->string('receipt_image')->nullable()->after('reference');
        });

        // 4. Habilitar o deshabilitar mostrar puntos (Calificación Obtenida) al estudiante en el examen
        Schema::table('quizzes', function (Blueprint $table) {
            $table->boolean('show_score_to_student')->default(true)->after('price');
        });

        // 5. Registro de auditoría y justificación al borrar intento de examen (Internet / Energía)
        Schema::create('quiz_attempt_reset_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reset_by')->constrained('users')->cascadeOnDelete();
            $table->string('reason_category')->default('caida_internet'); // falla_energia, caida_internet, fallo_dispositivo, autorizacion_docente, otro
            $table->text('justification');
            $table->decimal('previous_score', 8, 2)->nullable();
            $table->string('previous_status')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_reset_logs');

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn('show_score_to_student');
        });

        Schema::table('student_quiz_payments', function (Blueprint $table) {
            $table->dropColumn('receipt_image');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'document_id']);
        });

        Schema::table('institutions', function (Blueprint $table) {
            $table->dropColumn(['logo_path', 'banner_title', 'banner_subtitle', 'banner_media_type', 'banner_media_path']);
        });
    }
};

