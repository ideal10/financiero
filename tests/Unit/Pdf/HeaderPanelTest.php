<?php

declare(strict_types=1);

namespace Tests\Unit\Pdf;

use App\Pdf\HeaderPanel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TCPDF;

final class HeaderPanelTest extends TestCase
{
    /**
     * @param  array<string, string>  $fields
     * @param  list<float>  $rules
     */
    #[DataProvider('panels')]
    public function test_it_outlines_the_panel_and_rules_its_rows_without_a_fill(array $fields, array $rules): void
    {
        $pdf = $this->print($fields);

        $this->assertSame([[152.0, 12.0, 54.0, 23.0, 'D']], $pdf->boxes);
        $this->assertSame($rules, $pdf->rules);
    }

    /**
     * @return array<string, array{array<string, string>, list<float>}>
     */
    public static function panels(): array
    {
        return [
            'three fields' => [['No.' => '1', 'Fecha' => '04/01/2027', 'Vigencia' => '2027'], [19.67, 27.33]],
            'two fields share the height' => [['No.' => '1', 'Fecha' => '04/01/2027'], [23.5]],
            'one field' => [['No.' => '1'], []],
            'no fields' => [[], []],
        ];
    }

    public function test_it_prints_every_label_in_capitals_with_its_value(): void
    {
        $this->assertSame(['NÚMERO', '1', 'FECHA', '04/01/2027'], $this->print(['Número' => '1', 'Fecha' => '04/01/2027'])->texts);
    }

    public function test_a_long_label_takes_room_from_its_value_instead_of_running_into_it(): void
    {
        [$label, $value] = $this->print(['Ordenado por' => 'Tipo de comprobante ascendente'])->widths;

        $this->assertGreaterThan(18.0, $label);
        $this->assertEqualsWithDelta(50.0, $label + $value, 0.001);
    }

    public function test_it_leaves_the_line_width_as_it_was(): void
    {
        $this->assertEqualsWithDelta(0.3, $this->print(['No.' => '1'])->GetLineWidth(), 0.001);
    }

    /**
     * @param  array<string, string>  $fields
     */
    private function print(array $fields): RecordingPdf
    {
        $pdf = new RecordingPdf('P', 'mm', 'LETTER');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->AddPage();
        $pdf->SetLineWidth(0.3);

        HeaderPanel::print($pdf, $fields, 152.0, 54.0);

        return $pdf;
    }
}

/** Records the boxes, the rules and the texts drawn. */
class RecordingPdf extends TCPDF
{
    /** @var list<array{float, float, float, float, string}> */
    public array $boxes = [];

    /** @var list<float> */
    public array $rules = [];

    /** @var list<string> */
    public array $texts = [];

    /** @var list<float> */
    public array $widths = [];

    public function RoundedRect($x, $y, $w, $h, $r, $round_corner = '1111', $style = '', $border_style = [], $fill_color = []): void
    {
        $this->boxes[] = [(float) $x, (float) $y, (float) $w, (float) $h, (string) $style];
        parent::RoundedRect($x, $y, $w, $h, $r, $round_corner, $style, $border_style, $fill_color);
    }

    public function Line($x1, $y1, $x2, $y2, $style = []): void
    {
        $this->rules[] = round((float) $y1, 2);
        parent::Line($x1, $y1, $x2, $y2, $style);
    }

    public function Cell($w, $h = 0, $txt = '', $border = 0, $ln = 0, $align = '', $fill = false, $link = '', $stretch = 0, $ignore_min_height = false, $calign = 'T', $valign = 'M')
    {
        $this->texts[] = (string) $txt;
        $this->widths[] = (float) $w;
        parent::Cell($w, $h, $txt, $border, $ln, $align, $fill, $link, $stretch, $ignore_min_height, $calign, $valign);
    }
}
