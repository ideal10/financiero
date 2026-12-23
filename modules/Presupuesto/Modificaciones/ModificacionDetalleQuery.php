<?php

declare(strict_types=1);

namespace Modules\Presupuesto\Modificaciones;

/**
 * El detalle de la modificación de un acto, leído en la base de cada sección
 * de la red, como ModificacionesModel::selectActoDetalle(): las filas del
 * acto agrupadas por rubro, tipo de línea y tipo de gasto, con su valor
 * sumado, en el orden de las secciones.
 *
 * Diferencia deliberada: una sección cuya base no se puede abrir no tumba la
 * consulta; queda en `sin_leer` para que la pantalla avise y no deje guardar
 * (guardar reescribe el detalle en todas las secciones).
 */
final readonly class ModificacionDetalleQuery
{
    /**
     * @param  list<SeccionRed>  $secciones
     */
    public function __construct(private array $secciones, private CatalogoRubros $catalogo)
    {
    }

    /**
     * @return array{lineas: list<LineaModificacion>, sin_leer: list<string>}
     */
    public function leer(int $actoId, TipoModificacion $tipo, bool $planeacion = false): array
    {
        $tabla = $planeacion ? $tipo->tablaPlaneacion() : $tipo->tabla();
        $columnaTipo = $tipo->columnaTipo();
        $lineas = [];
        $sinLeer = [];
        foreach ($this->secciones as $seccion) {
            try {
                $filas = $seccion->conexion()->select(
                    "SELECT {$columnaTipo} AS tipo, seccion_presupuestal, medio_pago, codigo_vigenciag, bpim, programatico, cuenta, fuente,
                        SUM(valor) AS valor, meta, tipo_gasto
                    FROM {$tabla} WHERE id_acuerdo = ?
                    GROUP BY cuenta, fuente, seccion_presupuestal, codigo_vigenciag, medio_pago, bpim, programatico, meta, {$columnaTipo}, tipo_gasto",
                    [$actoId],
                );
            } catch (InvalidModificacion) {
                $sinLeer[] = $seccion->codigo.' - '.$seccion->nombre;

                continue;
            }
            foreach ($filas as $fila) {
                $lineas[] = $this->catalogo->describir(new LineaModificacion(
                    $seccion->codigo,
                    (string) $fila->tipo,
                    (string) $fila->tipo_gasto,
                    (string) $fila->seccion_presupuestal,
                    (string) $fila->codigo_vigenciag,
                    (string) $fila->medio_pago,
                    (string) $fila->cuenta,
                    (string) $fila->fuente,
                    (string) $fila->bpim,
                    (string) $fila->programatico,
                    (string) $fila->meta,
                    round((float) $fila->valor, 2),
                ), $seccion->nombre);
            }
        }

        return ['lineas' => $lineas, 'sin_leer' => $sinLeer];
    }

    /**
     * Las líneas del acto de Planeación que el acto de presupuesto todavía no
     * tiene (mismo rubro, sin mirar sección ni tipo), como las agregaba
     * getActoDetalle(); un tipo de gasto 3 pasa a "Inversion". `total` son
     * los rubros que tiene el acto de Planeación, para distinguir "ya están
     * todos" de "no tiene ninguno", y `planeacion` todos ellos.
     *
     * @param  list<LineaModificacion>  $lineas
     * @return array{lineas: list<LineaModificacion>, sin_leer: list<string>, total: int, planeacion: list<LineaModificacion>}
     */
    public function faltantesDePlaneacion(int $actoPlaneacion, TipoModificacion $tipo, array $lineas): array
    {
        $plan = $this->leerPlaneacion($actoPlaneacion, $tipo);
        $existentes = array_map(fn (LineaModificacion $linea): string => $linea->llaveRubro(), $lineas);
        $faltantes = array_values(array_filter($plan['lineas'], fn (LineaModificacion $linea): bool => ! in_array($linea->llaveRubro(), $existentes, true)));

        return ['lineas' => $faltantes, 'sin_leer' => $plan['sin_leer'], 'total' => count($plan['lineas']), 'planeacion' => $plan['lineas']];
    }

    /**
     * Los rubros del acto de Planeación como entran a la modificación: un
     * tipo de gasto 3 pasa a "Inversion".
     *
     * @return array{lineas: list<LineaModificacion>, sin_leer: list<string>}
     */
    public function leerPlaneacion(int $actoPlaneacion, TipoModificacion $tipo): array
    {
        $plan = $this->leer($actoPlaneacion, $tipo, planeacion: true);
        $lineas = [];
        foreach ($plan['lineas'] as $linea) {
            $lineas[] = $linea->tipoGasto === '3' ? new LineaModificacion(
                $linea->seccion,
                $linea->tipo,
                'Inversion',
                $linea->dependencia,
                $linea->vigenciaGasto,
                $linea->medioPago,
                $linea->cuenta,
                $linea->fuente,
                $linea->bpin,
                $linea->indicador,
                $linea->meta,
                $linea->valor,
                $linea->nombres,
            ) : $linea;
        }

        return ['lineas' => $lineas, 'sin_leer' => $plan['sin_leer']];
    }
}
