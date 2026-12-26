<?php

declare(strict_types=1);

namespace Modules\Tesoreria\NotaBancaria;

/**
 * Una nota bancaria por guardar, al crear o al editar, como la envía la
 * pantalla: fecha (Y-m-d), concepto y lineas (JSON: una lista de
 * {centro_costo, documento, cuenta_bancaria, cuenta, gasto, valor}, con el
 * número de la cuenta en el banco y, en `cuenta`, su cuenta contable).
 *
 * Los terceros, las cuentas contables y los rubros los lee el servidor.
 */
final readonly class NuevaNotaBancaria
{
    public const string INVALID_DATE = 'Escriba una fecha válida.';

    public const string NO_CONCEPT = 'Escriba el concepto de la nota bancaria.';

    public const string NO_LINES = 'Agregue al menos un movimiento.';

    public const string MISSING_DATA = 'Cada movimiento debe tener cuenta bancaria, documento del banco, gasto o ingreso y centro de costo.';

    public const string INVALID_VALUE = 'Cada movimiento debe tener un valor mayor que cero.';

    /** Los tamaños de las columnas: la base cortaba lo que sobrara, sin avisar. */
    public const int CONCEPT_LENGTH = 200;

    public const int DOCUMENT_LENGTH = 80;

    /**
     * @param  list<array{cost_center: string, document: string, bank_account: string, account: string, charge: string, value: float}>  $lines
     */
    public function __construct(
        public string $date,
        public string $concept,
        public array $lines,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidNotaBancaria si falta algo o no sirve
     */
    public static function fromInput(array $input): self
    {
        $note = self::draft($input);
        if ($note->concept === '') {
            throw new InvalidNotaBancaria(self::NO_CONCEPT);
        }
        if ($note->lines === []) {
            throw new InvalidNotaBancaria(self::NO_LINES);
        }

        return $note;
    }

    /**
     * Lo que se lleva escrito, para la vista previa: el concepto y las líneas
     * pueden faltar todavía.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidNotaBancaria si la fecha, el concepto o una línea no sirven
     */
    public static function draft(array $input): self
    {
        $date = self::text($input['fecha'] ?? null);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidNotaBancaria(self::INVALID_DATE);
        }
        // El concepto se escribe en un cuadro de varios renglones; se guarda en uno.
        $concept = (string) preg_replace('/\s*[\r\n]+\s*/', ' ', self::text($input['concepto'] ?? null));
        if (mb_strlen($concept) > self::CONCEPT_LENGTH) {
            throw new InvalidNotaBancaria('El concepto no puede pasar de '.self::CONCEPT_LENGTH.' caracteres.');
        }

        return new self($date, $concept, self::lines(self::text($input['lineas'] ?? null)));
    }

    public function year(): string
    {
        return substr($this->date, 0, 4);
    }

    public function total(): float
    {
        return round(array_sum(array_column($this->lines, 'value')), 2);
    }

    /**
     * @return list<array{cost_center: string, document: string, bank_account: string, account: string, charge: string, value: float}>
     *
     * @throws InvalidNotaBancaria
     */
    private static function lines(string $json): array
    {
        $rows = json_decode($json, true);
        $lines = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $row = is_array($row) ? $row : [];
            $line = [
                'cost_center' => self::text($row['centro_costo'] ?? null),
                'document' => self::text($row['documento'] ?? null),
                'bank_account' => self::text($row['cuenta_bancaria'] ?? null),
                'charge' => self::text($row['gasto'] ?? null),
            ];
            if (in_array('', $line, true)) {
                throw new InvalidNotaBancaria(self::MISSING_DATA);
            }
            if (mb_strlen($line['document']) > self::DOCUMENT_LENGTH) {
                throw new InvalidNotaBancaria('El documento del banco no puede pasar de '.self::DOCUMENT_LENGTH.' caracteres.');
            }
            $value = self::text($row['valor'] ?? null);
            $amount = is_numeric($value) ? round((float) $value, 2) : 0.0;
            if ($amount <= 0 || ! is_finite($amount)) {
                throw new InvalidNotaBancaria(self::INVALID_VALUE);
            }
            $lines[] = [...$line, 'account' => self::text($row['cuenta'] ?? null), 'value' => $amount];
        }

        return $lines;
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
