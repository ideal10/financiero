<?php

declare(strict_types=1);

namespace App\Inventory\Procurement;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * Lays out the annual procurement plan search screen's list: one row per
 * entry, with its start date, estimated duration, procurement method,
 * funding source, estimated and current-year values and responsible, and
 * the totals.
 *
 *     $pdf = new ProcurementPlanListPdf($issuer, $list, '05/12/2026', Branding::logoPath(), 'jdoe', '10.0.0.1', 'Carlos Vega', '05/12/2026 10:30:00');
 *     $pdf->render()->Output('plan_anual_adquisiciones.pdf', 'I');
 */
final class ProcurementPlanListPdf extends DocumentPdf
{
    public function __construct(
        Issuer $issuer,
        private readonly ProcurementPlanList $list,
        private readonly string $date,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $madeBy = '',
        private readonly string $printedAt = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Listado de plan anual de adquisiciones');
        $this->SetSubject('Plan anual de adquisiciones');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->table(
            [
                ['label' => 'Código', 'width' => 13.0, 'align' => 'C'],
                ['label' => 'Descripción', 'width' => $this->contentWidth() - 150.0, 'align' => 'L'],
                ['label' => 'Fecha inicio', 'width' => 16.0, 'align' => 'C'],
                ['label' => 'Duración estimada', 'width' => 17.0, 'align' => 'C'],
                ['label' => 'Modalidad', 'width' => 22.0, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => 18.0, 'align' => 'L'],
                ['label' => 'Valor estimado', 'width' => 20.0, 'align' => 'R'],
                ['label' => 'Valor vigencia actual', 'width' => 20.0, 'align' => 'R'],
                ['label' => 'Responsable', 'width' => 24.0, 'align' => 'L'],
            ],
            array_map(fn (array $row): array => [
                $row['code'],
                $row['description'],
                $row['startDate'],
                $row['duration'],
                $row['procurementMethod'],
                $row['fundingSource'],
                $this->money($row['estimatedValue']),
                $this->money($row['currentYearValue']),
                $row['responsible'],
            ], $this->list->rows),
            ['label' => 'TOTAL', 'values' => [$this->money($this->list->estimatedTotal()), $this->money($this->list->currentYearTotal()), '']],
            6.5,
        );

        return $this;
    }

    protected function documentTitle(): string
    {
        return 'Listado de plan anual de adquisiciones';
    }

    protected function headerFields(): array
    {
        return [
            'Fecha' => $this->date,
            'Adquisiciones' => (string) count($this->list->rows),
            'Total' => $this->money($this->list->estimatedTotal()),
        ];
    }

    protected function footerPeople(): array
    {
        return array_values(array_filter([
            $this->madeBy !== '' ? 'Hecho por: '.$this->madeBy : '',
            ...parent::footerPeople(),
            $this->printedAt !== '' ? 'Fecha: '.$this->printedAt : '',
        ]));
    }
}
