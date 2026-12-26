<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use Illuminate\Database\Connection;
use Modules\Presupuesto\AuxiliarComprobantes\AuxiliarComprobantesQuery;
use Modules\Presupuesto\AuxiliarComprobantes\Comprobante;
use Modules\Presupuesto\AuxiliarComprobantes\FiltrosComprobantes;

/**
 * Los documentos con que se ejecutó un proyecto, los del auxiliar por
 * comprobante de Presupuesto. El auxiliar lee un indicador y una fuente a la
 * vez: aquí se juntan los de todos sus recursos, una fila por documento.
 */
final readonly class DocumentosEjecucionQuery
{
    private const string VIGENCIA_GASTO = '1';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @return list<DocumentoEjecucion>  por clase, en el orden de la cadena, y por número
     */
    public function deProyecto(Radiografia $proyecto): array
    {
        $pares = [];
        foreach ($proyecto->rubros as $rubro) {
            if (! $rubro->presupuesto->vacio()) {
                $pares["{$rubro->indicador}|{$rubro->fuente}"] = [$rubro->indicador, $rubro->fuente];
            }
        }
        $auxiliar = new AuxiliarComprobantesQuery($this->db);
        $comprobantes = array_fill_keys([DocumentoEjecucion::CDP, DocumentoEjecucion::RP, DocumentoEjecucion::OBLIGACION, DocumentoEjecucion::NOMINA, DocumentoEjecucion::EGRESO, DocumentoEjecucion::EGRESO_NOMINA], []);
        foreach ($pares as [$indicador, $fuente]) {
            $filtros = static fn (string $tipo): FiltrosComprobantes => new FiltrosComprobantes($tipo, "{$proyecto->vigencia}-01-01", "{$proyecto->vigencia}-12-31", '', '', self::VIGENCIA_GASTO, $fuente, FiltrosComprobantes::INVERSION, $proyecto->bpin, $indicador);
            foreach ([
                DocumentoEjecucion::CDP => $auxiliar->disponibilidades($filtros(FiltrosComprobantes::DISPONIBILIDAD)),
                DocumentoEjecucion::RP => $auxiliar->compromisos($filtros(FiltrosComprobantes::COMPROMISO)),
                DocumentoEjecucion::OBLIGACION => $auxiliar->ordenes($filtros(FiltrosComprobantes::OBLIGACION)),
                DocumentoEjecucion::NOMINA => $auxiliar->nominas($filtros(FiltrosComprobantes::OBLIGACION)),
                DocumentoEjecucion::EGRESO => $auxiliar->egresos($filtros(FiltrosComprobantes::EGRESO)),
                DocumentoEjecucion::EGRESO_NOMINA => $auxiliar->egresosNomina($filtros(FiltrosComprobantes::EGRESO)),
            ] as $clase => $delPar) {
                foreach ($delPar as $comprobante) {
                    $comprobantes[$clase][] = [$comprobante, $fuente];
                }
            }
        }

        return array_merge(...array_map(self::juntar(...), array_keys($comprobantes), array_values($comprobantes)));
    }

    /**
     * Las filas de un documento (cada movimiento y cada recurso trae la suya) en una.
     *
     * @param  list<array{Comprobante, string}>  $filas  el comprobante y la fuente por la que salió
     * @return list<DocumentoEjecucion>
     */
    public static function juntar(string $clase, array $filas): array
    {
        $grupos = [];
        foreach ($filas as [$comprobante, $fuente]) {
            $grupos["{$comprobante->vigencia}|{$comprobante->numero}"][] = [$comprobante, $fuente];
        }
        $documentos = [];
        foreach ($grupos as $grupo) {
            $propios = array_column($grupo, 0);
            // La fecha y el objeto son los del documento, no los de su reversión.
            $original = array_find($propios, static fn (Comprobante $comprobante): bool => $comprobante->valor > 0) ?? $propios[0];
            $reversado = round(array_sum(array_map(static fn (Comprobante $comprobante): float => $comprobante->valorReversado, $propios)), 2);
            $documentos[] = new DocumentoEjecucion(
                $clase,
                $original->numero,
                $original->vigencia,
                $original->fechaMostrada(),
                $original->objeto,
                round(array_sum(array_map(static fn (Comprobante $comprobante): float => $comprobante->valor, $propios)) - $reversado, 2),
                $reversado,
                array_values(array_unique(array_column($grupo, 1))),
                array_values(array_unique(array_merge(...array_map(static fn (Comprobante $comprobante): array => $comprobante->cdps, $propios)))),
                array_values(array_unique(array_merge(...array_map(static fn (Comprobante $comprobante): array => $comprobante->rps, $propios)))),
            );
        }
        usort($documentos, static fn (DocumentoEjecucion $uno, DocumentoEjecucion $otro): int => (int) $uno->numero <=> (int) $otro->numero);

        return $documentos;
    }
}
