<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\Chip\EntidadChip;
use Modules\Contabilidad\Chip\InvalidChip;
use Modules\Contabilidad\Chip\ValidarCuentas\ValidacionCuentas;
use Modules\Contabilidad\VariacionesRelativas\PeriodoChip;
use Modules\Contabilidad\VigenciaUsuario;

/**
 * Informes > Contabilidad > CHIP > Validar cuentas CGN. Replaces
 * cont-validarcuentaschip.php; it writes nothing.
 */
class ValidarCuentasChipController extends Controller
{
    use PantallaChip;

    public function index(): void
    {
        $this->requirePermission('r');

        $db = Database::connection();
        $entity = EntidadChip::current($db);
        $year = (int) ((new VigenciaUsuario(Database::mysqli()))->of((string) ($_SESSION['cedulausu'] ?? '')) ?: self::now()->format('Y'));
        $this->render('validar-cuentas', 'Validar cuentas CGN', 'Reporte', 1, [
            'js' => 'Informes/Contabilidad/chip_validar_cuentas.js',
            'entidad' => ['nit' => $entity->nit, 'name' => $entity->name, 'code' => $entity->code],
            'vigencias' => range($year, $year - 2),
            'periodos' => array_map(static fn (PeriodoChip $period): array => $period->toArray(), PeriodoChip::active($db)),
            'botones' => [
                'nuevo' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'/validar-cuentas'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => URL.self::BASE_URL.'/validar-cuentas'],
                'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
            ],
        ]);
    }

    /**
     * POST vigencia, periodo (id of chip_periodos).
     */
    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $this->save(function (): array {
            $db = Database::connection();
            $period = PeriodoChip::activeById($db, (int) self::text('periodo'));
            if (preg_match('/^(19|20)\d{2}$/', self::text('vigencia')) !== 1 || $period === null || ! $period->hasValidMonths()) {
                throw new InvalidChip('Seleccione la vigencia y el periodo.');
            }

            $result = (new ValidacionCuentas($db))->of((int) self::text('vigencia'), $period);

            return [
                'lines' => array_map(self::cents(...), $result['lines']),
                'totals' => self::cents($result['totals']),
                'missing' => $result['missing'],
            ];
        });
    }

    /**
     * The amounts rounded as the legacy number_format() rounded them: the
     * browser rounds some half cents the other way.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private static function cents(array $row): array
    {
        foreach (['opening', 'debit', 'credit', 'closing'] as $column) {
            $row[$column] = round($row[$column], 2) + 0.0;
        }

        return $row;
    }
}
