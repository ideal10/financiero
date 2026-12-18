<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

use DateTimeImmutable;

/**
 * What the user typed to save or edit a bank note: date, concept, the
 * movement type (create only) and the lines, each with its cost center,
 * bank document, bank account number, charge code and value. Everything
 * else (accounts, third party, budget) the server reads.
 */
final readonly class NuevaNotaBancaria
{
    public const string MISSING_DATA = 'Falta información para guardar la nota bancaria.';

    public const string NO_LINES = 'Se debe agregar por lo menos una nota para guardar.';

    public const string INVALID_VALUE = 'El valor de cada nota debe ser mayor a cero.';

    public const string CONCEPT_TOO_LONG = 'El concepto no puede tener más de 200 caracteres.';

    public const string DOCUMENT_TOO_LONG = 'El documento del banco no puede tener más de 80 caracteres.';

    /**
     * @param  list<array{cost_center: string, document: string, bank_account: string, charge: string, value: float}>  $lines
     */
    public function __construct(
        public string $date,
        public string $concept,
        public string $movementType,
        public array $lines,
    ) {
    }

    /**
     * Reads fecha (Y-m-d), concepto, tipo_mov and lineas (JSON list of
     * {centro_costo, documento, cuenta_bancaria, gasto, valor}).
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidNotaBancaria
     */
    public static function fromInput(array $input): self
    {
        $text = fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $date = $text($input['fecha'] ?? null);
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $concept = $text($input['concepto'] ?? null);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date || $concept === '') {
            throw new InvalidNotaBancaria(self::MISSING_DATA);
        }
        if (mb_strlen($concept) > 200) {
            throw new InvalidNotaBancaria(self::CONCEPT_TOO_LONG);
        }

        $rows = json_decode($text($input['lineas'] ?? null), true);
        if (! is_array($rows) || $rows === []) {
            throw new InvalidNotaBancaria(self::NO_LINES);
        }
        $lines = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $line = [
                'cost_center' => $text($row['centro_costo'] ?? null),
                'document' => $text($row['documento'] ?? null),
                'bank_account' => $text($row['cuenta_bancaria'] ?? null),
                'charge' => $text($row['gasto'] ?? null),
            ];
            if (in_array('', $line, true)) {
                throw new InvalidNotaBancaria(self::MISSING_DATA);
            }
            if (mb_strlen($line['document']) > 80) {
                throw new InvalidNotaBancaria(self::DOCUMENT_TOO_LONG);
            }
            $value = $text($row['valor'] ?? null);
            if (! is_numeric($value) || (float) $value <= 0) {
                throw new InvalidNotaBancaria(self::INVALID_VALUE);
            }
            $lines[] = [...$line, 'value' => round((float) $value, 2)];
        }

        return new self($date, $concept, $text($input['tipo_mov'] ?? null), $lines);
    }

    public function year(): string
    {
        return substr($this->date, 0, 4);
    }

    public function total(): float
    {
        return array_sum(array_column($this->lines, 'value'));
    }
}
