<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\CourseCategory;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseSection;
use App\Models\CourseActivity;
use App\Models\Assignment;
use App\Models\QuestionCategory;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Forum;
use App\Models\ForumDiscussion;
use App\Models\ForumPost;
use App\Models\GradeItem;

class LmsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::where('email', 'profesor@moodle.local')->first();
        $student = User::where('email', 'alumno@moodle.local')->first();

        // 1. Categoría
        $category = CourseCategory::firstOrCreate(
            ['slug' => 'tecnologia-informatica'],
            [
                'name' => 'Tecnología e Informática',
                'description' => 'Cursos de desarrollo de software, arquitectura de sistemas y bases de datos.',
                'sort_order' => 1,
            ]
        );

        // 2. Curso
        $course = Course::firstOrCreate(
            ['slug' => 'desarrollo-web-fullstack'],
            [
                'category_id' => $category->id,
                'fullname' => 'Desarrollo Web Fullstack con Laravel y Livewire',
                'shortname' => 'DWF-2026',
                'summary' => 'Aprende a construir aplicaciones web completas, reactivas y listas para producción.',
                'format' => 'topics',
                'start_date' => now(),
                'end_date' => now()->addMonths(4),
                'is_published' => true,
            ]
        );

        // 3. Matricular Docente y Alumno
        if ($teacher) {
            CourseEnrollment::firstOrCreate([
                'course_id' => $course->id,
                'user_id' => $teacher->id,
                'role' => 'teacher',
            ]);
        }

        if ($student) {
            CourseEnrollment::firstOrCreate([
                'course_id' => $course->id,
                'user_id' => $student->id,
                'role' => 'student',
            ]);
        }

        // 4. Secciones / Temas
        $section1 = CourseSection::firstOrCreate(
            ['course_id' => $course->id, 'order' => 1],
            ['title' => 'Módulo 1: Fundamentos y Arquitectura', 'summary' => 'Introducción a la estructura del proyecto y configuración.', 'is_visible' => true]
        );

        $section2 = CourseSection::firstOrCreate(
            ['course_id' => $course->id, 'order' => 2],
            ['title' => 'Módulo 2: Modelado de Datos y Relaciones', 'summary' => 'Diseño de bases de datos relacionales para plataformas complejas.', 'is_visible' => true]
        );

        $section3 = CourseSection::firstOrCreate(
            ['course_id' => $course->id, 'order' => 3],
            ['title' => 'Módulo 3: Evaluaciones y Pruebas', 'summary' => 'Exámenes interactivos y retroalimentación.', 'is_visible' => true]
        );

        // 5. Actividad 1: Foro General
        $forum = Forum::firstOrCreate(
            ['course_id' => $course->id, 'name' => 'Foro de Dudas y Consultas'],
            ['description' => 'Espacio para publicar preguntas técnicas.', 'type' => 'general']
        );

        CourseActivity::firstOrCreate(
            ['course_section_id' => $section1->id, 'title' => 'Foro General del Curso'],
            [
                'description' => 'Participa con tus preguntas del módulo 1.',
                'type' => 'forum',
                'actable_type' => Forum::class,
                'actable_id' => $forum->id,
                'order' => 1,
            ]
        );

        if ($teacher && $student) {
            $discussion = ForumDiscussion::firstOrCreate(
                ['forum_id' => $forum->id, 'name' => 'Bienvenida y presentación'],
                ['user_id' => $teacher->id]
            );

            ForumPost::firstOrCreate(
                ['discussion_id' => $discussion->id, 'subject' => 'Bienvenida'],
                [
                    'user_id' => $teacher->id,
                    'message' => '¡Bienvenidos al curso! Presentaos respondiendo a este hilo indicando vuestra experiencia previa.',
                ]
            );
        }

        // 6. Actividad 2: Tarea (Assignment)
        $assignment = Assignment::firstOrCreate(
            ['id' => 1],
            [
                'allow_submissions_from' => now(),
                'due_date' => now()->addDays(7),
                'cutoff_date' => now()->addDays(9),
                'allow_online_text' => true,
                'allow_file_upload' => true,
                'max_files' => 2,
                'max_file_size_mb' => 25,
                'max_grade' => 100.00,
            ]
        );

        $assignmentAct = CourseActivity::firstOrCreate(
            ['course_section_id' => $section2->id, 'title' => 'Tarea 1: Esquema de Base de Datos'],
            [
                'description' => 'Sube el diagrama entidad-relación y el archivo de migración correspondiente.',
                'type' => 'assignment',
                'actable_type' => Assignment::class,
                'actable_id' => $assignment->id,
                'order' => 1,
                'due_date' => now()->addDays(7),
                'max_score' => 100.00,
                'require_completion' => true,
            ]
        );

        GradeItem::firstOrCreate(
            ['course_id' => $course->id, 'item_name' => 'Tarea 1: Esquema de Base de Datos'],
            [
                'item_type' => 'activity',
                'course_activity_id' => $assignmentAct->id,
                'weight' => 0.40,
                'grademin' => 0.00,
                'grademax' => 100.00,
            ]
        );

        // 7. Banco de Preguntas y Cuestionario (Quiz)
        $qCat = QuestionCategory::firstOrCreate(
            ['course_id' => $course->id, 'name' => 'Banco de Preguntas - Módulo 3'],
            ['info' => 'Preguntas teóricas y prácticas.']
        );

        $q1 = Question::firstOrCreate(
            ['category_id' => $qCat->id, 'name' => '¿Qué es Livewire?'],
            [
                'question_text' => '¿Cuál de las siguientes afirmaciones describe mejor a Livewire?',
                'type' => 'multiple_choice',
                'default_mark' => 1.00,
                'options' => [
                    ['id' => 'a', 'text' => 'Un framework full-stack para Laravel que permite crear interfaces dinámicas sin escribir JavaScript.', 'is_correct' => true],
                    ['id' => 'b', 'text' => 'Un motor de base de datos NoSQL alternativo a MySQL.', 'is_correct' => false],
                    ['id' => 'c', 'text' => 'Un paquete de servidor web exclusivo para Nginx.', 'is_correct' => false],
                ],
            ]
        );

        $q2 = Question::firstOrCreate(
            ['category_id' => $qCat->id, 'name' => 'Compatibilidad con Hostinger'],
            [
                'question_text' => 'Laravel con Livewire y MySQL puede ejecutarse en un entorno de hosting compartido o VPS de Hostinger.',
                'type' => 'true_false',
                'default_mark' => 1.00,
                'options' => [
                    ['id' => 'true', 'text' => 'Verdadero', 'is_correct' => true],
                    ['id' => 'false', 'text' => 'Falso', 'is_correct' => false],
                ],
            ]
        );

        $quiz = Quiz::firstOrCreate(
            ['id' => 1],
            [
                'time_open' => now(),
                'time_close' => now()->addDays(14),
                'time_limit_minutes' => 30,
                'attempts_allowed' => 2,
                'passing_score' => 60.00,
                'shuffle_questions' => true,
                'shuffle_answers' => true,
                'max_grade' => 20.00,
            ]
        );

        $quiz->questions()->syncWithoutDetaching([
            $q1->id => ['order' => 1, 'max_mark' => 10.00],
            $q2->id => ['order' => 2, 'max_mark' => 10.00],
        ]);

        $quizAct = CourseActivity::firstOrCreate(
            ['course_section_id' => $section3->id, 'title' => 'Examen Parcial: Arquitectura y Frontend'],
            [
                'description' => 'Examen cronometrado de 30 minutos con preguntas aleatorias.',
                'type' => 'quiz',
                'actable_type' => Quiz::class,
                'actable_id' => $quiz->id,
                'order' => 1,
                'max_score' => 20.00,
                'require_completion' => true,
            ]
        );

        GradeItem::firstOrCreate(
            ['course_id' => $course->id, 'item_name' => 'Examen Parcial'],
            [
                'item_type' => 'activity',
                'course_activity_id' => $quizAct->id,
                'weight' => 0.60,
                'grademin' => 0.00,
                'grademax' => 20.00,
            ]
        );
    }
}

