<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;
use Modules\Planeacion\Documentos\RenglonesQuery;
use Modules\Planeacion\ModificacionProyecto\ModificacionesPorIncorporarQuery;
use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;
use Modules\Presupuesto\EjecucionGastos\EjecucionGastosQuery;
use Modules\Presupuesto\EjecucionGastos\FiltrosEjecucion;
use Modules\Presupuesto\EjecucionGastos\Movimiento;
use Modules\Presupuesto\EjecucionGastos\ValoresEjecucion;
use Modules\Presupuesto\Modificaciones\ActoModificable;
use Modules\Presupuesto\Modificaciones\LineaModificacion;
use Modules\Presupuesto\Modificaciones\TipoModificacion;

/**
 * Junta, por BPIN, lo que los proyectos tienen en Planeación con su ejecución
 * de inversión en una vigencia. Entran también los BPIN que solo están en
 * Presupuesto. La ejecución es la del reporte de Presupuesto
 * (EjecucionGastosQuery), solo con la vigencia del gasto actual: las reservas
 * y las cuentas por pagar no se certifican.
 *
 * Solo lee.
 */
final readonly class RadiografiaQuery
{
    /** La actual; las reservas y las cuentas por pagar tienen otra. */
    public const string VIGENCIA_GASTO = '1';

    /** Las del presupuesto del año: la actual y Vigencias futuras - Vigencia Actual (ccpet_vigenciadelgasto). */
    public const array VIGENCIAS_GASTO = [self::VIGENCIA_GASTO, '4'];

    private const string INVERSION = '2.3';

    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  string  $hoy  Y-m-d, para saber qué solicitudes vencieron
     * @return list<Radiografia>  por BPIN, sin los que no tienen nada en la vigencia
     */
    public function deVigencia(string $vigencia, string $hoy): array
    {
        $filtros = new FiltrosEjecucion("{$vigencia}-01-01", "{$vigencia}-12-31", '', '', '', self::VIGENCIA_GASTO, self::INVERSION);

        return $this->conEjecucion((new EjecucionGastosQuery($this->db, []))->movimientos($this->db, $filtros), $vigencia, $hoy);
    }

    /**
     * Lo de todo el presupuesto del año hasta un día, con las vigencias futuras
     * que se ejecutan en él.
     *
     * @param  string  $corte  Y-m-d, de la vigencia
     * @param  string  $hoy  como en deVigencia()
     * @return list<Radiografia>
     */
    public function hastaCorte(string $vigencia, string $corte, string $hoy): array
    {
        $movimientos = (new EjecucionGastosQuery($this->db, []))->movimientos($this->db, new FiltrosEjecucion("{$vigencia}-01-01", $corte, tipoGasto: self::INVERSION));

        return $this->conEjecucion(self::delPresupuesto($movimientos), $vigencia, $hoy, $corte);
    }

    /**
     * Sin las reservas ni las cuentas por pagar, que son del año anterior.
     *
     * @param  iterable<Movimiento>  $movimientos
     * @return list<Movimiento>
     */
    public static function delPresupuesto(iterable $movimientos): array
    {
        $suyos = [];
        foreach ($movimientos as $movimiento) {
            if (in_array(trim($movimiento->vigenciaGasto), self::VIGENCIAS_GASTO, true)) {
                $suyos[] = $movimiento;
            }
        }

        return $suyos;
    }

    public function deProyecto(string $bpin, string $vigencia, string $hoy): ?Radiografia
    {
        foreach ($this->deVigencia($vigencia, $hoy) as $radiografia) {
            if ($radiografia->bpin === $bpin) {
                return $radiografia;
            }
        }

        return null;
    }

    /**
     * Las vigencias con recursos en el banco o en Presupuesto desde que hay banco.
     *
     * @return list<string>
     */
    public function vigencias(): array
    {
        $delBanco = $this->db->table('plan_banco_proyectos_det')->distinct()->pluck('vigencia');
        $primera = (int) $delBanco->min();

        return $delBanco->merge($this->db->table('ccpproyectospresupuesto')->where('vigencia', '>=', $primera)->distinct()->pluck('vigencia'))
            ->map(static fn (mixed $vigencia): string => (string) $vigencia)->filter()->unique()->sortDesc()->values()->all();
    }

    /**
     * Las radiografías con una ejecución ya leída.
     *
     * @param  iterable<Movimiento>  $movimientos
     * @param  string  $corte  Y-m-d: solo los certificados hasta ese día; vacío, todos
     * @return list<Radiografia>
     */
    public function conEjecucion(iterable $movimientos, string $vigencia, string $hoy, string $corte = ''): array
    {
        $bancos = $this->db->table('plan_banco_proyectos')->orderBy('id')->get()->groupBy(static fn (\stdClass $banco): string => trim((string) $banco->bpin))
            // Si el BPIN se registró otra vez, valen los activos; si todos están anulados, el último.
            ->map(static fn (Collection $registros): Collection => ($activos = $registros->where('estado', 'S'))->isNotEmpty() ? $activos : $registros->slice(-1));
        $bpins = [];
        $dependencias = [];
        foreach ($bancos as $bpin => $registros) {
            foreach ($registros as $banco) {
                $bpins[(int) $banco->id] = (string) $bpin;
                $dependencias[(int) $banco->id] = (string) $banco->dependencia;
            }
        }

        $sumas = [];
        $conRecursos = [];
        foreach ((new RenglonesQuery($this->db))->deProyectos(array_keys($bpins), $vigencia) as $renglon) {
            $rubro = &$sumas[$bpins[$renglon->proyecto]][RubroProyecto::llaveDe($dependencias[$renglon->proyecto], $renglon->indicador, $renglon->fuente, $renglon->medioPago)];
            $conRecursos[$renglon->proyecto] = $renglon->proyecto;
            $rubro['proyectado'] = round(($rubro['proyectado'] ?? 0.0) + $renglon->valor, 2);
            $rubro['metas'][trim($renglon->meta)] = trim(trim($renglon->meta).' - '.$renglon->nombreMeta, ' -');
            unset($rubro);
        }
        foreach ($movimientos as $movimiento) {
            if ($movimiento->clase !== Movimiento::INVERSION || trim($movimiento->bpim) === '') {
                continue;
            }
            $rubro = &$sumas[trim($movimiento->bpim)][RubroProyecto::llaveDe($movimiento->seccion, $movimiento->programatico, $movimiento->fuente, $movimiento->medioPago)];
            $rubro['presupuesto'] = ($rubro['presupuesto'] ?? new ValoresEjecucion())->con($movimiento->columna, $movimiento->valor);
            unset($rubro);
        }
        foreach ((new ModificacionesPorIncorporarQuery($this->db))->deVigencia($vigencia) as $proyecto => $rubros) {
            [$bpin, $dependencia] = explode('|', (string) $proyecto);
            foreach ($rubros as $llave => $valor) {
                [$indicador, , $fuente, $medioPago] = explode('|', $llave);
                $rubro = &$sumas[trim($bpin)][RubroProyecto::llaveDe($dependencia, $indicador, $fuente, $medioPago)];
                $rubro['por_incorporar'] = round(($rubro['por_incorporar'] ?? 0.0) + $valor, 2);
                unset($rubro);
            }
        }
        // Un BPIN puede estar activo en dos planes: sus datos son los del que tiene recursos en la vigencia.
        $bancos = $bancos->map(static fn (Collection $registros): Collection => ($propios = $registros->whereIn('id', $conRecursos))->isNotEmpty() ? $propios : $registros);
        $solicitudes = $this->solicitudes($bpins, $dependencias, $vigencia, $hoy, $corte);
        foreach ($solicitudes as $bpin => $delProyecto) {
            foreach ($delProyecto as $solicitud) {
                $cuenta = match (true) {
                    $solicitud->certificado > 0 && $solicitud->vigenciaCertificado === $vigencia => 'certificado',
                    $solicitud->sinCertificar() => 'solicitado',
                    default => null,
                };
                foreach ($cuenta === null ? [] : $solicitud->rubros as $llave => $valor) {
                    $sumas[$bpin][$llave][$cuenta] = round(($sumas[$bpin][$llave][$cuenta] ?? 0.0) + $valor, 2);
                }
            }
        }

        return $this->armar($sumas, $bancos, $solicitudes, $this->modificaciones($vigencia), $vigencia);
    }

    /**
     * @param  array<array-key, array<string, array<string, mixed>>>  $sumas  bpin => llave => lo acumulado
     * @param  Collection<array-key, Collection<int, \stdClass>>  $bancos
     * @param  array<array-key, list<SolicitudDelProyecto>>  $solicitudes
     * @param  array<array-key, list<ModificacionRubro>>  $modificaciones
     * @return list<Radiografia>
     */
    private function armar(array $sumas, Collection $bancos, array $solicitudes, array $modificaciones, string $vigencia): array
    {
        $llaves = array_map(static fn (string $llave): array => explode('|', $llave), array_merge([], ...array_map(array_keys(...), array_values($sumas))));
        $indicadores = $this->db->table('ccpetproductos')->whereIn('codigo_indicador', array_values(array_unique(array_column($llaves, 1))))->pluck('indicador_producto', 'codigo_indicador');
        $fuentes = $this->db->table('ccpet_fuentes_cuipo')->whereIn('codigo_fuente', array_values(array_unique(array_column($llaves, 2))))->pluck('nombre', 'codigo_fuente');
        $programas = $this->db->table('ccpetprogramas')->pluck('nombre', 'codigo');
        $nombres = $this->db->table('ccpproyectospresupuesto')->where('vigencia', $vigencia)->pluck('nombre', 'codigo');

        $radiografias = [];
        $conAlgo = array_unique([...array_keys($sumas), ...array_keys($solicitudes)]);
        sort($conAlgo, SORT_STRING);
        foreach ($conAlgo as $bpin) {
            $rubros = [];
            foreach ($sumas[$bpin] ?? [] as $llave => $suma) {
                [$dependencia, $indicador, $fuente, $medioPago] = explode('|', $llave);
                $rubro = new RubroProyecto(
                    $dependencia,
                    $indicador,
                    (string) $indicadores->get($indicador),
                    $fuente,
                    (string) $fuentes->get($fuente),
                    $medioPago,
                    array_values($suma['metas'] ?? []),
                    $suma['proyectado'] ?? null,
                    $suma['presupuesto'] ?? new ValoresEjecucion(),
                    $suma['solicitado'] ?? 0.0,
                    $suma['certificado'] ?? 0.0,
                    $suma['por_incorporar'] ?? 0.0,
                );
                if (! $rubro->vacio()) {
                    $rubros[$llave] = $rubro;
                }
            }
            ksort($rubros, SORT_STRING);
            $propias = $solicitudes[$bpin] ?? [];
            if ($rubros === [] && $propias === []) {
                continue;
            }
            $banco = $bancos->get($bpin)?->last();
            // El programa de uno que no está en el banco sale de su indicador.
            $programa = (string) ($banco->programa ?? substr((string) (array_first($rubros)?->indicador), 0, 4));
            $radiografias[] = new Radiografia(
                (int) ($banco->id ?? 0),
                (string) $bpin,
                (string) ($banco->objeto ?? $nombres->get($bpin) ?? ''),
                trim($programa.' - '.$programas->get($programa), ' -'),
                ($banco->estado ?? '') === 'S',
                (int) ($banco->inscrito ?? 0) === 1,
                $vigencia,
                array_values($rubros),
                $propias,
                $modificaciones[$bpin] ?? [],
            );
        }

        return $radiografias;
    }

    /**
     * @param  array<int, string>  $bpins  id del banco => bpin
     * @param  array<int, string>  $dependencias  id del banco => dependencia
     * @return array<array-key, list<SolicitudDelProyecto>>  por BPIN, las últimas primero
     */
    private function solicitudes(array $bpins, array $dependencias, string $vigencia, string $hoy, string $corte): array
    {
        $certificados = $this->db->table('contrasolicitudproyecto')->where('vigencia', $vigencia)
            ->when($corte !== '', static fn (Builder $consulta): Builder => $consulta->where('fecha', '<=', $corte))->orderBy('consecutivo')
            ->get(['consecutivo', 'vigencia', 'estado', 'fecha', 'solicitud_id'])->groupBy('solicitud_id');
        $cabeceras = $this->db->table('plan_solicitud_proyectos_cab')->whereYear('fecha_solicitud', $vigencia)->orderByDesc('id')->get();
        $areas = $this->db->table('planacareas')->whereIn('codarea', $cabeceras->pluck('solicita')->unique())->pluck('nombrearea', 'codarea');
        $detalles = $this->db->table('plan_solicitud_proyectos_det')->whereIn('solicitud_id', $cabeceras->pluck('id'))->orderBy('id')->get()->groupBy('solicitud_id');

        $solicitudes = [];
        foreach ($cabeceras as $cabecera) {
            $rubros = [];
            foreach ($detalles->get($cabecera->id, []) as $fila) {
                $id = (int) $fila->banco_proyecto_id;
                if (! isset($bpins[$id])) {
                    continue;
                }
                $llave = RubroProyecto::llaveDe($dependencias[$id], (string) $fila->indicador, (string) $fila->fuente, (string) $fila->medio_pago);
                $rubros[$bpins[$id]][$llave] = round(($rubros[$bpins[$id]][$llave] ?? 0.0) + (float) $fila->valor, 2);
            }
            $suyos = $certificados->get($cabecera->id, new Collection());
            $vigente = $suyos->firstWhere('estado', CertificadoProyecto::VIGENTE);
            foreach ($rubros as $bpin => $delProyecto) {
                $solicitudes[$bpin][] = new SolicitudDelProyecto(
                    (int) $cabecera->id,
                    (string) $cabecera->fecha_solicitud,
                    (string) $cabecera->fecha_vencimiento,
                    (string) $areas->get($cabecera->solicita),
                    (string) $cabecera->objeto,
                    EstadoSolicitud::de((string) $cabecera->estado, (string) $cabecera->fecha_vencimiento, $hoy),
                    $delProyecto,
                    (int) ($vigente->consecutivo ?? 0),
                    (string) ($vigente->vigencia ?? ''),
                    (string) ($vigente->fecha ?? ''),
                    $suyos->where('estado', '!=', CertificadoProyecto::VIGENTE)->map(static fn (\stdClass $anulado): int => (int) $anulado->consecutivo)->values()->all(),
                );
            }
        }

        return $solicitudes;
    }

    /**
     * Los rubros de inversión de los actos sin anular, de Planeación y de Presupuesto.
     *
     * @return array<array-key, list<ModificacionRubro>>  por BPIN, en el orden de su fecha
     */
    private function modificaciones(string $vigencia): array
    {
        $modificaciones = [];
        foreach ([true, false] as $planeacion) {
            $actos = $this->db->table($planeacion ? 'plan_acuerdos' : 'ccpetacuerdos')->where('estado', '!=', ActoModificable::ANULADO)->get()->keyBy('id_acuerdo');
            foreach (TipoModificacion::cases() as $tipo) {
                $filas = $this->db->table($planeacion ? $tipo->tablaPlaneacion() : $tipo->tabla())->where('vigencia', $vigencia)
                    ->where('codigo_vigenciag', self::VIGENCIA_GASTO)->where('bpim', '!=', '')->get();
                foreach ($filas as $fila) {
                    $acto = $actos->get($fila->id_acuerdo);
                    if ($acto === null) {
                        continue;
                    }
                    $modificaciones[trim((string) $fila->bpim)][] = new ModificacionRubro(
                        $planeacion,
                        $tipo,
                        $tipo === TipoModificacion::Traslado && $fila->tipo === LineaModificacion::CONTRACREDITO,
                        RubroProyecto::llaveDe((string) $fila->seccion_presupuestal, (string) $fila->programatico, (string) $fila->fuente, (string) $fila->medio_pago),
                        trim((string) $fila->programatico),
                        trim((string) $fila->fuente),
                        (string) $fila->medio_pago,
                        (float) $fila->valor,
                        (int) $acto->id_acuerdo,
                        (string) $acto->consecutivo,
                        trim((string) $acto->numero_acuerdo),
                        (string) $acto->fecha,
                        (string) $acto->estado,
                        (int) ($acto->plan_acuerdo_id ?? 0),
                    );
                }
            }
        }

        return array_map(static function (array $delProyecto): array {
            usort($delProyecto, static fn (ModificacionRubro $una, ModificacionRubro $otra): int => [$una->fecha, $una->acto] <=> [$otra->fecha, $otra->acto]);

            return $delProyecto;
        }, $modificaciones);
    }
}
