<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\RedContable;
use Modules\Contabilidad\Chip\ValidacionSpreadsheet;
use Modules\Contabilidad\Chip\ValidarSaldos\ValidarSaldosCalculator;
use Modules\Contabilidad\Chip\ValidarSaldos\ValidarSaldosLine;
use Modules\Contabilidad\Chip\ValidarSaldos\ValidarSaldosPdf;
use Modules\Contabilidad\Chip\ValidarSaldos\ValidarSaldosResult;

/**
 * Informes > Contabilidad > CHIP > Validar saldos. Replaces
 * cont-validarsaldos.php and pdfvalidarchip.php; it writes nothing.
 */
class ValidarSaldosChipController extends Controller
{
    use PeriodoReporteChip;

    public function index(): void
    {
        $this->renderReport('validar-saldos', 'Validar saldos', 'validar-saldos', ['pdf' => 'Exportar PDF', 'excel' => 'Exportar Excel'], later: 1);
    }

    /**
     * POST vigencia, periodo.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(function (): array {
            $result = $this->calculate($this->range());

            return [
                'lines' => self::forScreen($result->lines),
                'totalOpening' => self::cents($result->totalOpening),
                'chipPeriod' => RangoChip::quarterName($result->chipQuarter).' '.$result->chipYear,
            ];
        });
    }

    public function excel(): void
    {
        $range = $this->rangeOrStop();
        $rows = array_map(static fn (ValidarSaldosLine $line): array => [
            'account' => $line->account,
            'name' => $line->name,
            'opening' => $line->opening,
            'chip' => $line->chip,
        ], $this->orStop(fn () => $this->calculate($range))->lines);

        $this->download((new ValidacionSpreadsheet($range, $rows))->build(), ValidacionSpreadsheet::FILE_NAME);
    }

    public function pdf(): void
    {
        $range = $this->rangeOrStop();

        $result = $this->orStop(fn () => $this->calculate($range));

        (new ValidarSaldosPdf(
            Issuer::current(Database::mysqli()),
            $range,
            $result,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            self::now()->format('d/m/Y H:i'),
        ))->build()->render()->Output(ValidarSaldosPdf::FILE_NAME, 'I');
        die();
    }

    private function calculate(RangoChip $range): ValidarSaldosResult
    {
        return (new ValidarSaldosCalculator(Database::connection(), RedContable::consolidation()))->calculate($range);
    }
}
