<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ValorRpRubros;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;

/**
 * Lee el valor de cada RP por rubro. Reemplaza la consulta de
 * presupuesto_ccpet/saldoPorRubros/ccp-saldoscuentasejecucion.php.
 *
 * Como la legacy (cada punto con su prueba):
 * - una fila por RP, cuenta, indicador, BPIN, fuente, dependencia, vigencia
 *   del gasto y medio de pago; el CPC no separa filas;
 * - resta todas las reversiones (4xx) de la línea sin mirar su fecha: es el
 *   valor que tiene hoy el RP. El reporte de compromisos solo resta las del
 *   rango;
 * - un RP reversado del todo sale en cero;
 * - el nombre de una cuenta 2.3 es "indicador - proyecto - fuente - vigencia
 *   del gasto"; el de las demás, el de la cuenta;
 * - el nombre del proyecto es el de la vigencia del RP;
 * - una cuenta grabada con un espacio al final es la misma cuenta.
 *
 * Diferencias deliberadas (cada una con su prueba; ver
 * docs/es/presupuesto/valor-rp-rubros.md):
 * - el rubro se escribe según la configuración de rubros, como en los demás
 *   reportes, sin la meta porque una fila puede juntar varias; la legacy ponía
 *   todas las partes en las cuentas 2.3 y solo la cuenta en lo demás;
 * - la vigencia identifica al RP: en un rango de varios años la legacy juntaba
 *   los RP del mismo número;
 * - una cuenta que ya no está en la última versión del catálogo lleva el
 *   nombre de la última que la tuvo: la legacy lo dejaba vacío.
 */
final readonly class ValorRpRubrosQuery
{
    private const array RUBRO = ['vigencia', 'consvigencia', 'cuenta', 'indicador_producto', 'bpim', 'fuente', 'seccion_presupuestal', 'codigo_vigenciag', 'medio_pago'];

    public function __construct(private Connection $db)
    {
    }

    public function reporte(FiltrosValorRpRubros $filtros): ValorRpRubros
    {
        $reversado = [];
        foreach (self::sinEspacios($this->porRubro()->where('det.tipo_mov', 'like', '4%')) as $linea) {
            $reversado[self::llave($linea)] = (float) $linea->valor;
        }
        $rps = $this->encabezados($filtros);
        $lineas = self::sinEspacios($this->porRubro()->where('det.tipo_mov', '201')
            ->whereExists(fn (Builder $cabecera) => $this->enRango($cabecera->from('ccpetrp as cab')
                ->whereColumn('cab.consvigencia', 'det.consvigencia')->whereColumn('cab.vigencia', 'det.vigencia'), $filtros)));
        $cuentas = $this->nombres('cuentasccpet', 'codigo', 'nombre', 'version');
        $indicadores = $this->nombres('ccpetproductos', 'codigo_indicador', 'indicador_producto');
        $vigencias = $this->nombres('ccpet_vigenciadelgasto', 'codigo', 'nombre');
        $fuentes = array_filter($this->nombres('ccpet_fuentes', 'id_fuente', 'fuente_financiacion')) + $this->nombres('ccpet_fuentes_cuipo', 'codigo_fuente', 'nombre');
        $proyectos = [];
        foreach ($this->db->table('ccpproyectospresupuesto')->get(['codigo', 'vigencia', 'nombre']) as $proyecto) {
            $proyectos[$proyecto->vigencia.'|'.$proyecto->codigo] ??= (string) $proyecto->nombre;
        }

        $catalogo = new CatalogoRubros($this->db);
        $filas = [];
        foreach ($lineas as $linea) {
            $rp = $rps[$linea->vigencia.'|'.$linea->consvigencia];
            $fuente = (string) ($fuentes[$linea->fuente] ?? '');
            $esInversion = str_starts_with((string) $linea->cuenta, '2.3');
            $filas[] = new FilaValorRp(
                $catalogo->describir(self::rubro($linea), metaDelProyecto: false)->nombre('rubro'),
                $esInversion
                    ? implode(' - ', [$indicadores[$linea->indicador_producto] ?? '', $proyectos[$linea->vigencia.'|'.$linea->bpim] ?? '', $fuente, $vigencias[$linea->codigo_vigenciag] ?? ''])
                    : ($cuentas[$linea->cuenta] ?? ''),
                (string) $linea->fuente,
                $fuente,
                (string) $linea->consvigencia,
                (string) $linea->vigencia,
                (string) $rp->idcdp,
                (string) $rp->fecha,
                $rp->tercero.' - '.implode(' ', array_filter([$rp->nombre1, $rp->nombre2, $rp->apellido1, $rp->apellido2, $rp->razonsocial])),
                trim((string) $rp->contrato),
                trim((string) $rp->detalle),
                round((float) $linea->valor - ($reversado[self::llave($linea)] ?? 0.0), 2) + 0.0,
            );
        }

        return new ValorRpRubros($filtros, $filas);
    }

    private static function rubro(object $linea): LineaModificacion
    {
        return new LineaModificacion('', LineaModificacion::GASTO, '', $linea->seccion_presupuestal, $linea->codigo_vigenciag, $linea->medio_pago, $linea->cuenta, $linea->fuente, $linea->bpim, $linea->indicador_producto, '', 0.0);
    }

    /**
     * Las líneas de los RP sumadas por rubro, en el orden del RP.
     */
    private function porRubro(): Builder
    {
        $columnas = array_map(static fn (string $columna): string => 'det.'.$columna, self::RUBRO);
        $query = $this->db->table('ccpetrp_detalle as det')->select($columnas)->selectRaw('SUM(det.valor) AS valor')->groupBy($columnas);
        foreach ($columnas as $columna) {
            $query->orderBy($columna);
        }

        return $query;
    }

    /**
     * Los RP de las fechas con su tercero, por "vigencia|número".
     *
     * @return array<string, object>
     */
    private function encabezados(FiltrosValorRpRubros $filtros): array
    {
        $rps = [];
        $query = $this->enRango($this->db->table('ccpetrp as cab')->leftJoin('terceros as t', 't.cedulanit', '=', 'cab.tercero'), $filtros);
        foreach ($query->get(['cab.vigencia', 'cab.consvigencia', 'cab.idcdp', 'cab.fecha', 'cab.tercero', 'cab.contrato', 'cab.detalle', 't.nombre1', 't.nombre2', 't.apellido1', 't.apellido2', 't.razonsocial']) as $rp) {
            $rps[$rp->vigencia.'|'.$rp->consvigencia] ??= $rp;
        }

        return $rps;
    }

    private function enRango(Builder $cabecera, FiltrosValorRpRubros $filtros): Builder
    {
        return $cabecera->where('cab.tipo_mov', '201')
            ->when($filtros->fechaInicial !== '', fn (Builder $query) => $query->where('cab.fecha', '>=', $filtros->fechaInicial))
            ->when($filtros->fechaFinal !== '', fn (Builder $query) => $query->where('cab.fecha', '<=', $filtros->fechaFinal));
    }

    /**
     * Un catálogo como código => nombre; con `$orden`, gana la última fila.
     *
     * @return array<string, string>
     */
    private function nombres(string $tabla, string $codigo, string $nombre, ?string $orden = null): array
    {
        return array_map(strval(...), $this->db->table($tabla)->when($orden !== null, fn (Builder $query) => $query->orderBy((string) $orden))->pluck($nombre, $codigo)->all());
    }

    /**
     * Las líneas con sus códigos sin espacios al final: hay cuentas grabadas
     * con uno ("2.1.3.04.05.002 "), que la base compara como iguales.
     *
     * @return list<object>
     */
    private static function sinEspacios(Builder $query): array
    {
        return array_map(static function (object $linea): object {
            foreach (self::RUBRO as $columna) {
                $linea->{$columna} = rtrim((string) $linea->{$columna}, ' ');
            }

            return $linea;
        }, $query->get()->all());
    }

    private static function llave(object $linea): string
    {
        return implode('|', array_map(static fn (string $columna): string => (string) $linea->{$columna}, self::RUBRO));
    }
}
