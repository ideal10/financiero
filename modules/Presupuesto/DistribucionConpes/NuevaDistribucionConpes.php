<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DistribucionConpes;

use DateTimeImmutable;

/**
 * Lo que el usuario escribió para guardar o editar una distribución CONPES:
 * fecha, detalle y las líneas, cada una con su tipo de movimiento (A aumenta,
 * D disminuye), el ingreso SGP, el tercero, el centro de costo y el valor.
 * Las cuentas, los nombres y los porcentajes los lee el servidor.
 */
final readonly class NuevaDistribucionConpes
{
    public const string MISSING_DATA = 'Faltan datos para completar el registro.';

    public const string NO_LINES = 'Se debe agregar por lo menos un ingreso para guardar.';

    public const string INVALID_VALUE = 'El valor de cada ingreso debe ser mayor a cero.';

    public const string INVALID_MOVEMENT = 'El tipo de movimiento debe ser Aumenta o Disminuye.';

    /** `presuconpes.nombre_conpes` es VARCHAR(100). */
    public const int CONCEPT_LENGTH = 100;

    public const string CONCEPT_TOO_LONG = 'El detalle no puede tener más de 100 caracteres.';

    public const array MOVEMENTS = ['A' => 'Aumenta', 'D' => 'Disminuye'];

    /**
     * @param  list<array{movement: string, income: string, third_party: string, cost_center: string, value: float}>  $lines
     */
    public function __construct(
        public string $date,
        public string $concept,
        public array $lines,
    ) {
    }

    /**
     * Lee fecha (Y-m-d), concepto y lineas (lista JSON de {tipo, ingreso,
     * tercero, centro_costo, valor}).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidDistribucionConpes
     */
    public static function fromInput(array $input): self
    {
        $text = fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $date = $text($input['fecha'] ?? null);
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $concept = $text($input['concepto'] ?? null);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date || $concept === '') {
            throw new InvalidDistribucionConpes(self::MISSING_DATA);
        }
        if (mb_strlen($concept) > self::CONCEPT_LENGTH) {
            throw new InvalidDistribucionConpes(self::CONCEPT_TOO_LONG);
        }

        $rows = json_decode($text($input['lineas'] ?? null), true);
        if (! is_array($rows) || $rows === []) {
            throw new InvalidDistribucionConpes(self::NO_LINES);
        }
        $lines = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $line = [
                'movement' => $text($row['tipo'] ?? null),
                'income' => $text($row['ingreso'] ?? null),
                'third_party' => $text($row['tercero'] ?? null),
                'cost_center' => $text($row['centro_costo'] ?? null),
            ];
            if (in_array('', $line, true)) {
                throw new InvalidDistribucionConpes(self::MISSING_DATA);
            }
            if (! isset(self::MOVEMENTS[$line['movement']])) {
                throw new InvalidDistribucionConpes(self::INVALID_MOVEMENT);
            }
            $value = $text($row['valor'] ?? null);
            if (! is_numeric($value) || (float) $value <= 0) {
                throw new InvalidDistribucionConpes(self::INVALID_VALUE);
            }
            $lines[] = [...$line, 'value' => round((float) $value, 2)];
        }

        return new self($date, $concept, $lines);
    }

    /**
     * La vigencia del documento: el año de su fecha.
     */
    public function year(): string
    {
        return substr($this->date, 0, 4);
    }

    public function total(): float
    {
        return array_sum(array_column($this->lines, 'value'));
    }
}
