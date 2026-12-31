<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\Reciprocas\ArchivoReciprocas;
use Modules\Contabilidad\Chip\Reciprocas\ReciprocasCalculator;
use Modules\Contabilidad\Chip\Reciprocas\ReciprocasSpreadsheet;
use Modules\Contabilidad\Chip\RedContable;

/**
 * Informes > Contabilidad > CHIP > CGN2005_002 Operaciones recíprocas,
 * automáticas and acumuladas (the route's {variante}). Replaces
 * cont-operacionesReciprocas.php, cont-operacionesReciprocasAcumuladas.php and
 * contabilidad_vue/operacion_reciproca/; it writes nothing.
 */
class ReciprocasChipController extends Controller
{
    use PeriodoReporteChip;

    private const string ACCUMULATED = 'reciprocas-acumuladas';

    public function index(string $variante): void
    {
        $title = 'CGN2005_002 Operaciones recíprocas '.($variante === self::ACCUMULATED ? 'acumuladas' : 'automáticas');
        $this->reportScreen($title, $variante, 'reciprocas.js', ['excel', ['key' => 'csv', 'label' => 'Exportar CGN', 'icon' => 'csv']]);
    }

    /**
     * POST vigencia, periodo.
     */
    public function getReporte(string $variante): void
    {
        $this->requirePermission('r', json: true);

        $this->save(fn (): array => $this->calculate($variante, $this->range()));
    }

    public function excel(string $variante): void
    {
        $range = $this->rangeOrStop();
        $report = $this->orStop(fn () => $this->calculate($variante, $range));

        $this->download((new ReciprocasSpreadsheet($report))->build(), ReciprocasSpreadsheet::FILE_NAME);
    }

    public function txt(string $variante): void
    {
        $range = $this->rangeOrStop();
        $archivo = new ArchivoReciprocas($range, EntidadChip::current(Database::connection()), $this->orStop(fn () => $this->calculate($variante, $range))['data']);
        if (! $archivo->hasDetail()) {
            $this->stop('El informe del periodo no tiene cuentas a seis dígitos para reportar.');
        }

        $this->downloadText($archivo->txt(), ArchivoReciprocas::FILE_NAME);
    }

    /**
     * @return array{data: list<array<string, mixed>>, total: int}
     */
    private function calculate(string $variante, RangoChip $range): array
    {
        $isAccumulated = $variante === self::ACCUMULATED;

        return (new ReciprocasCalculator(Database::connection(), $isAccumulated ? RedContable::all() : RedContable::consolidation(), $isAccumulated))->calculate($range);
    }
}
