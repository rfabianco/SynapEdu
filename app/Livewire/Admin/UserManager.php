<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\Locked;
use App\Models\User;
use App\Models\Course;
use App\Models\CourseActivity;
use App\Models\CourseEnrollment;
use App\Models\Institution;
use App\Mail\StudentExamCredentialsMail;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Carbon\Carbon;

class UserManager extends Component
{
    use WithPagination, WithFileUploads;

    public $roles;
    public $institutions;
    public $courses;
    public $quizActivities;
    public string $search = '';

    // Checkboxes para seleccionar estudiantes y enviarles Usuario + Password por Email
    public array $selectedUserIds = [];

    // Modal Enviar Usuario y Password por Email con Fecha/Hora de Inicio y Terminación del Examen
    public bool $showEmailModal = false;
    public ?int $emailQuizActivityId = null;
    public string $emailExamTitle = '';
    public string $emailCourseName = '';
    public string $emailStartDateTime = '';
    public string $emailEndDateTime = '';
    public string $emailCustomNote = '';
    public bool $regeneratePasswordOnSend = false;
    public array $quickEmails = []; // Por si algún estudiante seleccionado no tenía email registrado aún
    public array $lastEmailedList = [];

    // Modal Crear Usuario Individual (Sin obligar correo para estudiantes)
    public bool $showCreateModal = false;
    public string $name = '';
    public string $username = '';
    public string $document_id = '';
    public string $email = '';
    public string $password = '';
    public string $selectedRole = 'student';
    public ?int $selectedInstitutionId = null;
    public ?int $enrollCourseId = null;
    public $avatarUpload = null;
    public ?string $avatarPreset = null;

    // Modal Carga Masiva CSV + Generador de Contraseñas + Descarga de Excel
    public bool $showBulkModal = false;
    public $csvFile = null;
    public ?int $bulkInstitutionId = null;
    public ?int $bulkCourseId = null;
    public array $importedStudents = [];

    // Modal para Restablecer Contraseña de un Estudiante/Usuario (para alumnos sin correo)
    public bool $showResetPasswordModal = false;
    #[Locked]
    public ?int $resetPasswordUserId = null;
    public string $resetPasswordUserName = '';
    public string $resetPasswordUsername = '';
    public string $newAdminPassword = '';
    public ?string $lastResetPasswordNotice = null;

    protected function ensureStaff(): void
    {
        $user = auth()->user();
        if (!$user || !$user->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            abort(403);
        }
    }

    public function mount()
    {
        if (!auth()->user()->hasRole(['super_admin', 'admin', 'teacher', 'manager'])) {
            session()->flash('error', '⚠️ No tienes permisos para gestionar usuarios.');
            return $this->redirectRoute('dashboard');
        }
        $this->loadData();
    }

    public function loadData()
    {
        $currentUser = auth()->user();

        // Ningún usuario creado desde aquí puede recibir el rol 'super_admin'
        $this->roles = Role::whereNotIn('name', ['super_admin', 'admin'])->get();

        $this->institutions = $currentUser->isSoftwareOwner()
            ? Institution::latest()->get()
            : collect();

        if ($this->institutions->isNotEmpty() && !$this->selectedInstitutionId) {
            $this->selectedInstitutionId = $this->institutions->first()->id;
            $this->bulkInstitutionId = $this->institutions->first()->id;
        }

        $this->courses = Course::when(!$currentUser->isSoftwareOwner(), function ($q) use ($currentUser) {
                $q->where('institution_id', $currentUser->institution_id);
            })
            ->orderBy('fullname')
            ->get();

        $this->quizActivities = CourseActivity::select(['id', 'course_section_id', 'title', 'type', 'actable_type', 'actable_id'])
            ->where('type', 'quiz')
            ->with(['section.course.category', 'actable'])
            ->when(!$currentUser->isSoftwareOwner(), function ($q) use ($currentUser) {
                $q->whereHas('section.course', fn($cq) => $cq->where('institution_id', $currentUser->institution_id));
            })
            ->latest()
            ->get();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    // =========================================================================
    // SELECCIÓN CON CHECKBOXES Y ENVÍO DE USUARIO + PASSWORD POR EMAIL
    // =========================================================================
    public function selectAllUsers()
    {
        $currentUser = auth()->user();
        $ids = User::when(!$currentUser->isSoftwareOwner(), function ($q) use ($currentUser) {
                $q->where('institution_id', $currentUser->institution_id);
            })
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'super_admin'))
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('username', 'like', '%' . $this->search . '%')
                        ->orWhere('document_id', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->pluck('id')
            ->map(fn($id) => (string) $id)
            ->toArray();

        $this->selectedUserIds = $ids;
    }

    public function clearSelectedUsers()
    {
        $this->selectedUserIds = [];
    }

    public function openSendEmailModal()
    {
        $this->ensureStaff();
        $currentUser = auth()->user();
        $ids = array_filter(array_map('intval', $this->selectedUserIds));
        if (empty($ids)) {
            session()->flash('error', '⚠️ Por favor marca con el checkbox al menos un estudiante para enviarle su usuario y contraseña por correo electrónico.');
            return;
        }

        $this->lastEmailedList = [];
        $this->quickEmails = [];

        $selectedUsers = User::whereIn('id', $ids)
            ->when(!$currentUser->isSoftwareOwner(), fn($q) => $q->where('institution_id', $currentUser->institution_id))
            ->get();
        foreach ($selectedUsers as $su) {
            $this->quickEmails[$su->id] = $su->email ?? '';
        }

        $firstQuizAct = $this->quizActivities->first();
        $this->emailQuizActivityId = $firstQuizAct?->id;
        $this->applySelectedQuizDefaults($firstQuizAct);

        $this->emailCustomNote = 'Recuerda contar con buena conexión a Internet e ingresar puntualmente dentro del horario habilitado.';
        $this->regeneratePasswordOnSend = false;
        $this->showEmailModal = true;
    }

    public function updatedEmailQuizActivityId($value)
    {
        $act = $this->quizActivities->firstWhere('id', (int) $value);
        $this->applySelectedQuizDefaults($act);
    }

    protected function applySelectedQuizDefaults($act): void
    {
        if ($act) {
            $this->emailExamTitle = $act->title;
            $this->emailCourseName = $act->section?->course?->fullname ?? 'Curso Asignado';
            $quiz = $act->actable;
            $this->emailStartDateTime = ($quiz && $quiz->time_open)
                ? $quiz->time_open->format('Y-m-d\TH:i')
                : now()->format('Y-m-d\TH:i');
            $this->emailEndDateTime = ($quiz && $quiz->time_close)
                ? $quiz->time_close->format('Y-m-d\TH:i')
                : now()->addDays(2)->format('Y-m-d\TH:i');
        } else {
            $this->emailExamTitle = 'Evaluación Académica Habilitada';
            $this->emailCourseName = $this->courses->first()?->fullname ?? 'Aula Virtual';
            $this->emailStartDateTime = now()->format('Y-m-d\TH:i');
            $this->emailEndDateTime = now()->addDays(2)->format('Y-m-d\TH:i');
        }
    }

    public function sendCredentialsByEmail()
    {
        $this->ensureStaff();
        $currentUser = auth()->user();

        $this->validate([
            'emailExamTitle'     => 'required|string|min:2|max:255',
            'emailCourseName'    => 'required|string|min:2|max:255',
            'emailStartDateTime' => 'required|date',
            'emailEndDateTime'   => 'required|date|after_or_equal:emailStartDateTime',
        ], [
            'emailEndDateTime.after_or_equal' => 'La fecha y hora de terminación debe ser posterior o igual a la de inicio.',
        ]);

        $ids = array_filter(array_map('intval', $this->selectedUserIds));
        if (empty($ids)) {
            return;
        }

        // Si seleccionó un examen existente, actualizar su time_open y time_close (verificando institución)
        $timeLimitMinutes = null;
        if ($this->emailQuizActivityId) {
            $act = CourseActivity::with(['actable', 'section.course'])
                ->when(!$currentUser->isSoftwareOwner(), function ($q) use ($currentUser) {
                    $q->whereHas('section.course', fn($cq) => $cq->where('institution_id', $currentUser->institution_id));
                })
                ->find($this->emailQuizActivityId);
            if ($act && $act->actable) {
                $act->actable->update([
                    'time_open'  => $this->emailStartDateTime,
                    'time_close' => $this->emailEndDateTime,
                ]);
                $timeLimitMinutes = (int) $act->actable->time_limit_minutes;
            }
        }

        $startFormatted = Carbon::parse($this->emailStartDateTime)->format('d/m/Y h:i A');
        $endFormatted   = Carbon::parse($this->emailEndDateTime)->format('d/m/Y h:i A');

        $selectedUsers = User::with('institution')
            ->whereIn('id', $ids)
            ->when(!$currentUser->isSoftwareOwner(), fn($q) => $q->where('institution_id', $currentUser->institution_id))
            ->get();
        $sentCount = 0;
        $skippedNoEmail = 0;
        $emailedRecords = [];

        foreach ($selectedUsers as $stu) {
            // Si el administrador completó o corrigió el correo en el modal rápido, guardarlo
            $typedEmail = trim($this->quickEmails[$stu->id] ?? '');
            if (!empty($typedEmail) && filter_var($typedEmail, FILTER_VALIDATE_EMAIL) && $typedEmail !== $stu->email) {
                $stu->update(['email' => $typedEmail]);
            }

            if (empty($stu->email) || !filter_var($stu->email, FILTER_VALIDATE_EMAIL)) {
                $skippedNoEmail++;
                continue;
            }

            // Obtener (descifrada) o regenerar la contraseña del estudiante
            $decryptedExisting = $stu->getDecryptedPlainPassword();
            if ($this->regeneratePasswordOnSend || empty($decryptedExisting)) {
                $plainPass = $this->generateRandomStudentPassword();
                $stu->update([
                    'password'       => Hash::make($plainPass),
                    'plain_password' => $plainPass,
                ]);
            } else {
                $plainPass = $decryptedExisting;
            }

            $instName = $stu->institution?->name ?? (auth()->user()->institution?->name ?? 'Plataforma Educativa');

            try {
                Mail::to($stu->email)->send(new StudentExamCredentialsMail(
                    student: $stu,
                    plainPassword: $plainPass,
                    examTitle: $this->emailExamTitle,
                    courseName: $this->emailCourseName,
                    startDateTimeFormatted: $startFormatted,
                    endDateTimeFormatted: $endFormatted,
                    timeLimitMinutes: $timeLimitMinutes,
                    institutionName: $instName,
                    customNote: $this->emailCustomNote ?: null
                ));

                $sentCount++;
                $emailedRecords[] = [
                    'name'     => $stu->name,
                    'email'    => $stu->email,
                    'username' => $stu->username ?? $stu->email,
                    'password' => $plainPass,
                    'exam'     => $this->emailExamTitle,
                    'start'    => $startFormatted,
                    'end'      => $endFormatted,
                ];
            } catch (\Throwable $e) {
                // Registrar fallo si el servidor SMTP externo rechaza conexión
                session()->flash('error', '⚠️ Error al conectar con el servidor de correo para ' . $stu->email . ': ' . $e->getMessage());
            }
        }

        $this->lastEmailedList = $emailedRecords;
        $this->loadData();

        if ($sentCount > 0) {
            $msg = "📧 Se enviaron exitosamente {$sentCount} correo(s) electrónico(s) con el Usuario, Contraseña y horario del examen «{$this->emailExamTitle}» ({$startFormatted} al {$endFormatted}).";
            if ($skippedNoEmail > 0) {
                $msg .= " ({$skippedNoEmail} omitido(s) por no tener correo).";
            }
            session()->flash('success', $msg);
        } elseif ($skippedNoEmail > 0) {
            session()->flash('error', "⚠️ Ninguno de los estudiantes seleccionados tenía un correo electrónico válido. Ingresa su correo en la columna del modal e intenta de nuevo.");
        }
    }

    public function updatedName($value)
    {
        if (empty($this->username) && !empty($value)) {
            $this->username = $this->generateUniqueUsername($value);
        }
    }

    protected function generateUniqueUsername(string $baseText, ?string $docId = null): string
    {
        if (!empty($docId)) {
            $cleanDoc = Str::lower(preg_replace('/[^a-zA-Z0-9]/', '', $docId));
            if (strlen($cleanDoc) >= 4 && !User::where('username', $cleanDoc)->exists()) {
                return $cleanDoc;
            }
        }

        $slug = Str::slug($baseText, '.');
        $parts = array_values(array_filter(explode('.', $slug)));
        if (count($parts) >= 2) {
            $base = $parts[0] . '.' . $parts[1];
        } else {
            $base = $parts[0] ?? 'estudiante';
        }
        $base = substr(preg_replace('/[^a-z0-9.]/', '', $base), 0, 20) ?: 'estudiante';

        $candidate = $base;
        $counter = rand(10, 99);
        while (User::where('username', $candidate)->exists()) {
            $candidate = $base . $counter++;
        }

        return $candidate;
    }

    protected function generateRandomStudentPassword(): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        $pass = '';
        for ($i = 0; $i < 8; $i++) {
            $pass .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $pass;
    }

    public function openCreateModal()
    {
        $this->reset(['name', 'username', 'document_id', 'email', 'enrollCourseId', 'avatarUpload', 'avatarPreset']);
        $this->password = $this->generateRandomStudentPassword();
        $this->selectedRole = 'student';
        if ($this->institutions && $this->institutions->isNotEmpty()) {
            $this->selectedInstitutionId = $this->institutions->first()->id;
        }
        $this->showCreateModal = true;
    }

    public function createUser()
    {
        $this->ensureStaff();
        if (empty(trim($this->username)) && !empty(trim($this->name))) {
            $this->username = $this->generateUniqueUsername($this->name, $this->document_id);
        }

        $this->validate([
            'name'         => 'required|string|min:3|max:255',
            'username'     => 'required|string|min:3|max:60|unique:users,username',
            'email'        => 'nullable|email|unique:users,email',
            'password'     => 'required|string|min:4',
            'selectedRole' => 'required|exists:roles,name',
            'avatarUpload' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:4096',
        ]);

        $currentUser = auth()->user();
        $roleToAssign = in_array($this->selectedRole, ['super_admin', 'admin'])
            ? 'manager'
            : $this->selectedRole;

        $institutionId = $currentUser->isSoftwareOwner()
            ? $this->selectedInstitutionId
            : $currentUser->institution_id;

        if ($institutionId) {
            $inst = Institution::find($institutionId);
            if ($inst && !$inst->canAddUsers(1)) {
                $used = $inst->activeUsersCount();
                $limit = (int) $inst->max_users;
                $msg = "🚫 Límite de usuarios alcanzado ({$used} / {$limit} usuarios activos en el plan actual de «{$inst->name}»). No es posible agregar más usuarios. Por favor solicita un cambio de plan para ampliar tu cupo.";
                $this->addError('name', $msg);
                session()->flash('error', $msg);
                return;
            }
        }

        $plainPassword = $this->password;
        $avatarPath = null;
        if ($this->avatarUpload) {
            $folder = \App\Support\InstitutionStorageManager::baseFolder(null, $institutionId) . '/avatars';
            $stored = $this->avatarUpload->store($folder, 'public');
            $avatarPath = '/storage/' . $stored;
        }

        $user = User::create([
            'institution_id'    => $institutionId,
            'name'              => trim($this->name),
            'username'          => Str::lower(trim($this->username)),
            'document_id'       => trim($this->document_id) ?: null,
            'email'             => trim($this->email) ?: null,
            'avatar_path'       => $avatarPath,
            'avatar_preset'     => $avatarPath ? null : ($this->avatarPreset ?: null),
            'password'          => Hash::make($plainPassword),
            'plain_password'    => $plainPassword,
            'email_verified_at' => now(),
        ]);

        $user->assignRole($roleToAssign);

        if ($this->enrollCourseId) {
            $validCourse = Course::when(!$currentUser->isSoftwareOwner(), fn($q) => $q->where('institution_id', $currentUser->institution_id))
                ->find($this->enrollCourseId);
            if ($validCourse) {
                CourseEnrollment::firstOrCreate([
                    'course_id' => $validCourse->id,
                    'user_id'   => $user->id,
                ], [
                    'role'        => $roleToAssign === 'teacher' ? 'teacher' : 'student',
                    'status'      => 'active',
                    'enrolled_at' => now(),
                ]);
            }
        }

        $this->showCreateModal = false;
        $this->loadData();
        session()->flash('success', "✅ Usuario '{$user->name}' creado con éxito (Usuario de acceso: {$user->username}).");
    }

    // =========================================================================
    // CARGA MASIVA CSV + GENERACIÓN DE CONTRASEÑAS + DESCARGA EXCEL (.XLS)
    // =========================================================================
    public function openBulkModal()
    {
        $this->reset(['csvFile', 'bulkCourseId', 'importedStudents']);
        if ($this->institutions && $this->institutions->isNotEmpty()) {
            $this->bulkInstitutionId = $this->institutions->first()->id;
        }
        $this->showBulkModal = true;
    }

    public function downloadCsvTemplate()
    {
        $content = "\xEF\xBB\xBF" . "Nombre Completo;Documento o Usuario (Opcional);Correo (Opcional)\n";
        $content .= "Juan Sebastián Pérez Gómez;1020304050;juan.perez@correo.com\n";
        $content .= "María Fernanda López Ruiz;1020304051;maria.lopez@correo.com\n";
        $content .= "Carlos Andrés Rodríguez;carlos.rodriguez;\n";

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, 'plantilla_carga_estudiantes.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function processBulkCsv()
    {
        $this->ensureStaff();
        $this->validate([
            'csvFile' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $currentUser = auth()->user();
        $institutionId = $currentUser->isSoftwareOwner()
            ? $this->bulkInstitutionId
            : $currentUser->institution_id;

        $instForBulk = $institutionId ? Institution::find($institutionId) : null;
        if ($instForBulk && !$instForBulk->canAddUsers(1)) {
            $used = $instForBulk->activeUsersCount();
            $limit = (int) $instForBulk->max_users;
            $msg = "🚫 Límite de usuarios alcanzado ({$used} / {$limit} usuarios activos en el plan actual de «{$instForBulk->name}»). No puedes importar más usuarios. Por favor cambia de plan para ampliar tu cupo.";
            session()->flash('error', $msg);
            $this->showBulkModal = false;
            return;
        }

        $path = $this->csvFile->getRealPath();
        $rawContent = file_get_contents($path);
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);
        $lines = preg_split('/\r\n|\r|\n/', trim($rawContent));

        $createdList = [];
        $skippedByPlanLimit = 0;
        $remainingSlots = $instForBulk ? $instForBulk->remainingUserSlots() : PHP_INT_MAX;
        $courseObj = $this->bulkCourseId
            ? Course::when(!$currentUser->isSoftwareOwner(), fn($q) => $q->where('institution_id', $currentUser->institution_id))->find($this->bulkCourseId)
            : null;

        foreach ($lines as $idx => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $delimiter = str_contains($line, ';') ? ';' : ',';
            $cols = str_getcsv($line, $delimiter);

            $colName = trim($cols[0] ?? '');
            $colUserOrDoc = trim($cols[1] ?? '');
            $colEmail = trim($cols[2] ?? '');
            $colCustomPass = trim($cols[3] ?? '');

            if ($idx === 0 && (stripos($colName, 'nombre') !== false || stripos($colName, 'name') !== false)) {
                continue;
            }

            if (mb_strlen($colName) < 2) {
                continue;
            }

            if ($remainingSlots <= 0) {
                $skippedByPlanLimit++;
                continue;
            }
            $remainingSlots--;

            $username = $this->generateUniqueUsername($colName, $colUserOrDoc ?: null);
            $plainPassword = !empty($colCustomPass) ? $colCustomPass : $this->generateRandomStudentPassword();

            $validEmail = (!empty($colEmail) && filter_var($colEmail, FILTER_VALIDATE_EMAIL) && !User::where('email', $colEmail)->exists())
                ? $colEmail
                : null;

            $student = User::create([
                'institution_id'    => $institutionId,
                'name'              => $colName,
                'username'          => $username,
                'document_id'       => $colUserOrDoc ?: null,
                'email'             => $validEmail,
                'password'          => Hash::make($plainPassword),
                'plain_password'    => $plainPassword,
                'email_verified_at' => now(),
            ]);

            $student->assignRole('student');

            if ($courseObj) {
                CourseEnrollment::firstOrCreate([
                    'course_id' => $courseObj->id,
                    'user_id'   => $student->id,
                ], [
                    'role'        => 'student',
                    'status'      => 'active',
                    'enrolled_at' => now(),
                ]);
            }

            $createdList[] = [
                'name'        => $student->name,
                'document_id' => $student->document_id ?? '—',
                'username'    => $student->username,
                'password'    => $plainPassword,
                'course'      => $courseObj ? $courseObj->fullname : 'Sin matricular aún',
            ];
        }

        $this->importedStudents = $createdList;
        $this->loadData();

        if (count($createdList) === 0) {
            if ($skippedByPlanLimit > 0) {
                session()->flash('error', '🚫 Límite de usuarios alcanzado en tu plan actual. Por favor cambia de plan para poder importar más estudiantes.');
            } else {
                session()->flash('error', '⚠️ No se encontraron filas válidas en el archivo CSV.');
            }
            return;
        }

        if ($skippedByPlanLimit > 0) {
            session()->flash('error', "⚠️ Se cargaron " . count($createdList) . " estudiante(s) hasta completar el cupo del plan, pero {$skippedByPlanLimit} estudiante(s) NO pudieron agregarse porque exceden el límite de usuarios activos. Por favor solicita un cambio de plan.");
        } else {
            session()->flash('success', '✅ Se cargaron ' . count($createdList) . ' estudiantes con sus usuarios y contraseñas. Descargando archivo Excel...');
        }

        return $this->downloadImportedExcel();
    }

    public function downloadImportedExcel()
    {
        if (empty($this->importedStudents)) {
            return;
        }

        $rows = $this->importedStudents;
        $dateStr = now()->format('d/m/Y H:i');

        $html = "\xEF\xBB\xBF";
        $html .= '<html><head><meta charset="UTF-8"></head><body>';
        $html .= '<table border="1" style="border-collapse:collapse; font-family:Arial, sans-serif; font-size:13px;">';
        $html .= '<thead>';
        $html .= '<tr style="background-color:#1e1b4b; color:#ffffff; font-weight:bold;">';
        $html .= '<th colspan="5" style="padding:10px; font-size:15px;">LISTADO DE CREDENCIALES DE ESTUDIANTES (' . $dateStr . ')</th>';
        $html .= '</tr>';
        $html .= '<tr style="background-color:#4338ca; color:#ffffff; font-weight:bold;">';
        $html .= '<th style="padding:8px;">N°</th>';
        $html .= '<th style="padding:8px;">NOMBRE COMPLETO DEL ESTUDIANTE</th>';
        $html .= '<th style="padding:8px;">USUARIO DE ACCESO</th>';
        $html .= '<th style="padding:8px;">CONTRASEÑA ASIGNADA</th>';
        $html .= '<th style="padding:8px;">CURSO MATRICULADO</th>';
        $html .= '</tr>';
        $html .= '</thead><tbody>';

        foreach ($rows as $i => $r) {
            $num = $i + 1;
            $safeName = $this->escapeExcelCell($r['name']);
            $safeUser = $this->escapeExcelCell($r['username']);
            $safePass = $this->escapeExcelCell($r['password']);
            $safeCourse = $this->escapeExcelCell($r['course']);
            $html .= '<tr>';
            $html .= '<td style="padding:6px; text-align:center;">' . $num . '</td>';
            $html .= '<td style="padding:6px; font-weight:bold;">' . $safeName . '</td>';
            $html .= '<td style="padding:6px; font-family:Consolas, monospace; color:#1d4ed8; font-weight:bold;">' . $safeUser . '</td>';
            $html .= '<td style="padding:6px; font-family:Consolas, monospace; color:#047857; font-weight:bold;">' . $safePass . '</td>';
            $html .= '<td style="padding:6px;">' . $safeCourse . '</td>';
            $html .= '</tr>';
        }

        $html .= '</tbody></table></body></html>';

        $filename = 'credenciales_estudiantes_' . now()->format('Ymd_His') . '.xls';

        return response()->streamDownload(function () use ($html) {
            echo $html;
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    protected function escapeExcelCell(?string $val): string
    {
        $val = (string) $val;
        // Prevenir CSV / Excel Formula Injection (=, +, -, @ al inicio)
        if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $val = "'" . $val;
        }
        return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
    }

    public function deleteUser($userId)
    {
        $this->ensureStaff();
        $currentUser = auth()->user();
        $user = User::when(!$currentUser->isSoftwareOwner(), fn($q) => $q->where('institution_id', $currentUser->institution_id))
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'super_admin'))
            ->findOrFail($userId);

        if ($user->id === auth()->id()) {
            session()->flash('error', "No puedes eliminar tu propia cuenta mientras estás conectado.");
            return;
        }
        $user->delete();
        $this->loadData();
        session()->flash('success', "Usuario eliminado correctamente.");
    }

    public function openResetPasswordModal(int $userId)
    {
        $this->ensureStaff();
        $currentUser = auth()->user();
        $user = User::when(!$currentUser->isSoftwareOwner(), fn($q) => $q->where('institution_id', $currentUser->institution_id))
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'super_admin'))
            ->findOrFail($userId);

        $this->resetPasswordUserId = $user->id;
        $this->resetPasswordUserName = $user->name;
        $this->resetPasswordUsername = $user->username ?? $user->email ?? '';
        $this->newAdminPassword = $this->generateRandomStudentPassword();
        $this->resetErrorBag();
        $this->showResetPasswordModal = true;
    }

    public function generateNewAdminPassword()
    {
        $this->ensureStaff();
        $this->newAdminPassword = $this->generateRandomStudentPassword();
    }

    public function confirmResetPassword()
    {
        $this->ensureStaff();
        $this->validate([
            'newAdminPassword' => 'required|string|min:4|max:64',
        ]);

        $currentUser = auth()->user();
        $user = User::when(!$currentUser->isSoftwareOwner(), fn($q) => $q->where('institution_id', $currentUser->institution_id))
            ->whereDoesntHave('roles', fn($q) => $q->where('name', 'super_admin'))
            ->findOrFail($this->resetPasswordUserId);

        $plain = trim($this->newAdminPassword);
        $user->update([
            'password'       => Hash::make($plain),
            'plain_password' => $plain,
        ]);

        $this->showResetPasswordModal = false;
        $this->lastResetPasswordNotice = "🔑 Contraseña restablecida para {$user->name} (Usuario: {$user->username}) → Nueva contraseña: {$plain}";
        session()->flash('success', "✅ Contraseña restablecida correctamente para {$user->name}.");
    }

    public function render()
    {
        $currentUser = auth()->user();

        $users = User::with(['roles', 'enrollments.course', 'institution'])
            ->when(!$currentUser->isSoftwareOwner(), function ($q) use ($currentUser) {
                $q->where('institution_id', $currentUser->institution_id);
            })
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('username', 'like', '%' . $this->search . '%')
                        ->orWhere('document_id', 'like', '%' . $this->search . '%')
                        ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->latest()
            ->paginate(8);

        $selectedUsersPreview = !empty($this->selectedUserIds)
            ? User::whereIn('id', array_map('intval', $this->selectedUserIds))
                ->when(!$currentUser->isSoftwareOwner(), fn($q) => $q->where('institution_id', $currentUser->institution_id))
                ->get()
            : collect();

        return view('livewire.admin.user-manager', [
            'users'                => $users,
            'selectedUsersPreview' => $selectedUsersPreview,
        ]);
    }
}
