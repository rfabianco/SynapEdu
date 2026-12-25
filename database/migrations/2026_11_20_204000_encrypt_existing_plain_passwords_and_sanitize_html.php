<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\User;
use App\Models\Question;
use App\Models\CourseActivity;
use App\Support\HtmlMediaOptimizer;
use Illuminate\Support\Facades\Crypt;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Cifrar todas las plain_password existentes en la base de datos con AES-256 (Crypt)
        User::whereNotNull('plain_password')->chunkById(100, function ($users) {
            foreach ($users as $user) {
                if (!empty($user->plain_password) && !str_starts_with($user->plain_password, 'eyJpdiI6')) {
                    $user->plain_password = Crypt::encryptString($user->plain_password);
                    $user->saveQuietly();
                }
            }
        });

        // 2. Sanitizar HTML existente en preguntas y actividades contra XSS
        Question::chunkById(100, function ($questions) {
            foreach ($questions as $q) {
                $cleanText = HtmlMediaOptimizer::clean($q->question_text);
                $cleanFb = HtmlMediaOptimizer::clean($q->general_feedback);
                if ($cleanText !== $q->question_text || $cleanFb !== $q->general_feedback) {
                    $q->updateQuietly([
                        'question_text'    => $cleanText,
                        'general_feedback' => $cleanFb,
                    ]);
                }
            }
        });

        CourseActivity::whereNotNull('description')->chunkById(100, function ($activities) {
            foreach ($activities as $act) {
                $cleanDesc = HtmlMediaOptimizer::clean($act->description);
                if ($cleanDesc !== $act->description) {
                    $act->updateQuietly(['description' => $cleanDesc]);
                }
            }
        });
    }

    public function down(): void
    {
        //
    }
};
