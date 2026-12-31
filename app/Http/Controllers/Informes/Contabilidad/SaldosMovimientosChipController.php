<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use App\Pdf\Issuer;
use App\Storage\Branding;
use Modules\Contabilidad\BalancePrueba\BalancePruebaLine;
use Modules\Contabilidad\BalancePrueba\BalancePruebaPdf;
use Modules\Contabilidad\BalancePrueba\BalancePruebaReport;
use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\PlanCuentas;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\RedContable;
use Modules\Contabilidad\Chip\SaldosMovimientos\ArchivoSaldosMovimientos;
use Modules\Contabilidad\Chip\SaldosMovimientos\Clasificacion;
use Modules\Contabilidad\Chip\SaldosMovimientos\SaldosMovimientosCalculator;
use Modules\Contabilidad\Chip\SaldosMovimientos\SaldosMovimientosLine;
use Modules\Contabilidad\Chip\SaldosMovimientos\SaldosMovimientosResult;

/**
 * Informes > Contabilidad > CHIP > CGN2005_001 Saldos y movimientos. Replaces
 * cont-consolidarbalances.php and excel-saldos-movimientos.php. Only
 * "Clasificar y guardar" writes.
 */
class SaldosMovimientosChipController extends Controller
{
    use PeriodoReporteChip;

    public function index(): void
    {
        $this->reportScreen('CGN2005_001 Saldos y movimientos', 'saldos-movimientos', 'saldos_movimientos.js', ['pdf', 'excel', 'csv', ['key' => 'txt', 'label' => 'Exportar TXT', 'icon' => 'document']]);
    }

    /**
     * POST vigencia, periodo: the computed balance and the saved one.
     */
    public function getReporte(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(function (): array {
            $range = $this->range();
            $balance = $this->calculate($range);

            return ['lines' => self::forScreen($balance->lines), 'totals' => array_map(self::cents(...), $balance->totals), 'canSave' => $this->can('w')] + $this->savedRows($range);
        });
    }

    /**
     * POST vigencia, periodo: computes the balance again and saves it as the period's.
     */
    public function guardar(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(function (): array {
            $db = Database::connection();
            $range = $this->range();
            $result = (new Clasificacion($db))->save($range, $this->calculate($range), EntidadChip::current($db), self::now(), $this->audit());

            return [
                'msg' => "Se guardaron {$result['inserted']} cuentas".($result['rejected'] ? "; {$result['rejected']} repetidas no se guardaron." : '.'),
            ] + $this->savedRows($range);
        });
    }

    public function excel(): void
    {
        $this->download($this->archivo()->spreadsheet(), ArchivoSaldosMovimientos::EXCEL_NAME);
    }

    public function csv(): void
    {
        $archivo = $this->archivo();

        $this->downloadText($archivo->csv(), $archivo->csvName((string) ($_SESSION['usuario'] ?? '')));
    }

    public function txt(): void
    {
        $this->downloadText($this->archivo()->txt(), ArchivoSaldosMovimientos::TXT_NAME);
    }

    public function pdf(): void
    {
        $range = $this->rangeOrStop();
        $balance = $this->orStop(fn () => $this->calculate($range));
        $report = new BalancePruebaReport(
            '',
            '',
            '',
            '',
            '',
            array_map(static fn (SaldosMovimientosLine $line): BalancePruebaLine => new BalancePruebaLine(
                $line->account,
                $line->name,
                round($line->opening, 2),
                round($line->debits, 2),
                round($line->credits, 2),
                round($line->closing, 2),
            ), $balance->lines),
            $balance->totals['opening'],
            $balance->totals['debits'],
            $balance->totals['credits'],
            $balance->totals['closing'],
        );

        (new BalancePruebaPdf(
            Issuer::current(Database::mysqli()),
            $report,
            Branding::logoPath(),
            (string) ($_SESSION['nickusu'] ?? ''),
            (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            self::now()->format('d/m/Y H:i'),
        ))->build()->render()->Output(BalancePruebaPdf::FILE_NAME, 'I');
        die();
    }

    /** The files of the saved balance, with "Reglas CHIP" as posted in `reglas`. */
    private function archivo(): ArchivoSaldosMovimientos
    {
        $db = Database::connection();
        $range = $this->rangeOrStop();
        $saved = (new Clasificacion($db))->saved($range);
        if ($saved === []) {
            $this->stop('Primero clasifique y guarde el balance del periodo.');
        }

        return new ArchivoSaldosMovimientos($range, EntidadChip::current($db), $saved, self::text('reglas') === '1');
    }

    /**
     * @return array{saved: list<array<string, string|bool|null>>, savedTotals: array<string, float>}
     */
    private function savedRows(RangoChip $range): array
    {
        $db = Database::connection();
        $plan = new PlanCuentas($db);
        $totals = ['opening' => 0.0, 'debits' => 0.0, 'credits' => 0.0, 'closing' => 0.0];
        $rows = [];
        foreach ((new Clasificacion($db))->saved($range) as $row) {
            $isDetail = strlen($row['account']) === 6;
            if ($isDetail) {
                foreach (array_keys($totals) as $column) {
                    $totals[$column] += (float) $row[$column];
                }
            }
            $rows[] = $row + [
                'name' => $plan->name($row['account']),
                'current' => $isDetail ? Clasificacion::isCurrent($row['account']) : null,
            ];
        }

        return ['saved' => $rows, 'savedTotals' => array_map(self::cents(...), $totals)];
    }

    private function calculate(RangoChip $range): SaldosMovimientosResult
    {
        return (new SaldosMovimientosCalculator(Database::connection(), RedContable::consolidation()))->calculate($range);
    }
}
