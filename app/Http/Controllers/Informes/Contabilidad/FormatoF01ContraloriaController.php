<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\BalancePrueba\BalancePruebaResult;
use Modules\Contabilidad\Contraloria\BalanceContraloria;
use Modules\Contabilidad\Contraloria\Entidad;
use Modules\Contabilidad\Contraloria\FormatoF01\ClasificacionRecorder;
use Modules\Contabilidad\Contraloria\FormatoF01\ClasificacionRepository;
use Modules\Contabilidad\Contraloria\FormatoF01\FilaClasificacion;
use Modules\Contabilidad\Contraloria\FormatoF01\FiltrosF01;
use Modules\Contabilidad\Contraloria\FormatoF01\RedF01;
use Modules\Contabilidad\Contraloria\FormatoF01\TxtF01;
use Modules\Contabilidad\Contraloria\InvalidContraloria;
use Modules\Contabilidad\Contraloria\ReglasBalance;

/**
 * Informes Contraloría > F01 AGR, administración central y regalías. Replaces
 * cont-formatof01-agr-reg.php. See
 * docs/es/contabilidad/informes-contraloria.md.
 */
class FormatoF01ContraloriaController extends Controller
{
    use PantallaContraloria;

    /** The level of the report's accounts (6 digits). */
    private const int LEVEL = 4;

    public function reporte(): void
    {
        $this->requirePermission('r');

        $this->render('f01', 'F01 AGR - Administración central y regalías', 'Reporte', 1, [
            'js' => 'Informes/Contabilidad/contraloria_f01.js',
            'entidad' => Entidad::current(Database::mysqli()),
            'puede_clasificar' => $this->can('w'),
            'botones' => $this->reportButtons('f01-agr') + [
                'pdf' => ['mostrar' => true, 'funcion' => 'exportarPdf()'],
                'csv' => ['mostrar' => true, 'funcion' => 'exportarTxt()', 'nombre' => 'Exportar TXT'],
            ],
        ]);
    }

    /**
     * POST fecha, fecha2.
     */
    public function getReporte(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(function (): array {
            $filters = FiltrosF01::fromInput($_POST);

            return self::balanceJson($this->balance($filters)) + [
                'vigencia' => $filters->year(),
                'periodo' => $filters->period(),
                'guardadas' => (new ClasificacionRecorder(Database::connection()))->saved($filters),
            ];
        });
    }

    /**
     * POST fecha, fecha2: saves the balance as the year's load of the period
     * and answers with it classified.
     */
    public function clasificar(): void
    {
        $this->requirePermission('w', json: true);

        $this->save(function (): array {
            $filters = FiltrosF01::fromInput($_POST);
            (new ClasificacionRecorder(Database::connection()))->save(
                $filters,
                $this->balance($filters),
                Entidad::current(Database::mysqli()),
                self::now()->format('Y-m-d'),
                $this->audit(),
            );

            return ['msg' => 'Cuentas clasificadas.'] + $this->classification($filters);
        });
    }

    /**
     * POST fecha, fecha2, reglas: the file, from the balance of those dates.
     */
    public function txt(): void
    {
        $this->requirePermission('r');

        try {
            $filters = FiltrosF01::fromInput($_POST);
            $rows = (new ClasificacionRepository(Database::mysqli()))->ofBalance($this->balance($filters));
        } catch (InvalidContraloria $e) {
            $this->refuse($e->getMessage());
        }
        if ($rows === []) {
            $this->refuse('No hay cuentas con saldo o movimientos en las fechas.');
        }

        $this->send(TxtF01::build($rows, $filters->chipSigns), 'text/csv; charset=utf-8', TxtF01::fileName($filters));
    }

    /**
     * POST fecha, fecha2.
     */
    public function pdf(): void
    {
        $this->requirePermission('r');

        try {
            $filters = FiltrosF01::fromInput($_POST);
            $balance = $this->balance($filters);
        } catch (InvalidContraloria $e) {
            $this->refuse($e->getMessage());
        }

        $this->balancePdf($balance, '', '', $filters->dateFrom, date('d/m/Y', (int) strtotime($filters->dateTo)));
    }

    /**
     * @throws InvalidContraloria
     */
    private function balance(FiltrosF01 $filters): BalancePruebaResult
    {
        return (new BalanceContraloria(Database::mysqli()))->calculate(
            ReglasBalance::formatoF01(),
            self::LEVEL,
            $filters->dateFrom,
            $filters->dateTo,
            '1',
            '9999999999999',
            RedF01::ledgers(),
            withoutCommas: true,
        );
    }

    /**
     * The saved accounts with the column of the closing balance and the totals
     * of the 6-digit ones.
     *
     * @return array{clasificadas: list<array<string, mixed>>, totales_clasificadas: array<string, string>}
     */
    private function classification(FiltrosF01 $filters): array
    {
        $totals = ['saldo_anterior' => 0.0, 'debitos' => 0.0, 'creditos' => 0.0, 'saldo_final' => 0.0];
        $format = static fn (string|float $value): string => number_format((float) $value, 2);
        $rows = array_map(static function (FilaClasificacion $row) use (&$totals, $format): array {
            if ($row->isDetail()) {
                $totals['saldo_anterior'] += (float) $row->opening;
                $totals['debitos'] += (float) $row->debits;
                $totals['creditos'] += (float) $row->credits;
                $totals['saldo_final'] += (float) $row->closing;
            }

            return [
                'codigo' => $row->code,
                'nombre' => str_replace(',', '', $row->name),
                'detalle' => $row->isDetail(),
                'corriente' => $row->isDetail() ? ($row->isNonCurrent() ? 'No corriente' : 'Corriente') : '',
                'saldo_anterior' => $format($row->opening),
                'debitos' => $format($row->debits),
                'creditos' => $format($row->credits),
                'saldo_final' => $format($row->closing),
            ];
        }, (new ClasificacionRepository(Database::mysqli()))->rows($filters->year(), $filters->period()));

        return ['clasificadas' => $rows, 'totales_clasificadas' => array_map($format, $totals)];
    }
}
