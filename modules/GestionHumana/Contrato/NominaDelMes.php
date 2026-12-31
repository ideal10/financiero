<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use DateTimeImmutable;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\GestionHumana\Novedad\ClaseNovedad;
use Modules\GestionHumana\Novedad\DiaNomina;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\Tesoreria\Tercero\TerceroRecord;

/**
 * Los contratos de un mes con lo que pasó en él: el ingreso, el retiro, los cambios de cargo,
 * las vacaciones y las incapacidades. De aquí sale el sueldo que propone Preliquidación
 * (docs/es/gestion-humana/preliquidacion.md).
 */
final readonly class NominaDelMes
{
    private const int DIAS_MES = 30;

    public function __construct(private Connection $db)
    {
    }

    /**
     * Los vigentes y los que se retiraron hace menos de un año.
     *
     * @param  list<int>  $incluir  otros que también hacen falta: los que ya están en una preliquidación
     * @return array<int, MesContrato>  por contrato, del más reciente al más antiguo
     */
    public function contratos(Mes $mes, array $incluir = []): array
    {
        [$primero, $ultimo] = [sprintf('%04d-%02d-01', $mes->anio, $mes->mes), $mes->ultimoDia()->format('Y-m-d')];
        $retiros = (new RetiroRepository($this->db))->pagables($mes->anio, $mes->mes);
        $filas = $this->db->table('hum_contratos as c')->leftJoin('terceros as t', 't.cedulanit', '=', 'c.tercero')
            ->where(static fn ($query) => $query->where('c.estado', '<>', 'TERMINADO')->orWhereIn('c.id', [...array_keys($retiros), ...$incluir]))
            ->orderByDesc('c.id')->get(['c.id', 'c.tercero', 'c.cargo_id', 'c.estado', 'c.tipo_vinculacion', 'c.fecha_inicial', 'c.fecha_final', 'c.periodo', ...array_map(static fn (string $columna): string => "t.$columna", TerceroRecord::NAME_COLUMNS)]);
        $condiciones = $this->condiciones($ultimo);
        $cargos = (new CargoRepository($this->db))->todos();
        $salarios = $this->db->table('planaccargos as c')->select(['c.codcargo', 'c.nombrecargo'])->selectRaw(NivelSalarialRepository::valorSql($mes->anio, 'c.clasificacion').' AS salario')->get()->keyBy('codcargo');
        $periodos = $this->db->table('humperiodos')->pluck('dias', 'id_periodo');
        $novedades = array_map(fn (ClaseNovedad $clase): array => $this->novedades($clase, $mes), ['vacaciones' => ClaseNovedad::Vacacion, 'incapacidad' => ClaseNovedad::Incapacidad]);

        $contratos = [];
        foreach ($filas as $fila) {
            $id = (int) $fila->id;
            $condicion = $condiciones[$id] ?? $fila;
            $periodo = (int) ($periodos[$condicion->periodo] ?? 0) ?: self::DIAS_MES;
            $historial = $cargos[$id] ?? new CargosContrato([(object) ['cargo_id' => $fila->cargo_id, 'motivo' => MotivoCargo::Ingreso->value, 'desde' => '', 'hasta' => null]]);
            $retiro = $retiros[$id] ?? null;
            [$desde, $hasta, $avisos] = $this->trabajado((string) ContratoRepository::fecha($fila->fecha_inicial), ContratoRepository::fecha($condicion->fecha_final), $retiro, $primero, $ultimo, $fila->estado === 'TERMINADO');
            if ($historial->tieneEncargoSinRespuesta($desde, $hasta)) {
                $avisos[] = 'está en un encargo y no se dijo si se paga la diferencia: se propone el salario del encargo';
            }
            $cargo = (int) $historial->pagado(min($retiro ?? $ultimo, $ultimo));
            $contratos[$id] = new MesContrato(
                $id,
                (string) $fila->tercero,
                TerceroRecord::name($fila),
                TipoVinculacion::tryFrom((string) $fila->tipo_vinculacion) ?? TipoVinculacion::PorDefinir,
                $retiro,
                $cargo,
                trim((string) ($salarios[$cargo]->nombrecargo ?? '')),
                (float) ($salarios[$cargo]->salario ?? 0),
                $periodo,
                $this->tramos($historial->tramos($desde, $hasta), $salarios, $periodo, array_map(static fn (array $todas): array => $todas["$id|{$fila->tercero}"] ?? [], $novedades)),
                $avisos,
            );
        }

        return $contratos;
    }

    /**
     * Desde y hasta cuándo trabajó en el mes. Un contrato que terminaba antes y no se renovó ni
     * se retiró cuenta completo, con aviso.
     *
     * @return array{string, string, list<string>}
     */
    private function trabajado(string $ingreso, ?string $final, ?string $retiro, string $primero, string $ultimo, bool $terminado): array
    {
        $avisos = [];
        $hasta = $retiro === null ? $ultimo : min($retiro, $ultimo);
        $terminaEnElMes = $retiro === null && $final !== null && $final >= $primero && $final < $ultimo;
        if ($terminaEnElMes) {
            $hasta = $final;
            $avisos[] = 'el contrato termina el '.self::corta($final).': se proponen los días hasta esa fecha';
        }
        if ($terminado && $retiro === null) {
            $avisos[] = 'el contrato está terminado y no tiene fecha de retiro: escríbala en su Historial';
        } elseif (! $terminado && $final !== null && $final < $primero) {
            $avisos[] = 'el contrato terminaba el '.self::corta($final).': renuévelo o registre el retiro';
        }

        return [max($ingreso, $primero), $hasta, $avisos];
    }

    /**
     * @param  list<array{cargo: int|null, desde: string, hasta: string}>  $partes
     * @param  Collection<array-key, object>  $salarios  por cargo
     * @param  array<string, list<object>>  $novedades  las del contrato, por `vacaciones` e `incapacidad`
     * @return list<TramoNomina>
     */
    private function tramos(array $partes, Collection $salarios, int $periodo, array $novedades): array
    {
        // Un periodo más corto que el mes no se reparte: se paga con el último cargo y se revisa a mano.
        if ($periodo < self::DIAS_MES && $partes !== []) {
            $partes = [['cargo' => end($partes)['cargo'], 'desde' => $partes[0]['desde'], 'hasta' => end($partes)['hasta']]];
        }
        $quitados = array_map(static fn (array $filas): array => self::repartir($filas, $partes), $novedades);
        $tramos = [];
        foreach ($partes as $indice => ['cargo' => $cargo, 'desde' => $desde, 'hasta' => $hasta]) {
            $tramos[] = new TramoNomina(
                (int) $cargo,
                trim((string) ($salarios[$cargo]->nombrecargo ?? '')),
                (float) ($salarios[$cargo]->salario ?? 0),
                $desde,
                $hasta,
                min($periodo, self::dias($desde, $hasta)),
                $quitados['vacaciones'][$indice],
                $quitados['incapacidad'][$indice],
            );
        }

        return $tramos;
    }

    /**
     * Los días registrados de cada novedad, en los tramos donde caen sus fechas. Los que se
     * escribieron a mano y no caben en ellas quedan en el último de esos tramos.
     *
     * @param  list<object>  $filas  dias, fecha_ini y fecha_fin
     * @param  list<array{desde: string, hasta: string, ...}>  $partes
     * @return array<int, int>  por el índice del tramo
     */
    private static function repartir(array $filas, array $partes): array
    {
        $dias = array_fill(0, count($partes), 0);
        foreach ($partes === [] ? [] : $filas as $fila) {
            $quedan = (int) $fila->dias;
            $ultimo = count($partes) - 1;
            foreach ($partes as $indice => $parte) {
                $caben = min($quedan, self::dias(max($parte['desde'], (string) $fila->fecha_ini), min($parte['hasta'], (string) $fila->fecha_fin)));
                if ($caben > 0) {
                    $dias[$indice] += $caben;
                    $quedan -= $caben;
                    $ultimo = $indice;
                }
            }
            $dias[$ultimo] += $quedan;
        }

        return $dias;
    }

    /** Los de sueldo entre dos fechas del mismo mes. */
    private static function dias(string $desde, string $hasta): int
    {
        $dias = 0;
        for ($dia = new DateTimeImmutable($desde); $dia->format('Y-m-d') <= $hasta; $dia = $dia->modify('+1 day')) {
            $dias += DiaNomina::vale($dia);
        }

        return $dias;
    }

    /**
     * Las condiciones que rigen a esa fecha los contratos que se renovaron: una renovación
     * registrada antes de tiempo espera a la suya.
     *
     * @return array<int, object>  por contrato, con `periodo` y `fecha_final`
     */
    private function condiciones(string $fecha): array
    {
        $condiciones = [];
        $filas = $this->db->table('hum_contratos_renovacion as r')->join('hum_contratos_novedades as n', 'n.id', '=', 'r.novedad_id')
            ->where('r.fecha_inicial', '<=', "$fecha 23:59:59")->orderBy('r.fecha_inicial')->orderBy('r.id')->get(['n.contrato_id', 'r.periodo', 'r.fecha_final']);
        foreach ($filas as $fila) {
            $condiciones[(int) $fila->contrato_id] = $fila;
        }

        return $condiciones;
    }

    /**
     * Las activas con días en ese mes. Van con el documento, porque las de 2025 guardaron un
     * número de contrato que hoy es de otra persona.
     *
     * @return array<string, list<object>>  por "contrato|documento", con dias, fecha_ini y fecha_fin
     */
    private function novedades(ClaseNovedad $clase, Mes $mes): array
    {
        $novedades = [];
        $filas = $this->db->table($clase->tablaDetalle().' as d')->join($clase->tabla().' as n', 'n.'.$clase->llave(), '=', 'd.'.$clase->llave())
            ->where('n.estado', 'S')->whereRaw('CAST(d.vigencia AS UNSIGNED) = ? AND CAST(d.mes AS UNSIGNED) = ?', [$mes->anio, $mes->mes])
            ->orderBy('n.fecha_ini')->get(['n.cod_fun', 'n.doc_funcionario', 'n.fecha_ini', 'n.fecha_fin', 'd.'.$clase->columnaDias().' as dias']);
        foreach ($filas as $fila) {
            $novedades[(int) $fila->cod_fun.'|'.$fila->doc_funcionario][] = $fila;
        }

        return $novedades;
    }

    private static function corta(string $fecha): string
    {
        return (new DateTimeImmutable($fecha))->format('d/m/Y');
    }
}
