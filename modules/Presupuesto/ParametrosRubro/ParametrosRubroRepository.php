<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ParametrosRubro;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;

/**
 * Lee y guarda la configuración de rubros. Reemplaza ParametrosModel de
 * Modelos/Parametrizacion/Presupuesto.
 *
 * Diferencias deliberadas, cada una con su prueba
 * (docs/es/presupuesto/parametros-rubro.md):
 * - lee la fila de ingresos: la legacy no la cargaba, y cada guardado la
 *   devolvía a cuenta y fuente;
 * - todo se guarda en una transacción, sin vaciar la tabla con TRUNCATE, que
 *   confirma por su cuenta y podía dejar a la entidad sin configuración;
 * - deja auditoría con lo que cambió.
 */
final readonly class ParametrosRubroRepository
{
    private const string TABLA = 'ccpet_parametros_rubro';

    public function __construct(private Connection $db)
    {
    }

    /**
     * La configuración que rige, como la lee CatalogoRubros: sin filas, la de
     * por defecto; sin la de ingresos, la de funcionamiento.
     */
    public function leer(): ParametrosRubro
    {
        $filas = [];
        foreach ($this->db->table(self::TABLA)->orderBy('id')->get() as $fila) {
            $filas[(string) $fila->tipo] = (array) $fila;
        }
        if ($filas === []) {
            $filas = CatalogoRubros::PARAMETROS_POR_DEFECTO;
        }
        $clases = [];
        foreach (ParametrosRubro::PARTES as $clase => $partes) {
            $fila = $filas[$clase] ?? ($clase === 'ingreso' ? $filas['funcionamiento'] ?? null : null) ?? CatalogoRubros::PARAMETROS_POR_DEFECTO[$clase];
            foreach (array_keys($partes) as $parte) {
                $clases[$clase][$parte] = (bool) ($fila[$parte] ?? false);
            }
        }

        return new ParametrosRubro((bool) $this->db->table('configbasica')->value('meta'), $clases);
    }

    /**
     * Guarda la configuración con su auditoría.
     *
     * @return bool false si es igual a la que rige: no escribe nada
     */
    public function guardar(ParametrosRubro $nuevos, AuditContext $auditoria, string $funcion): bool
    {
        return $this->db->transaction(function () use ($nuevos, $auditoria, $funcion): bool {
            // Dos guardados a la vez se esperan aquí.
            $this->db->table('configbasica')->lockForUpdate()->get(['meta']);
            $antes = $this->leer();
            if ($antes->toArray() === $nuevos->toArray()) {
                return false;
            }

            $this->db->table('configbasica')->update(['meta' => (int) $nuevos->usaMeta]);
            $this->db->table(self::TABLA)->delete();
            foreach ($nuevos->clases as $clase => $partes) {
                $fila = ['tipo' => $clase];
                foreach (ParametrosRubro::COLUMNAS as $columna) {
                    $fila[$columna] = (int) ($partes[$columna] ?? false);
                }
                $this->db->table(self::TABLA)->insert($fila);
            }

            $this->db->table('auditoria')->insert([
                'modulo_id' => $auditoria->moduleId, 'opcion_id' => $auditoria->optionId, 'usuario_id' => $auditoria->userId,
                'accion' => AuditAction::Edit->value, 'ip' => $auditoria->ipAddress, 'nombre_funcion' => $funcion, 'fecha' => $auditoria->recordedAt,
                'consecutivo' => '1',
                'detalle' => AuditDetail::changes(['Parámetro' => 'Configuración de rubros'], $antes->campos(), $nuevos->campos())->toJson(),
            ]);

            return true;
        });
    }
}
