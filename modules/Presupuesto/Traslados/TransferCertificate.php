<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Traslados;

use App\Pdf\Signatory;

/**
 * The budget transfer certificate (certificado de traslado presupuestal):
 * the administrative act, its credited and counter-credited lines and who
 * signs it.
 */
final readonly class TransferCertificate
{
    /**
     * @param  list<TransferCertificateLine>  $lines
     * @param  list<Signatory>  $signatories
     */
    public function __construct(
        public string $number,
        public string $administrativeAct,
        public string $date,
        public string $fiscalYear,
        public string $status,
        public float $amount,
        public string $amountInWords,
        public array $lines,
        public array $signatories = [],
    ) {
    }

    /**
     * The certificate posted by ccp-visualizaTraslado.php (its form fields
     * are the legacy contract and keep their names).
     *
     * @param  array<string, mixed>  $post
     * @param  list<Signatory>  $signatories
     */
    public static function fromRequest(array $post, array $signatories = []): self
    {
        $text = fn (mixed $value): string => trim(is_scalar($value) ? (string) $value : '');
        $column = fn (string $field): array => is_array($post[$field] ?? null) ? array_values($post[$field]) : [];

        $columns = [
            'tipoGasto' => $column('tipoGasto'),
            'secPresupuestal' => $column('secPresupuestal'),
            'medioPago' => $column('medioPago'),
            'vigGasto' => $column('vigGasto'),
            'proyecto' => $column('proyecto'),
            'programatico' => $column('programatico'),
            'cuenta' => $column('cuenta'),
            'fuente' => $column('fuente'),
            'valorIngreso' => $column('valorIngreso'),
            'valorGasto' => $column('valorGasto'),
        ];

        $lines = [];
        $count = count($column('tipoCuenta'));
        for ($index = 0; $index < $count; $index++) {
            $cell = fn (string $field): string => $text($columns[$field][$index] ?? '');

            $lines[] = new TransferCertificateLine(
                $cell('tipoGasto'),
                self::withoutEmptyName($cell('secPresupuestal')),
                $cell('medioPago'),
                self::withoutEmptyName($cell('vigGasto')),
                self::withoutEmptyName($cell('proyecto')),
                self::withoutEmptyName($cell('programatico')),
                self::withoutEmptyName($cell('cuenta')),
                self::withoutEmptyName($cell('fuente')),
                self::amount($cell('valorIngreso')),
                self::amount($cell('valorGasto')),
            );
        }

        return new self(
            $text($post['actoAdmId'] ?? ''),
            $text($post['actoAdm'] ?? ''),
            $text($post['fecha'] ?? ''),
            $text($post['vigencia'] ?? ''),
            $text($post['estado'] ?? ''),
            self::amount($text($post['valorAdicion'] ?? '')),
            $text($post['letras'] ?? ''),
            $lines,
            $signatories,
        );
    }

    public function totalCredit(): float
    {
        return array_sum(array_map(fn (TransferCertificateLine $line): float => $line->credit, $this->lines));
    }

    public function totalCounterCredit(): float
    {
        return array_sum(array_map(fn (TransferCertificateLine $line): float => $line->counterCredit, $this->lines));
    }

    /**
     * The transfer amount, or the credited total when the form sent none.
     */
    public function transferAmount(): float
    {
        return $this->amount > 0 ? $this->amount : $this->totalCredit();
    }

    /**
     * A plain number, or one formatted as the screen shows it ("$1,234.50",
     * Intl en-US currency).
     */
    private static function amount(string $value): float
    {
        $plain = preg_replace('/[^0-9.\-]/', '', $value) ?? '';

        return is_numeric($plain) ? (float) $plain : 0.0;
    }

    /**
     * "code - name" labels arrive as "code - ", " - name" or " - " when the
     * code or the catalog name is missing (e.g. a line without project);
     * drop the dangling separator.
     */
    private static function withoutEmptyName(string $label): string
    {
        return trim(preg_replace(['/\s*-\s*$/', '/^\s*-\s*/'], '', $label) ?? $label);
    }
}
