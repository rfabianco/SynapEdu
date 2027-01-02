<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Support\HtmlMediaOptimizer;

class Question extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Question $question) {
            if (!empty($question->question_text)) {
                $question->question_text = HtmlMediaOptimizer::clean($question->question_text);
            }
            if (!empty($question->general_feedback)) {
                $question->general_feedback = HtmlMediaOptimizer::clean($question->general_feedback);
            }
        });
    }

    protected $fillable = [
        'category_id',
        'name',
        'question_text',
        'type',
        'default_mark',
        'general_feedback',
        'video_url',
        'require_video_watch',
        'options',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'default_mark' => 'decimal:2',
            'require_video_watch' => 'boolean',
        ];
    }

    /**
     * Catálogo oficial de los 10 Tipos de Preguntas de Moodle 1.9
     * Ref: https://docs.moodle.org/all/es/Tipos_de_preguntas_(1.9)
     */
    public static function moodleTypes(): array
    {
        return [
            'multiple_choice' => [
                'label' => 'Opción Múltiple',
                'icon' => '🔘',
                'badge' => 'Opción Múltiple',
                'description' => 'Selección de una o varias respuestas correctas entre varias alternativas definidas.',
            ],
            'true_false' => [
                'label' => 'Verdadero / Falso',
                'icon' => '⚖️',
                'badge' => 'Verdadero/Falso',
                'description' => 'Pregunta dicotómica donde el estudiante escoge entre Verdadero o Falso.',
            ],
            'short_answer' => [
                'label' => 'Respuesta Corta',
                'icon' => '🔤',
                'badge' => 'Respuesta Corta',
                'description' => 'El alumno escribe una palabra o frase corta que se compara con una o varias respuestas aceptadas (soporta comodín *).',
            ],
            'numerical' => [
                'label' => 'Numérica',
                'icon' => '🔢',
                'badge' => 'Numérica',
                'description' => 'Respuesta numérica evaluada con valor exacto y margen de tolerancia (± error permitido) y unidad opcional.',
            ],
            'calculated' => [
                'label' => 'Calculada (Fórmula y Comodines)',
                'icon' => '🧮',
                'badge' => 'Calculada',
                'description' => 'Usa variables entre llaves como {a} y {b} en el enunciado y evalúa mediante una fórmula matemática como {a}*{b}.',
            ],
            'matching' => [
                'label' => 'Emparejamiento (Relacionar)',
                'icon' => '🔗',
                'badge' => 'Emparejamiento',
                'description' => 'El estudiante relaciona cada premisa o concepto con su pareja correcta mediante listas desplegables.',
            ],
            'cloze' => [
                'label' => 'Respuestas Incrustadas (Cloze)',
                'icon' => '🧩',
                'badge' => 'Cloze / Huecos',
                'description' => 'Texto con huecos interactivos incrustados (desplegables, texto corto o numéricos) usando sintaxis Cloze.',
            ],
            'random_short_answer_matching' => [
                'label' => 'Emparejamiento Aleatorio de Respuestas Cortas',
                'icon' => '🎲',
                'badge' => 'Emparej. Aleatorio',
                'description' => 'Construye automáticamente un ejercicio de emparejamiento tomando preguntas de respuesta corta.',
            ],
            'essay' => [
                'label' => 'Ensayo (Respuesta Abierta)',
                'icon' => '✍️',
                'badge' => 'Ensayo',
                'description' => 'El estudiante redacta una respuesta extensa de desarrollo para revisión o calificación.',
            ],
            'description' => [
                'label' => 'Descripción (Lectura / Enunciado Base)',
                'icon' => '📖',
                'badge' => 'Descripción',
                'description' => 'Bloque informativo (lectura, caso de estudio, gráfico o instrucciones) sin puntaje.',
            ],
        ];
    }

    public function getTypeLabelAttribute(): string
    {
        return self::moodleTypes()[$this->type]['label'] ?? ucfirst($this->type);
    }

    public function getTypeIconAttribute(): string
    {
        return self::moodleTypes()[$this->type]['icon'] ?? '❓';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(QuestionCategory::class, 'category_id');
    }

    public function quizzes(): BelongsToMany
    {
        return $this->belongsToMany(Quiz::class, 'quiz_questions')
            ->withPivot(['order', 'max_mark', 'part_number', 'part_title'])
            ->withTimestamps();
    }

    /**
     * Parsea los huecos de una pregunta tipo Cloze (Respuestas incrustadas).
     * Soporta sintaxis Moodle:
     *   {1:SHORTANSWER:=París~*#Feedback}
     *   {1:MULTICHOICE:=Azul~Rojo~Verde}
     *   {1:NUMERICAL:=3.14:0.05}
     * Y también sintaxis rápida:
     *   [[París]]  o  [[=Azul|Rojo|Verde]]
     */
    public function parseClozeSegments(): array
    {
        $html = $this->question_text ?? '';
        $pattern = '/(\{(?:\d+)?\:(?:SHORTANSWER|SA|MW|MULTICHOICE|MC|NUMERICAL|NM)\:[^}]+\}|\[\[[^\]]+\]\])/i';
        $parts = preg_split($pattern, $html, -1, PREG_SPLIT_DELIM_CAPTURE);

        $segments = [];
        $blankIndex = 0;

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            if (preg_match('/^\{(?:\d+)?\:(SHORTANSWER|SA|MW|MULTICHOICE|MC|NUMERICAL|NM)\:([^}]+)\}$/i', $part, $m)) {
                $rawType = strtoupper($m[1]);
                $body = $m[2];
                $rawChoices = explode('~', $body);
                $choices = [];
                $correctValue = '';
                $tolerance = 0.0;

                foreach ($rawChoices as $rc) {
                    $rc = trim($rc);
                    if ($rc === '') continue;
                    // Separar comentario #feedback si existe
                    $fb = '';
                    if (str_contains($rc, '#')) {
                        [$rc, $fb] = explode('#', $rc, 2);
                    }
                    $isCorrect = false;
                    if (str_starts_with($rc, '=')) {
                        $isCorrect = true;
                        $rc = ltrim($rc, '=');
                    } elseif (preg_match('/^%100%(.+)$/', $rc, $pm)) {
                        $isCorrect = true;
                        $rc = $pm[1];
                    }

                    if (in_array($rawType, ['NUMERICAL', 'NM']) && str_contains($rc, ':')) {
                        [$valPart, $tolPart] = explode(':', $rc, 2);
                        $rc = trim($valPart);
                        if ($isCorrect) {
                            $tolerance = (float) trim($tolPart);
                        }
                    }

                    if ($isCorrect && $correctValue === '') {
                        $correctValue = $rc;
                    }

                    $choices[] = [
                        'text' => $rc,
                        'is_correct' => $isCorrect,
                        'feedback' => $fb,
                    ];
                }

                // Si no pusieron '=' explícito, la primera opción es la correcta
                if ($correctValue === '' && !empty($choices)) {
                    $choices[0]['is_correct'] = true;
                    $correctValue = $choices[0]['text'];
                }

                $subType = match ($rawType) {
                    'MULTICHOICE', 'MC' => 'select',
                    'NUMERICAL', 'NM' => 'numerical',
                    default => 'text',
                };

                $segments[] = [
                    'is_blank' => true,
                    'index' => $blankIndex++,
                    'sub_type' => $subType,
                    'choices' => $choices,
                    'correct' => $correctValue,
                    'tolerance' => $tolerance,
                ];
            } elseif (preg_match('/^\[\[([^\]]+)\]\]$/', $part, $m)) {
                $inside = trim($m[1]);
                if (str_contains($inside, '|')) {
                    $rawOpts = explode('|', $inside);
                    $choices = [];
                    $correctValue = '';
                    foreach ($rawOpts as $idx => $ro) {
                        $ro = trim($ro);
                        $isC = str_starts_with($ro, '=') || str_starts_with($ro, '*');
                        $clean = ltrim($ro, '=*');
                        if ($isC || ($idx === 0 && $correctValue === '')) {
                            $isC = true;
                            if ($correctValue === '') $correctValue = $clean;
                        }
                        $choices[] = ['text' => $clean, 'is_correct' => $isC, 'feedback' => ''];
                    }
                    $segments[] = [
                        'is_blank' => true,
                        'index' => $blankIndex++,
                        'sub_type' => 'select',
                        'choices' => $choices,
                        'correct' => $correctValue,
                        'tolerance' => 0.0,
                    ];
                } else {
                    $clean = ltrim($inside, '=*');
                    $segments[] = [
                        'is_blank' => true,
                        'index' => $blankIndex++,
                        'sub_type' => 'text',
                        'choices' => [['text' => $clean, 'is_correct' => true, 'feedback' => '']],
                        'correct' => $clean,
                        'tolerance' => 0.0,
                    ];
                }
            } else {
                $segments[] = [
                    'is_blank' => false,
                    'html' => $part,
                ];
            }
        }

        return $segments;
    }

    /**
     * Evalúa una fórmula matemática simple con variables sustituidas (para preguntas Calculadas)
     * utilizando un analizador Shunting-Yard seguro (SIN usar eval()).
     */
    public static function evaluateMathFormula(string $formula, array $vars): ?float
    {
        $expr = $formula;
        foreach ($vars as $k => $v) {
            $expr = str_replace('{' . $k . '}', '(' . (float) $v . ')', $expr);
        }
        $expr = str_replace(['^', ','], ['**', '.'], $expr);
        if (!preg_match('/^[0-9\.\+\-\*\/\(\)\s]+$/', $expr)) {
            return null;
        }

        try {
            return self::safeEvaluateArithmetic($expr);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Evaluador aritmético seguro basado en Shunting-Yard + RPN (soporta +, -, *, /, **, paréntesis y signos unarios).
     */
    protected static function safeEvaluateArithmetic(string $expr): ?float
    {
        $expr = preg_replace('/\s+/', '', $expr);
        if ($expr === '') {
            return null;
        }

        preg_match_all('/(\d+(?:\.\d+)?|\*\*|[\+\-\*\/\(\)])/', $expr, $m);
        $tokens = $m[0] ?? [];
        if (implode('', $tokens) !== $expr) {
            return null;
        }

        $precedence = ['+' => 1, '-' => 1, '*' => 2, '/' => 2, 'u-' => 3, '**' => 4];
        $rightAssoc = ['**' => true, 'u-' => true];
        $output = [];
        $ops = [];
        $prevToken = null;

        foreach ($tokens as $token) {
            if (is_numeric($token)) {
                $output[] = (float) $token;
            } elseif ($token === '(') {
                $ops[] = $token;
            } elseif ($token === ')') {
                while (!empty($ops) && end($ops) !== '(') {
                    $output[] = array_pop($ops);
                }
                if (empty($ops)) {
                    return null;
                }
                array_pop($ops);
            } else {
                // Detectar signo unario + o -
                if (($token === '-' || $token === '+') && ($prevToken === null || $prevToken === '(' || isset($precedence[$prevToken]))) {
                    if ($token === '-') {
                        $token = 'u-';
                    } else {
                        $prevToken = $token;
                        continue;
                    }
                }
                while (!empty($ops) && end($ops) !== '(') {
                    $top = end($ops);
                    $pTop = $precedence[$top] ?? 0;
                    $pCur = $precedence[$token] ?? 0;
                    if ($pTop > $pCur || ($pTop === $pCur && empty($rightAssoc[$token]))) {
                        $output[] = array_pop($ops);
                    } else {
                        break;
                    }
                }
                $ops[] = $token;
            }
            $prevToken = $token;
        }

        while (!empty($ops)) {
            $op = array_pop($ops);
            if ($op === '(' || $op === ')') {
                return null;
            }
            $output[] = $op;
        }

        $stack = [];
        foreach ($output as $item) {
            if (is_float($item)) {
                $stack[] = $item;
            } elseif ($item === 'u-') {
                if (empty($stack)) return null;
                $a = array_pop($stack);
                $stack[] = -$a;
            } else {
                if (count($stack) < 2) return null;
                $b = array_pop($stack);
                $a = array_pop($stack);
                if ($item === '/' && abs($b) < 1e-12) return null;
                if ($item === '**' && abs($b) > 100) return null; // Prevenir overflow DoS
                $res = match ($item) {
                    '+'  => $a + $b,
                    '-'  => $a - $b,
                    '*'  => $a * $b,
                    '/'  => $a / $b,
                    '**' => pow($a, $b),
                    default => 0.0,
                };
                if (!is_finite($res)) return null;
                $stack[] = (float) $res;
            }
        }

        return count($stack) === 1 ? round((float) $stack[0], 4) : null;
    }

    /**
     * Motor unificado de calificación para los 10 tipos de preguntas de Moodle 1.9
     */
    public function evaluateResponse(mixed $rawResponse, float $maxMark): array
    {
        $type = $this->type;
        $opts = $this->options ?? [];

        // 1. Descripción: no suma ni resta puntos
        if ($type === 'description') {
            return [
                'is_correct' => true,
                'score' => 0.0,
                'feedback' => $this->general_feedback,
            ];
        }

        // 2. Opción múltiple (una o varias respuestas) o Verdadero/Falso
        if ($type === 'multiple_choice' || $type === 'true_false') {
            $multipleAllowed = !empty($opts['multiple_answers']);
            $choices = isset($opts['choices']) ? $opts['choices'] : $opts;

            if ($multipleAllowed && is_array($rawResponse)) {
                $correctIds = collect($choices)->filter(fn($c) => !empty($c['is_correct']))->pluck('id')->all();
                $selectedIds = array_values((array) $rawResponse);
                if (empty($correctIds)) {
                    return ['is_correct' => false, 'score' => 0.0, 'feedback' => null];
                }
                $hits = count(array_intersect($selectedIds, $correctIds));
                $wrongs = count(array_diff($selectedIds, $correctIds));
                $ratio = max(0.0, ($hits - $wrongs) / count($correctIds));
                $awarded = round($maxMark * $ratio, 2);
                return [
                    'is_correct' => $ratio >= 0.99,
                    'score' => $awarded,
                    'feedback' => null,
                ];
            }

            $selectedOpt = is_array($rawResponse) ? ($rawResponse['selected'] ?? null) : $rawResponse;
            foreach ($choices as $opt) {
                if (($opt['id'] ?? null) === $selectedOpt) {
                    $isCorrect = !empty($opt['is_correct']);
                    return [
                        'is_correct' => $isCorrect,
                        'score' => $isCorrect ? $maxMark : 0.0,
                        'feedback' => $opt['feedback'] ?? null,
                    ];
                }
            }

            return ['is_correct' => false, 'score' => 0.0, 'feedback' => null];
        }

        // 3. Respuesta Corta
        if ($type === 'short_answer') {
            $studentText = trim((string) (is_array($rawResponse) ? ($rawResponse['text'] ?? '') : $rawResponse));
            if ($studentText === '') {
                return ['is_correct' => false, 'score' => 0.0, 'feedback' => null];
            }

            $caseSensitive = !empty($opts['case_sensitive']);
            $acceptedAnswers = $opts['answers'] ?? $opts;

            foreach ($acceptedAnswers as $ans) {
                $expected = trim((string) ($ans['text'] ?? ''));
                if ($expected === '') continue;

                // Soportar comodín * de Moodle 1.9
                $regex = '/^' . str_replace('\*', '.*', preg_quote($expected, '/')) . '$/u' . ($caseSensitive ? '' : 'i');
                if (preg_match($regex, $studentText)) {
                    $fraction = isset($ans['grade_fraction']) ? ((float) $ans['grade_fraction'] / 100.0) : 1.0;
                    return [
                        'is_correct' => $fraction > 0,
                        'score' => round($maxMark * $fraction, 2),
                        'feedback' => $ans['feedback'] ?? null,
                    ];
                }
            }

            return ['is_correct' => false, 'score' => 0.0, 'feedback' => null];
        }

        // 4. Numérica
        if ($type === 'numerical') {
            $rawVal = is_array($rawResponse) ? ($rawResponse['number'] ?? '') : $rawResponse;
            $rawVal = str_replace(',', '.', trim((string) $rawVal));
            if ($rawVal === '' || !is_numeric($rawVal)) {
                return ['is_correct' => false, 'score' => 0.0, 'feedback' => null];
            }

            $studentNum = (float) $rawVal;
            $targetNum = (float) ($opts['answer'] ?? 0);
            $tolerance = abs((float) ($opts['tolerance'] ?? 0));

            $diff = abs($studentNum - $targetNum);
            $isCorrect = $diff <= ($tolerance + 1e-9);

            return [
                'is_correct' => $isCorrect,
                'score' => $isCorrect ? $maxMark : 0.0,
                'feedback' => $opts['feedback'] ?? null,
            ];
        }

        // 5. Calculada (con fórmula y comodines)
        if ($type === 'calculated') {
            $rawVal = is_array($rawResponse) ? ($rawResponse['number'] ?? '') : $rawResponse;
            $rawVal = str_replace(',', '.', trim((string) $rawVal));
            if ($rawVal === '' || !is_numeric($rawVal)) {
                return ['is_correct' => false, 'score' => 0.0, 'feedback' => null];
            }

            $studentNum = (float) $rawVal;
            $targetNum = (float) ($opts['computed_answer'] ?? 0);
            $tolerance = abs((float) ($opts['tolerance'] ?? 0.01));

            $isCorrect = abs($studentNum - $targetNum) <= ($tolerance + 1e-9);

            return [
                'is_correct' => $isCorrect,
                'score' => $isCorrect ? $maxMark : 0.0,
                'feedback' => $opts['feedback'] ?? ("Valor exacto calculado: {$targetNum}"),
            ];
        }

        // 6. Emparejamiento y 8. Emparejamiento aleatorio de respuestas cortas
        if ($type === 'matching' || $type === 'random_short_answer_matching') {
            $pairs = $opts['pairs'] ?? [];
            $validPairs = array_values(array_filter($pairs, fn($p) => !empty(trim($p['stem'] ?? ''))));
            if (empty($validPairs) || !is_array($rawResponse)) {
                return ['is_correct' => false, 'score' => 0.0, 'feedback' => null];
            }

            $correctCount = 0;
            foreach ($validPairs as $idx => $pair) {
                $chosen = trim((string) ($rawResponse[$idx] ?? ''));
                if ($chosen !== '' && $chosen === trim((string) ($pair['answer'] ?? ''))) {
                    $correctCount++;
                }
            }

            $ratio = $correctCount / count($validPairs);
            $score = round($maxMark * $ratio, 2);

            return [
                'is_correct' => $correctCount === count($validPairs),
                'score' => $score,
                'feedback' => "Emparejamientos correctos: {$correctCount} de " . count($validPairs),
            ];
        }

        // 7. Respuestas incrustadas (Cloze)
        if ($type === 'cloze') {
            $segments = $this->parseClozeSegments();
            $blanks = array_values(array_filter($segments, fn($s) => !empty($s['is_blank'])));
            if (empty($blanks) || !is_array($rawResponse)) {
                return ['is_correct' => false, 'score' => 0.0, 'feedback' => null];
            }

            $correctBlanks = 0;
            foreach ($blanks as $b) {
                $idx = $b['index'];
                $given = trim((string) ($rawResponse[$idx] ?? ''));
                if ($given === '') continue;

                if ($b['sub_type'] === 'numerical') {
                    $givenNum = (float) str_replace(',', '.', $given);
                    $targetNum = (float) str_replace(',', '.', $b['correct']);
                    if (abs($givenNum - $targetNum) <= ($b['tolerance'] + 1e-9)) {
                        $correctBlanks++;
                    }
                } else {
                    $normalizedGiven = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', $given)));
                    foreach ($b['choices'] as $ch) {
                        $normalizedChoice = mb_strtolower(trim((string) preg_replace('/\s+/', ' ', (string) ($ch['text'] ?? ''))));
                        if (!empty($ch['is_correct']) && $normalizedChoice !== '' && $normalizedChoice === $normalizedGiven) {
                            $correctBlanks++;
                            break;
                        }
                    }
                }
            }

            $ratio = $correctBlanks / count($blanks);
            return [
                'is_correct' => $correctBlanks === count($blanks),
                'score' => round($maxMark * $ratio, 2),
                'feedback' => "Huecos correctos: {$correctBlanks} de " . count($blanks),
            ];
        }

        // 9. Ensayo
        if ($type === 'essay') {
            $text = trim(strip_tags((string) (is_array($rawResponse) ? ($rawResponse['essay'] ?? '') : $rawResponse)));
            $hasContent = mb_strlen($text) >= 10;
            // Si el docente activó puntaje por entrega o revisión posterior
            $autoScore = !empty($opts['auto_full_credit_on_submit']) && $hasContent ? $maxMark : ($hasContent ? $maxMark : 0.0);
            return [
                'is_correct' => $hasContent,
                'score' => $autoScore,
                'feedback' => $opts['grader_info'] ?? 'Ensayo registrado correctamente.',
            ];
        }

        return ['is_correct' => false, 'score' => 0.0, 'feedback' => null];
    }
}
