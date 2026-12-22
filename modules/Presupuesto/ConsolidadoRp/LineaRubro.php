<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConsolidadoRp;

use Modules\Presupuesto\Modificaciones\LineaModificacion;

/**
 * La línea de un CDP, un RP o una orden de pago leída con CLASIFICADORES: su
 * llave dentro del documento y su rubro.
 */
final readonly class LineaRubro
{
    /** Las columnas que forman la llave, sin la cuenta. */
    public const string CLASIFICADORES = 'det.bpim, det.indicador_producto AS indicador, det.fuente, det.seccion_presupuestal AS dependencia,
            det.codigo_vigenciag AS vigencia_gasto, det.medio_pago, det.productoservicio AS cpc, det.meta';

    /** Lo que identifica una fila: el documento de una vigencia, el rubro y el CPC. */
    public static function llave(object $linea, string $numero): string
    {
        return implode('|', array_map(static fn (mixed $parte): string => trim((string) $parte), [
            $linea->vigencia, $numero, $linea->cuenta, $linea->bpim, $linea->indicador, $linea->fuente,
            $linea->dependencia, $linea->vigencia_gasto, $linea->medio_pago, $linea->cpc, $linea->meta,
        ]));
    }

    /** El rubro, para que CatalogoRubros arme su código y su nombre. */
    public static function rubro(object $linea): LineaModificacion
    {
        return new LineaModificacion(
            '',
            LineaModificacion::GASTO,
            '',
            (string) $linea->dependencia,
            (string) $linea->vigencia_gasto,
            (string) $linea->medio_pago,
            (string) $linea->cuenta,
            (string) $linea->fuente,
            (string) $linea->bpim,
            (string) $linea->indicador,
            (string) $linea->meta,
            0.0,
        );
    }

    /** Sin espacios repetidos: los nombres legacy los traen de partes vacías. */
    public static function texto(string $texto): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $texto));
    }
}
