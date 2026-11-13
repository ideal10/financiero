<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Chart;
use BarPlot;
use Graph;
use mitoteam\jpgraph\MtJpGraph;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Builds the consumption bar chart of the facturapdf*.php service invoices.
 */
final class ChartTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        MtJpGraph::load('bar');
    }

    /**
     * @return array<string, array{list<int|float|string>}>
     */
    public static function consumptions(): array
    {
        return [
            'readings from the database as strings' => [['12', '15', '0', '8', '22', '30', '18']],
            'no consumption at all' => [[0, 0, 0, 0, 0, 0, 0]],
            'decimals, a gap and a value over the top tick' => [[5.5, 10, '', 3, 48, 1, 62]],
        ];
    }

    /**
     * @param  list<int|float|string>  $consumptions
     */
    #[DataProvider('consumptions')]
    public function test_the_invoice_chart_renders_as_a_jpeg_tcpdf_source(array $consumptions): void
    {
        $warnings = [];
        set_error_handler(function (int $level, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });

        try {
            $source = Chart::tcpdfImageSource($this->invoiceChart($consumptions));
        } finally {
            restore_error_handler();
        }

        $this->assertSame([], $warnings);
        $this->assertStringStartsWith('@', $source);

        $size = getimagesizefromstring((string) base64_decode(substr($source, 1), true));
        $this->assertNotFalse($size);
        $this->assertSame([350, 220, IMAGETYPE_JPEG], [$size[0], $size[1], $size[2]]);
    }

    /**
     * Same settings as the "cuadro 7" block of the invoices.
     *
     * @param  list<int|float|string>  $consumptions
     */
    private function invoiceChart(array $consumptions): Graph
    {
        $graph = new Graph(350, 220, 'auto');
        $graph->SetScale('textlin');
        $graph->yaxis->SetTickPositions([0, 1, 5, 10, 15, 20, 25, 30, 35, 40, 45, 50], [2.5, 7.5, 12.5, 17.5, 22.5, 27.5, 32.5, 37.5, 42.5, 47.5]);
        $graph->SetBox(false);
        $graph->ygrid->SetFill(false);
        $graph->xaxis->SetTickLabels(['ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN', 'JUL']);
        $graph->yaxis->HideLine(false);
        $graph->yaxis->HideTicks(false, false);

        $plot = new BarPlot($consumptions);
        $graph->Add($plot);
        $plot->SetColor('#F6FDFF');
        $plot->SetFillGradient('#4B0082', 'white', GRAD_LEFT_REFLECTION);
        $plot->SetWidth(35);

        return $graph;
    }
}
