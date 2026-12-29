<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\Chip\RangoChip;
use Modules\Contabilidad\Chip\Razonabilidad\RazonabilidadCalculator;
use Modules\Contabilidad\Chip\Razonabilidad\RazonabilidadLine;
use Modules\Contabilidad\Chip\RedContable;
use Modules\Contabilidad\Chip\ValidacionSpreadsheet;

/**
 * Informes > Contabilidad > CHIP > Razonabilidad del saldo. Replaces
 * cont-razonabilidadsaldo.php; it writes nothing.
 */
class RazonabilidadChipController extends Controller
{
    use PeriodoReporteChip;

    public function index(): void
    {
        $this->renderReport('razonabilidad', 'Razonabilidad del saldo', 'razonabilidad', ['excel' => 'Exportar Excel']);
    }

    /**
     * POST vigencia, periodo. `from` and `to` are the dates the auxiliar de cuenta takes.
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(function (): array {
            $range = $this->range();
            $dmy = static fn (string $date): string => implode('/', array_reverse(explode('-', $date)));

            return ['lines' => self::forScreen($this->calculate($range)), 'from' => $dmy($range->from()), 'to' => $dmy($range->to())];
        });
    }

    public function excel(): void
    {
        $range = $this->rangeOrStop();
        /* As the legacy Excel: the opening balance, not the closing one the screen shows. */
        $rows = array_map(static fn (RazonabilidadLine $line): array => [
            'account' => $line->account,
            'name' => $line->name,
            'opening' => $line->opening,
            'chip' => $line->chip,
        ], $this->orStop(fn () => $this->calculate($range)));

        $this->download((new ValidacionSpreadsheet($range, $rows))->build(), ValidacionSpreadsheet::FILE_NAME);
    }

    /**
     * @return list<RazonabilidadLine>
     */
    private function calculate(RangoChip $range): array
    {
        return (new RazonabilidadCalculator(Database::connection(), RedContable::all()))->calculate($range);
    }
}
