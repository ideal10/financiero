<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

/**
 * What somebody does with a task of theirs: the action, its text and who
 * else gets it.
 */
final readonly class RespuestaTarea
{
    /** The longest text of an answer (`respuesta`) and of the message sent to others (`consulta`). */
    private const int TEXT_LENGTH = 1000;

    /**
     * @param  list<array{document: string, position: int}>  $recipients
     */
    private function __construct(
        public AccionTarea $action,
        public string $text,
        public array $recipients,
    ) {
    }

    /**
     * Reads accion (see AccionTarea), texto and funcionarios (JSON list of
     * {documento, cargo}).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidTarea
     */
    public static function fromInput(array $input): self
    {
        $text = fn (mixed $value): string => is_scalar($value) ? trim(str_replace("\r\n", "\n", (string) $value)) : '';
        $action = AccionTarea::tryFrom($text($input['accion'] ?? null)) ?? throw new InvalidTarea('Elija qué va a hacer con la tarea.');
        $message = $text($input['texto'] ?? null);
        if ($message === '' && $action !== AccionTarea::Share) {
            throw new InvalidTarea(match ($action) {
                AccionTarea::Consult => 'Falta escribir la consulta.',
                AccionTarea::Redirect => 'Falta escribir por qué la redirige.',
                default => 'Falta escribir la respuesta.',
            });
        }
        if (mb_strlen($message) > self::TEXT_LENGTH) {
            throw new InvalidTarea('El texto no puede tener más de '.self::TEXT_LENGTH.' caracteres.');
        }

        $recipients = [];
        foreach ((array) json_decode($text($input['funcionarios'] ?? null), true) as $row) {
            $row = is_array($row) ? $row : [];
            $document = $text($row['documento'] ?? null);
            if ($document === '' || isset($recipients[$document])) {
                throw new InvalidTarea($document === '' ? 'Falta información de un funcionario.' : "El funcionario {$document} está repetido.");
            }
            $recipients[$document] = ['document' => $document, 'position' => (int) $text($row['cargo'] ?? null)];
        }
        if ($recipients === [] && $action !== AccionTarea::Answer) {
            throw new InvalidTarea('Falta agregar el funcionario.');
        }
        if (count($recipients) > 1 && $action === AccionTarea::Redirect) {
            throw new InvalidTarea('La tarea se redirige a un solo funcionario.');
        }

        return new self($action, $message, array_values($recipients));
    }
}
