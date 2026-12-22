<?php

declare(strict_types=1);

namespace Modules\Almacen\Adquisiciones;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;

/**
 * The PDF of the annual procurement plan search screen's list on the shared
 * listing layout (see ListingPdf): one row per entry, with its start date,
 * estimated duration, procurement method, funding source, estimated and
 * current-year values and responsible, and the totals.
 *
 *     $pdf = (new ListadoPaaPdf($issuer, $list, '05/12/2026', Branding::logoPath(), 'jdoe', '10.0.0.1', '05/12/2026 10:30'))->build();
 *     $pdf->render()->Output(ListadoPaaPdf::FILE_NAME, 'I');
 */
final readonly class ListadoPaaPdf
{
    public const string FILE_NAME = 'plan_anual_adquisiciones.pdf';

    /**
     * @param  string  $date  the export date shown in the header
     * @param  string  $scope  which entries they are ("vigencia 2026"), added to the title
     */
    public function __construct(
        private Issuer $issuer,
        private ListadoPaa $list,
        private string $date,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
        private string $scope = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = fn (float $value): string => number_format($value, 2);

        return new ListingPdf(
            $this->issuer,
            'Listado de plan anual de adquisiciones'.($this->scope === '' ? '' : ' - '.$this->scope),
            [
                'Fecha' => $this->date,
                'Adquisiciones' => (string) count($this->list->rows),
                'Total' => $money($this->list->estimatedTotal()),
            ],
            [
                ['label' => 'Código', 'width' => 13.0, 'align' => 'C'],
                ['label' => 'Descripción'],
                ['label' => 'Fecha inicio', 'width' => 16.0, 'align' => 'C'],
                ['label' => 'Duración estimada', 'width' => 22.0, 'align' => 'C'],
                ['label' => 'Modalidad', 'width' => 30.0],
                ['label' => 'Fuente', 'width' => 28.0],
                ['label' => 'Valor estimado', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Valor vigencia actual', 'width' => 24.0, 'align' => 'R'],
                ['label' => 'Responsable', 'width' => 34.0],
            ],
            array_map(fn (array $row): array => [
                $row['code'],
                $row['description'],
                $row['startDate'],
                $row['duration'],
                $row['procurementMethod'],
                $row['fundingSource'],
                $money($row['estimatedValue']),
                $money($row['currentYearValue']),
                $row['responsible'],
            ], $this->list->rows),
            ['label' => 'TOTAL', 'values' => [$money($this->list->estimatedTotal()), $money($this->list->currentYearTotal()), '']],
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }
}
