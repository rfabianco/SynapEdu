<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Define Permissions
        $permissions = [
            // User & System
            'system.admin',
            'users.manage',
            
            // Courses & Categories
            'course.view',
            'course.create',
            'course.edit',
            'course.delete',
            'course.enroll',
            
            // Activities & Quizzes
            'activity.create',
            'activity.edit',
            'activity.delete',
            'quiz.attempt',
            'quiz.grade',
            'assignment.submit',
            'assignment.grade',
            
            // Gradebook
            'gradebook.view',
            'gradebook.manage',
            
            // Forums & Social
            'forum.post',
            'forum.moderate',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // 2. Define Roles and Assign Permissions
        $roleAdmin = Role::firstOrCreate(['name' => 'admin']);
        $roleAdmin->givePermissionTo(Permission::all());

        $roleManager = Role::firstOrCreate(['name' => 'manager']);
        $roleManager->givePermissionTo([
            'users.manage',
            'course.view',
            'course.create',
            'course.edit',
            'course.delete',
            'course.enroll',
            'gradebook.view',
            'gradebook.manage',
        ]);

        $roleTeacher = Role::firstOrCreate(['name' => 'teacher']);
        $roleTeacher->givePermissionTo([
            'course.view',
            'course.edit',
            'activity.create',
            'activity.edit',
            'activity.delete',
            'quiz.grade',
            'assignment.grade',
            'gradebook.view',
            'gradebook.manage',
            'forum.post',
            'forum.moderate',
        ]);

        $roleNonEditingTeacher = Role::firstOrCreate(['name' => 'non_editing_teacher']);
        $roleNonEditingTeacher->givePermissionTo([
            'course.view',
            'quiz.grade',
            'assignment.grade',
            'gradebook.view',
            'forum.post',
            'forum.moderate',
        ]);

        $roleStudent = Role::firstOrCreate(['name' => 'student']);
        $roleStudent->givePermissionTo([
            'course.view',
            'quiz.attempt',
            'assignment.submit',
            'gradebook.view',
            'forum.post',
        ]);

        // 3. Create Default Administrator
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@moodle.local'],
            [
                'name' => 'Administrador General',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $adminUser->assignRole('admin');

        // 4. Create Sample Teacher
        $teacherUser = User::firstOrCreate(
            ['email' => 'profesor@moodle.local'],
            [
                'name' => 'Profesor Demo',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $teacherUser->assignRole('teacher');

        // 5. Create Sample Student
        $studentUser = User::firstOrCreate(
            ['email' => 'alumno@moodle.local'],
            [
                'name' => 'Estudiante Demo',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $studentUser->assignRole('student');
    }
}

