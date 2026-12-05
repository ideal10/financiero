<?php

declare(strict_types=1);

namespace Tests\Unit\Pdf;

use App\Budget\Signatory;
use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use PHPUnit\Framework\TestCase;

final class DocumentPdfTest extends TestCase
{
    public function test_the_signatures_never_sit_alone_on_a_page(): void
    {
        foreach ([1, 2] as $signatoryCount) {
            for ($rowCount = 1; $rowCount <= 60; $rowCount++) {
                $pdf = new SignedTablePdf(new Issuer('Municipio', '1'));

                $pdf->renderTable($rowCount, $signatoryCount);

                $this->assertSame(
                    $pdf->totalsPage,
                    $pdf->signaturesPage,
                    "{$rowCount} rows and {$signatoryCount} signers: the signatures went to a page of their own",
                );
            }
        }
    }

    public function test_the_signatures_follow_the_content_on_its_page(): void
    {
        $pdf = new SignedTablePdf(new Issuer('Municipio', '1'));

        $pdf->renderTable(2, 1);

        $this->assertSame(1, $pdf->getNumPages());
    }
}

/**
 * A table of rows with a totals row, followed by signatures, recording the
 * page each ended on.
 */
final class SignedTablePdf extends DocumentPdf
{
    public int $totalsPage = 0;

    public int $signaturesPage = 0;

    public function renderTable(int $rowCount, int $signatoryCount): void
    {
        $signatories = array_fill(0, $signatoryCount, new Signatory('ANA PÉREZ', 'SECRETARIA DE HACIENDA'));

        $this->AddPage();
        $this->table(
            [
                ['label' => 'Rubro', 'width' => 60.0, 'align' => 'L'],
                ['label' => 'Descripción', 'width' => $this->contentWidth() - 90.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 30.0, 'align' => 'R'],
            ],
            array_fill(0, $rowCount, ['2.1.2.02', str_repeat('Descripción larga del rubro ', 4), '$1,000.00']),
            ['label' => 'TOTAL', 'values' => ['$1,000.00']],
            keepAfter: $this->signaturesHeight($signatoryCount),
        );
        $this->totalsPage = $this->getPage();

        $this->signatures($signatories);
        $this->signaturesPage = $this->getPage();
    }

    protected function documentTitle(): string
    {
        return 'Documento de prueba';
    }

    protected function headerFields(): array
    {
        return ['No.' => '1'];
    }
}
