<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametrosCierre;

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
 * Lee y guarda las cuentas que usan los cierres contables (`dominios`), con su
 * auditoría (docs/es/contabilidad/parametros-cierre.md).
 */
final readonly class CuentasCierre
{
    private const string FUNCION = 'Parámetros de cierre';

    public function __construct(private Connection $db)
    {
    }

    /**
     * Las guardadas, por el nombre de su dominio; vacía la que falta. Si hay
     * varias filas de una, la última: la que toman los cierres.
     *
     * @return array<string, string>
     */
    public function todas(): array
    {
        $cuentas = array_fill_keys(array_column(CuentaCierre::cases(), 'value'), '');
        foreach ($this->db->table('dominios')->whereIn('nombre_dominio', array_keys($cuentas))->get(['nombre_dominio', 'valor_inicial']) as $fila) {
            $cuentas[strtoupper((string) $fila->nombre_dominio)] = trim((string) $fila->valor_inicial);
        }

        return $cuentas;
    }

    /**
     * Con su nombre, como las lee el formulario.
     *
     * @return array<string, array{code: string, name: string}>
     */
    public function formulario(): array
    {
        $cuentas = $this->todas();

        return array_map((new CuentasParametro($this->db))->conNombre(array_values($cuentas)), $cuentas);
    }

    /**
     * Solo revisa y escribe las que cambian, para que una antigua que no está en
     * el plan no impida corregir otra.
     *
     * @param  array<string, mixed>  $entrada  la cuenta de cada dominio; la que no viene no cambia
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function guardar(array $entrada, AuditContext $auditoria): bool
    {
        $campos = new EntradaParametro($entrada);

        return $this->db->transaction(function () use ($entrada, $campos, $auditoria): bool {
            $this->db->table('dominios')->whereIn('nombre_dominio', array_column(CuentaCierre::cases(), 'value'))->lockForUpdate()->get();
            $guardadas = $this->todas();
            $plan = new CuentasParametro($this->db);
            [$antes, $despues] = [[], []];
            foreach (CuentaCierre::cases() as $cuenta) {
                $anterior = $guardadas[$cuenta->value];
                $nueva = $campos->texto($cuenta->value);
                if (! array_key_exists($cuenta->value, $entrada) || $nueva === $anterior) {
                    continue;
                }
                if ($nueva !== '') {
                    $plan->exigir($nueva, $cuenta->value);
                }
                $conNombre = $plan->conNombre([$anterior, $nueva]);
                $this->escribir($cuenta, $conNombre($nueva));
                $etiqueta = $cuenta->grupo().': '.$cuenta->nombre();
                $antes[$etiqueta] = self::texto($conNombre($anterior));
                $despues[$etiqueta] = self::texto($conNombre($nueva));
            }
            if ($despues === []) {
                return false;
            }
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, AuditAction::Edit, self::FUNCION, '', AuditDetail::changes([], $antes, $despues)));

            return true;
        });
    }

    /**
     * Deja una sola fila, como antes: la tabla no tiene llave.
     *
     * @param  array{code: string, name: string}  $datos
     */
    private function escribir(CuentaCierre $cuenta, array $datos): void
    {
        $this->db->table('dominios')->where('nombre_dominio', $cuenta->value)->delete();
        $this->db->table('dominios')->insert([
            'valor_inicial' => $datos['code'], 'valor_final' => '', 'descripcion_valor' => mb_substr($datos['name'], 0, 100),
            'nombre_dominio' => $cuenta->value, 'tipo' => '', 'descripcion_dominio' => $cuenta->descripcion(),
        ]);
    }

    /**
     * @param  array{code: string, name: string}  $cuenta
     */
    private static function texto(array $cuenta): string
    {
        return trim($cuenta['code'].' '.$cuenta['name']);
    }
}
