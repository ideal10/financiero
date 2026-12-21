<?php

declare(strict_types=1);

namespace Modules\Presupuesto\CreacionRubros;

use Illuminate\Database\Connection;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;

/**
 * Los rubros que ya existen en la vigencia, como los listaba
 * CrearRubrosModel (selectIngresos(), selectGastos() y selectInversion()),
 * con su código y sus nombres según la parametrización (CatalogoRubros).
 *
 * Se conserva de la legacy, cada cosa con su prueba:
 * - funcionamiento lista las combinaciones del presupuesto inicial y de las
 *   adiciones, reducciones y traslados de la vigencia, de cuentas de tipo C;
 * - ingresos lista solo el presupuesto inicial, y la cuenta debe ser
 *   exactamente el código (una cuenta con auxiliar no aparece);
 * - inversión lista las combinaciones de proyecto, indicador, meta, fuente,
 *   dependencia, vigencia del gasto y medio de pago del presupuesto de los
 *   proyectos activos de la vigencia y de sus modificaciones;
 * - el más reciente primero (la legacy agrupaba sin agregar y el orden
 *   dependía de MySQL; aquí se desempata por las partes del rubro).
 */
final readonly class RubrosExistentesQuery
{
    public function __construct(private Connection $db, private CatalogoRubros $catalogo)
    {
    }

    /**
     * @return list<array<string, string>>
     */
    public function listar(TipoRubro $tipo, string $vigencia): array
    {
        $filas = match ($tipo) {
            TipoRubro::Ingreso => $this->ingresos($vigencia),
            TipoRubro::Funcionamiento => $this->gastos($vigencia),
            TipoRubro::Inversion => $this->inversion($vigencia),
        };

        return array_map(fn (object $fila): array => $this->describir($tipo, $fila), $filas);
    }

    /**
     * Si el rubro ya existe: en el listado o, para ingresos y
     * funcionamiento, en el presupuesto inicial de la vigencia (también con
     * la cuenta con auxiliar, que el listado de ingresos no muestra).
     */
    public function existe(TipoRubro $tipo, NuevoRubro $rubro, string $vigencia, bool $usaMeta): bool
    {
        if ($tipo !== TipoRubro::Inversion) {
            $enInicial = $this->db->table($tipo->tablaInicial())
                ->where('cuenta', $rubro->cuenta)->where('fuente', $rubro->fuente)->where('seccion_presupuestal', $rubro->dependencia)
                ->where('vigencia_gasto', $rubro->vigenciaGasto)->where('medio_pago', $rubro->medioPago)->where('vigencia', $vigencia)
                ->exists();
            if ($enInicial) {
                return true;
            }
        }
        $llave = $rubro->llave($tipo, $usaMeta);
        foreach ($this->listar($tipo, $vigencia) as $existente) {
            if ($existente['llave'] === $llave) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    private function describir(TipoRubro $tipo, object $fila): array
    {
        $esInversion = $tipo === TipoRubro::Inversion;
        $linea = new LineaModificacion(
            '',
            $tipo === TipoRubro::Ingreso ? LineaModificacion::INGRESO : LineaModificacion::GASTO,
            $esInversion ? '3' : '1',
            (string) $fila->dependencia,
            (string) $fila->vigencia_gasto,
            (string) $fila->medio_pago,
            $esInversion ? '' : (string) $fila->cuenta,
            (string) $fila->fuente,
            $esInversion ? (string) $fila->bpin : '',
            $esInversion ? (string) $fila->indicador : '',
            $esInversion ? (string) $fila->meta : '',
            0.0,
        );
        $descrita = $this->catalogo->describir($linea);
        $usaMeta = $this->catalogo->usaMeta();
        $rubro = new NuevoRubro($linea->cuenta, $linea->bpin, $linea->indicador, (string) ($fila->meta ?? ''), $linea->fuente, $linea->dependencia, $linea->vigenciaGasto, $linea->medioPago);

        return [
            'cuenta' => $linea->cuenta,
            'bpin' => $linea->bpin,
            'nombre' => (string) $fila->nombre,
            'indicador' => $linea->indicador,
            'nombre_indicador' => $esInversion ? $this->catalogo->nombreIndicador($linea->indicador) : '',
            'meta' => $usaMeta ? (string) ($fila->meta ?? '') : '',
            'nombre_meta' => $descrita->nombre('nombre_meta'),
            'fuente' => $linea->fuente,
            'nombre_fuente' => (string) ($fila->nombre_fuente ?? '') !== '' ? (string) $fila->nombre_fuente : $descrita->nombre('nombre_fuente'),
            'dependencia' => $linea->dependencia,
            'nombre_dependencia' => (string) ($fila->nombre_dependencia ?? ''),
            'vigencia_gasto' => $linea->vigenciaGasto,
            'nombre_vigencia' => (string) ($fila->nombre_vigencia ?? ''),
            'medio_pago' => $linea->medioPago,
            'rubro' => $descrita->nombre('rubro'),
            'llave' => $rubro->llave($tipo, $usaMeta),
        ];
    }

    /**
     * @return list<object>
     */
    private function ingresos(string $vigencia): array
    {
        return $this->db->select("SELECT
                IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.codigo, CONCAT(t1.codigo, '-', t1.codigo_auxiliar)) AS cuenta,
                IF(t1.codigo_auxiliar IS NULL OR t1.codigo_auxiliar = '', t1.nombre, CONCAT(t1.nombre, '-', t1.nombre_auxiliar)) AS nombre,
                t2.fuente, f.nombre AS nombre_fuente, t2.seccion_presupuestal AS dependencia, secp.nombre AS nombre_dependencia,
                t2.vigencia_gasto, vig.nombre AS nombre_vigencia, t2.medio_pago
            FROM cuentasingresosccpet t1
            INNER JOIN ccpetinicialing t2 ON t1.codigo = t2.cuenta
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = t2.seccion_presupuestal
            INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = t2.vigencia_gasto
            LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = t2.fuente
            WHERE t2.vigencia = ?
            GROUP BY t2.cuenta, t2.fuente, t2.seccion_presupuestal, t2.vigencia_gasto, t2.medio_pago
            ORDER BY MAX(t1.id) DESC, t2.cuenta, t2.fuente, t2.seccion_presupuestal, t2.vigencia_gasto, t2.medio_pago", [$vigencia]);
    }

    /**
     * @return list<object>
     */
    private function gastos(string $vigencia): array
    {
        return $this->db->select("SELECT
                det.cuenta,
                MAX(IF(cab.codigo_auxiliar IS NULL OR cab.codigo_auxiliar = '', cab.nombre, CONCAT(cab.nombre, '-', cab.nombre_auxiliar))) AS nombre,
                det.fuente, MAX(f.nombre) AS nombre_fuente, det.seccion_presupuestal AS dependencia, MAX(secp.nombre) AS nombre_dependencia,
                det.vigencia_gasto, MAX(vig.nombre) AS nombre_vigencia, det.medio_pago
            FROM cuentasccpet cab
            JOIN (
                SELECT cuenta, fuente, seccion_presupuestal, vigencia_gasto, medio_pago, vigencia FROM ccpetinicialgastosfun
                UNION ALL SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, vigencia FROM ccpet_traslados
                UNION ALL SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, vigencia FROM ccpet_adiciones
                UNION ALL SELECT cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, vigencia FROM ccpet_reducciones
            ) det ON det.cuenta = cab.codigo OR CONCAT(cab.codigo, '-', cab.codigo_auxiliar) = det.cuenta
            LEFT JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = det.seccion_presupuestal
            LEFT JOIN ccpet_vigenciadelgasto vig ON vig.codigo = det.vigencia_gasto
            LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = det.fuente
            WHERE det.vigencia = ? AND cab.tipo = 'C'
            GROUP BY det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago
            ORDER BY MAX(cab.id) DESC, det.cuenta, det.fuente, det.seccion_presupuestal, det.vigencia_gasto, det.medio_pago", [$vigencia]);
    }

    /**
     * @return list<object>
     */
    private function inversion(string $vigencia): array
    {
        $modificacion = fn (string $tabla): string => "SELECT cap.id, cap.codigo, cap.nombre, cap.id AS proyecto_id, pp.vigencia AS vigencia_proyecto, pp.fuente,
                pp.seccion_presupuestal AS seccion, pp.codigo_vigenciag AS vigencia, pp.medio_pago AS pago, pp.programatico AS indicador, pp.meta
            FROM {$tabla} pp JOIN ccpproyectospresupuesto cap ON cap.codigo = pp.bpim";

        return $this->db->select("SELECT MAX(cpp.id) AS id, cpp.codigo AS bpin, MAX(cpp.nombre) AS nombre, cpp.indicador, cpp.fuente, MAX(f.nombre) AS nombre_fuente,
                cpp.seccion AS dependencia, MAX(secp.nombre) AS nombre_dependencia, cpp.vigencia AS vigencia_gasto, MAX(vig.nombre) AS nombre_vigencia,
                cpp.pago AS medio_pago, cpp.meta
            FROM (
                SELECT cap.id, cap.codigo, cap.nombre, pp.codproyecto AS proyecto_id, cap.vigencia AS vigencia_proyecto, pp.id_fuente AS fuente,
                    cap.idunidadej AS seccion, pp.vigencia_gasto AS vigencia, pp.medio_pago AS pago, pp.indicador_producto AS indicador, pp.metas AS meta
                FROM ccpproyectospresupuesto_presupuesto pp JOIN ccpproyectospresupuesto cap ON cap.id = pp.codproyecto
                UNION ALL {$modificacion('ccpet_traslados')}
                UNION ALL {$modificacion('ccpet_adiciones')}
                UNION ALL {$modificacion('ccpet_reducciones')}
            ) cpp
            LEFT JOIN ccpproyectospresupuesto cp ON cp.id = cpp.proyecto_id
            INNER JOIN pptoseccion_presupuestal secp ON secp.id_seccion_presupuestal = cpp.seccion
            INNER JOIN ccpet_vigenciadelgasto vig ON vig.codigo = cpp.vigencia
            LEFT JOIN ccpet_fuentes_cuipo f ON f.codigo_fuente = cpp.fuente
            WHERE cp.estado = 'S' AND cp.vigencia = ? AND cpp.vigencia_proyecto = ?
            GROUP BY cpp.codigo, cpp.fuente, cpp.seccion, cpp.vigencia, cpp.pago, cpp.indicador, cpp.meta
            ORDER BY MAX(cpp.id) DESC, cpp.codigo, cpp.indicador, cpp.meta, cpp.fuente, cpp.seccion, cpp.vigencia, cpp.pago", [$vigencia, $vigencia]);
    }
}
