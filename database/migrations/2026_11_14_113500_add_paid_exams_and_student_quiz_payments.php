<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->boolean('is_paid')->default(false)->after('max_grade');
            $table->decimal('price', 12, 2)->default(0.00)->after('is_paid');
        });

        Schema::create('student_quiz_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institution_id')->nullable()->constrained('institutions')->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('amount', 12, 2)->default(0.00);
            $table->date('payment_date');
            $table->string('payment_method')->default('transferencia'); // transferencia, efectivo, pse_nequi, tarjeta, consignacion, otro
            $table->string('reference')->nullable();
            $table->string('status')->default('paid'); // paid, pending, rejected
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_quiz_payments');

        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropColumn(['is_paid', 'price']);
        });
    }
};

