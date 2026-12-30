<?php

declare(strict_types=1);

namespace Modules\Contabilidad\DestinoCompra;

use App\Pdf\Issuer;
use App\Pdf\ListingPdf;
use App\Search\FilterLabel;

/**
 * The PDF of Radicar destino de compra › Buscar, on landscape pages (see
 * ListingPdf), with the rows, columns and total of
 * DestinoCompraSpreadsheet: every filing the search finds, the annulled and
 * reversed ones in grey and out of the total.
 *
 *     $pdf = (new DestinoCompraPdf($issuer, $search, $rows, Branding::logoPath(), 'jdoe', '10.0.0.1', '12/12/2026 10:30'))->build();
 *     $pdf->render()->Output(DestinoCompraPdf::FILE_NAME, 'I');
 */
final readonly class DestinoCompraPdf
{
    public const string FILE_NAME = 'listado_radicar_destino_compra.pdf';

    private const string ACTIVE = 'S';

    private const array COLUMNS = [
        ['label' => 'Código', 'width' => 14.0, 'align' => 'C'],
        ['label' => 'Fecha', 'width' => 17.0, 'align' => 'C'],
        ['label' => 'RP', 'width' => 12.0, 'align' => 'C'],
        ['label' => 'Vigencia', 'width' => 14.0, 'align' => 'C'],
        ['label' => 'Contrato', 'width' => 20.0, 'align' => 'C'],
        ['label' => 'Cédula / Nit', 'width' => 21.0, 'align' => 'C'],
        ['label' => 'Tercero', 'width' => 45.0],
        ['label' => 'Objeto'],
        ['label' => 'Valor', 'width' => 27.0, 'align' => 'R'],
        ['label' => 'Estado', 'width' => 17.0, 'align' => 'C'],
    ];

    /**
     * @param  list<array{id: string, date: string, budget_commitment: string, fiscal_year: string, contract: string, third_party: string, third_party_name: string, purpose: string, value: string, status: string}>  $rows  as DestinoCompraRepository::search() returns them
     */
    public function __construct(
        private Issuer $issuer,
        private DestinoCompraSearch $search,
        private array $rows,
        private ?string $logoPath = null,
        private string $printedBy = '',
        private string $ipAddress = '',
        private string $printedAt = '',
    ) {
    }

    public function build(): ListingPdf
    {
        $money = static fn (float $value): string => number_format($value, 2);
        $active = array_filter($this->rows, static fn (array $filing): bool => $filing['status'] === self::ACTIVE);
        $rows = array_map(static fn (array $filing): array => [
            'cells' => [
                (string) $filing['id'],
                self::date((string) $filing['date']),
                (string) $filing['budget_commitment'],
                (string) $filing['fiscal_year'],
                (string) $filing['contract'],
                (string) $filing['third_party'],
                trim((string) $filing['third_party_name']),
                (string) $filing['purpose'],
                $money((float) $filing['value']),
                DestinoCompraSearch::statusLabel((string) $filing['status']),
            ],
            'kind' => $filing['status'] === self::ACTIVE ? '' : 'muted',
        ], $this->rows);

        return new ListingPdf(
            $this->issuer,
            'Radicar destino de compra',
            [
                'Fechas' => $this->dates(),
                'Estado' => $this->search->number === null ? DestinoCompraSearch::STATUS_NAMES[$this->search->status] ?? 'Todos' : 'Todos',
                'Radicados' => number_format(count($this->rows), 0, ',', '.'),
            ],
            self::COLUMNS,
            $rows,
            ['label' => 'TOTAL ACTIVOS', 'values' => [$money(array_sum(array_map(static fn (array $filing): float => (float) $filing['value'], $active))), '']],
            $this->filterBoxes(),
            logoPath: $this->logoPath,
            printedBy: $this->printedBy,
            ipAddress: $this->ipAddress,
            printedAt: $this->printedAt,
        );
    }

    /**
     * The dates that counted in the search: the code, the RP and the text
     * look in every date.
     */
    private function dates(): string
    {
        $from = $this->search->isDateRangeApplied() ? self::date($this->search->dateFrom) : '';
        $to = $this->search->isDateRangeApplied() ? self::date($this->search->dateTo) : '';

        return match (true) {
            $from !== '' && $to !== '' => "Del {$from} al {$to}",
            $from !== '' => "Desde {$from}",
            $to !== '' => "Hasta {$to}",
            default => 'Todas',
        };
    }

    /**
     * The other filters used; the code ignores the rest.
     *
     * @return list<array{label: string, value: string}>
     */
    private function filterBoxes(): array
    {
        $filters = $this->search->number !== null ? ['Código' => (string) $this->search->number] : [
            'RP' => (string) $this->search->budgetCommitment,
            'Texto' => $this->search->text,
            'Valor' => (string) FilterLabel::amount($this->search->value),
        ];
        $used = array_filter($filters, static fn (string $value): bool => $value !== '');

        return array_map(static fn (string $label, string $value): array => ['label' => $label, 'value' => $value], array_keys($used), $used);
    }

    private static function date(string $date): string
    {
        return $date === '' ? '' : date('d/m/Y', (int) strtotime($date));
    }
}
