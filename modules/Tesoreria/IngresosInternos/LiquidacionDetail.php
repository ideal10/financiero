<?php

declare(strict_types=1);

namespace Modules\Tesoreria\IngresosInternos;

/**
 * A saved internal income (or transfer) settlement as its PDF prints it:
 * the header of `tesosinrecaudos` / `tesorecaudotransferencialiquidar` and
 * its income lines.
 */
final readonly class LiquidacionDetail
{
    /** Annulled (`estado` N): printed under the "anulado" watermark. */
    public const string ANNULLED = 'N';

    /** Reversed (`estado` R): printed under the "reversado" watermark. */
    public const string REVERSED = 'R';

    /**
     * @param  string  $date  d/m/Y
     * @param  string  $paymentMethod  CSF or SSF
     * @param  list<array{code: string, name: string, value: float}>  $lines
     */
    public function __construct(
        public string $number,
        public string $date,
        public string $fiscalYear,
        public string $status,
        public string $concept,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $paymentMethod,
        public float $total,
        public array $lines,
    ) {
    }

    /**
     * From LiquidacionesModel::selectDato(): the header columns plus `det`
     * (codigo_ingreso, nombre_ingreso, valor) and `nombre_tercero`.
     * `medio_pago` 1 is CSF and anything else SSF, as the legacy PDF read it.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        $date = (string) ($row['fecha'] ?? '');
        $parts = explode('-', $date);

        return new self(
            (string) (int) ($row['id_recaudo'] ?? 0),
            count($parts) === 3 ? $parts[2].'/'.$parts[1].'/'.$parts[0] : $date,
            (string) ($row['vigencia'] ?? ''),
            (string) ($row['estado'] ?? ''),
            (string) ($row['concepto'] ?? ''),
            (string) ($row['tercero'] ?? ''),
            (string) ($row['nombre_tercero'] ?? ''),
            (string) ($row['medio_pago'] ?? '') === '1' ? 'CSF' : 'SSF',
            (float) ($row['valortotal'] ?? 0),
            array_values(array_map(fn (array $line): array => [
                'code' => (string) ($line['codigo_ingreso'] ?? ''),
                'name' => (string) ($line['nombre_ingreso'] ?? ''),
                'value' => (float) ($line['valor'] ?? 0),
            ], array_filter(is_array($row['det'] ?? null) ? $row['det'] : [], 'is_array'))),
        );
    }
}
