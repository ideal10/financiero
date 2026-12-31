<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Liquidacion;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Modules\GestionHumana\Contrato\CondicionesNomina;
use Modules\GestionHumana\Novedad\ClaseNovedad;
use Modules\GestionHumana\Parafiscal\ParafiscalRepository;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Los pagos de una preliquidación por persona, listos para CalculoLiquidacion: cada renglón con lo
 * de su propio contrato, los días de vacaciones y de incapacidad, los descuentos del mes y la
 * retención. Lo usan el pago, la retención y la planilla.
 */
final readonly class PagosPreliquidacion
{
    /** `novedad` de los renglones que se agregan: no están en la preliquidación. */
    public const int INCAPACIDAD = 1;

    public const int VACACIONES = 2;

    /** Los que un retroactivo vuelve a calcular. */
    public const array CON_RETROACTIVO = [self::SUELDO, self::ALIMENTACION, self::TRANSPORTE];

    private const string SUELDO = '01';

    private const string ALIMENTACION = '04';

    private const string TRANSPORTE = '05';

    private const string NOMBRE_INCAPACIDAD = 'INCAPACIDADES - SUELDO PERSONAL DE NOMINA';

    /** Lo que paga la entidad => su código en `humparafiscalesccpet`. */
    private const array TARIFAS = ['salud_empresa' => '26', 'pension_empresa' => '25', 'aporte_ccf' => '28', 'aporte_sena' => '31', 'aporte_icbf' => '30', 'aporte_inst' => '33', 'aporte_esap' => '32'];

    private const array MARCAS = ['pse', 'psr', 'ppe', 'ppr', 'parl', 'pccf', 'picbf', 'psena', 'pitec', 'pesap'];

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  bool  $retroactivo  solo lo que falta por el aumento del sueldo y los auxilios, sin descuentos ni retención
     * @param  int|null  $guardado  en la planilla, el retroactivo ya guardado: sale igual aunque el salario haya cambiado después
     * @return list<array{documento: string, nombre: string, novedad_id: int, vigencia: int, mes: int, retroactivo: bool, fecha_ingreso: string, novedades: list<array<string, mixed>>, descuentos: list<array<string, mixed>>, retenciones: list<array<string, mixed>>, sin_descontar: int}>
     *     `descuentos`, los que se restan aquí; `sin_descontar`, cuántos del mes son de un pago que no está en esta nómina
     */
    public function personas(int $preliquidacion, bool $retroactivo = false, ?int $guardado = null): array
    {
        $filas = $this->renglones($preliquidacion, $retroactivo);
        if ($filas->isEmpty()) {
            return [];
        }
        $mes = new Mes((int) $filas[0]->vigencia, (int) $filas[0]->mes);
        $condiciones = (new CondicionesNomina($this->db))->de(array_values(array_unique($filas->map(static fn (object $fila): int => (int) $fila->contrato_id)->all())), $mes->ultimoDia()->format('Y-m-d'));
        $diferencias = $retroactivo ? RetroactivoPreliquidacion::leer($this->db, $preliquidacion, $mes, $guardado) : null;
        $tarifas = $this->db->table(ParafiscalRepository::TABLA)->whereIn('codigo', self::TARIFAS)->pluck('porcentaje', 'codigo');
        $tarifas = array_map(static fn (string $codigo): float => (float) ($tarifas[$codigo] ?? 0) / 100, self::TARIFAS);
        $vacaciones = $this->novedades(ClaseNovedad::Vacacion, $mes);
        $incapacidades = $this->novedades(ClaseNovedad::Incapacidad, $mes);
        $descuentos = $retroactivo ? [] : $this->descuentos($preliquidacion, $mes);
        $retenciones = $retroactivo ? [] : $this->retenciones($preliquidacion);

        $personas = [];
        foreach ($filas->groupBy(static fn (object $fila): string => 'd'.$fila->documento) as $clave => $suyas) {
            $renglones = $this->conNovedades(array_values($suyas->map($this->renglon(...))->all()), $vacaciones[$clave] ?? [], $incapacidades[$clave] ?? []);
            [$renglones, $restados, $sinDescontar] = $this->restar($renglones, $descuentos[$clave] ?? []);
            [$renglones, $retenidos] = $this->retener($renglones, $retenciones[$clave] ?? null);
            if ($diferencias !== null) {
                $renglones = $diferencias->renglones($renglones, static fn (int $contrato): int => $condiciones[$contrato]['renglon']['periodo'] ?? 0);
            }
            $renglones = array_map(static fn (array $renglon): array => [...$renglon, ...$tarifas, ...($condiciones[$renglon['contrato_id']]['renglon'] ?? [])], array_filter($renglones, self::cuenta(...)));
            if ($diferencias !== null && $renglones === []) {
                continue;
            }
            usort($renglones, static fn (array $a, array $b): int => self::orden($a) <=> self::orden($b));
            $ingresos = array_filter(array_map(static fn (object $fila): string => $condiciones[(int) $fila->contrato_id]['ingreso'] ?? '', $suyas->all()));
            $personas[] = [
                'documento' => (string) $suyas[0]->documento, 'nombre' => TerceroRecord::name($suyas[0]),
                'novedad_id' => $preliquidacion, 'vigencia' => $mes->anio, 'mes' => $mes->mes, 'retroactivo' => $retroactivo,
                'fecha_ingreso' => $ingresos === [] ? '' : min($ingresos),
                'novedades' => $renglones, 'descuentos' => $restados, 'retenciones' => $retenidos, 'sin_descontar' => $sinDescontar,
            ];
        }

        return $personas;
    }

    /** @return Collection<int, object> */
    private function renglones(int $preliquidacion, bool $retroactivo): Collection
    {
        return $this->db->table('hum_novedadespagos as d')->join('hum_novedadespagos_cab as c', 'c.id', '=', 'd.codigo')
            ->leftJoin('terceros as t', 't.cedulanit', '=', 'd.documento')->leftJoin('ccpethumvariables as v', 'v.codigo', '=', 'd.tipo')
            ->where('d.codigo', $preliquidacion)->when($retroactivo, static fn ($query) => $query->whereIn('d.tipo', self::CON_RETROACTIVO))->orderBy('d.id')
            ->get(['d.tipo', 'd.idfun as contrato_id', 'd.documento', 'd.cargo_id', 'd.valorb as salario', 'd.dias', 'd.dias_laborados', 'd.valord as total', 'v.nombre', 'c.mes', 'c.vigencia',
                ...array_map(static fn (string $columna): string => "d.$columna", self::MARCAS), ...array_map(static fn (string $columna): string => "t.$columna", TerceroRecord::NAME_COLUMNS)]);
    }

    /** @return array<string, mixed>  el sueldo y los auxilios se pagan por los días trabajados */
    private function renglon(object $fila): array
    {
        return [
            'tipo' => (string) $fila->tipo, 'contrato_id' => (int) $fila->contrato_id, 'documento' => (string) $fila->documento, 'cargo_id' => $fila->cargo_id === null ? null : (int) $fila->cargo_id,
            'salario' => (float) $fila->salario, 'dias' => (int) (in_array($fila->tipo, self::CON_RETROACTIVO, true) ? $fila->dias_laborados : $fila->dias), 'total' => (float) $fila->total,
            'nombre' => (string) $fila->nombre, 'nombre_tercero' => TerceroRecord::name($fila), 'descuento' => 0.0, 'retencion' => 0.0,
            ...array_intersect_key((array) $fila, array_flip(self::MARCAS)),
        ];
    }

    /**
     * Si a la persona se le paga sueldo, agrega sus días de vacaciones y de incapacidad de ese mes:
     * cotizan. Los de vacaciones no, si esta misma nómina paga las vacaciones.
     *
     * @param  list<array<string, mixed>>  $renglones
     * @param  list<object>  $vacaciones
     * @param  list<object>  $incapacidades
     * @return list<array<string, mixed>>
     */
    private function conNovedades(array $renglones, array $vacaciones, array $incapacidades): array
    {
        $tipos = array_column($renglones, 'tipo');
        if (! in_array(self::SUELDO, $tipos, true)) {
            return $renglones;
        }
        $contratos = array_values(array_unique(array_column($renglones, 'contrato_id')));
        $agregar = static function (array $filas, int $novedad, string $nombre) use ($contratos, $renglones): array {
            $agregados = [];
            foreach ($filas as $fila) {
                // Las de 2025 guardaron un número de contrato que hoy es de otra persona.
                $contrato = in_array((int) $fila->cod_fun, $contratos, true) ? (int) $fila->cod_fun : $contratos[0];
                $agregados[$contrato] ??= [
                    'tipo' => self::SUELDO, 'contrato_id' => $contrato, 'documento' => $renglones[0]['documento'], 'cargo_id' => null, 'desde' => (string) $fila->fecha_ini,
                    'salario' => (float) $fila->salario, 'dias' => 0, 'total' => 0.0, 'nombre' => $nombre, 'nombre_tercero' => $renglones[0]['nombre_tercero'], 'descuento' => 0.0, 'retencion' => 0.0, 'novedad' => $novedad,
                    'pse' => $fila->paga_ibc, 'psr' => $fila->paga_ibc, 'ppe' => $fila->paga_ibc, 'ppr' => $fila->paga_ibc, 'parl' => $fila->paga_arl,
                    'pccf' => $fila->paga_para, 'psena' => $fila->paga_para, 'picbf' => $fila->paga_para, 'pitec' => $fila->paga_para, 'pesap' => $fila->paga_para,
                ];
                $agregados[$contrato]['dias'] += (int) $fila->dias;
                $agregados[$contrato]['total'] += (float) $fila->valor;
            }

            return array_values(array_map(static fn (array $una): array => [...$una, 'total' => round($una['total'])], array_filter($agregados, static fn (array $una): bool => $una['dias'] > 0)));
        };

        return [
            ...$renglones,
            ...(in_array(RenglonNomina::VACACIONES, $tipos, true) ? [] : $agregar($vacaciones, self::VACACIONES, AportesDelMesRepository::VACACIONES)),
            ...$agregar($incapacidades, self::INCAPACIDAD, self::NOMBRE_INCAPACIDAD),
        ];
    }

    /**
     * Cada descuento se resta una vez, del pago del que se descuenta. Los de un pago que no está en
     * esta nómina no se guardan: se restan en la que lo tenga.
     *
     * @param  list<array<string, mixed>>  $renglones
     * @param  list<array<string, mixed>>  $descuentos
     * @return array{list<array<string, mixed>>, list<array<string, mixed>>, int}
     */
    private function restar(array $renglones, array $descuentos): array
    {
        $restados = [];
        foreach ($descuentos as $descuento) {
            $indice = RenglonDescuento::deDescuentos($renglones, $descuento['tipo_pago']);
            if ($indice !== null) {
                $renglones[$indice]['descuento'] += $descuento['valor'];
                $restados[] = [...$descuento, 'contrato_id' => $renglones[$indice]['contrato_id']];
            }
        }

        return [$renglones, $restados, count($descuentos) - count($restados)];
    }

    /**
     * @param  list<array<string, mixed>>  $renglones
     * @param  array<string, mixed>|null  $retencion
     * @return array{list<array<string, mixed>>, list<array<string, mixed>>}
     */
    private function retener(array $renglones, ?array $retencion): array
    {
        $indice = $retencion === null ? null : RenglonDescuento::deRetencion($renglones, $retencion['tipo_pago']);
        if ($indice === null) {
            return [$renglones, []];
        }
        $renglones[$indice]['retencion'] = $retencion['valor'];

        return [$renglones, [[...$retencion, 'contrato_id' => $renglones[$indice]['contrato_id']]]];
    }

    /**
     * Lo que paga algo o cotiza. Un renglón en cero que cotiza se conserva: así venía.
     *
     * @param  array<string, mixed>  $renglon
     */
    private static function cuenta(array $renglon): bool
    {
        if (isset($renglon['salario_anterior'])) {
            return $renglon['total'] > 0 || $renglon['cotiza_diferencia'];
        }

        return $renglon['total'] > 0 || isset($renglon['novedad']) || array_any(self::MARCAS, static fn (string $marca): bool => ($renglon[$marca] ?? '') === 'S');
    }

    /**
     * Primero las novedades y luego los pagos por su código: el orden en que se llena el tope de
     * cotización y se reparte el redondeo.
     *
     * @param  array<string, mixed>  $renglon
     * @return list<int|float|string>
     */
    private static function orden(array $renglon): array
    {
        return isset($renglon['novedad'])
            ? [0, 0, 0, $renglon['salario'], $renglon['nombre'], 0]
            : [1, (int) $renglon['tipo'], $renglon['contrato_id'], $renglon['salario'], $renglon['dias'], $renglon['total']];
    }

    /** @return array<string, list<object>>  por 'd' y el documento, con cod_fun, salario, fecha_ini, dias, valor y lo que pagan */
    private function novedades(ClaseNovedad $clase, Mes $mes): array
    {
        return $this->db->table($clase->tablaDetalle().' as d')->join($clase->tabla().' as n', 'n.'.$clase->llave(), '=', 'd.'.$clase->llave())
            ->where('n.estado', 'S')->whereRaw('CAST(d.vigencia AS UNSIGNED) = ? AND CAST(d.mes AS UNSIGNED) = ?', [$mes->anio, $mes->mes])->orderBy('n.'.$clase->llave())
            ->get(['d.doc_funcionario', 'n.cod_fun', 'n.salario', 'n.fecha_ini', 'n.paga_ibc', 'n.paga_arl', 'n.paga_para', 'd.'.$clase->columnaDias().' as dias', 'd.valor_total as valor'])
            ->groupBy(static fn (object $fila): string => 'd'.$fila->doc_funcionario)->map(static fn (Collection $filas): array => array_values($filas->all()))->all();
    }

    /**
     * Las cuotas de ese mes que no se han restado ya en otra nómina.
     *
     * @return array<string, list<array{documento: string, nombre: string, descripcion: string, cuota: int, valor: float, tipo_pago: string, tipo_retencion: string, id_descuento: int}>>  por 'd' y el documento
     */
    private function descuentos(int $preliquidacion, Mes $mes): array
    {
        $restados = $this->db->table('humnomina_det_desc as s')->join('humnomina as h', 'h.id_nom', '=', 's.id_nom')
            ->where('h.estado', '<>', 'N')->where('h.vigencia', (string) $mes->anio)->where('h.mes', $mes->mes)->where('h.novedad_id', '<>', $preliquidacion)->where('s.id_descuento', '>', 0)
            // Antes se guardaban también los que no se habían restado.
            ->whereExists(static fn ($query) => $query->selectRaw('1')->from('humnomina_det as p')->whereColumn('p.id_nom', 's.id_nom')->whereColumn('p.cedulanit', 's.tercero')->whereColumn('p.tipopago', 's.tipo_pago')->where('p.otrasdeduc', '>', 0))
            ->pluck('s.id_descuento')->all();

        return $this->db->table('humretenempleados as c')->join('humretenempleados_det as d', 'd.cab_id', '=', 'c.id')->leftJoin('terceros as t', 't.cedulanit', '=', 'c.empleado')
            ->where('c.estado', 'S')->where('d.estado', 'S')->whereRaw('SUBSTR(d.mes, 1, 7) = ?', [sprintf('%04d-%02d', $mes->anio, $mes->mes)])->whereNotIn('c.id', $restados)->orderBy('c.id')
            ->get(['c.id', 'c.empleado', 'c.descripcion', 'c.id_retencion', 'd.cuota', 'd.valor', 'd.tipo_pago', ...array_map(static fn (string $columna): string => "t.$columna", TerceroRecord::NAME_COLUMNS)])
            ->map(static fn (object $fila): array => [
                'documento' => (string) $fila->empleado, 'nombre' => TerceroRecord::name($fila), 'descripcion' => (string) $fila->descripcion, 'cuota' => (int) $fila->cuota,
                'valor' => (float) $fila->valor, 'tipo_pago' => (string) $fila->tipo_pago, 'tipo_retencion' => (string) $fila->id_retencion, 'id_descuento' => (int) $fila->id,
            ])->groupBy(static fn (array $descuento): string => 'd'.$descuento['documento'])->map(static fn (Collection $suyos): array => array_values($suyos->all()))->all();
    }

    /** @return array<string, array{documento: string, nombre: string, descripcion: string, valor: float, tipo_pago: string, tipo_retencion: string}>  la activa, por 'd' y el documento */
    private function retenciones(int $preliquidacion): array
    {
        $retenciones = [];
        $filas = $this->db->table('hum_retencionesfun as d')->join('hum_retencionesfun_cab as c', 'c.id', '=', 'd.cc')->leftJoin('tesoretenciones as r', 'r.codigo', '=', 'c.tipo_retencion')
            ->where('c.estado', 'S')->where('c.novedad_id', $preliquidacion)->orderBy('d.id')->get(['d.docfuncionario', 'd.nomfuncionario', 'd.valorretencion', 'd.tipopago', 'c.tipo_retencion', 'r.nombre']);
        foreach ($filas as $fila) {
            $retenciones['d'.$fila->docfuncionario] ??= [
                'documento' => (string) $fila->docfuncionario, 'nombre' => trim((string) $fila->nomfuncionario), 'descripcion' => 'RETENCIÓN POR '.$fila->nombre,
                'valor' => (float) $fila->valorretencion, 'tipo_pago' => (string) $fila->tipopago, 'tipo_retencion' => (string) $fila->tipo_retencion,
            ];
        }

        return $retenciones;
    }
}
