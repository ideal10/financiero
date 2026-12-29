<?php

declare(strict_types=1);

namespace Tests\Unit\Pdf;

use App\Pdf\Issuer;
use App\Pdf\IssuerHeading;
use PHPUnit\Framework\TestCase;
use TCPDF;

final class IssuerHeadingTest extends TestCase
{
    public function test_a_name_that_fits_keeps_one_line_at_its_size(): void
    {
        $this->assertSame([['MUNICIPIO DE CUBARRAL', 12.5, 7.0, 12.0]], $this->print('Municipio de Cubarral'));
    }

    public function test_a_long_name_takes_two_smaller_lines_in_the_same_box(): void
    {
        $this->assertSame([
            ['INSTITUTO MUNICIPAL DE DEPORTE, RECREACIÓN,', 12.5, 3.5, 9.6],
            ['CULTURA Y TURISMO DE PUERTO LÓPEZ', 16.0, 3.5, 9.6],
        ], $this->print('Instituto Municipal de Deporte, Recreación, Cultura y Turismo de Puerto López'));
    }

    /**
     * @return list<array{string, float, float, float}> text, top, height and font size of each line
     */
    private function print(string $name): array
    {
        $pdf = new class () extends TCPDF {
            /** @var list<array{string, float, float, float}> */
            public array $cells = [];

            public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '', $stretch = 0, $ignore_min_height = false, $calign = 'T', $valign = 'M')
            {
                $this->cells[] = [(string) $txt, round($this->GetY(), 2), (float) $h, round($this->getFontSizePt(), 2)];
                parent::Cell($w, $h, $txt, $border, $ln, $align, $fill, $link, $stretch, $ignore_min_height, $calign, $valign);
            }
        };
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        $pdf->SetFont('helvetica', 'B', 12);
        $pdf->cells = [];

        IssuerHeading::print($pdf, new Issuer($name, '1'), 44, 12.5, 104, 7);

        $this->assertEqualsWithDelta(12.0, $pdf->getFontSizePt(), 0.001, 'the font size is left as it was');

        return $pdf->cells;
    }
}
