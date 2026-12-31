<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use Modules\Tesoreria\Egreso\PagosSql;
use Modules\Tesoreria\Tercero\TerceroNames;
use Illuminate\Database\Connection;
use Modules\Contratacion\RegistroContrato\TipoContrato;
use Modules\Presupuesto\ConsolidadoRp\ConsolidadoRpQuery;
use Modules\Presupuesto\ConsolidadoRp\FiltrosConsolidadoRp;
use Modules\Presupuesto\ConsolidadoRp\LineaRubro;
use Modules\Presupuesto\ConsolidadoRp\RepartoRubros;

/**
 * Lee el reporte de contratos. Reemplaza
 * presupuesto_ccpet/contrato/ccpet-reporteContratos.php, que listaba RP.
 *
 * Como la legacy, un RP es del contrato registrado con su CDP y su vigencia.
 * Lo comprometido, obligado y pagado lo calcula el reporte de compromisos
 * (ConsolidadoRpQuery::valores()), para que los dos digan lo mismo. Las
 * diferencias están en docs/es/contratacion/reporte-contratos.md.
 */
final readonly class ReporteContratosQuery
{
    /** Los RP que se pueden pedir a la vez en movimientos(). */
    private const int MAXIMO_RP = 200;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Las listas de los filtros. Los estados y las alertas usan su nombre como
     * código.
     *
     * @return array<string, list<array{codigo: string, nombre: string}>>
     */
    public function opciones(): array
    {
        $porNombre = static fn (array $casos): array => array_map(static fn (string $nombre): array => ['codigo' => $nombre, 'nombre' => $nombre], array_column($casos, 'value'));
        $documentos = $this->db->table('ccp_registro_contrato')->where('estado', '!=', 'N')->where('supervisor', '!=', 0)->distinct()->pluck('supervisor');
        $nombres = TerceroNames::of($this->db, $documentos);
        $supervisores = $documentos
            ->map(static fn (int|string $documento): array => ['codigo' => (string) $documento, 'nombre' => LineaRubro::texto($nombres[(string) $documento] ?? '')])
            ->sortBy('nombre')->values()->all();

        return [
            'tipo' => array_map(static fn (array $tipo): array => ['codigo' => (string) $tipo['value'], 'nombre' => $tipo['label']], TipoContrato::options()),
            'modalidad' => $this->db->table('plan_modalidad_seleccion')->orderBy('codigo')->get()
                ->map(static fn (object $fila): array => ['codigo' => (string) $fila->codigo, 'nombre' => self::modalidad((string) $fila->nombre)])->all(),
            'estado' => $porNombre(EstadoContrato::cases()),
            'alerta' => $porNombre(AlertaContrato::cases()),
            'supervisor' => $supervisores,
            'dependencia' => (new ConsolidadoRpQuery($this->db))->opciones()['dependencias'],
        ];
    }

    public function reporte(FiltrosReporteContratos $filtros): ReporteContratos
    {
        $registros = $this->registros($filtros->fechaFinal);
        $rps = $registros === [] ? [] : $this->rps($registros, $filtros->fechaFinal);

        $admitidos = [];
        $grupos = AgrupadorContratos::agrupar($registros);
        $repetidos = AgrupadorContratos::numerosRepetidos($grupos);
        foreach ($grupos as $grupo) {
            $suyos = [];
            foreach ([$grupo['principal'], ...$grupo['adiciones'], ...$grupo['repetidos']] as $registro) {
                // Por la llave: el de un registro repetido es el mismo y cuenta una vez.
                $suyos += $rps[$registro->vigencia.'|'.$registro->cdp] ?? [];
            }
            $contrato = new ContratoReportado($grupo['principal'], $grupo['adiciones'], $grupo['repetidos'], array_values($suyos), $filtros->fechaFinal, isset($repetidos[AgrupadorContratos::numero($grupo['principal'])]));
            if ($filtros->admite($contrato, ['estado', 'alerta'])) {
                $admitidos[] = $contrato;
            }
        }
        usort($admitidos, static fn (ContratoReportado $a, ContratoReportado $b): int => $b->principal->id <=> $a->principal->id);

        $nombres = array_map(static fn (array $lista): array => array_column($lista, 'nombre', 'codigo'), $this->opciones());

        return new ReporteContratos($filtros, array_values(array_filter($admitidos, $filtros->admite(...))), $nombres, $admitidos);
    }

    /** Los contratos del reporte que se pagan con el SGP. */
    public function sgp(ReporteContratos $reporte): ReporteContratosSgp
    {
        return new ReporteContratosSgp($reporte, $this->db->table('ccpet_fuentes_cuipo')->pluck('nombre', 'codigo_fuente')->all());
    }

    /**
     * Los contratos de un tercero con sus adiciones, sin leer sus RP ni su
     * modalidad: para saber sus fechas sin calcular la ejecución de todos.
     *
     * @return list<ContratoReportado>
     */
    public function delTercero(string $documento, string $corte): array
    {
        return array_map(
            static fn (array $grupo): ContratoReportado => new ContratoReportado($grupo['principal'], $grupo['adiciones'], $grupo['repetidos'], [], $corte),
            AgrupadorContratos::agrupar($this->registros($corte, $documento)),
        );
    }

    /**
     * Las órdenes de pago y los egresos de unos RP hasta la fecha de corte,
     * sin anulados ni reversados, por fecha.
     *
     * @param  list<string>  $rps  "vigencia|número"
     * @return list<array{clase: string, numero: string, orden: string, rp: string, fecha: string, concepto: string, valor: float}>
     */
    public function movimientos(array $rps, string $corte): array
    {
        $rps = array_slice(array_values(array_filter($rps, static fn (string $rp): bool => preg_match('/^\d{4}\|\d+$/', $rp) === 1)), 0, self::MAXIMO_RP);
        if ($rps === []) {
            return [];
        }
        $deLosRp = static function ($query) use ($rps): void {
            foreach ($rps as $rp) {
                [$vigencia, $numero] = explode('|', $rp);
                $query->orWhere(static fn ($uno) => $uno->where('ope.vigencia', $vigencia)->where('ope.id_rp', $numero));
            }
        };
        $lineas = static fn ($join) => $join->on('det.id_orden', '=', 'ope.id_orden')->on('det.vigencia', '=', 'ope.vigencia');
        $ordenes = $this->db->table('tesoordenpago as ope')->join('tesoordenpago_det as det', $lineas)
            ->where('ope.tipo_mov', '201')->where('ope.fecha', '<=', $corte)->whereNotIn('ope.estado', ['R', 'N'])->where($deLosRp)
            ->groupBy('ope.id_orden', 'ope.id_rp', 'ope.fecha', 'ope.conceptorden')
            ->selectRaw("'Orden de pago' AS clase, ope.id_orden AS numero, ope.id_orden AS orden, ope.id_rp AS rp, ope.fecha, ope.conceptorden AS concepto, SUM(det.valor) AS valor")->get();
        $egresos = $this->db->table('tesoegresos as cab')
            ->join('tesoordenpago as ope', static fn ($join) => $join->on('ope.id_orden', '=', 'cab.id_orden')->where('ope.tipo_mov', '201'))
            ->join('tesoordenpago_det as det', $lineas)
            ->where('cab.tipo_mov', '201')->where('cab.fecha', '<=', $corte)->whereNotIn('cab.estado', ['R', 'N'])->where($deLosRp)
            ->groupBy('cab.id_egreso', 'ope.id_orden', 'ope.id_rp', 'cab.fecha', 'cab.concepto')
            ->selectRaw("'Egreso' AS clase, cab.id_egreso AS numero, ope.id_orden AS orden, ope.id_rp AS rp, cab.fecha, cab.concepto, SUM(".PagosSql::rubro('cab', 'det').') AS valor')->get();

        return $ordenes->concat($egresos)->sortBy([['fecha', 'asc'], ['clase', 'desc'], ['numero', 'asc']])->map(static fn (object $fila): array => [
            'clase' => $fila->clase,
            'numero' => (string) $fila->numero,
            'orden' => (string) $fila->orden,
            'rp' => (string) $fila->rp,
            'fecha' => ContratoReportado::mostrar((string) $fila->fecha),
            'concepto' => LineaRubro::texto((string) $fila->concepto),
            'valor' => round((float) $fila->valor, 2),
        ])->values()->all();
    }

    /**
     * Los registros no anulados hasta la fecha de corte. Los de antes de la
     * fecha inicial también, porque una adición puede ser de uno de ellos.
     *
     * @param  string|null  $documento  solo los de ese tercero, sin su modalidad
     * @return list<RegistroLeido>
     */
    private function registros(string $corte, ?string $documento = null): array
    {
        $principales = $this->db->table('ccp_registro_contrato_adiciones')->where('estado', 'S')->pluck('registro_id_principal', 'registro_id');
        $modalidades = $documento === null ? $this->modalidades() : [];
        $fecha = static fn (?string $valor): string => $valor === null || str_starts_with($valor, '0000') ? '' : $valor;

        $filas = $this->db->table('ccp_registro_contrato')->where('estado', '!=', 'N')->where('fecha', '<=', $corte)
            ->when($documento !== null, static fn ($query) => $query->where('tercero', $documento))->get();
        $nombres = TerceroNames::of($this->db, [...$filas->pluck('tercero'), ...$filas->pluck('supervisor')]);

        return $filas->map(static function (object $fila) use ($principales, $modalidades, $nombres, $fecha): RegistroLeido {
            $modalidad = $modalidades[$fila->vigencia.'|'.$fila->cdp] ?? ['codigo' => '', 'nombre' => ''];

            return new RegistroLeido(
                (int) $fila->id,
                (string) $fila->vigencia,
                (string) $fila->codigo,
                trim((string) $fila->contrato),
                (string) $fila->fecha,
                (string) $fila->cdp,
                trim((string) $fila->tercero),
                LineaRubro::texto($nombres[trim((string) $fila->tercero)] ?? ''),
                LineaRubro::texto((string) $fila->objeto),
                round((float) $fila->valor, 2),
                $fecha($fila->fecha_inicio),
                $fecha($fila->fecha_terminacion),
                trim((string) $fila->plazo),
                (int) $fila->plazo_dias,
                (int) $fila->tipo_contrato,
                (int) $fila->tipo_documento,
                (bool) $fila->es_adicion,
                (bool) $fila->es_reserva,
                (int) $fila->supervisor === 0 ? '' : (string) $fila->supervisor,
                LineaRubro::texto($nombres[(string) $fila->supervisor] ?? ''),
                trim((string) $fila->secop_codigo),
                $modalidad['codigo'],
                $modalidad['nombre'],
                (int) ($principales[$fila->id] ?? 0),
            );
        })->values()->all();
    }

    /**
     * La modalidad de selección del PAA de la solicitud de cada CDP, por
     * "vigencia|CDP": la columna `modalidad` del registro está vacía.
     *
     * @return array<string, array{codigo: string, nombre: string}>
     */
    private function modalidades(): array
    {
        $modalidades = [];
        foreach ($this->db->table('ccpet_solicitud_cdp as sol')
            ->join('plan_solicitud_cdp as psol', 'psol.id', '=', 'sol.id_solicitud_cdp')
            ->join('contraplancompras as paa', 'paa.id', '=', 'psol.id_paa')
            ->join('plan_modalidad_seleccion as mod', 'mod.codigo', '=', 'paa.modalidad')
            ->get(['sol.vigencia', 'sol.consecutivo', 'mod.codigo', 'mod.nombre']) as $fila) {
            $modalidades[$fila->vigencia.'|'.$fila->consecutivo] ??= ['codigo' => (string) $fila->codigo, 'nombre' => self::modalidad((string) $fila->nombre)];
        }

        return $modalidades;
    }

    /**
     * Los RP de cada CDP, por "vigencia|CDP" y luego por "vigencia|RP". Un RP
     * anulado o reversado del todo no cuenta.
     *
     * @param  list<RegistroLeido>  $registros
     * @return array<string, array<string, RpContrato>>
     */
    private function rps(array $registros, string $corte): array
    {
        $inicio = min(array_map(static fn (RegistroLeido $registro): string => $registro->vigencia.'-01-01', $registros));
        $rps = [];
        foreach ($this->db->table('ccpetrp')->where('tipo_mov', '201')->where('estado', '!=', 'N')->whereBetween('fecha', [$inicio, $corte])
            ->orderBy('vigencia')->orderBy('consvigencia')->get(['vigencia', 'consvigencia', 'idcdp', 'fecha', 'tercero']) as $fila) {
            $rps[$fila->vigencia.'|'.$fila->consvigencia] = new RpContrato((string) $fila->vigencia, (string) $fila->consvigencia, (string) $fila->idcdp, (string) $fila->fecha, trim((string) $fila->tercero));
        }
        foreach ((new ConsolidadoRpQuery($this->db))->valores(new FiltrosConsolidadoRp($inicio, $corte)) as $llave => $valor) {
            ($rps[RepartoRubros::documento($llave)] ?? null)?->sumar($valor['compromiso'], $valor['obligacion'], $valor['pago'], (string) $valor['linea']->dependencia, trim((string) $valor['linea']->fuente));
        }

        $porCdp = [];
        foreach ($rps as $llave => $rp) {
            if ($rp->compromiso !== 0.0 || $rp->obligacion !== 0.0 || $rp->pago !== 0.0) {
                $porCdp[$rp->vigencia.'|'.$rp->cdp][$llave] = $rp;
            }
        }

        return $porCdp;
    }

    /** "CONTRATACION_DIRECTA" como "Contratacion directa". */
    private static function modalidad(string $nombre): string
    {
        $texto = mb_strtolower(LineaRubro::texto(str_replace('_', ' ', $nombre)), 'UTF-8');

        return mb_strtoupper(mb_substr($texto, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($texto, 1, null, 'UTF-8');
    }
}
