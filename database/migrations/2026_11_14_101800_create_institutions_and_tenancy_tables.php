<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabla de Instituciones (Escuelas, Colegios, Universidades, etc.)
        Schema::create('institutions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique(); // Código / Sigla (ej. COL-SANJOSE)
            $table->string('type')->default('colegio'); // escuela, colegio, universidad, instituto, academia, otro
            $table->string('nit_tax_id')->nullable(); // NIT / RUC
            $table->string('contact_name')->nullable(); // Rector / Coordinador / Representante
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->decimal('monthly_fee', 12, 2)->default(150000.00); // Mensualidad pactada
            $table->date('subscription_start')->nullable();
            $table->date('subscription_end')->nullable();
            $table->boolean('is_active')->default(true); // Si es false, servicio cortado manualmente
            $table->text('status_notes')->nullable();
            $table->timestamps();
        });

        // 2. Tabla de Pagos Mensuales de cada Institución
        Schema::create('institution_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->constrained('institutions')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('payment_date');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('payment_method')->default('transferencia'); // transferencia, efectivo, tarjeta, pse_nequi, otro
            $table->string('reference')->nullable();
            $table->string('status')->default('paid'); // paid, pending, cancelled
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Vincular Usuarios, Categorías, Cursos y Banco de Preguntas a cada Institución
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->after('id')->constrained('institutions')->nullOnDelete();
        });

        Schema::table('course_categories', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->after('id')->constrained('institutions')->cascadeOnDelete();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->after('id')->constrained('institutions')->cascadeOnDelete();
        });

        Schema::table('question_categories', function (Blueprint $table) {
            $table->foreignId('institution_id')->nullable()->after('id')->constrained('institutions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('question_categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
        });

        Schema::table('course_categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('institution_id');
        });

        Schema::dropIfExists('institution_payments');
        Schema::dropIfExists('institutions');
    }
};

