<?php

declare(strict_types=1);

namespace Modules\Tesoreria\LegalizacionComision;

/**
 * Una legalización por guardar, al crear o al editar, como la envía la pantalla:
 * fecha (Y-m-d), obligacion, detalle y, en JSON, gastos ({tercero, concepto,
 * valor}).
 *
 * Antes el servidor creía lo demás que mandaba el navegador: el valor de la
 * obligación, el beneficiario, el total y la cuenta de cada gasto. Ahora los pone
 * el servidor.
 */
final readonly class LegalizacionComision
{
    public const string INVALID_DATE = 'Escriba una fecha válida.';

    public const string NO_OBLIGATION = 'Elija la obligación de la comisión.';

    public const string NO_DETAIL = 'Escriba el detalle de la legalización.';

    public const string NO_EXPENSES = 'Agregue al menos un gasto de la comisión.';

    public const string INVALID_VALUE = 'Cada gasto debe tener un valor mayor que cero.';

    /** Lo que admite `comprobante_cab.concepto`, donde se copia el detalle. */
    public const int DETAIL_LENGTH = 500;

    /**
     * @param  string  $obligation  vacía mientras no se elija, solo en la vista previa
     * @param  list<GastoComision>  $expenses
     */
    public function __construct(
        public string $date,
        public string $obligation,
        public string $detail,
        public array $expenses,
    ) {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidLegalizacionComision si falta algo o no sirve
     */
    public static function fromInput(array $input, LegalizacionComisionCatalog $catalog): self
    {
        $settlement = self::draft($input, $catalog);
        if ($settlement->obligation === '') {
            throw new InvalidLegalizacionComision(self::NO_OBLIGATION);
        }
        if ($settlement->detail === '') {
            throw new InvalidLegalizacionComision(self::NO_DETAIL);
        }
        if ($settlement->expenses === []) {
            throw new InvalidLegalizacionComision(self::NO_EXPENSES);
        }

        return $settlement;
    }

    /**
     * Lo que se lleva escrito, para la vista previa: todo menos la fecha puede
     * faltar.
     *
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidLegalizacionComision si algo de lo escrito no sirve
     */
    public static function draft(array $input, LegalizacionComisionCatalog $catalog): self
    {
        $date = self::text($input, 'fecha');
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1 || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidLegalizacionComision(self::INVALID_DATE);
        }
        $obligation = self::text($input, 'obligacion');
        if ($obligation !== '' && preg_match('/^\d{1,9}$/', $obligation) !== 1) {
            throw new InvalidLegalizacionComision(LegalizacionComisionRecorder::NOT_AVAILABLE);
        }
        // El detalle se escribe en un cuadro de varios renglones; se guarda en uno.
        $detail = (string) preg_replace('/\s*[\r\n]+\s*/', ' ', self::text($input, 'detalle'));
        if (mb_strlen($detail) > self::DETAIL_LENGTH) {
            throw new InvalidLegalizacionComision('El detalle no puede pasar de '.self::DETAIL_LENGTH.' caracteres.');
        }

        return new self($date, $obligation, $detail, self::expenses(self::text($input, 'gastos'), $catalog));
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (GastoComision $expense): float => $expense->value, $this->expenses)), 2);
    }

    /**
     * @return list<GastoComision>
     *
     * @throws InvalidLegalizacionComision
     */
    private static function expenses(string $json, LegalizacionComisionCatalog $catalog): array
    {
        $rows = json_decode($json, true);
        if (! is_array($rows) || $rows === []) {
            return [];
        }
        $concepts = array_column($catalog->concepts(), 'name', 'code');

        $expenses = [];
        foreach ($rows as $row) {
            $row = is_array($row) ? $row : [];
            $concept = self::text($row, 'concepto');
            if (! isset($concepts[$concept])) {
                throw new InvalidLegalizacionComision("El concepto de legalización {$concept} no existe: elija otro.");
            }
            $thirdParty = self::text($row, 'tercero');
            $name = $thirdParty === '' ? '' : $catalog->thirdPartyName($thirdParty);
            if ($name === '') {
                throw new InvalidLegalizacionComision("El tercero {$thirdParty} del gasto {$concepts[$concept]} no existe: elija otro.");
            }
            $value = self::text($row, 'valor');
            if (! is_numeric($value) || ! is_finite((float) $value) || round((float) $value, 2) <= 0) {
                throw new InvalidLegalizacionComision(self::INVALID_VALUE);
            }
            $expenses[] = new GastoComision($thirdParty, $name, $concept, $concepts[$concept], round((float) $value, 2));
        }

        return $expenses;
    }

    /**
     * @param  array<array-key, mixed>  $input
     */
    private static function text(array $input, string $key): string
    {
        return is_scalar($input[$key] ?? null) ? trim((string) $input[$key]) : '';
    }
}
