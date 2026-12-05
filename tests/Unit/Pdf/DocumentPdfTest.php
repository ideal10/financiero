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
        $this->assertLessThan(120.0, $pdf->signatureCardTop);
    }

    public function test_a_document_can_keep_larger_signatures_at_the_foot(): void
    {
        $pdf = new FootSignedTablePdf(new Issuer('Municipio', '1'));

        $pdf->renderTable(2, 1);

        $this->assertSame(1, $pdf->getNumPages());
        $this->assertEqualsWithDelta($pdf->getPageHeight() - $pdf->getBreakMargin() - 34.0, $pdf->signatureCardTop, 0.01);
        $this->assertEqualsWithDelta(34.0, $pdf->signatureCardHeight, 0.01);
    }
}

/**
 * A table of rows with a totals row, followed by signatures, recording the
 * page each ended on and where the signature card was drawn.
 */
class SignedTablePdf extends DocumentPdf
{
    public int $totalsPage = 0;

    public int $signaturesPage = 0;

    public float $signatureCardTop = 0.0;

    public float $signatureCardHeight = 0.0;

    private bool $signing = false;

    /**
     * Records the card's outline, the tallest rounded rectangle drawn while
     * signing.
     *
     * @param  float  $x
     * @param  float  $y
     * @param  float  $w
     * @param  float  $h
     * @param  float  $r
     * @param  string  $round_corner
     * @param  string  $style
     * @param  array<mixed>  $border_style
     * @param  array<mixed>  $fill_color
     */
    public function RoundedRect($x, $y, $w, $h, $r, $round_corner = '1111', $style = '', $border_style = [], $fill_color = []): void
    {
        if ($this->signing && $h > $this->signatureCardHeight) {
            $this->signatureCardTop = (float) $y;
            $this->signatureCardHeight = (float) $h;
        }

        parent::RoundedRect($x, $y, $w, $h, $r, $round_corner, $style, $border_style, $fill_color);
    }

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

        $this->signing = true;
        $this->signatures($signatories);
        $this->signing = false;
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

/**
 * The same document with larger signature cards kept at the foot.
 */
final class FootSignedTablePdf extends SignedTablePdf
{
    protected const float SIGNATURE_HEIGHT = 34.0;

    protected const bool SIGNATURES_AT_FOOT = true;
}
