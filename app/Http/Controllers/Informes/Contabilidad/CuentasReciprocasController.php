<?php

namespace App\Http\Controllers\Informes\Contabilidad;

use App\Database;
use App\Http\Controllers\Controller;
use Modules\Contabilidad\Chip\CuentasReciprocas\CuentasReciprocas;
use Modules\Contabilidad\Chip\InvalidChip;

/**
 * Informes > Contabilidad > CHIP > Marcar cuentas entidad recíproca. Replaces
 * cont-marcarcuentasreciprocas.php and its search windows.
 */
class CuentasReciprocasController extends Controller
{
    use PantallaChip;

    public function index(): void
    {
        $this->requirePermission('r');

        $url = URL.self::BASE_URL.'/cuentas-reciprocas';
        $this->render('cuentas-reciprocas', 'Marcar cuentas entidad recíproca', 'Editar', 1, [
            'js' => 'Informes/Contabilidad/chip_cuentas_reciprocas.js',
            'puede_guardar' => $this->can('u'),
            'botones' => [
                'guardar' => ['mostrar' => $this->can('u'), 'funcion' => 'guardar()'],
                'duplicar_ventana' => ['mostrar' => true, 'url' => $url],
                'atras' => ['mostrar' => true, 'url' => URL.self::BASE_URL],
            ],
        ]);
    }

    public function getDatos(): void
    {
        $this->requirePermission('r', json: true);

        $accounts = $this->cuentas();
        $this->respond(['status' => true, 'lineas' => $accounts->lines(), 'cuentas' => $accounts->accounts(), 'entidades' => $accounts->entities()]);
    }

    /**
     * POST cuenta, entidad: the names shown while they are typed.
     */
    public function getNombres(): void
    {
        $this->requirePermission('r', json: true);

        $accounts = $this->cuentas();
        $this->respond(['status' => true, 'cuenta' => $accounts->typedAccountName(self::text('cuenta')), 'entidad' => $accounts->typedEntityName(self::text('entidad'))]);
    }

    /**
     * POST lineas: a JSON list of {account, entity, value}.
     */
    public function guardar(): void
    {
        $this->requirePermission('u', json: true);

        $this->save(function (): array {
            $lines = json_decode(self::text('lineas'), true);
            if (! is_array($lines)) {
                throw new InvalidChip('No llegaron las cuentas.');
            }
            $text = static fn (mixed $line, string $key): string => is_array($line) && is_scalar($line[$key] ?? null) ? (string) $line[$key] : '';
            $this->cuentas()->save(array_map(static fn (mixed $line): array => [
                'account' => $text($line, 'account'),
                'entity' => $text($line, 'entity'),
                'value' => $text($line, 'value'),
            ], array_values($lines)), $this->audit());

            return ['msg' => 'Se guardaron las cuentas recíprocas.'];
        });
    }

    private function cuentas(): CuentasReciprocas
    {
        return new CuentasReciprocas(Database::connection());
    }
}
