<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Consignacion;

/**
 * Una consignación por guardar, al crear o al editar, como la envía la
 * pantalla: fecha (Y-m-d), concepto y lineas (JSON: una lista de {transaccion,
 * cuenta, cc, valor}, con la cuenta contable del banco).
 *
 * El número y los datos del banco los pone el servidor.
 */
final readonly class Consignacion
{
    public const string INVALID_DATE = 'Escriba una fecha válida.';

    public const string NO_CONCEPT = 'Escriba el concepto de la consignación.';

    public const string NO_LINES = 'Agregue al menos una consignación.';

    public const string NO_TRANSACTION = 'Cada consignación debe tener el número con que quedó en el banco.';

    public const string INVALID_VALUE = 'Cada consignación debe tener un valor mayor que cero.';

    /** Los tamaños de las columnas: la base cortaba lo que sobrara, sin avisar. */
    public const int CONCEPT_LENGTH = 200;

    public const int TRANSACTION_LENGTH = 50;

    /**
     * @param  list<ConsignacionLine>  $lines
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
     * @throws InvalidConsignacion si falta algo o no sirve
     */
    public static function fromInput(array $input, ConsignacionCatalog $catalog): self
    {
        $consignment = self::draft($input, $catalog);
        if ($consignment->concept === '') {
            throw new InvalidConsignacion(self::NO_CONCEPT);
        }
        if ($consignment->lines === []) {
            throw new InvalidConsignacion(self::NO_LINES);
        }

        return $consignment;
    }

    /**
     * Lo que se lleva escrito, para la vista previa: el concepto y las líneas
     * pueden faltar.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidConsignacion si la fecha o una línea no sirve
     */
    public static function draft(array $input, ConsignacionCatalog $catalog): self
    {
        $date = self::text($input, 'fecha');
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidConsignacion(self::INVALID_DATE);
        }
        // El concepto se escribe en un cuadro de varios renglones; se guarda en uno.
        $concept = (string) preg_replace('/\s*[\r\n]+\s*/', ' ', self::text($input, 'concepto'));
        if (mb_strlen($concept) > self::CONCEPT_LENGTH) {
            throw new InvalidConsignacion('El concepto no puede pasar de '.self::CONCEPT_LENGTH.' caracteres.');
        }

        return new self($date, $concept, self::lines(self::text($input, 'lineas'), $catalog));
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (ConsignacionLine $line): float => $line->value, $this->lines)), 2);
    }

    /**
     * @return list<ConsignacionLine>
     */
    private static function lines(string $json, ConsignacionCatalog $catalog): array
    {
        $rows = json_decode($json, true);
        if (! is_array($rows) || $rows === []) {
            return [];
        }
        $accounts = array_column($catalog->bankAccounts(), null, 'account');
        $costCenters = array_column($catalog->costCenters(), 'name', 'code');

        $lines = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $transaction = self::text($row, 'transaccion');
            if ($transaction === '') {
                throw new InvalidConsignacion(self::NO_TRANSACTION);
            }
            if (mb_strlen($transaction) > self::TRANSACTION_LENGTH) {
                throw new InvalidConsignacion('El número de la consignación no puede pasar de '.self::TRANSACTION_LENGTH.' caracteres.');
            }
            $account = $accounts[self::text($row, 'cuenta')] ?? throw new InvalidConsignacion("Elija una cuenta bancaria activa para la consignación {$transaction}.");
            $costCenter = self::text($row, 'cc');
            if (! isset($costCenters[$costCenter])) {
                throw new InvalidConsignacion("Elija un centro de costo activo para la consignación {$transaction}.");
            }
            $value = self::text($row, 'valor');
            if (! is_numeric($value) || round((float) $value, 2) <= 0) {
                throw new InvalidConsignacion(self::INVALID_VALUE);
            }
            $lines[] = new ConsignacionLine($transaction, $costCenter, $account['account'], $account['number'], $account['holder'], round((float) $value, 2));
        }

        return $lines;
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }
}
