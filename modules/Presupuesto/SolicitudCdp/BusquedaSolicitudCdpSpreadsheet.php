<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SolicitudCdp;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * The Excel of the CDP request search, in the interface palette (see
 * ListingSpreadsheet): every request the filters find (not only the page on
 * screen), with its dates, area, purpose, value, CDP and state, annulled
 * ones in grey, and the total value.
 *
 * Replaces plan-solicitudCdpExcel.php, which wrote the page the browser
 * posted, the dates as text, no value, and "Activo" for a pending request.
 */
final readonly class BusquedaSolicitudCdpSpreadsheet
{
    public const string FILE_NAME = 'solicitudes_cdp.xlsx';

    private const array COLUMNS = [
        ['title' => 'Vigencia', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Número', 'width' => 9, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Fecha solicitud', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Vencimiento', 'width' => 12, 'type' => ListingSpreadsheet::DATE],
        ['title' => 'Área solicitante', 'width' => 28],
        ['title' => 'Objeto', 'width' => 55],
        ['title' => 'Valor', 'width' => 17, 'type' => ListingSpreadsheet::AMOUNT],
        ['title' => 'Certificado PAA', 'width' => 12, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Certificado proyecto', 'width' => 13, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'CDP', 'width' => 8, 'type' => ListingSpreadsheet::CODE],
        ['title' => 'Estado', 'width' => 18, 'type' => ListingSpreadsheet::CODE],
    ];

    /**
     * @param  list<SolicitudCdpEncontrada>  $rows
     */
    public function __construct(
        private Issuer $issuer,
        private SolicitudCdpSearch $search,
        private array $rows,
        private string $generatedAt,
        private string $logoPath = '',
    ) {
    }

    public function build(): Spreadsheet
    {
        $rows = array_map(fn (SolicitudCdpEncontrada $request): array => ListingSpreadsheet::row([
            $request->fiscalYear,
            $request->number,
            $request->requestDate,
            $request->expiryDate,
            $request->areaName,
            $request->purpose,
            $request->value,
            $request->procurementCertificate ?? '',
            $request->certificates,
            $request->cdp ?? '',
            $request->statusName(),
        ], $request->status === 'N' ? ListingSpreadsheet::MUTED : ''), $this->rows);

        return (new ListingSpreadsheet(
            $this->issuer,
            'Solicitudes de CDP',
            $this->subtitle(),
            self::COLUMNS,
            $rows,
            $this->generatedAt,
            totals: ['label' => 'TOTAL', 'values' => [6 => array_sum(array_map(fn (SolicitudCdpEncontrada $request): float => $request->value, $this->rows))]],
            logoPath: $this->logoPath,
            sheetName: 'Solicitudes',
            subject: 'Presupuesto',
        ))->build();
    }

    private function subtitle(): string
    {
        $count = count($this->rows);

        return $this->search->label().'   ·   '.($count === 1 ? '1 solicitud' : number_format($count, 0, ',', '.').' solicitudes');
    }
}
