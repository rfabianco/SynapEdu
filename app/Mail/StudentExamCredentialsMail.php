<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StudentExamCredentialsMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $student;
    public string $plainPassword;
    public string $examTitle;
    public string $courseName;
    public string $startDateTimeFormatted;
    public string $endDateTimeFormatted;
    public ?int $timeLimitMinutes;
    public string $institutionName;
    public ?string $customNote;
    public string $loginUrl;

    public function __construct(
        User $student,
        string $plainPassword,
        string $examTitle,
        string $courseName,
        string $startDateTimeFormatted,
        string $endDateTimeFormatted,
        ?int $timeLimitMinutes,
        string $institutionName,
        ?string $customNote = null
    ) {
        $this->student                = $student;
        $this->plainPassword          = $plainPassword;
        $this->examTitle              = $examTitle;
        $this->courseName             = $courseName;
        $this->startDateTimeFormatted = $startDateTimeFormatted;
        $this->endDateTimeFormatted   = $endDateTimeFormatted;
        $this->timeLimitMinutes       = $timeLimitMinutes;
        $this->institutionName        = $institutionName;
        $this->customNote             = $customNote;
        $this->loginUrl               = route('login');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "🔑 Credenciales de Acceso y Habilitación de Examen: {$this->examTitle} — {$this->institutionName}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.student-exam-credentials',
        );
    }
}

