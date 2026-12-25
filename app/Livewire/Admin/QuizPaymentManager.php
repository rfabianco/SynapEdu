<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Quiz;
use App\Models\CourseActivity;
use App\Models\StudentQuizPayment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class QuizPaymentManager extends Component
{
    use WithPagination;

    public $quizActivities;
    public $students;

    public string $search = '';
    public string $filterStatus = 'all'; // all, paid, pending, rejected
    public string $filterQuizId = '';

    // Modal Registrar Pago de Examen a Estudiante
    public bool $showPaymentModal = false;
    public ?int $selectedQuizId = null;
    public ?int $selectedStudentId = null;
    public string $amount = '0';
    public string $paymentDate = '';
    public string $paymentMethod = 'transferencia';
    public string $reference = '';
    public string $status = 'paid';
    public string $notes = '';

    // Modal Configurar Precio de Exámenes
    public bool $showPricingModal = false;
    public ?int $pricingQuizId = null;
    public bool $pricingIsPaid = true;
    public string $pricingAmount = '35000';

    // Modal Ver Imagen del Comprobante de Pago
    public bool $showReceiptModal = false;
    public ?StudentQuizPayment $viewingPayment = null;

    protected function ensureStaff(): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            abort(403);
        }
    }

    protected function findScopedPayment(int $paymentId): StudentQuizPayment
    {
        $this->ensureStaff();
        $user = Auth::user();
        return StudentQuizPayment::with(['student', 'quiz.activity.section.course'])
            ->when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
            ->findOrFail($paymentId);
    }

    protected function findScopedQuiz(int $quizId): Quiz
    {
        $this->ensureStaff();
        $user = Auth::user();
        return Quiz::with('activity.section.course')
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->whereHas('activity.section.course', fn($cq) => $cq->where('institution_id', $user->institution_id));
            })
            ->findOrFail($quizId);
    }

    public function openReceiptModal(int $paymentId)
    {
        $this->viewingPayment = $this->findScopedPayment($paymentId);
        $this->showReceiptModal = true;
    }

    public function mount()
    {
        $user = Auth::user();
        if (!$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            session()->flash('error', '⚠️ No tienes permisos para acceder al control de pagos de exámenes.');
            return $this->redirectRoute('dashboard');
        }

        $this->paymentDate = now()->format('Y-m-d');
        $this->loadData();
    }

    public function loadData()
    {
        $user = Auth::user();

        // Exámenes de la institución (o todos si es Super Administrador) — sin cargar description pesada
        $this->quizActivities = CourseActivity::select(['id', 'course_section_id', 'title', 'type', 'actable_type', 'actable_id'])
            ->where('type', 'quiz')
            ->with(['section.course', 'actable'])
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->whereHas('section.course', fn($cq) => $cq->where('institution_id', $user->institution_id));
            })
            ->latest()
            ->get();

        // Estudiantes de la institución
        $this->students = User::role('student')
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->where('institution_id', $user->institution_id);
            })
            ->orderBy('name')
            ->get();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedFilterStatus()
    {
        $this->resetPage();
    }

    public function updatedFilterQuizId()
    {
        $this->resetPage();
    }

    public function updatedSelectedQuizId($value)
    {
        if ($value) {
            $quiz = Quiz::find($value);
            if ($quiz && $quiz->price > 0) {
                $this->amount = (string) $quiz->price;
            }
        }
    }

    public function openPaymentModal()
    {
        $firstQuizAct = $this->quizActivities->first(fn($a) => $a->actable && $a->actable->is_paid) ?? $this->quizActivities->first();
        $this->selectedQuizId = $firstQuizAct?->actable_id;
        $this->selectedStudentId = $this->students->first()?->id;
        $this->amount = (string) ($firstQuizAct?->actable?->price ?? '35000');
        $this->paymentDate = now()->format('Y-m-d');
        $this->paymentMethod = 'transferencia';
        $this->reference = 'EXM-' . strtoupper(Str::random(6));
        $this->status = 'paid';
        $this->notes = 'Pago de derecho a examen de evaluación.';
        $this->showPaymentModal = true;
    }

    public function savePayment()
    {
        $this->ensureStaff();
        $this->validate([
            'selectedQuizId'    => 'required|exists:quizzes,id',
            'selectedStudentId' => 'required|exists:users,id',
            'amount'            => 'required|numeric|min:0',
            'paymentDate'       => 'required|date',
            'paymentMethod'     => 'required|string',
            'status'            => 'required|in:paid,pending,rejected',
        ]);

        $user = Auth::user();
        $quiz = $this->findScopedQuiz((int) $this->selectedQuizId);
        $student = User::when(!$user->isSoftwareOwner(), fn($q) => $q->where('institution_id', $user->institution_id))
            ->findOrFail($this->selectedStudentId);
        $institutionId = $quiz->activity?->section?->course?->institution_id ?? $user->institution_id;

        // Asegurar que el examen esté marcado como de pago si se le registra cobro
        if (!$quiz->is_paid && (float) $this->amount > 0) {
            $quiz->update([
                'is_paid' => true,
                'price'   => (float) $this->amount,
            ]);
        }

        StudentQuizPayment::updateOrCreate(
            [
                'quiz_id' => $quiz->id,
                'user_id' => $student->id,
            ],
            [
                'institution_id' => $institutionId,
                'amount'         => (float) $this->amount,
                'payment_date'   => $this->paymentDate,
                'payment_method' => $this->paymentMethod,
                'reference'      => $this->reference ?: ('EXM-' . strtoupper(Str::random(6))),
                'status'         => $this->status,
                'approved_by'    => $this->status === 'paid' ? $user->id : null,
                'notes'          => $this->notes ?: null,
            ]
        );

        $this->showPaymentModal = false;
        $this->loadData();
        session()->flash('status', '✅ Pago de examen registrado correctamente. El estudiante ya tiene actualizado su permiso de acceso.');
    }

    public function approvePayment(int $paymentId)
    {
        $payment = $this->findScopedPayment($paymentId);
        $payment->update([
            'status'      => 'paid',
            'approved_by' => Auth::id(),
        ]);
        $this->loadData();
        session()->flash('status', '✅ Pago aprobado. El estudiante ya puede acceder y realizar el examen.');
    }

    public function revokePayment(int $paymentId)
    {
        $payment = $this->findScopedPayment($paymentId);
        $payment->update([
            'status' => 'rejected',
        ]);
        $this->loadData();
        session()->flash('status', '🔒 Permiso de pago suspendido. El estudiante no podrá acceder al examen hasta regularizar el pago.');
    }

    public function deletePayment(int $paymentId)
    {
        $payment = $this->findScopedPayment($paymentId);
        $payment->delete();
        $this->loadData();
        session()->flash('status', '🗑️ Registro de pago eliminado.');
    }

    public function openPricingModal(?int $quizId = null)
    {
        $firstAct = $quizId
            ? $this->quizActivities->firstWhere('actable_id', $quizId)
            : $this->quizActivities->first();

        $this->pricingQuizId = $firstAct?->actable_id;
        $this->pricingIsPaid = (bool) ($firstAct?->actable?->is_paid ?? true);
        $this->pricingAmount = (string) (($firstAct?->actable?->price ?? 0) > 0 ? $firstAct->actable->price : '35000');
        $this->showPricingModal = true;
    }

    public function updatedPricingQuizId($value)
    {
        $this->ensureStaff();
        if (empty($value)) {
            return;
        }
        $quiz = $this->findScopedQuiz((int) $value);
        $this->pricingIsPaid = (bool) $quiz->is_paid;
        $this->pricingAmount = (string) ($quiz->price > 0 ? $quiz->price : '35000');
    }

    public function saveQuizPricing()
    {
        $this->ensureStaff();
        $this->validate([
            'pricingQuizId' => 'required|exists:quizzes,id',
            'pricingAmount' => 'required|numeric|min:0',
        ]);

        $quiz = $this->findScopedQuiz((int) $this->pricingQuizId);
        $quiz->update([
            'is_paid' => $this->pricingIsPaid,
            'price'   => $this->pricingIsPaid ? (float) $this->pricingAmount : 0.00,
        ]);

        $this->showPricingModal = false;
        $this->loadData();
        session()->flash('status', '💲 Configuración de cobro del examen actualizada correctamente.');
    }

    public function render()
    {
        $user = Auth::user();
        $baseStatsQuery = StudentQuizPayment::when(!$user->isSoftwareOwner(), function ($q) use ($user) {
            $q->where('institution_id', $user->institution_id);
        });

        $paidExamsCount = $this->quizActivities->filter(fn($a) => $a->actable && $a->actable->is_paid)->count();
        $approvedCount = (clone $baseStatsQuery)->where('status', 'paid')->count();
        $pendingCount = (clone $baseStatsQuery)->where('status', 'pending')->count();
        $totalCollected = (clone $baseStatsQuery)->where('status', 'paid')->sum('amount');

        $payments = StudentQuizPayment::with(['student', 'quiz.activity.section.course', 'approver'])
            ->when(!$user->isSoftwareOwner(), function ($q) use ($user) {
                $q->where('institution_id', $user->institution_id);
            })
            ->when($this->filterQuizId !== '', function ($q) {
                $q->where('quiz_id', (int) $this->filterQuizId);
            })
            ->when($this->filterStatus !== 'all', function ($q) {
                $q->where('status', $this->filterStatus);
            })
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('reference', 'like', '%' . $this->search . '%')
                        ->orWhereHas('student', function ($sq) {
                            $sq->where('name', 'like', '%' . $this->search . '%')
                               ->orWhere('email', 'like', '%' . $this->search . '%');
                        });
                });
            })
            ->latest()
            ->paginate(8);

        return view('livewire.admin.quiz-payment-manager', [
            'payments'       => $payments,
            'paidExamsCount' => $paidExamsCount,
            'approvedCount'  => $approvedCount,
            'pendingCount'   => $pendingCount,
            'totalCollected' => $totalCollected,
        ]);
    }
}

