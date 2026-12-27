<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarComprobantes;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Modules\Tesoreria\Egreso\PagosSql;

/**
 * Lee el auxiliar por comprobante: los documentos de un tipo que suman en
 * una celda de la ejecución de gastos o de inversión. Reemplaza
 * presupuesto_ccpet/AuxiliarGastos/ccp-auxiliarporcomprobantedata.php.
 *
 * Como la legacy:
 * - disponibilidades y compromisos: una fila por documento y movimiento (el
 *   201 en Valor, cada reversión en Valor reversado);
 * - la cuenta y el CPC de la fila son los de la primera línea del rubro; con
 *   el detalle por cuenta, una fila por cuenta;
 * - la cuenta se compara por el comienzo (`LIKE 'cuenta%'`); el BPIN y el
 *   indicador, exactos aunque estén vacíos (en funcionamiento, las líneas sin
 *   BPIN);
 * - la cadena de cada fila: los RP del CDP, las órdenes de pago de esos RP y
 *   sus egresos, y las nóminas del RP (`hum_nom_cdp_rp`) y sus egresos de
 *   nómina.
 *
 * Con las reglas de la ejecución nueva, para que el neto (valor menos
 * reversado) sea el valor de la celda (diferencias deliberadas, ver
 * docs/es/presupuesto/auxiliar-comprobantes.md):
 * - la dependencia, el medio de pago y la vigencia del gasto se comparan
 *   exactos (la legacy usaba `LIKE '%valor%'`);
 * - la vigencia es la de las dos fechas (la legacy tomaba la de la inicial);
 * - en inversión solo entran los documentos con su 201 en el rango, y en
 *   funcionamiento nada si el rubro no tiene un 201 en el rango (la legacy
 *   listaba toda reversión del rango);
 * - una reversión suma sus líneas 4xx aunque su tipo no sea el de la
 *   cabecera (la legacy dejaba vivo un RP reversado con cabecera 401 y
 *   líneas 402);
 * - las órdenes y los egresos anulados o reversados no entran (la legacy los
 *   listaba con su valor);
 * - la obligación de nómina es el RP de una nómina aprobada no anulada, con
 *   sus reversiones del rango, por la fecha del RP (la legacy sumaba también
 *   las líneas reversadas, por la fecha de la nómina);
 * - los egresos de nómina, solo los activos y sin los tipos SE, PE, DS, RE
 *   y FS.
 */
final readonly class AuxiliarComprobantesQuery
{
    private const array SIN_DESCUENTOS = ['SE', 'PE', 'DS', 'RE', 'FS'];

    public function __construct(private Connection $db)
    {
    }

    public function auxiliar(FiltrosComprobantes $filtros): AuxiliarComprobantes
    {
        $comprobantes = match ($filtros->tipo) {
            FiltrosComprobantes::DISPONIBILIDAD => $this->disponibilidades($filtros),
            FiltrosComprobantes::COMPROMISO => $this->compromisos($filtros),
            FiltrosComprobantes::OBLIGACION => [...$this->ordenes($filtros), ...$this->nominas($filtros)],
            default => [...$this->egresos($filtros), ...$this->egresosNomina($filtros)],
        };

        return new AuxiliarComprobantes($filtros, $comprobantes, $this->nombres($filtros));
    }

    /**
     * @return list<Comprobante>
     */
    public function disponibilidades(FiltrosComprobantes $filtros): array
    {
        $grupos = $this->delRango($this->agrupar($this->documentos($filtros, 'ccpetcdp', 'objeto')->get(), $filtros->porCuenta), $filtros);
        $rps = $this->mapa('ccpetrp', 'idcdp', 'consvigencia', $this->claves($grupos, fn (object $g): string => $g->numero), $filtros->vigencias());
        $cadenas = $this->cadenas($filtros->vigencias(), array_merge([], ...array_values($rps)));

        return array_map(function (object $g) use ($rps, $cadenas): Comprobante {
            $rpsDelCdp = $rps[$g->vigencia.'|'.$g->numero] ?? [];

            return $this->comprobante($g, cdps: [$g->numero], rps: $rpsDelCdp, cadena: $this->unir($cadenas, $g->vigencia, $rpsDelCdp));
        }, $grupos);
    }

    /**
     * @return list<Comprobante>
     */
    public function compromisos(FiltrosComprobantes $filtros): array
    {
        $grupos = $this->delRango($this->agrupar($this->documentos($filtros, 'ccpetrp', 'detalle')->addSelect('CAB.idcdp AS cdp')->groupBy('CAB.idcdp')->get(), $filtros->porCuenta), $filtros);
        $cadenas = $this->cadenas($filtros->vigencias(), $this->claves($grupos, fn (object $g): string => $g->numero));

        return array_map(fn (object $g): Comprobante => $this->comprobante($g, cdps: self::lista([$g->cdp]), rps: [$g->numero], cadena: $this->unir($cadenas, $g->vigencia, [$g->numero])), $grupos);
    }

    /**
     * Las órdenes de pago del rango, sin las anuladas ni las reversadas.
     *
     * @return list<Comprobante>
     */
    public function ordenes(FiltrosComprobantes $filtros): array
    {
        $query = $this->db->table('tesoordenpago_det as DET')
            ->join('tesoordenpago as CAB', fn ($join) => $join->on('CAB.id_orden', '=', 'DET.id_orden')->on('CAB.tipo_mov', '=', 'DET.tipo_mov'))
            ->whereIn('DET.vigencia', $filtros->vigencias())
            ->whereBetween('CAB.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->whereNotIn('CAB.estado', ['N', 'R']);
        $this->filtrar($query, $filtros, 'DET.seccion_presupuestal', 'DET.medio_pago', 'DET.codigo_vigenciag', 'DET.fuente', 'DET.cuentap', 'DET.bpim', 'DET.indicador_producto');
        $lineas = $query->groupBy('CAB.id_orden', 'CAB.vigencia', 'CAB.tipo_mov', 'DET.cuentap', 'DET.productoservicio')
            ->selectRaw('CAB.id_orden AS numero, CAB.vigencia, CAB.tipo_mov, MIN(CAB.fecha) AS fecha, MIN(CAB.conceptorden) AS objeto, MIN(CAB.id_rp) AS rp,
                DET.cuentap AS cuenta, DET.productoservicio AS cpc, SUM(DET.valor) AS valor, MIN(DET.id_det) AS primera')->get();
        $grupos = $this->agrupar($lineas, $filtros->porCuenta);
        $cdps = $this->mapa('ccpetrp', 'consvigencia', 'idcdp', $this->claves($grupos, fn (object $g): string => (string) $g->rp), $filtros->vigencias());
        $egresos = $this->egresosDe('tesoegresos', $this->claves($grupos, fn (object $g): string => $g->numero));

        return array_map(fn (object $g): Comprobante => $this->comprobante(
            $g,
            cdps: $cdps[$g->vigencia.'|'.$g->rp] ?? [],
            rps: self::lista([$g->rp]),
            cadena: ['obligaciones' => [$g->numero], 'nominas' => [], 'egresos' => $egresos[$g->numero] ?? [], 'egresos_nomina' => []],
        ), $grupos);
    }

    /**
     * Las obligaciones de nómina: los RP de las nóminas aprobadas no anuladas
     * (una vez aunque se aprobaran dos veces), con sus reversiones del rango.
     * El número es el de la nómina.
     *
     * @return list<Comprobante>
     */
    public function nominas(FiltrosComprobantes $filtros): array
    {
        $aprobadas = $this->db->table('humnomina_aprobado')->where('estado', '!=', 'N')->groupBy('vigencia', 'id_rp')
            ->selectRaw('vigencia, id_rp, MIN(id_nom) AS id_nom');
        $query = $this->documentos($filtros, 'ccpetrp', 'detalle')
            ->joinSub($aprobadas, 'HN', fn ($join) => $join->on('HN.id_rp', '=', 'CAB.consvigencia')->on('HN.vigencia', '=', 'CAB.vigencia'))
            ->addSelect('HN.id_nom AS nomina', 'CAB.idcdp AS cdp')->groupBy('HN.id_nom', 'CAB.idcdp');
        $grupos = $this->delRango($this->agrupar($query->get(), $filtros->porCuenta), $filtros);
        $egresos = $this->egresosDe('tesoegresosnomina', $this->claves($grupos, fn (object $g): string => (string) $g->nomina));

        return array_map(function (object $g) use ($egresos): Comprobante {
            $rp = $g->numero;
            $g->numero = (string) $g->nomina;

            return $this->comprobante($g, Comprobante::NOMINA, self::lista([$g->cdp]), [$rp], [
                'obligaciones' => [], 'nominas' => [$g->numero], 'egresos' => [], 'egresos_nomina' => $egresos[$g->numero] ?? [],
            ]);
        }, $grupos);
    }

    /**
     * Los egresos del rango no anulados ni reversados, con lo que pagaron de las
     * líneas de su orden.
     *
     * @return list<Comprobante>
     */
    public function egresos(FiltrosComprobantes $filtros): array
    {
        $query = $this->db->table('tesoordenpago_det as DET')->join('tesoegresos as TE', 'TE.id_orden', '=', 'DET.id_orden')
            ->whereIn('DET.vigencia', $filtros->vigencias())
            ->whereBetween('TE.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->whereNotIn('TE.estado', ['N', 'R']);
        $this->filtrar($query, $filtros, 'DET.seccion_presupuestal', 'DET.medio_pago', 'DET.codigo_vigenciag', 'DET.fuente', 'DET.cuentap', 'DET.bpim', 'DET.indicador_producto');
        $lineas = $query->groupBy('TE.id_egreso', 'TE.tipo_mov', 'DET.cuentap', 'DET.productoservicio')
            ->selectRaw('TE.id_egreso AS numero, MIN(DET.vigencia) AS vigencia, TE.tipo_mov, MIN(TE.fecha) AS fecha, MIN(TE.concepto) AS objeto, MIN(TE.id_orden) AS orden,
                DET.cuentap AS cuenta, DET.productoservicio AS cpc, SUM('.PagosSql::rubro('TE', 'DET').') AS valor, MIN(DET.id_det) AS primera')->get();
        $grupos = $this->agrupar($lineas, $filtros->porCuenta);
        $rps = [];
        $ordenes = $this->claves($grupos, fn (object $g): string => (string) $g->orden);
        foreach (array_chunk($ordenes, 500) as $lote) {
            foreach ($this->db->table('tesoordenpago')->whereIn('id_orden', $lote)->where('tipo_mov', '201')->get(['id_orden', 'vigencia', 'id_rp']) as $orden) {
                $rps[(string) $orden->id_orden] = [(string) $orden->vigencia, (string) $orden->id_rp];
            }
        }
        $cdps = $this->mapa('ccpetrp', 'consvigencia', 'idcdp', array_values(array_unique(array_map(fn (array $rp): string => $rp[1], $rps))), $filtros->vigencias());

        return array_map(function (object $g) use ($rps, $cdps): Comprobante {
            [$vigencia, $rp] = $rps[(string) $g->orden] ?? ['', ''];

            return $this->comprobante($g, cdps: $cdps[$vigencia.'|'.$rp] ?? [], rps: self::lista([$rp]), cadena: [
                'obligaciones' => [(string) $g->orden], 'nominas' => [], 'egresos' => [$g->numero], 'egresos_nomina' => [],
            ]);
        }, $grupos);
    }

    /**
     * Los egresos de nómina activos del rango, con lo devengado.
     *
     * @return list<Comprobante>
     */
    public function egresosNomina(FiltrosComprobantes $filtros): array
    {
        $query = $this->db->table('tesoegresosnomina_det as DET')->join('tesoegresosnomina as TE', 'TE.id_egreso', '=', 'DET.id_egreso')
            ->whereIn('TE.vigencia', $filtros->vigencias())
            ->whereBetween('TE.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->where('TE.estado', 'S')
            ->whereNotIn('DET.tipo', self::SIN_DESCUENTOS);
        $this->filtrar($query, $filtros, 'DET.seccion_presupuestal', 'DET.medio_pago', 'DET.vigencia_gasto', 'DET.fuente', 'DET.cuentap', 'DET.bpin', 'DET.indicador_producto');
        $lineas = $query->groupBy('TE.id_egreso', 'TE.vigencia', 'DET.cuentap', 'DET.productoservicio')
            ->selectRaw("TE.id_egreso AS numero, TE.vigencia, '201' AS tipo_mov, MIN(TE.fecha) AS fecha, MIN(TE.concepto) AS objeto, MIN(TE.id_orden) AS nomina,
                DET.cuentap AS cuenta, DET.productoservicio AS cpc, SUM(DET.valordevengado) AS valor, MIN(DET.id_det) AS primera")->get();
        $grupos = $this->agrupar($lineas, $filtros->porCuenta);
        $cdps = $this->mapa('hum_nom_cdp_rp', 'nomina', 'cdp', $this->claves($grupos, fn (object $g): string => (string) $g->nomina), $filtros->vigencias());
        $rps = $this->mapa('hum_nom_cdp_rp', 'nomina', 'rp', $this->claves($grupos, fn (object $g): string => (string) $g->nomina), $filtros->vigencias());

        return array_map(fn (object $g): Comprobante => $this->comprobante(
            $g,
            Comprobante::NOMINA,
            $cdps[$g->vigencia.'|'.$g->nomina] ?? [],
            $rps[$g->vigencia.'|'.$g->nomina] ?? [],
            ['obligaciones' => [], 'nominas' => [(string) $g->nomina], 'egresos' => [], 'egresos_nomina' => [$g->numero]],
        ), $grupos);
    }

    /**
     * Las líneas de CDP o RP del rubro en el rango, por documento,
     * movimiento, cuenta y CPC: el 201 con sus líneas 201 y cada reversión
     * con las líneas de reversión, como la ejecución (la legacy unía el tipo
     * exacto, y una reversión 401 con líneas 402 no restaba).
     */
    private function documentos(FiltrosComprobantes $filtros, string $tabla, string $objeto): Builder
    {
        $query = $this->db->table($tabla.'_detalle as DET')
            ->join($tabla.' as CAB', fn ($join) => $join->on('CAB.consvigencia', '=', 'DET.consvigencia')->on('CAB.vigencia', '=', 'DET.vigencia'))
            ->whereIn('CAB.vigencia', $filtros->vigencias())
            ->whereBetween('CAB.fecha', [$filtros->fechaInicial, $filtros->fechaFinal])
            ->whereRaw("((CAB.tipo_mov = '201' AND DET.tipo_mov = '201') OR (CAB.tipo_mov LIKE '4%' AND DET.tipo_mov LIKE '4%'))");
        $this->filtrar($query, $filtros, 'DET.seccion_presupuestal', 'DET.medio_pago', 'DET.codigo_vigenciag', 'DET.fuente', 'DET.cuenta', 'DET.bpim', 'DET.indicador_producto');

        return $query->groupBy('CAB.consvigencia', 'CAB.vigencia', 'CAB.tipo_mov', 'DET.cuenta', 'DET.productoservicio')
            ->selectRaw("CAB.consvigencia AS numero, CAB.vigencia, CAB.tipo_mov, MIN(CAB.fecha) AS fecha, MIN(CAB.{$objeto}) AS objeto,
                DET.cuenta, DET.productoservicio AS cpc, SUM(DET.valor) AS valor, MIN(DET.id_cdpdetalle) AS primera");
    }

    /**
     * Lo que la ejecución cuenta de las disponibilidades y compromisos: en
     * inversión, los documentos con su 201 en el rango (la reversión de un
     * documento anterior no resta); en funcionamiento, todo, si el rubro tiene
     * algún 201 en el rango, o nada.
     *
     * @param  list<object>  $grupos
     * @return list<object>
     */
    private function delRango(array $grupos, FiltrosComprobantes $filtros): array
    {
        $conDocumento = [];
        foreach ($grupos as $grupo) {
            if ((string) $grupo->tipo_mov === '201') {
                $conDocumento[$grupo->vigencia.'|'.$grupo->numero] = true;
            }
        }
        if (! $filtros->esInversion()) {
            return $conDocumento === [] ? [] : $grupos;
        }

        return array_values(array_filter($grupos, fn (object $grupo): bool => isset($conDocumento[$grupo->vigencia.'|'.$grupo->numero])));
    }

    private function filtrar(Builder $query, FiltrosComprobantes $filtros, string $seccion, string $medio, string $vigenciaGasto, string $fuente, string $cuenta, string $bpin, string $indicador): void
    {
        foreach ([$seccion => $filtros->dependencia, $medio => $filtros->medioPago, $vigenciaGasto => $filtros->vigenciaGasto] as $columna => $valor) {
            if ($valor !== '') {
                $query->where($columna, $valor);
            }
        }
        $query->where($fuente, $filtros->fuente)->where($bpin, $filtros->bpin)->where($indicador, $filtros->indicador);
        if ($filtros->cuenta !== '') {
            $query->where($cuenta, 'like', addcslashes($filtros->cuenta, '%_\\').'%');
        }
    }

    /**
     * Junta las líneas en filas: por documento y movimiento (y cuenta, con el
     * detalle por cuenta), con la cuenta y el CPC de la primera línea, en el
     * orden del número.
     *
     * @param  iterable<object>  $lineas
     * @return list<object>
     */
    private function agrupar(iterable $lineas, bool $porCuenta): array
    {
        $grupos = [];
        foreach ($lineas as $linea) {
            $linea->numero = (string) $linea->numero;
            $linea->vigencia = (string) $linea->vigencia;
            $clave = implode('|', [$linea->vigencia, $linea->numero, $linea->tipo_mov, $porCuenta ? $linea->cuenta : '', $linea->nomina ?? '']);
            if (! isset($grupos[$clave])) {
                $grupos[$clave] = clone $linea;
                $grupos[$clave]->valor = 0.0;
            } elseif ((int) $linea->primera < (int) $grupos[$clave]->primera) {
                $valor = $grupos[$clave]->valor;
                $grupos[$clave] = clone $linea;
                $grupos[$clave]->valor = $valor;
            }
            $grupos[$clave]->valor += (float) $linea->valor;
        }
        $grupos = array_values($grupos);
        usort($grupos, fn (object $a, object $b): int => [$a->vigencia, (int) $a->numero, $a->numero, (string) $a->tipo_mov, (string) $a->cuenta]
            <=> [$b->vigencia, (int) $b->numero, $b->numero, (string) $b->tipo_mov, (string) $b->cuenta]);

        return $grupos;
    }

    /**
     * @param  array{obligaciones: list<string>, nominas: list<string>, egresos: list<string>, egresos_nomina: list<string>}  $cadena
     * @param  list<string>  $cdps
     * @param  list<string>  $rps
     */
    private function comprobante(object $grupo, string $clase = Comprobante::DOCUMENTO, array $cdps = [], array $rps = [], array $cadena = ['obligaciones' => [], 'nominas' => [], 'egresos' => [], 'egresos_nomina' => []]): Comprobante
    {
        $reversion = str_starts_with((string) $grupo->tipo_mov, '4');
        $valor = round((float) $grupo->valor, 2);

        return new Comprobante(
            $clase,
            $grupo->numero,
            $grupo->vigencia,
            (string) $grupo->fecha,
            trim((string) $grupo->objeto),
            (string) $grupo->tipo_mov,
            (string) $grupo->cuenta,
            $this->nombreCuenta((string) $grupo->cuenta),
            (string) $grupo->cpc,
            $this->nombreCpc((string) $grupo->cpc),
            $reversion ? 0.0 : $valor,
            $reversion ? $valor : 0.0,
            $cdps,
            $rps,
            $cadena['obligaciones'],
            $cadena['nominas'],
            $cadena['egresos'],
            $cadena['egresos_nomina'],
        );
    }

    /**
     * Las órdenes, nóminas y egresos de unos RP, por "vigencia|rp".
     *
     * @param  list<string>  $vigencias
     * @param  list<string>  $rps
     * @return array{ordenes: array<string, list<string>>, nominas: array<string, list<string>>, egresos: array<string, list<string>>, egresos_nomina: array<string, list<string>>}
     */
    private function cadenas(array $vigencias, array $rps): array
    {
        $rps = array_values(array_unique($rps));
        $ordenes = $this->mapa('tesoordenpago', 'id_rp', 'id_orden', $rps, $vigencias);
        $nominas = $this->mapa('hum_nom_cdp_rp', 'rp', 'nomina', $rps, $vigencias);

        return [
            'ordenes' => $ordenes,
            'nominas' => $nominas,
            'egresos' => $this->egresosDe('tesoegresos', array_values(array_unique(array_merge([], ...array_values($ordenes))))),
            'egresos_nomina' => $this->egresosDe('tesoegresosnomina', array_values(array_unique(array_merge([], ...array_values($nominas))))),
        ];
    }

    /**
     * @param  array{ordenes: array<string, list<string>>, nominas: array<string, list<string>>, egresos: array<string, list<string>>, egresos_nomina: array<string, list<string>>}  $cadenas
     * @param  list<string>  $rps
     * @return array{obligaciones: list<string>, nominas: list<string>, egresos: list<string>, egresos_nomina: list<string>}
     */
    private function unir(array $cadenas, string $vigencia, array $rps): array
    {
        $ordenes = self::lista(array_merge([], ...array_map(fn (string $rp): array => $cadenas['ordenes'][$vigencia.'|'.$rp] ?? [], $rps)));
        $nominas = self::lista(array_merge([], ...array_map(fn (string $rp): array => $cadenas['nominas'][$vigencia.'|'.$rp] ?? [], $rps)));

        return [
            'obligaciones' => $ordenes,
            'nominas' => $nominas,
            'egresos' => self::lista(array_merge([], ...array_map(fn (string $orden): array => $cadenas['egresos'][$orden] ?? [], $ordenes))),
            'egresos_nomina' => self::lista(array_merge([], ...array_map(fn (string $nomina): array => $cadenas['egresos_nomina'][$nomina] ?? [], $nominas))),
        ];
    }

    /**
     * Los valores de `$valor` de una tabla por "vigencia|clave", para unas
     * claves y vigencias.
     *
     * @param  list<string>  $claves
     * @param  list<string>  $vigencias
     * @return array<string, list<string>>
     */
    private function mapa(string $tabla, string $clave, string $valor, array $claves, array $vigencias): array
    {
        $mapa = [];
        foreach (array_chunk(array_values(array_filter($claves, fn (string $c): bool => $c !== '')), 500) as $lote) {
            $filas = $this->db->table($tabla)->whereIn($clave, $lote)->whereIn('vigencia', $vigencias)->distinct()->get(['vigencia', $clave.' as clave', $valor.' as valor']);
            foreach ($filas as $fila) {
                $mapa[$fila->vigencia.'|'.$fila->clave][] = (string) $fila->valor;
            }
        }

        return array_map(fn (array $valores): array => self::lista($valores), $mapa);
    }

    /**
     * Los egresos de unas órdenes (o nóminas, en `tesoegresosnomina`), por
     * orden.
     *
     * @param  list<string>  $ordenes
     * @return array<string, list<string>>
     */
    private function egresosDe(string $tabla, array $ordenes): array
    {
        $mapa = [];
        foreach (array_chunk(array_values(array_filter($ordenes, fn (string $o): bool => $o !== '')), 500) as $lote) {
            foreach ($this->db->table($tabla)->whereIn('id_orden', $lote)->distinct()->get(['id_orden', 'id_egreso']) as $fila) {
                $mapa[(string) $fila->id_orden][] = (string) $fila->id_egreso;
            }
        }

        return array_map(fn (array $valores): array => self::lista($valores), $mapa);
    }

    /**
     * @param  list<object>  $grupos
     * @param  callable(object): string  $valor
     * @return list<string>
     */
    private function claves(array $grupos, callable $valor): array
    {
        return array_values(array_unique(array_map($valor, $grupos)));
    }

    /**
     * Sin vacíos ni repetidos, en orden numérico.
     *
     * @param  list<mixed>  $valores
     * @return list<string>
     */
    private static function lista(array $valores): array
    {
        $valores = array_values(array_unique(array_filter(array_map(fn (mixed $v): string => trim((string) $v), $valores), fn (string $v): bool => $v !== '' && $v !== '0')));
        usort($valores, fn (string $a, string $b): int => [(int) $a, $a] <=> [(int) $b, $b]);

        return $valores;
    }

    private function nombreCuenta(string $codigo): string
    {
        static $cache = [];
        if ($codigo === '') {
            return '';
        }

        return $cache[spl_object_id($this->db)][$codigo] ??= (string) ($this->db->table('cuentasccpet')->where('codigo', $codigo)->orderByDesc('version')->value('nombre') ?? '');
    }

    /**
     * El título del CPC: servicios si empieza por 5 o más, bienes
     * transportables si no, como la legacy.
     */
    private function nombreCpc(string $codigo): string
    {
        static $cache = [];
        if ($codigo === '') {
            return '';
        }

        return $cache[spl_object_id($this->db)][$codigo] ??= (string) ($this->db->table((int) $codigo[0] >= 5 ? 'ccpetservicios' : 'ccpetbienestransportables')
            ->where('grupo', $codigo)->value('titulo') ?? '');
    }

    /**
     * Los nombres de la fuente, la dependencia y la vigencia del gasto, para
     * el encabezado; una tabla que falta deja el nombre vacío.
     *
     * @return array<string, string>
     */
    private function nombres(FiltrosComprobantes $filtros): array
    {
        $leer = function (string $tabla, string $columna, string $valor, string $nombre): string {
            if ($valor === '') {
                return '';
            }
            try {
                return (string) ($this->db->table($tabla)->where($columna, $valor)->value($nombre) ?? '');
            } catch (QueryException) {
                return '';
            }
        };

        return [
            'fuente' => $leer('ccpet_fuentes_cuipo', 'codigo_fuente', $filtros->fuente, 'nombre'),
            'dependencia' => $leer('pptoseccion_presupuestal', 'id_seccion_presupuestal', $filtros->dependencia, 'nombre'),
            'vigencia_gasto' => $leer('ccpet_vigenciadelgasto', 'codigo', $filtros->vigenciaGasto, 'nombre'),
        ];
    }
}
