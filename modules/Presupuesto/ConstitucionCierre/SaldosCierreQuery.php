<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

use Modules\Tesoreria\Tercero\TerceroRecord;
use Illuminate\Database\Connection;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpQuery;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\LineaRubro;
use Modules\Presupuesto\ConsolidadoRp\RepartoRubros;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\Modificaciones\CatalogoRubros;

/**
 * Los saldos de los RP de una vigencia a 31 de diciembre, que son los que se
 * pueden constituir. Los calcula ConsolidadoRpQuery, para que digan lo mismo
 * que el reporte de compromisos con el rango del año completo.
 *
 * Un saldo negativo (se obligó o se pagó de más) no se constituye.
 */
final readonly class SaldosCierreQuery
{
    private ConsolidadoRpQuery $rps;

    public function __construct(private Connection $db)
    {
        $this->rps = new ConsolidadoRpQuery($db);
    }

    /**
     * Las vigencias que se pueden cerrar, de la más reciente. Las bloqueadas
     * también: se constituye en enero, con el año anterior ya bloqueado, y
     * constituir no cambia su presupuesto.
     *
     * @return list<string>
     */
    public function vigencias(string $hoy): array
    {
        return array_values($this->db->table('admbloqueoanio')->where('anio', '<=', substr($hoy, 0, 4))->orderByDesc('anio')->pluck('anio')
            ->map(static fn (mixed $anio): string => (string) $anio)->unique()->all());
    }

    /**
     * Los saldos positivos: los que se pueden constituir, los que fenecen
     * (LineaConstitucion::fenece()) y los que ya están en una constitución
     * activa, que solo se cuentan. `aviso` dice los egresos que no se pudieron
     * unir a su RP: esos RP salen por pagar aunque estén pagados.
     *
     * @return array{lineas: list<LineaConstitucion>, fenecen: list<LineaConstitucion>, constituidas: array{cantidad: int, valor: float}, aviso: string}
     */
    public function saldos(TipoConstitucion $tipo, string $vigencia): array
    {
        $filtros = new FiltrosConsolidadoRp($vigencia.'-01-01', $vigencia.'-12-31');
        $valores = $this->rps->valores($filtros);
        $encabezados = $this->encabezados($vigencia);
        $soportes = $tipo === TipoConstitucion::CuentasPorPagar ? $this->soportes($vigencia) : [];
        $yaConstituidas = $this->constituidas($tipo, $vigencia);
        $catalogo = new CatalogoRubros($this->db);

        $lineas = [];
        $fenecen = [];
        $constituidas = ['cantidad' => 0, 'valor' => 0.0];
        foreach ($valores as $llave => ['linea' => $linea, 'compromiso' => $compromiso, 'obligacion' => $obligacion, 'pago' => $pago]) {
            $valor = round($tipo === TipoConstitucion::Reservas ? $compromiso - $obligacion : $obligacion - $pago, 2);
            if ($valor <= 0.0) {
                continue;
            }
            $huella = sha1($llave);
            if (isset($yaConstituidas[$huella])) {
                $constituidas['cantidad']++;
                $constituidas['valor'] = round($constituidas['valor'] + $valor, 2);

                continue;
            }
            $documento = RepartoRubros::documento($llave);
            $rp = $encabezados[$documento];
            $rubro = $catalogo->describir(LineaRubro::rubro($linea));
            $fila = new LineaConstitucion(
                $huella,
                (string) $linea->rp,
                (string) $rp->cdp,
                (string) $rp->fecha,
                (string) $rp->documento,
                LineaRubro::texto((string) $rp->tercero),
                LineaRubro::texto((string) $rp->objeto),
                trim((string) $rp->contrato),
                $rubro->nombre('rubro'),
                LineaRubro::texto($rubro->nombre('nombre_rubro')),
                trim((string) $linea->cuenta),
                trim((string) $linea->bpim),
                trim((string) $linea->indicador),
                trim((string) $linea->meta),
                trim((string) $linea->cpc),
                trim((string) $linea->fuente),
                trim((string) $linea->dependencia),
                trim((string) $linea->vigencia_gasto),
                trim((string) $linea->medio_pago),
                $compromiso,
                $obligacion,
                $pago,
                $valor,
                $soportes[$documento]['texto'] ?? '',
                $soportes[$documento]['anticipo'] ?? false,
            );
            if ($fila->fenece()) {
                $fenecen[] = $fila;
            } else {
                $lineas[] = $fila;
            }
        }

        $aviso = $tipo === TipoConstitucion::CuentasPorPagar
            ? (new ConsolidadoRp($filtros, [], [], $this->rps->pagosSinRp($filtros, $valores)))->notaSinRp()
            : '';

        return ['lineas' => $lineas, 'fenecen' => $fenecen, 'constituidas' => $constituidas, 'aviso' => $aviso];
    }

    /**
     * La apropiación definitiva de funcionamiento y de inversión de la
     * vigencia, para comparar las reservas con el 2 % y el 15 % del artículo
     * 78 del Decreto 111 de 1996.
     *
     * @return array{funcionamiento: float, inversion: float}
     */
    public function apropiacion(string $vigencia): array
    {
        $signos = ['inicial' => 1, 'adicion' => 1, 'credito' => 1, 'reduccion' => -1, 'contracredito' => -1];
        $apropiacion = ['funcionamiento' => 0.0, 'inversion' => 0.0];
        foreach ((new EjecucionGastosQuery($this->db, []))->movimientos($this->db, new FiltrosEjecucion($vigencia.'-01-01', $vigencia.'-12-31')) as $movimiento) {
            $signo = $signos[$movimiento->columna] ?? 0;
            if ($movimiento->clase === Movimiento::INVERSION) {
                $apropiacion['inversion'] += $signo * $movimiento->valor;
            } elseif (! str_starts_with($movimiento->cuenta, '2.2')) {
                $apropiacion['funcionamiento'] += $signo * $movimiento->valor;
            }
        }

        return array_map(static fn (float $valor): float => round($valor, 2), $apropiacion);
    }

    /**
     * @return array<string, object> por "vigencia|número"
     */
    private function encabezados(string $vigencia): array
    {
        $filas = $this->db->table('ccpetrp as cab')->leftJoin('terceros as t', 't.cedulanit', '=', 'cab.tercero')
            ->where('cab.tipo_mov', '201')->whereBetween('cab.fecha', [$vigencia.'-01-01', $vigencia.'-12-31'])
            ->selectRaw('cab.vigencia, cab.consvigencia AS rp, cab.idcdp AS cdp, cab.fecha, cab.tercero AS documento, cab.detalle AS objeto, cab.contrato, '.TerceroRecord::nameSql('t').' AS tercero')
            ->get();
        $rps = [];
        foreach ($filas as $fila) {
            $rps[$fila->vigencia.'|'.$fila->rp] ??= $fila;
        }

        return $rps;
    }

    /**
     * Los documentos que obligan cada RP y siguen sin pagar a 31 de
     * diciembre: sus órdenes de pago (y si alguna es de anticipo) y su nómina.
     *
     * @return array<string, array{texto: string, anticipo: bool}> por "vigencia|número"
     */
    private function soportes(string $vigencia): array
    {
        $ordenes = $this->db->table('tesoordenpago as ope')
            ->where('ope.tipo_mov', '201')->whereNotIn('ope.estado', ['R', 'N'])->whereBetween('ope.fecha', [$vigencia.'-01-01', $vigencia.'-12-31'])
            ->whereNotExists(fn ($egreso) => $egreso->from('tesoegresos as egr')->whereColumn('egr.id_orden', 'ope.id_orden')
                ->where('egr.tipo_mov', '201')->whereNotIn('egr.estado', ['R', 'N'])->where('egr.fecha', '<=', $vigencia.'-12-31'))
            ->orderBy('ope.id_orden')->get(['ope.vigencia', 'ope.id_rp', 'ope.id_orden', 'ope.anticipo']);
        $partes = [];
        $anticipos = [];
        foreach ($ordenes as $orden) {
            $rp = $orden->vigencia.'|'.$orden->id_rp;
            $partes[$rp][] = 'Orden '.(int) $orden->id_orden;
            $anticipos[$rp] = ($anticipos[$rp] ?? false) || $orden->anticipo === 'S';
        }
        foreach ($this->db->table('humnomina_aprobado')->where('estado', '!=', 'N')->where('vigencia', $vigencia)->distinct()->orderBy('id_nom')->get(['vigencia', 'id_rp', 'id_nom']) as $nomina) {
            $partes[$nomina->vigencia.'|'.$nomina->id_rp][] = 'Nómina '.$nomina->id_nom;
        }

        $soportes = [];
        foreach ($partes as $rp => $textos) {
            $soportes[$rp] = ['texto' => implode(', ', $textos), 'anticipo' => $anticipos[$rp] ?? false];
        }

        return $soportes;
    }

    /**
     * @return array<string, true> por llave
     */
    private function constituidas(TipoConstitucion $tipo, string $vigencia): array
    {
        return array_fill_keys($this->db->table('ccpet_cierre_constitucion as cab')
            ->join('ccpet_cierre_constitucion_det as det', 'det.constitucion_id', '=', 'cab.id')
            ->where('cab.tipo', $tipo->value)->where('cab.vigencia', $vigencia)->where('cab.estado', 'S')
            ->pluck('det.llave')->all(), true);
    }
}
