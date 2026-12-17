<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

/**
 * A voucher as it is stored, for its PDF and Excel: the header, the name of
 * its type and its lines with their names.
 */
final readonly class ComprobanteExport
{
    /**
     * @param  list<ComprobanteLine>  $lines
     */
    public function __construct(
        public CabeceraComprobante $header,
        public string $typeName,
        public array $lines,
    ) {
    }

    /**
     * Reads the stored voucher, or null when there is none.
     */
    public static function load(ComprobanteRepository $vouchers, ComprobanteNames $names, string $type, string $number): ?self
    {
        $header = $number === '' ? null : $vouchers->header($type, $number);
        if ($header === null) {
            return null;
        }

        return new self($header, $vouchers->typeName($type) ?? '', $vouchers->lines($type, $header->number, $names));
    }

    /**
     * The date as d/m/Y.
     */
    public function displayDate(): string
    {
        $parts = explode('-', $this->header->date);

        return count($parts) === 3 ? "{$parts[2]}/{$parts[1]}/{$parts[0]}" : $this->header->date;
    }

    public function statusLabel(): string
    {
        return $this->header->status === '1' ? 'Activo' : 'Anulado';
    }

    public function totalDebit(): float
    {
        return array_sum(array_map(fn (ComprobanteLine $line): float => (float) $line->debit, $this->lines));
    }

    public function totalCredit(): float
    {
        return array_sum(array_map(fn (ComprobanteLine $line): float => (float) $line->credit, $this->lines));
    }

    /**
     * The file name, without extension, e.g. comprobante_contable_16_9.
     */
    public function fileName(): string
    {
        return 'comprobante_contable_'.preg_replace('/[^0-9A-Za-z]+/', '_', $this->header->type.'_'.$this->header->number);
    }
}
