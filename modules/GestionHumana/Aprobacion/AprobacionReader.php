<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Aprobacion;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Las aprobaciones guardadas, con su comprobante y su RP como quedaron. */
final readonly class AprobacionReader
{
    public const string TABLA = 'humnomina_aprobado';

    /** El movimiento de crear: el de la aprobación, su RP y su CDP. */
    public const string MOVIMIENTO = '201';

    public function __construct(private Connection $db)
    {
    }

    /** Con el tercero, el egreso activo y el valor de su RP. */
    public function aprobaciones(): Builder
    {
        return $this->db->table(self::TABLA.' as a')->where('a.tipo_mov', self::MOVIMIENTO)
            ->leftJoin('humnomina as n', 'n.id_nom', '=', 'a.id_nom')
            ->select('a.*', 'n.mes', 'n.vigencia as vigencia_nomina', 'n.tipo', 'n.descripcion as liquidacion')
            ->selectSub($this->db->table('terceros as t')->selectRaw(TerceroRecord::nameSql('t'))->whereColumn('t.cedulanit', 'a.tercero')->limit(1), 'nombre')
            ->selectSub($this->db->table('tesoegresosnomina as e')->selectRaw('MAX(e.id_egreso)')->whereColumn('e.id_orden', 'a.id_aprob')->where('e.estado', 'S'), 'egreso')
            ->selectSub($this->db->table('ccpetrp as r')->selectRaw('SUM(r.valor)')->whereColumn('r.consvigencia', 'a.id_rp')->whereColumn('r.vigencia', 'a.vigencia')->where('r.tipo_mov', self::MOVIMIENTO), 'valor');
    }

    public function existe(int $numero): bool
    {
        return $this->db->table(self::TABLA)->where('tipo_mov', self::MOVIMIENTO)->where('id_aprob', $numero)->exists();
    }

    /** @return array{anterior: int|null, siguiente: int|null} */
    public function vecinos(int $numero): array
    {
        $todas = $this->db->table(self::TABLA)->where('tipo_mov', self::MOVIMIENTO);
        $anterior = (clone $todas)->where('id_aprob', '<', $numero)->max('id_aprob');
        $siguiente = (clone $todas)->where('id_aprob', '>', $numero)->min('id_aprob');

        return ['anterior' => $anterior === null ? null : (int) $anterior, 'siguiente' => $siguiente === null ? null : (int) $siguiente];
    }

    /**
     * @return array{numero: int, fecha: string, vigencia: string, liquidacion: int, liquidacion_descripcion: string, planilla: bool, mes: string, tercero: string, nombre: string, solicitud: int, cdp: int, rp: int, egreso: int|null, estado: string, neto: float, valor: float, contabilidad: list<array{cuenta: string, nombre: string, debito: float, credito: float}>, presupuesto: list<array{rubro: string, nombre: string, valor: float}>}|null
     *     neto, lo que se le paga al empleado; valor, el del RP
     */
    public function leer(int $numero): ?array
    {
        $fila = $this->aprobaciones()->where('a.id_aprob', $numero)->first();
        if ($fila === null) {
            return null;
        }
        $esPlanilla = (int) $fila->tipo === LiquidacionPorAprobar::PLANILLA;
        $lineas = $this->db->table('comprobante_det')->where('tipo_comp', AprobacionRecorder::COMPROBANTE)->where('numerotipo', $numero)->orderBy('id_det')->get(['cuenta', 'valdebito', 'valcredito']);

        return [
            'numero' => $numero,
            'fecha' => (string) $fila->fecha,
            'vigencia' => (string) $fila->vigencia,
            'liquidacion' => (int) $fila->id_nom,
            'liquidacion_descripcion' => (string) $fila->liquidacion,
            'planilla' => $esPlanilla,
            'mes' => self::mes($fila),
            'tercero' => (string) $fila->tercero,
            'nombre' => (string) $fila->nombre,
            'solicitud' => (int) $fila->id_solicitud,
            'cdp' => (int) $fila->id_cdp,
            'rp' => (int) $fila->id_rp,
            'egreso' => $fila->egreso === null ? null : (int) $fila->egreso,
            'estado' => EstadoAprobacion::de((string) $fila->estado, $fila->egreso !== null)->value,
            'neto' => (float) $this->db->table('humnomina_det')->where('id_nom', $fila->id_nom)->when(! $esPlanilla, static fn (Builder $query) => $query->where('cedulanit', $fila->tercero))->sum('netopagar'),
            'valor' => (float) $fila->valor,
            'contabilidad' => (new AfectacionContable($this->db))->porCuenta($lineas->map(static fn (object $linea): array => ['cuenta' => (string) $linea->cuenta, 'debito' => (float) $linea->valdebito, 'credito' => (float) $linea->valcredito])),
            'presupuesto' => $this->presupuesto((int) $fila->id_rp, (string) $fila->vigencia),
        ];
    }

    /** AAAA-MM, el de la liquidación. */
    public static function mes(object $fila): string
    {
        return sprintf('%04d-%02d', (int) $fila->vigencia_nomina, (int) $fila->mes);
    }

    /** @return list<array{rubro: string, nombre: string, valor: float}>  los rubros del RP, sin sus reversiones */
    private function presupuesto(int $rp, string $vigencia): array
    {
        $rubros = new CatalogoRubros($this->db);

        return array_values($this->db->table('ccpetrp_detalle')->where('consvigencia', $rp)->where('vigencia', $vigencia)->where('tipo_mov', self::MOVIMIENTO)->orderBy('id_cdpdetalle')->get()
            ->map(static function (object $linea) use ($rubros): array {
                $rubro = $rubros->describir(new LineaModificacion(
                    '',
                    LineaModificacion::GASTO,
                    (string) $linea->tipo_gasto,
                    (string) $linea->seccion_presupuestal,
                    (string) $linea->codigo_vigenciag,
                    (string) $linea->medio_pago,
                    (string) $linea->cuenta,
                    (string) $linea->fuente,
                    (string) $linea->bpim,
                    (string) $linea->indicador_producto,
                    (string) $linea->meta,
                    (float) $linea->valor,
                ));

                return ['rubro' => $rubro->nombres['rubro'], 'nombre' => $rubro->nombres['nombre_rubro'], 'valor' => $rubro->valor];
            })->all());
    }
}
