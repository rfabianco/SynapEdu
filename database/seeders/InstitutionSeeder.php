<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Institution;
use App\Models\InstitutionPayment;
use App\Models\User;
use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\QuestionCategory;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class InstitutionSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Rol exclusivo de Super Administrador
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        Role::firstOrCreate(['name' => 'admin']);

        $rogerSuperAdmin = User::updateOrCreate(
            ['email' => 'rogercortega@gmail.com'],
            [
                'institution_id'    => null,
                'name'              => 'Roger Fabian Ortega',
                'username'          => 'roger.ortega',
                'password'          => Hash::make('12345678'),
                'email_verified_at' => now(),
            ]
        );
        $rogerSuperAdmin->syncRoles(['super_admin', 'admin']);

        $superAdminUser = User::where('email', 'admin@moodle.local')->first();
        if ($superAdminUser) {
            $superAdminUser->update([
                'institution_id' => null,
                'name'           => 'Super Administrador Principal',
            ]);
            $superAdminUser->syncRoles(['super_admin', 'admin']);
        }

        $cleanSuperAdmin = User::firstOrCreate(
            ['email' => 'superadmin@plataforma.com'],
            [
                'institution_id'    => null,
                'name'              => 'Super Administrador',
                'password'          => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $cleanSuperAdmin->update(['institution_id' => null]);
        $cleanSuperAdmin->syncRoles(['super_admin', 'admin']);

        // 1. Institución 1 (Activa y al día): Colegio Mayor San José
        $inst1 = Institution::firstOrCreate(
            ['code' => 'COL-SANJOSE'],
            [
                'name'               => 'Colegio Mayor San José',
                'type'               => 'colegio',
                'nit_tax_id'         => '900.451.230-1',
                'contact_name'       => 'Rector Carlos Eduardo Gómez',
                'email'              => 'rectoria@sanjose.edu.co',
                'phone'              => '+57 310 456 7890',
                'address'            => 'Av. El Dorado # 68-45, Bogotá',
                'monthly_fee'        => 220000.00,
                'subscription_start' => now()->startOfMonth()->format('Y-m-d'),
                'subscription_end'   => now()->addMonth()->format('Y-m-d'),
                'is_active'          => true,
                'status_notes'       => 'Suscripción activa al día.',
            ]
        );

        InstitutionPayment::firstOrCreate(
            ['institution_id' => $inst1->id, 'reference' => 'PAG-SANJOSE-001'],
            [
                'amount'         => 220000.00,
                'payment_date'   => now()->startOfMonth()->format('Y-m-d'),
                'period_start'   => now()->startOfMonth()->format('Y-m-d'),
                'period_end'     => now()->addMonth()->format('Y-m-d'),
                'payment_method' => 'transferencia',
                'status'         => 'paid',
                'notes'          => 'Pago mensualidad vigente.',
            ]
        );

        // Usuario Gestor/Rector del Colegio Mayor San José
        $mgr1 = User::firstOrCreate(
            ['email' => 'colegio@moodle.local'],
            [
                'institution_id'    => $inst1->id,
                'name'              => 'Coordinación Colegio San José',
                'password'          => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        $mgr1->update(['institution_id' => $inst1->id]);
        if (!$mgr1->hasRole('manager')) {
            $mgr1->assignRole('manager');
        }

        // Vincular todos los demás usuarios previos (que no sean el Super Administrador) a la Institución 1
        User::whereNotIn('email', ['rogercortega@gmail.com', 'admin@moodle.local', 'superadmin@plataforma.com'])
            ->whereNull('institution_id')
            ->update(['institution_id' => $inst1->id]);

        // Asegurar que ningún otro usuario tenga el rol super_admin
        $otherUsers = User::whereNotIn('email', ['rogercortega@gmail.com', 'admin@moodle.local', 'superadmin@plataforma.com'])->get();
        foreach ($otherUsers as $u) {
            if ($u->hasRole('super_admin')) {
                $u->removeRole('super_admin');
            }
        }

        CourseCategory::whereNull('institution_id')->update(['institution_id' => $inst1->id]);
        Course::whereNull('institution_id')->update(['institution_id' => $inst1->id]);
        QuestionCategory::whereNull('institution_id')->update(['institution_id' => $inst1->id]);

        // 2. Institución 2 (Activa): Universidad Tecnológica Continental
        $inst2 = Institution::firstOrCreate(
            ['code' => 'UNI-CONTI'],
            [
                'name'               => 'Universidad Tecnológica Continental',
                'type'               => 'universidad',
                'nit_tax_id'         => '890.901.554-8',
                'contact_name'       => 'Dra. Marcela Valbuena',
                'email'              => 'admisiones@continental.edu.co',
                'phone'              => '+57 315 890 1122',
                'address'            => 'Cra. 43A # 14-109, Medellín',
                'monthly_fee'        => 450000.00,
                'subscription_start' => now()->subDays(5)->format('Y-m-d'),
                'subscription_end'   => now()->addDays(25)->format('Y-m-d'),
                'is_active'          => true,
                'status_notes'       => 'Plan Campus Universitario Activo.',
            ]
        );

        InstitutionPayment::firstOrCreate(
            ['institution_id' => $inst2->id, 'reference' => 'PAG-CONTI-001'],
            [
                'amount'         => 450000.00,
                'payment_date'   => now()->subDays(5)->format('Y-m-d'),
                'period_start'   => now()->subDays(5)->format('Y-m-d'),
                'period_end'     => now()->addDays(25)->format('Y-m-d'),
                'payment_method' => 'pse_nequi',
                'status'         => 'paid',
                'notes'          => 'Pago mensualidad Plan Universidad.',
            ]
        );

        $mgr2 = User::firstOrCreate(
            ['email' => 'universidad@moodle.local'],
            [
                'institution_id'    => $inst2->id,
                'name'              => 'Rectoría Universidad Continental',
                'password'          => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        if (!$mgr2->hasRole('manager')) {
            $mgr2->assignRole('manager');
        }

        $cat2 = CourseCategory::firstOrCreate(
            ['slug' => 'ingenieria-continental'],
            [
                'institution_id' => $inst2->id,
                'name'           => 'Facultad de Ingeniería',
                'description'    => 'Programas de Ingeniería y Ciencias Básicas de la Universidad Continental.',
                'sort_order'     => 1,
            ]
        );

        // 3. Institución 3 (CORTADA por falta de pago / fecha vencida para demostración)
        $inst3 = Institution::firstOrCreate(
            ['code' => 'ESC-HORIZONTE'],
            [
                'name'               => 'Escuela Técnica Nuevo Horizonte',
                'type'               => 'escuela',
                'nit_tax_id'         => '901.332.110-4',
                'contact_name'       => 'Lic. Jorge Iván Ríos',
                'email'              => 'contacto@nuevohorizonte.edu.co',
                'phone'              => '+57 301 222 3344',
                'address'            => 'Calle 10 # 5-22, Cali',
                'monthly_fee'        => 150000.00,
                'subscription_start' => now()->subMonths(2)->format('Y-m-d'),
                'subscription_end'   => now()->subDays(4)->format('Y-m-d'),
                'is_active'          => false,
                'status_notes'       => 'Servicio cortado automáticamente por vencimiento de mensualidad pendiente.',
            ]
        );

        $mgr3 = User::firstOrCreate(
            ['email' => 'moroso@moodle.local'],
            [
                'institution_id'    => $inst3->id,
                'name'              => 'Coordinador Escuela Nuevo Horizonte',
                'password'          => Hash::make('password123'),
                'email_verified_at' => now(),
            ]
        );
        if (!$mgr3->hasRole('manager')) {
            $mgr3->assignRole('manager');
        }
    }
}

