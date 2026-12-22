<?php

declare(strict_types=1);

namespace Modules\Mipg\Tareas;

use DateTimeImmutable;
use Modules\Mipg\AtencionCiudadano\PlazoRespuesta;

/**
 * A task as the form sends it. As in plan-tareaasignar.php, somebody has to
 * answer it and the deadline is the one typed, not the one of the type.
 */
final readonly class NuevaTarea
{
    private const int DESCRIPTION_LENGTH = 200;

    private const int ACTIVITY_LENGTH = 400;

    /**
     * @param  string  $limit  Y-m-d, or PlazoRespuesta::NO_LIMIT
     * @param  list<array{document: string, position: int, answers: bool, activity: string}>  $responsibles
     */
    private function __construct(
        public int $type,
        public string $description,
        public string $limit,
        public array $responsibles,
    ) {
    }

    /**
     * Reads tipo, descripcion, fecha_limite (Y-m-d or empty) and
     * responsables (JSON list of {documento, cargo, responde, actividad}).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidTarea
     */
    public static function fromInput(array $input): self
    {
        $text = fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $type = $text($input['tipo'] ?? null);
        $description = $text($input['descripcion'] ?? null);
        $limit = $text($input['fecha_limite'] ?? null);

        if (! ctype_digit($type)) {
            throw new InvalidTarea('Falta seleccionar el tipo de tarea.');
        }
        if ($description === '') {
            throw new InvalidTarea('Falta agregar la descripción.');
        }
        if (mb_strlen($description) > self::DESCRIPTION_LENGTH) {
            throw new InvalidTarea('La descripción no puede tener más de '.self::DESCRIPTION_LENGTH.' caracteres.');
        }
        if ($limit !== '' && ! self::isDate($limit)) {
            throw new InvalidTarea('La fecha límite no es válida.');
        }

        $responsibles = [];
        foreach ((array) json_decode($text($input['responsables'] ?? null), true) as $row) {
            $row = is_array($row) ? $row : [];
            $document = $text($row['documento'] ?? null);
            $activity = $text($row['actividad'] ?? null);
            if ($document === '' || isset($responsibles[$document])) {
                throw new InvalidTarea($document === '' ? 'Falta información de un funcionario.' : "El funcionario {$document} está repetido.");
            }
            if (mb_strlen($activity) > self::ACTIVITY_LENGTH) {
                throw new InvalidTarea("La actividad de {$document} no puede tener más de ".self::ACTIVITY_LENGTH.' caracteres.');
            }
            $responsibles[$document] = [
                'document' => $document,
                'position' => (int) $text($row['cargo'] ?? null),
                'answers' => in_array($row['responde'] ?? null, [true, 1, '1'], true),
                'activity' => $activity,
            ];
        }
        if (! array_any($responsibles, fn (array $responsible): bool => $responsible['answers'])) {
            throw new InvalidTarea('Por lo menos un funcionario debe responder la tarea.');
        }

        return new self((int) $type, $description, $limit === '' ? PlazoRespuesta::NO_LIMIT : $limit, array_values($responsibles));
    }

    private static function isDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }
}
