<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Locked;
use App\Models\Institution;
use App\Models\InstitutionPayment;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Support\InstitutionStorageManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class InstitutionManager extends Component
{
    use WithPagination;

    public string $search = '';
    public string $filterStatus = 'all'; // all, active, expired, suspended

    // Modal Crear / Editar Institución
    public bool $showInstitutionModal = false;
    #[Locked]
    public ?int $editingId = null;
    public string $name = '';
    public string $code = '';
    public string $type = 'colegio';
    public string $nit_tax_id = '';
    public string $contact_name = '';
    public string $email = '';
    public string $phone = '';
    public string $address = '';
    public string $monthly_fee = '223000';
    public ?int $subscription_plan_id = null;
    public int $max_users = 100;
    public string $subscription_start = '';

    // Modal Gestión de Planes y Precios Mensuales
    public bool $showPlansModal = false;
    public ?int $editingPlanId = null;
    public string $planName = '';
    public string $planMaxUsers = '100';
    public string $planMonthlyPrice = '223000';
    public string $subscription_end = '';
    public bool $is_active = true;
    public string $status_notes = '';

    // Datos para crear cuenta administradora de la institución al mismo tiempo
    public bool $createAdminUser = true;
    public string $adminName = '';
    public string $adminEmail = '';
    public string $adminPassword = 'password123';

    // Modal Registrar Pago Mensual
    public bool $showPaymentModal = false;
    public ?Institution $selectedInstitution = null;
    public string $paymentAmount = '';
    public string $paymentDate = '';
    public string $periodStart = '';
    public string $periodEnd = '';
    public string $paymentMethod = 'transferencia';
    public string $paymentReference = '';
    public string $paymentNotes = '';

    // Modal Historial de Pagos & Administradores de una Institución
    public bool $showHistoryModal = false;
    public ?Institution $historyInstitution = null;

    // Modal Historial Global de Pagos de Todas las Instituciones
    public bool $showAllPaymentsModal = false;
    public string $paymentSearch = '';

    // Modal Confirmación Estética de Eliminación de Institución (Offboarding)
    public bool $showDeleteModal = false;
    public ?Institution $deletingInstitution = null;
    public string $deleteConfirmCode = '';
    public bool $deletePhysicalFiles = true;

    // Formulario rápido dentro del modal de detalle para añadir otro usuario admin a la institución
    public string $newManagerName = '';
    public string $newManagerEmail = '';
    public string $newManagerPassword = 'password123';

    protected function ensureSuperAdmin(): void
    {
        if (!Auth::user()?->isSoftwareOwner()) {
            abort(403);
        }
    }

    public function mount()
    {
        if (!Auth::user()->isSoftwareOwner()) {
            session()->flash('error', '⚠️ Acceso exclusivo para el Super Administrador.');
            return $this->redirectRoute('dashboard');
        }

        $this->subscription_start = now()->format('Y-m-d');
        $this->subscription_end = now()->addMonth()->format('Y-m-d');
        $this->loadInstitutions();
    }

    public function updatedName($value)
    {
        if (!$this->editingId && empty($this->code)) {
            $this->code = Str::upper(Str::slug(Str::words($value, 3, ''), '-'));
        }
    }

    public function loadInstitutions()
    {
        // La paginación se resuelve dinámicamente en render()
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedFilterStatus()
    {
        $this->resetPage();
    }

    public function openCreateModal()
    {
        $this->reset([
            'editingId', 'name', 'code', 'nit_tax_id', 'contact_name',
            'email', 'phone', 'address', 'status_notes',
            'adminName', 'adminEmail',
        ]);
        $this->type = 'colegio';
        $firstPlan = SubscriptionPlan::where('is_active', true)->orderBy('max_users')->first();
        $this->subscription_plan_id = $firstPlan?->id;
        $this->max_users = (int) ($firstPlan?->max_users ?? 100);
        $this->monthly_fee = (string) ($firstPlan?->monthly_price ?? 223000);
        $this->subscription_start = now()->format('Y-m-d');
        $this->subscription_end = now()->addMonth()->format('Y-m-d');
        $this->is_active = true;
        $this->createAdminUser = true;
        $this->adminPassword = 'password123';
        $this->showInstitutionModal = true;
    }

    public function openEditModal(int $id)
    {
        $this->ensureSuperAdmin();
        $inst = Institution::findOrFail($id);
        $this->editingId = $inst->id;
        $this->name = $inst->name;
        $this->code = $inst->code;
        $this->type = $inst->type;
        $this->nit_tax_id = $inst->nit_tax_id ?? '';
        $this->contact_name = $inst->contact_name ?? '';
        $this->email = $inst->email ?? '';
        $this->phone = $inst->phone ?? '';
        $this->address = $inst->address ?? '';
        $this->subscription_plan_id = $inst->subscription_plan_id;
        $this->max_users = (int) ($inst->max_users ?: 100);
        $this->monthly_fee = (string) $inst->monthly_fee;
        $this->subscription_start = $inst->subscription_start ? $inst->subscription_start->format('Y-m-d') : '';
        $this->subscription_end = $inst->subscription_end ? $inst->subscription_end->format('Y-m-d') : '';
        $this->is_active = (bool) $inst->is_active;
        $this->status_notes = $inst->status_notes ?? '';
        $this->createAdminUser = false;
        $this->showInstitutionModal = true;
    }

    public function updatedSubscriptionPlanId($value)
    {
        if ($value) {
            $plan = SubscriptionPlan::find((int) $value);
            if ($plan) {
                $this->max_users = (int) $plan->max_users;
                $this->monthly_fee = (string) $plan->monthly_price;
            }
        }
    }

    public function openAllPaymentsModal()
    {
        $this->ensureSuperAdmin();
        $this->paymentSearch = '';
        $this->showAllPaymentsModal = true;
    }

    public function openPlansModal()
    {
        $this->ensureSuperAdmin();
        $this->reset(['editingPlanId', 'planName']);
        $this->planMaxUsers = '200';
        $this->planMonthlyPrice = '390000';
        $this->showPlansModal = true;
    }

    public function editPlan(int $planId)
    {
        $this->ensureSuperAdmin();
        $plan = SubscriptionPlan::findOrFail($planId);
        $this->editingPlanId = $plan->id;
        $this->planName = $plan->name;
        $this->planMaxUsers = (string) $plan->max_users;
        $this->planMonthlyPrice = (string) $plan->monthly_price;
    }

    public function savePlan()
    {
        $this->ensureSuperAdmin();
        $this->validate([
            'planName'         => 'required|string|min:2|max:120',
            'planMaxUsers'     => 'required|integer|min:1|max:100000',
            'planMonthlyPrice' => 'required|numeric|min:0',
        ]);

        $payload = [
            'name'          => trim($this->planName),
            'max_users'     => (int) $this->planMaxUsers,
            'monthly_price' => (float) $this->planMonthlyPrice,
            'is_active'     => true,
        ];

        if ($this->editingPlanId) {
            $plan = SubscriptionPlan::findOrFail($this->editingPlanId);
            $plan->update($payload);
            // Sincronizar instituciones asociadas a este plan
            Institution::where('subscription_plan_id', $plan->id)->update([
                'max_users'   => $plan->max_users,
                'monthly_fee' => $plan->monthly_price,
            ]);
            session()->flash('status', "✅ Plan «{$plan->name}» actualizado correctamente.");
        } else {
            $plan = SubscriptionPlan::create($payload);
            session()->flash('status', "✅ Plan «{$plan->name}» creado ({$plan->max_users} usuarios — $" . number_format($plan->monthly_price, 0, ',', '.') . ").");
        }

        $this->reset(['editingPlanId', 'planName']);
        $this->planMaxUsers = '200';
        $this->planMonthlyPrice = '390000';
    }

    public function deletePlan(int $planId)
    {
        $this->ensureSuperAdmin();
        $plan = SubscriptionPlan::findOrFail($planId);
        $plan->delete();
        session()->flash('status', '🗑️ Plan eliminado correctamente.');
    }

    public function saveInstitution()
    {
        $this->ensureSuperAdmin();
        $rules = [
            'name'               => 'required|string|min:3|max:255',
            'code'               => 'required|string|min:2|max:50|unique:institutions,code,' . ($this->editingId ?? 'NULL'),
            'type'               => 'required|string',
            'monthly_fee'        => 'required|numeric|min:0',
            'max_users'          => 'required|integer|min:1|max:100000',
            'subscription_start' => 'required|date',
            'subscription_end'   => 'required|date|after_or_equal:subscription_start',
        ];

        if (!$this->editingId && $this->createAdminUser) {
            $rules['adminName']     = 'required|string|min:3|max:255';
            $rules['adminEmail']    = 'required|email|unique:users,email';
            $rules['adminPassword'] = 'required|string|min:6';
        }

        $this->validate($rules);

        $data = [
            'name'               => $this->name,
            'code'               => Str::upper(trim($this->code)),
            'type'               => $this->type,
            'nit_tax_id'         => $this->nit_tax_id ?: null,
            'contact_name'       => $this->contact_name ?: null,
            'email'              => $this->email ?: null,
            'phone'              => $this->phone ?: null,
            'address'            => $this->address ?: null,
            'monthly_fee'          => (float) $this->monthly_fee,
            'subscription_plan_id' => $this->subscription_plan_id ?: null,
            'max_users'            => max(1, (int) $this->max_users),
            'subscription_start'   => $this->subscription_start ?: null,
            'subscription_end'   => $this->subscription_end ?: null,
            'is_active'          => $this->is_active,
            'status_notes'       => $this->status_notes ?: null,
        ];

        if ($this->editingId) {
            $inst = Institution::findOrFail($this->editingId);
            $inst->update($data);
            session()->flash('status', "✅ Institución «{$inst->name}» actualizada correctamente.");
        } else {
            $inst = Institution::create($data);

            // Crear espacio físico aislado de almacenamiento para la nueva institución
            InstitutionStorageManager::ensureFoldersExist($inst);

            // Registrar primer pago inicial si está activa
            InstitutionPayment::create([
                'institution_id' => $inst->id,
                'amount'         => (float) $this->monthly_fee,
                'payment_date'   => now()->format('Y-m-d'),
                'period_start'   => $this->subscription_start,
                'period_end'     => $this->subscription_end,
                'payment_method' => 'transferencia',
                'reference'      => 'ALTA-INICIAL-' . $inst->code,
                'status'         => 'paid',
                'notes'          => 'Suscripción inicial al activar la institución.',
            ]);

            // Crear usuario Administrador Institucional (rol manager)
            if ($this->createAdminUser) {
                $managerUser = User::create([
                    'institution_id'    => $inst->id,
                    'name'              => $this->adminName,
                    'email'             => $this->adminEmail,
                    'password'          => Hash::make($this->adminPassword),
                    'email_verified_at' => now(),
                ]);
                $managerUser->assignRole('manager');
            }

            // Crear categoría por defecto para la institución
            $inst->categories()->create([
                'name'        => 'General - ' . $inst->name,
                'slug'        => Str::slug('general-' . $inst->code . '-' . uniqid()),
                'description' => 'Categoría principal de ' . $inst->name,
                'sort_order'  => 1,
            ]);

            session()->flash('status', "✅ Institución «{$inst->name}» creada con éxito y habilitada.");
        }

        $this->showInstitutionModal = false;
        $this->loadInstitutions();
    }

    /**
     * Cortar o reactivar el servicio inmediatamente con un clic.
     */
    public function toggleServiceStatus(int $id)
    {
        $this->ensureSuperAdmin();
        $inst = Institution::findOrFail($id);
        $inst->is_active = !$inst->is_active;

        if (!$inst->is_active) {
            $inst->status_notes = 'Servicio cortado por falta de pago mensual el ' . now()->format('d/m/Y H:i') . '.';
            session()->flash('status', "🔒 Servicio CORTADO para «{$inst->name}». Ningún usuario de esta institución podrá acceder hasta renovar.");
        } else {
            // Si la fecha fin estaba vencida y el admin lo reactiva manualmente, aseguramos al menos vigencia
            if (!$inst->subscription_end || now()->startOfDay()->gt($inst->subscription_end)) {
                $inst->subscription_start = now()->format('Y-m-d');
                $inst->subscription_end = now()->addMonth()->format('Y-m-d');
            }
            $inst->status_notes = 'Servicio activo y verificado el ' . now()->format('d/m/Y H:i') . '.';
            session()->flash('status', "✅ Servicio REACTIVADO para «{$inst->name}».");
        }

        $inst->save();
        $this->loadInstitutions();
    }

    /**
     * Abrir modal para registrar el pago mensual y renovar fechas de servicio.
     */
    public function openPaymentModal(int $id)
    {
        $this->ensureSuperAdmin();
        $this->selectedInstitution = Institution::findOrFail($id);
        $this->paymentAmount = (string) $this->selectedInstitution->monthly_fee;
        $this->paymentDate = now()->format('Y-m-d');

        // Si su fecha fin actual es futura, iniciar el nuevo periodo al día siguiente; si ya venció, iniciar hoy
        $baseStart = ($this->selectedInstitution->subscription_end && $this->selectedInstitution->subscription_end->isFuture())
            ? $this->selectedInstitution->subscription_end->copy()
            : now();

        $this->periodStart = $baseStart->format('Y-m-d');
        $this->periodEnd = $baseStart->copy()->addMonth()->format('Y-m-d');
        $this->paymentMethod = 'transferencia';
        $this->paymentReference = 'PAG-' . strtoupper(Str::random(6));
        $this->paymentNotes = 'Pago de mensualidad del servicio LMS.';
        $this->showPaymentModal = true;
    }

    public function savePayment()
    {
        $this->ensureSuperAdmin();
        $this->validate([
            'paymentAmount' => 'required|numeric|min:0',
            'paymentDate'   => 'required|date',
            'periodStart'   => 'required|date',
            'periodEnd'     => 'required|date|after_or_equal:periodStart',
            'paymentMethod' => 'required|string',
        ]);

        if (!$this->selectedInstitution) {
            return;
        }

        InstitutionPayment::create([
            'institution_id' => $this->selectedInstitution->id,
            'amount'         => (float) $this->paymentAmount,
            'payment_date'   => $this->paymentDate,
            'period_start'   => $this->periodStart,
            'period_end'     => $this->periodEnd,
            'payment_method' => $this->paymentMethod,
            'reference'      => $this->paymentReference ?: null,
            'status'         => 'paid',
            'notes'          => $this->paymentNotes ?: null,
        ]);

        // Actualizar fechas de inicio y fin de la institución y activar el servicio automáticamente
        $this->selectedInstitution->update([
            'subscription_start' => $this->periodStart,
            'subscription_end'   => $this->periodEnd,
            'is_active'          => true,
            'status_notes'       => 'Pago registrado el ' . now()->format('d/m/Y') . ' (Ref: ' . $this->paymentReference . '). Servicio activo hasta ' . date('d/m/Y', strtotime($this->periodEnd)) . '.',
        ]);

        session()->flash('status', "💳 Pago mensual registrado y servicio renovado para «{$this->selectedInstitution->name}» hasta el " . date('d/m/Y', strtotime($this->periodEnd)) . ".");
        $this->showPaymentModal = false;
        $this->loadInstitutions();
    }

    public function openHistoryModal(int $id)
    {
        $this->ensureSuperAdmin();
        $this->historyInstitution = Institution::with(['payments', 'users.roles'])->findOrFail($id);
        $this->reset(['newManagerName', 'newManagerEmail']);
        $this->newManagerPassword = 'password123';
        $this->showHistoryModal = true;
    }

    public function createInstitutionManager()
    {
        $this->ensureSuperAdmin();
        if (!$this->historyInstitution) {
            return;
        }

        $this->validate([
            'newManagerName'     => 'required|string|min:3|max:255',
            'newManagerEmail'    => 'required|email|unique:users,email',
            'newManagerPassword' => 'required|string|min:6',
        ]);

        $user = User::create([
            'institution_id'    => $this->historyInstitution->id,
            'name'              => $this->newManagerName,
            'email'             => $this->newManagerEmail,
            'password'          => Hash::make($this->newManagerPassword),
            'email_verified_at' => now(),
        ]);
        $user->assignRole('manager');

        $this->reset(['newManagerName', 'newManagerEmail']);
        $this->historyInstitution = Institution::with(['payments', 'users.roles'])->findOrFail($this->historyInstitution->id);
        $this->loadInstitutions();
        session()->flash('status', "👤 Administrador institucional «{$user->name}» creado para «{$this->historyInstitution->name}».");
    }

    /**
     * Descargar paquete ZIP oficial con TODOS los datos (JSON, CSV de usuarios y notas)
     * y archivos multimedia (logos, banners, videos, imágenes, comprobantes) de la institución.
     */
    public function exportInstitutionData(int $id)
    {
        $this->ensureSuperAdmin();
        $inst = Institution::findOrFail($id);

        try {
            $zipPath = InstitutionStorageManager::buildExportZip($inst);
            $downloadName = basename($zipPath);

            return response()->download($zipPath, $downloadName)->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            session()->flash('status', '❌ Error al generar paquete ZIP de entrega: ' . $e->getMessage());
        }
    }

    /**
     * Abrir Modal Estético de Eliminación de Institución.
     */
    public function openDeleteModal(int $id)
    {
        $this->ensureSuperAdmin();
        $this->deletingInstitution = Institution::withCount(['users', 'courses', 'categories'])->findOrFail($id);
        $this->deleteConfirmCode = '';
        $this->deletePhysicalFiles = true;
        $this->showDeleteModal = true;
    }

    /**
     * Eliminar definitivamente la institución (y opcionalmente su carpeta de almacenamiento)
     * previa verificación de su código.
     */
    public function confirmDeleteInstitution()
    {
        $this->ensureSuperAdmin();
        if (!$this->deletingInstitution) {
            return;
        }

        if (strtoupper(trim($this->deleteConfirmCode)) !== strtoupper($this->deletingInstitution->code)) {
            $this->addError('deleteConfirmCode', 'Debes escribir exactamente el código «' . $this->deletingInstitution->code . '» para confirmar.');
            return;
        }

        $instName = $this->deletingInstitution->name;
        $baseFolder = InstitutionStorageManager::baseFolder($this->deletingInstitution);

        // Eliminar archivos físicos del espacio de la institución si está marcado
        if ($this->deletePhysicalFiles && Storage::disk('public')->exists($baseFolder)) {
            Storage::disk('public')->deleteDirectory($baseFolder);
        }

        // Eliminar usuarios de la institución (excepto super_admin por seguridad)
        $this->deletingInstitution->users()
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'super_admin'))
            ->delete();

        $this->deletingInstitution->delete();

        $this->showDeleteModal = false;
        $this->deletingInstitution = null;
        $this->deleteConfirmCode = '';
        session()->flash('status', "🗑️ Institución «{$instName}» y su espacio de almacenamiento eliminados correctamente.");
    }

    public function render()
    {
        $today = now()->toDateString();
        $totalInstitutions = Institution::count();
        $activeCount = Institution::where('is_active', true)
            ->where(function ($sub) use ($today) {
                $sub->whereNull('subscription_end')
                    ->orWhereDate('subscription_end', '>=', $today);
            })
            ->count();
        $cutCount = $totalInstitutions - $activeCount;
        $totalRevenue = InstitutionPayment::where('status', 'paid')->sum('amount');
        $monthlyRevenue = InstitutionPayment::where('status', 'paid')
            ->whereMonth('payment_date', now()->month)
            ->whereYear('payment_date', now()->year)
            ->sum('amount');

        $institutions = Institution::with(['payments', 'users.roles', 'plan'])
            ->withCount(['users', 'courses', 'categories'])
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('code', 'like', '%' . $this->search . '%')
                        ->orWhere('nit_tax_id', 'like', '%' . $this->search . '%')
                        ->orWhere('contact_name', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->filterStatus === 'active', function ($q) {
                $q->where('is_active', true)
                  ->where(function ($sub) {
                      $sub->whereNull('subscription_end')
                          ->orWhereDate('subscription_end', '>=', now()->toDateString());
                  });
            })
            ->when($this->filterStatus === 'cut', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('is_active', false)
                        ->orWhereDate('subscription_end', '<', now()->toDateString());
                });
            })
            ->latest()
            ->paginate(8);

        $allPayments = $this->showAllPaymentsModal
            ? InstitutionPayment::with('institution')
                ->when(trim($this->paymentSearch) !== '', function ($q) {
                    $term = '%' . trim($this->paymentSearch) . '%';
                    $q->where(function ($sub) use ($term) {
                        $sub->where('reference', 'like', $term)
                            ->orWhere('payment_method', 'like', $term)
                            ->orWhere('notes', 'like', $term)
                            ->orWhereHas('institution', fn($iq) => $iq->where('name', 'like', $term)->orWhere('code', 'like', $term));
                    });
                })
                ->latest('payment_date')
                ->latest('id')
                ->take(100)
                ->get()
            : collect();

        return view('livewire.admin.institution-manager', [
            'institutions'      => $institutions,
            'plans'             => SubscriptionPlan::orderBy('max_users')->get(),
            'allPayments'       => $allPayments,
            'totalInstitutions' => $totalInstitutions,
            'activeCount'       => $activeCount,
            'cutCount'          => $cutCount,
            'totalRevenue'      => $totalRevenue,
            'monthlyRevenue'    => $monthlyRevenue,
            'types'             => Institution::TYPES,
        ]);
    }
}

