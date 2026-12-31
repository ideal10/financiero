<?php

declare(strict_types=1);

namespace Modules\Contabilidad\CierreCostos;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\CuentasParametro;
use Modules\Contabilidad\EntradaParametro;
use Modules\Contabilidad\InvalidParametro;

/**
 * Lee y guarda qué cuentas de costos se cierran, contra cuál y a dónde pasa el
 * resultado (`contparametroscierrecostos`), con su auditoría
 * (docs/es/contabilidad/parametros-cierre-costos.md). Las usa
 * CierreCostosCalculator.
 */
final readonly class ParametrosCierreCostos
{
    private const string FUNCION = 'Parámetros de cierre de costos';

    private const string CLASE_COSTOS_PRODUCCION = '7';

    private const string CLASE_COSTOS_VENTAS = '6';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Con el nombre de cada cuenta, como las lee el formulario.
     *
     * @return list<array{cerrar: array{code: string, name: string}, cierre: array{code: string, name: string}, traslado: array{code: string, name: string}}>
     */
    public function formulario(): array
    {
        $filas = $this->todas();
        $cuenta = (new CuentasParametro($this->db))->conNombre(array_merge(...array_map(self::celdas(...), array_values($filas))));

        return array_map(static fn (ParametroCierreCostos $fila): array => [
            'cerrar' => $cuenta($fila->accountToClose), 'cierre' => $cuenta($fila->closingAccount), 'traslado' => $cuenta($fila->transferAccount),
        ], array_values($filas));
    }

    /**
     * Las filas que ya estaban no se revisan, para que una con cuentas que no
     * están en el plan no impida corregir otra.
     *
     * @param  array<string, mixed>  $entrada  filas, una lista en JSON de {cerrar, cierre, traslado}
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function guardar(array $entrada, AuditContext $auditoria): bool
    {
        $nuevas = self::leer($entrada);

        return $this->db->transaction(function () use ($nuevas, $auditoria): bool {
            $this->db->table('contparametroscierrecostos')->lockForUpdate()->get();
            $antes = $this->todas();
            $eliminadas = array_diff_key($antes, $nuevas);
            $agregadas = array_diff_key($nuevas, $antes);
            if ($eliminadas === [] && $agregadas === []) {
                return false;
            }

            foreach ($agregadas as $clave => $fila) {
                $this->validar($fila, array_diff_key($nuevas, [$clave => true]));
            }
            foreach ($eliminadas as $fila) {
                $this->db->table('contparametroscierrecostos')->where(self::columnas($fila))->delete();
            }
            foreach ($agregadas as $fila) {
                $this->db->table('contparametroscierrecostos')->insert(self::columnas($fila));
            }
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, AuditAction::Edit, self::FUNCION, '', AuditDetail::changes(
                [],
                [],
                [],
                ['Cuenta a cerrar', 'Cuenta de cierre', 'Cuenta de traslado'],
                array_map(self::celdas(...), array_values($antes)),
                array_map(self::celdas(...), array_values($nuevas)),
            )));

            return true;
        });
    }

    /**
     * @return array<string, ParametroCierreCostos>
     */
    private function todas(): array
    {
        $filas = [];
        foreach ($this->db->table('contparametroscierrecostos')->orderBy('cuentacerrar')->orderBy('cuentacierre')->orderBy('cuentatras')->get() as $fila) {
            $parametro = new ParametroCierreCostos((string) $fila->cuentacerrar, (string) $fila->cuentacierre, (string) $fila->cuentatras);
            $filas[self::clave($parametro)] = $parametro;
        }

        return $filas;
    }

    /**
     * @param  array<string, mixed>  $entrada
     * @return array<string, ParametroCierreCostos>
     */
    private static function leer(array $entrada): array
    {
        $filas = [];
        foreach ((new EntradaParametro($entrada))->filas('filas') as $fila) {
            $parametro = new ParametroCierreCostos($fila->texto('cerrar'), $fila->texto('cierre'), $fila->texto('traslado'));
            if (in_array('', self::celdas($parametro), true)) {
                throw new InvalidParametro('Complete cada fila o quítela.', 'filas');
            }
            if (isset($filas[self::clave($parametro)])) {
                throw new InvalidParametro("La fila de la cuenta {$parametro->accountToClose} está repetida.", 'filas');
            }
            $filas[self::clave($parametro)] = $parametro;
        }

        return $filas;
    }

    /**
     * El cierre toma todas las cuentas que empiezan por la que se cierra: si dos
     * filas las comparten, se cerrarían dos veces.
     *
     * @param  array<string, ParametroCierreCostos>  $otras
     *
     * @throws InvalidParametro
     */
    private function validar(ParametroCierreCostos $fila, array $otras): void
    {
        $plan = new CuentasParametro($this->db);
        $plan->exigir($fila->accountToClose, 'filas', auxiliar: false, clase: self::CLASE_COSTOS_PRODUCCION);
        $plan->exigir($fila->closingAccount, 'filas', clase: self::CLASE_COSTOS_PRODUCCION);
        $plan->exigir($fila->transferAccount, 'filas', clase: self::CLASE_COSTOS_VENTAS);

        foreach ($otras as $otra) {
            if (str_starts_with($otra->accountToClose, $fila->accountToClose) || ($otra->accountToClose !== '' && str_starts_with($fila->accountToClose, $otra->accountToClose))) {
                throw new InvalidParametro("Las cuentas {$fila->accountToClose} y {$otra->accountToClose} se cerrarían dos veces: una contiene a la otra.", 'filas');
            }
        }
    }

    private static function clave(ParametroCierreCostos $fila): string
    {
        return implode('|', self::celdas($fila));
    }

    /**
     * @return array{string, string, string}
     */
    private static function celdas(ParametroCierreCostos $fila): array
    {
        return [$fila->accountToClose, $fila->closingAccount, $fila->transferAccount];
    }

    /**
     * @return array{cuentacerrar: string, cuentacierre: string, cuentatras: string}
     */
    private static function columnas(ParametroCierreCostos $fila): array
    {
        return ['cuentacerrar' => $fila->accountToClose, 'cuentacierre' => $fila->closingAccount, 'cuentatras' => $fila->transferAccount];
    }
}
