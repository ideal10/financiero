<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\TitleCase;

/**
 * Lays out the budget modification certificate: the act summary, the budget
 * items and the funding source control tables, the reason it was saved
 * with unbalanced sources (when it was), and the signature cards.
 *
 *     $pdf = new ModificacionPresupuestalPdf($issuer, $modification, Branding::logoPath(), 'jdoe', '10.0.0.1');
 *     $pdf->render()->Output('certificado.pdf', 'I');
 */
final class ModificacionPresupuestalPdf extends DocumentPdf
{
    private const float AMOUNT_WIDTH = 30.0;

    private const float ITEM_WIDTH = 62.0;

    public function __construct(
        Issuer $issuer,
        private readonly ModificacionPresupuestal $modification,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $title = mb_convert_case($modification->title, MB_CASE_TITLE).' '.$modification->number;
        $this->SetTitle($title);
        $this->SetSubject($title);
    }

    public function render(): self
    {
        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Acto administrativo', 'value' => $this->modification->administrativeAct],
            ['label' => 'Modificación', 'value' => $this->modification->kind, 'width' => 32.0, 'align' => 'C', 'emphasis' => true],
            ['label' => 'Valor', 'value' => $this->money($this->modification->amount), 'width' => 50.0, 'align' => 'R', 'emphasis' => true],
        ]);
        $this->Ln(1);
        $this->itemsTable();
        $this->sourcesTable();
        $this->justificationRow();
        $this->signatures($this->modification->signatories);

        return $this;
    }

    protected function documentTitle(): string
    {
        return $this->modification->title;
    }

    protected function headerFields(): array
    {
        return [
            'No.' => $this->modification->number,
            'Fecha' => $this->modification->date,
            'Vigencia' => $this->modification->fiscalYear,
        ];
    }

    private function itemsTable(): void
    {
        $this->sectionTitle('Rubros');
        $this->table(
            [
                ['label' => 'Rubro', 'width' => self::ITEM_WIDTH, 'align' => 'L'],
                ['label' => 'Descripción', 'width' => $this->contentWidth() - self::ITEM_WIDTH - 2 * self::AMOUNT_WIDTH, 'align' => 'L'],
                ...$this->amountColumns(),
            ],
            array_map(fn (ModificacionPresupuestalLine $line): array => [
                $line->item,
                TitleCase::fromUpperCase($line->itemName),
                $this->money($line->income),
                $this->money($line->expense),
            ], $this->modification->lines),
            ['label' => 'TOTALES', 'values' => [
                $this->money($this->modification->totalIncome()),
                $this->money($this->modification->totalExpense()),
            ]],
        );
    }

    private function sourcesTable(): void
    {
        $sources = $this->modification->fundingSources();

        $this->sectionTitle('Control de fuentes');
        $this->table(
            [
                ['label' => 'Fuente', 'width' => $this->contentWidth() - 2 * self::AMOUNT_WIDTH, 'align' => 'L'],
                ...$this->amountColumns(),
            ],
            array_map(fn (array $source): array => [
                implode(' - ', array_filter([$source['code'], TitleCase::fromUpperCase($source['name'])], fn (string $part): bool => $part !== '')),
                $this->money($source['income']),
                $this->money($source['expense']),
            ], $sources),
            ['label' => 'TOTALES', 'values' => [
                $this->money(array_sum(array_column($sources, 'income'))),
                $this->money(array_sum(array_column($sources, 'expense'))),
            ]],
            keepAfter: $this->showsJustification() ? 10.0 : $this->signaturesHeight(count($this->modification->signatories)),
        );
    }

    /**
     * Whether the modification was saved with unbalanced sources and a
     * reason, which then goes under the source control table.
     */
    private function showsJustification(): bool
    {
        return $this->modification->sourcesJustification !== '' && $this->modification->hasUnbalancedSources();
    }

    private function justificationRow(): void
    {
        if (! $this->showsJustification()) {
            return;
        }
        $this->Ln(1);
        $labelWidth = 42.0;
        $this->fieldRow([[
            'label' => 'Motivo fuentes descuadradas',
            'value' => $this->modification->sourcesJustification,
            'labelWidth' => $labelWidth,
            'valueWidth' => $this->contentWidth() - $labelWidth,
        ]], keepAfter: $this->signaturesHeight(count($this->modification->signatories)));
    }

    /**
     * @return list<array{label: string, width: float, align: string}>
     */
    private function amountColumns(): array
    {
        $transfer = $this->modification->isTransfer();

        return [
            ['label' => $transfer ? 'Crédito' : 'Ingreso', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
            ['label' => $transfer ? 'Contracrédito' : 'Gasto', 'width' => self::AMOUNT_WIDTH, 'align' => 'R'],
        ];
    }
}
