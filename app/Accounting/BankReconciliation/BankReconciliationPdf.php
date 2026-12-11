<?php

declare(strict_types=1);

namespace App\Accounting\BankReconciliation;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;

/**
 * The PDF of the Informe Conciliación screen on landscape pages: the rows the
 * screen shows, numbered, with their amounts and status, under the period of
 * the screen's date filters (the legacy pdfreporteconciliacion.php printed
 * the same columns).
 *
 *     $pdf = new BankReconciliationPdf($issuer, $lines, '01/10/2026', '31/10/2026', '11/12/2026', Branding::logoPath(), 'jdoe', '10.0.0.1');
 *     $pdf->render()->Output('reporte_conciliacion.pdf', 'I');
 */
final class BankReconciliationPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    /**
     * @param  list<BankReconciliationLine>  $lines
     * @param  string  $dateFrom  as the header prints it (d/m/Y)
     * @param  string  $dateTo  as the header prints it (d/m/Y)
     * @param  string  $printedOn  d/m/Y
     */
    public function __construct(
        Issuer $issuer,
        private readonly array $lines,
        private readonly string $dateFrom,
        private readonly string $dateTo,
        private readonly string $printedOn,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);

        $this->SetTitle('Reporte conciliación');
        $this->SetSubject('Contabilidad');
    }

    public function render(): self
    {
        $this->AddPage();
        $this->table(
            [
                ['label' => 'Item', 'width' => 12.0, 'align' => 'C'],
                ['label' => 'Cuenta cont.', 'width' => 24.0, 'align' => 'C'],
                ['label' => 'Banco', 'width' => $this->contentWidth() - 186.0, 'align' => 'L'],
                ['label' => 'Saldo extracto', 'width' => 31.0, 'align' => 'R'],
                ['label' => 'Saldo extracto calc', 'width' => 31.0, 'align' => 'R'],
                ['label' => 'Diferencia', 'width' => 31.0, 'align' => 'R'],
                ['label' => 'Saldo libros', 'width' => 31.0, 'align' => 'R'],
                ['label' => 'Estado', 'width' => 26.0, 'align' => 'C'],
            ],
            array_map(fn (int $index, BankReconciliationLine $line): array => [
                (string) ($index + 1),
                $line->account,
                $line->bankName,
                BankReconciliationLine::money($line->statementBalance),
                BankReconciliationLine::money($line->calculatedBalance),
                BankReconciliationLine::money($line->difference),
                BankReconciliationLine::money($line->bookBalance),
                $line->status->label(),
            ], array_keys($this->lines), $this->lines),
            null,
            7.0,
        );

        return $this;
    }

    protected function documentTitle(): string
    {
        return "Reporte conciliación {$this->dateFrom} al {$this->dateTo}";
    }

    protected function headerFields(): array
    {
        return [
            'Desde' => $this->dateFrom,
            'Hasta' => $this->dateTo,
            'Impreso' => $this->printedOn,
        ];
    }
}
