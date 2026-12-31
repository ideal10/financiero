<?php

declare(strict_types=1);

namespace Modules\Contabilidad\ParametroEstadoFinanciero;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Contabilidad\InvalidParametro;

/**
 * En qué parte de un estado financiero va cada cuenta
 * (`param_cuentas_reporte`): la lee y la guarda, con su auditoría
 * (docs/es/contabilidad/parametros-estados-financieros.md).
 */
final readonly class Clasificacion
{
    /** Todas las columnas de la tabla que clasifican; ninguna tiene valor por defecto. */
    private const array COLUMNAS = ['corriente', 'no_corriente', 'ingresos_operacionales', 'ingresos_no_operacionales', 'gastos_operacionales', 'gastos_no_operacionales', 'costos_venta'];

    /** Filas por INSERT. */
    private const int BLOQUE = 200;

    public function __construct(private Connection $db, private EstadoFinanciero $estado)
    {
    }

    /**
     * Las cuentas del estado, activas o no, en el orden del plan. `clasifica`
     * dice si es de las que se clasifican o si solo agrupa.
     *
     * @return list<array{cuenta: string, nombre: string, clasifica: bool}>
     */
    public function cuentas(): array
    {
        return $this->plan()->orderBy('cuenta')->get(['cuenta', 'nombre'])
            ->map(fn (object $fila): array => ['cuenta' => (string) $fila->cuenta, 'nombre' => trim((string) $fila->nombre), 'clasifica' => strlen((string) $fila->cuenta) === $this->estado->cifras()])
            ->all();
    }

    /**
     * Dónde va cada cuenta que se clasifica; vacío si todavía no se ha dicho.
     *
     * @return array<string, string>  la cuenta, con "c" delante para que siga siendo texto, y la clase
     */
    public function clases(): array
    {
        $guardadas = $this->guardadas();
        $clases = [];
        foreach ($this->cuentas() as ['cuenta' => $cuenta, 'clasifica' => $clasifica]) {
            if ($clasifica) {
                $clases['c'.$cuenta] = $guardadas['c'.$cuenta] ?? '';
            }
        }

        return $clases;
    }

    /**
     * @param  array<array-key, mixed>  $cambios  como clases(), solo las que cambian
     * @return bool false si no había cambios: no escribe nada
     *
     * @throws InvalidParametro
     */
    public function guardar(array $cambios, AuditContext $auditoria): bool
    {
        return $this->db->transaction(function () use ($cambios, $auditoria): bool {
            $this->db->table('param_cuentas_reporte')->where('tipo_reporte', $this->estado->value)->lockForUpdate()->get(['id']);
            $antes = $this->clases();
            $nombres = ['' => 'Sin clasificar', ...$this->estado->clases()];
            $cambiadas = [];
            $grupos = [];
            foreach ($cambios as $clave => $clase) {
                if (! isset($antes[$clave])) {
                    throw new InvalidParametro('La cuenta '.substr((string) $clave, 1).' no se clasifica en este estado.', 'clases');
                }
                if (! is_string($clase) || ! isset($nombres[$clase])) {
                    throw new InvalidParametro('La clasificación de la cuenta '.substr((string) $clave, 1).' no existe.', 'clases');
                }
                if ($clase !== $antes[$clave]) {
                    $cuenta = substr((string) $clave, 1);
                    $cambiadas[$clave] = ['cuenta' => $cuenta, 'clase' => $clase];
                    $grupos[$nombres[$antes[$clave]].' → '.$nombres[$clase]][] = $cuenta;
                }
            }
            if ($cambiadas === []) {
                return false;
            }

            foreach (array_chunk(array_column($cambiadas, 'cuenta'), self::BLOQUE) as $cuentas) {
                $this->db->table('param_cuentas_reporte')->where('tipo_reporte', $this->estado->value)->whereIn('cuenta', $cuentas)->delete();
            }
            $filas = array_map(
                fn (array $cambio): array => ['cuenta' => $cambio['cuenta'], 'tipo_reporte' => $this->estado->value, ...array_fill_keys(self::COLUMNAS, 0), $cambio['clase'] => 1],
                array_values(array_filter($cambiadas, static fn (array $cambio): bool => $cambio['clase'] !== '')),
            );
            foreach (array_chunk($filas, self::BLOQUE) as $bloque) {
                $this->db->table('param_cuentas_reporte')->insert($bloque);
            }
            // Las cuentas de un mismo cambio van en una fila: pueden ser más de mil y el detalle guarda 64 KB.
            (new ConnectionAuditLog($this->db))->record(new AuditEntry($auditoria, AuditAction::Edit, $this->estado->titulo(), '', new AuditDetail(
                ['Cuentas que cambiaron' => (string) count($cambiadas)],
                ['Cambio', 'Cuentas'],
                array_map(static fn (string $cambio, array $cuentas): array => [$cambio, implode(', ', $cuentas)], array_keys($grupos), $grupos),
            )));

            return true;
        });
    }

    private function plan(): Builder
    {
        return $this->db->table('cuentasnicsp')
            ->whereRaw('LENGTH(cuenta) BETWEEN 1 AND ?', [$this->estado->cifras()])
            ->where(function (Builder $q): void {
                foreach ($this->estado->comienzos() as $cifra) {
                    $q->orWhere('cuenta', 'like', $cifra.'%');
                }
            });
    }

    /**
     * @return array<string, string>
     */
    private function guardadas(): array
    {
        $clases = [];
        foreach ($this->db->table('param_cuentas_reporte')->where('tipo_reporte', $this->estado->value)->orderBy('id')->get() as $fila) {
            foreach (array_keys($this->estado->clases()) as $columna) {
                if ((int) $fila->{$columna} !== 0) {
                    $clases['c'.$fila->cuenta] = $columna;
                    break;
                }
            }
        }

        return $clases;
    }
}
