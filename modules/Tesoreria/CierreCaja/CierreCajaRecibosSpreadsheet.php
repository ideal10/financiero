<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CierreCaja;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * El Excel de Ver: los recaudos del día cerrado, una fila por ingreso. Los
 * anulados y los que solo legalizan abonos van en gris y fuera del total.
 */
final readonly class CierreCajaRecibosSpreadsheet
{
    public function __construct(
        private Issuer $issuer,
        private CierreCajaDetail $closing,
        private RecaudoDia $day,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function fileName(): string
    {
        return 'cierre_de_caja_'.$this->closing->number.'.xlsx';
    }

    public function build(): Spreadsheet
    {
        $closing = $this->closing;
        $rows = [];
        foreach ($this->day->receipts as $receipt) {
            $rows = [...$rows, ...self::rows($receipt, $receipt->isCounted ? 'Activo' : 'Pagado con abonos', ! $receipt->isCounted)];
        }
        foreach ($this->day->annulled as $receipt) {
            $rows = [...$rows, ...self::rows($receipt, 'Anulado', true)];
        }

        $notes = ['Contado: '.number_format($closing->counted(), 2).' · Recaudado al cerrar: '.number_format($closing->collected, 2).' · Diferencia: '.number_format($closing->difference(), 2)];
        if ($closing->isOutdatedBy($this->day)) {
            $notes[] = 'Los recibos del día cambiaron después del cierre: el total de esta hoja es el de hoy';
        }

        return (new ListingSpreadsheet(
            $this->issuer,
            'Cierre de caja '.$closing->number,
            'Día '.implode('/', array_reverse(explode('-', $closing->date))).'   ·   '.$closing->statusLabel(),
            [
                ['title' => 'Recibo', 'width' => 11, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Liquidación', 'width' => 13, 'type' => ListingSpreadsheet::NUMBER],
                ['title' => 'Tipo', 'width' => 22, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Código', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Ingreso', 'width' => 60, 'type' => ListingSpreadsheet::TEXT],
                ['title' => 'Entró en', 'width' => 11, 'type' => ListingSpreadsheet::CODE],
                ['title' => 'Valor', 'width' => 18, 'type' => ListingSpreadsheet::AMOUNT],
                ['title' => 'Estado', 'width' => 19, 'type' => ListingSpreadsheet::CODE],
            ],
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL RECAUDADO', 'values' => [6 => $this->day->total()]],
            notes: $notes,
            logoPath: $this->logoPath,
            sheetName: 'Cierre '.$closing->number,
            subject: 'Tesorería',
        ))->build();
    }

    /**
     * @return list<array{cells: list<string|int|float|null>, kind: string}>
     */
    private static function rows(ReciboDia $receipt, string $status, bool $isMuted): array
    {
        return array_map(static fn (array $line): array => ListingSpreadsheet::row(
            [(string) $receipt->number, $receipt->settlement, $receipt->type, $line['code'], $line['name'], $receipt->medium(), $line['value'], $status],
            $isMuted ? ListingSpreadsheet::MUTED : '',
        ), $receipt->lines);
    }
}
