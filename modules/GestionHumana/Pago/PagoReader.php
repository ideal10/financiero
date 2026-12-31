<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Pago;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Modules\GestionHumana\Contrato\CargoRepository;
use Modules\GestionHumana\Liquidacion\AportesDelMesRepository;
use Modules\GestionHumana\Liquidacion\PagosPreliquidacion;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Los pagos de empleados guardados (`humnomina` de tipo 1), como se guardaron. */
final readonly class PagoReader
{
    public const string TABLA = 'humnomina';

    public const string DETALLE = 'humnomina_det';

    public const string DESCUENTOS = 'humnomina_det_desc';

    public const int TIPO = 1;

    /** Los de las versiones anteriores del sistema tienen otros centros y no se muestran. */
    private const array CENTROS = ['01', '-1'];

    public function __construct(private Connection $db)
    {
    }

    public function pagos(): Builder
    {
        return $this->db->table(self::TABLA.' as h')->where('h.tipo', self::TIPO)->whereIn('h.cc', self::CENTROS);
    }

    public function existe(int $id): bool
    {
        return $this->pagos()->where('h.id_nom', $id)->exists();
    }

    /** @return array{anterior: int|null, siguiente: int|null} */
    public function vecinos(int $id): array
    {
        $anterior = $this->pagos()->where('h.id_nom', '<', $id)->max('h.id_nom');
        $siguiente = $this->pagos()->where('h.id_nom', '>', $id)->min('h.id_nom');

        return ['anterior' => $anterior === null ? null : (int) $anterior, 'siguiente' => $siguiente === null ? null : (int) $siguiente];
    }

    /**
     * Las preliquidaciones que se pueden pagar. Un retroactivo se paga de las que ya se pagaron.
     *
     * @return list<array{id: int, mes: string, descripcion: string}>  la más reciente primero; mes, AAAA-MM
     */
    public function disponibles(bool $retroactivo): array
    {
        return array_values($this->db->table('hum_novedadespagos_cab as p')->where('p.estado', 'S')->where('p.prenomina', $retroactivo ? '>' : '=', 0)
            ->when($retroactivo, static fn (Builder $q): Builder => $q->whereExists(static fn (Builder $una): Builder => $una->selectRaw('1')->from('hum_novedadespagos as d')->whereColumn('d.codigo', 'p.id')->whereIn('d.tipo', PagosPreliquidacion::CON_RETROACTIVO)))
            ->orderByDesc('p.id')->get(['p.id', 'p.mes', 'p.vigencia', 'p.descripcion'])
            ->map(static fn (object $fila): array => ['id' => (int) $fila->id, 'mes' => sprintf('%04d-%02d', $fila->vigencia, $fila->mes), 'descripcion' => (string) $fila->descripcion])->all());
    }

    /**
     * Las solicitudes de CDP activas.
     *
     * @return array<int, int>  por pago
     */
    public function solicitudes(?int $id = null): array
    {
        return $this->db->table('ccpet_solicitudnomina_cdp_cab')->where('estado', '<>', 'N')->when($id !== null, static fn (Builder $q): Builder => $q->where('id_nom', $id))
            ->orderBy('id')->pluck('consecutivo', 'id_nom')->map(static fn (mixed $solicitud): int => (int) $solicitud)->all();
    }

    /**
     * Las planillas activas.
     *
     * @return array<int, int>  por pago
     */
    public function planillas(?int $id = null): array
    {
        return $this->db->table('humnomina_planilla_det')->where('estado', 'S')->when($id !== null, static fn (Builder $q): Builder => $q->where('id_nom', $id))
            ->orderBy('id')->pluck('id_planilla', 'id_nom')->map(static fn (mixed $planilla): int => (int) $planilla)->all();
    }

    /**
     * También los de las versiones anteriores, que siguen en el Reporte de nómina.
     *
     * @return array<string, mixed>|null  `filas`, con lo que lee AjustesManuales; `descuentos`, con `restado` en false si
     *     se guardó pero no se le restó a la persona, como pasaba antes
     */
    public function leer(int $id): ?array
    {
        $cabecera = $this->db->table(self::TABLA.' as h')->leftJoin('hum_novedadespagos_cab as p', 'p.id', '=', 'h.novedad_id')->where('h.tipo', self::TIPO)->where('h.id_nom', $id)->first(['h.*', 'p.descripcion as preliquidacion']);
        if ($cabecera === null) {
            return null;
        }
        $solicitud = $this->solicitudes($id)[$id] ?? null;
        $filas = $this->filas($id);

        return [
            'id' => $id,
            'fecha' => (string) $cabecera->fecha,
            'mes' => sprintf('%04d-%02d', $cabecera->vigencia, $cabecera->mes),
            'descripcion' => (string) $cabecera->descripcion,
            'retroactivo' => (bool) $cabecera->retroactivo,
            'preliquidacion' => (int) $cabecera->novedad_id,
            'solicitud' => $solicitud,
            'planilla' => $this->planillas($id)[$id] ?? null,
            'estado' => EstadoPago::de((string) $cabecera->estado, $solicitud !== null)->value,
            'filas' => $filas,
            'descuentos' => $this->descuentos($id, $filas),
        ];
    }

    /** @return list<array<string, mixed>>  en el orden en que se guardaron */
    public function filas(int $id): array
    {
        return array_values($this->db->table(self::DETALLE.' as d')->leftJoin('terceros as t', 't.cedulanit', '=', 'd.cedulanit')
            ->leftJoin('ccpetsectores as s', 's.codigo', '=', $this->db->raw('LEFT(d.indicador_producto, 2)'))->where('d.id_nom', $id)->orderBy('d.id')
            ->get(['d.id as renglon', 'd.cedulanit', 'd.idfuncionario', 'd.tipopago', 'd.detalle', 'd.salbas', 'd.diaslab', 'd.devendias', 'd.ibc', 'd.salud', 'd.pension', 'd.fondosolid', 'd.retefte', 'd.otrasdeduc', 'd.totaldeduc', 'd.netopagar', 's.nombre as sector',
                ...array_map(static fn (string $columna): string => "t.$columna", TerceroRecord::NAME_COLUMNS)])
            ->map(static fn (object $fila): array => [
                'type' => 'det',
                'renglon' => (int) $fila->renglon,
                'contrato_id' => (int) $fila->idfuncionario,
                'documento' => (string) $fila->cedulanit,
                'nombre_tercero' => TerceroRecord::name($fila),
                'tipo_pago' => (string) $fila->tipopago,
                'nombre' => (string) $fila->detalle,
                'salario' => (float) $fila->salbas,
                'dias' => (int) $fila->diaslab,
                'total' => (float) $fila->devendias,
                'valor_ibc' => (float) $fila->ibc,
                'valor_salud_empleado' => (float) $fila->salud,
                'valor_pension_empleado' => (float) $fila->pension,
                'valor_fondo' => (float) $fila->fondosolid,
                'valor_retencion' => (float) $fila->retefte,
                'valor_descuento' => (float) $fila->otrasdeduc,
                'valor_total_descuentos' => (float) $fila->totaldeduc,
                'valor_neto' => (float) $fila->netopagar,
                'sector' => (string) ($fila->sector ?? '') ?: 'FUNCIONAMIENTO',
            ])->all());
    }

    /**
     * Los días de vacaciones que cotizan en la nómina: ya se pagaron, no suman al pago.
     *
     * @param  array<string, mixed>  $fila
     */
    public static function yaSePago(array $fila): bool
    {
        return $fila['nombre'] === AportesDelMesRepository::VACACIONES;
    }

    /**
     * Lo descontado por un pago de un contrato, en todos sus renglones: quien ascendió tiene dos sueldos.
     *
     * @return array{salud: float, pension: float, fondo: float}
     */
    public function descontado(int $id, int $contrato, string $documento, string $tipo, string $nombre): array
    {
        $suma = $this->db->table(self::DETALLE)->where(['id_nom' => $id, 'idfuncionario' => (string) $contrato, 'cedulanit' => $documento, 'tipopago' => $tipo, 'detalle' => $nombre])
            ->selectRaw('SUM(valor_salud_empleado) salud, SUM(valor_pension_empleado) pension, SUM(valor_fondo) fondo')->first();

        return ['salud' => (float) $suma?->salud, 'pension' => (float) $suma?->pension, 'fondo' => (float) $suma?->fondo];
    }

    /**
     * El cargo que tenía cada contrato en el mes que se pagó, y no el de hoy.
     *
     * @param  list<int>  $contratos
     * @param  list<int>  $preliquidaciones  las que se pagaron
     * @param  string  $mes  AAAA-MM
     * @return array<int, string>  por contrato; con dos cargos en el mes, los dos
     */
    public function cargos(array $contratos, array $preliquidaciones, string $mes): array
    {
        $contratos = array_values(array_unique($contratos));
        $nombres = $this->db->table('planaccargos')->pluck('nombrecargo', 'codcargo');
        $pagados = $this->db->table('hum_novedadespagos')->whereIn('codigo', $preliquidaciones)->whereNotNull('cargo_id')->orderBy('id')->get(['idfun', 'cargo_id'])
            ->groupBy(static fn (object $fila): int => (int) $fila->idfun)->map(static fn (Collection $filas): array => $filas->pluck('cargo_id')->map(static fn (mixed $cargo): int => (int) $cargo)->unique()->values()->all())->all();
        $historial = (new CargoRepository($this->db))->todos();
        $actuales = $this->db->table('hum_contratos')->whereIn('id', $contratos)->pluck('cargo_id', 'id');
        $ultimo = (new Mes(...array_map(intval(...), explode('-', $mes))))->ultimoDia()->format('Y-m-d');

        $cargos = [];
        foreach ($contratos as $contrato) {
            $suyos = $pagados[$contrato] ?? [($historial[$contrato] ?? null)?->pagado($ultimo) ?? (int) ($actuales[$contrato] ?? 0)];
            $cargos[$contrato] = implode(' / ', array_filter(array_map(static fn (int $cargo): string => trim((string) ($nombres[$cargo] ?? '')), $suyos)));
        }

        return $cargos;
    }

    /**
     * @param  list<array<string, mixed>>  $filas
     * @return list<array{documento: string, nombre: string, descripcion: string, valor: float, tipo: string, nombre_tipo: string, restado: bool}>
     */
    private function descuentos(int $id, array $filas): array
    {
        $nombres = array_column($filas, 'nombre_tercero', 'documento');
        $conDescuento = [];
        foreach ($filas as $fila) {
            if ($fila['valor_descuento'] > 0) {
                $conDescuento[$fila['documento'].'|'.$fila['tipo_pago']] = true;
            }
        }

        return array_values($this->db->table(self::DESCUENTOS.' as d')->leftJoin('humvariablesretenciones as v', 'v.codigo', '=', 'd.tipo_retencion')
            ->where('d.id_nom', $id)->where('d.tipo_descuento', 'DE')->orderBy('d.id')->get(['d.tercero', 'd.descripcion', 'd.valor', 'd.tipo_pago', 'd.tipo_retencion', 'v.nombre'])
            ->map(static fn (object $fila): array => [
                'documento' => (string) $fila->tercero, 'nombre' => $nombres[$fila->tercero] ?? '', 'descripcion' => (string) $fila->descripcion, 'valor' => (float) $fila->valor,
                'tipo' => (string) $fila->tipo_retencion, 'nombre_tipo' => trim((string) ($fila->nombre ?? '')) ?: 'Otros descuentos',
                'restado' => isset($conDescuento[$fila->tercero.'|'.$fila->tipo_pago]),
            ])->all());
    }
}
