<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Modules\GestionHumana\Contrato\NominaDelMes;
use Modules\GestionHumana\Contrato\TramoNomina;
use Modules\GestionHumana\Prestacion\Mes;
use Modules\GestionHumana\Prestacion\Pesos;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Una preliquidación guardada, para Ver: como se guardó y, si no se ha pagado, como quedaría hoy. */
final readonly class PreliquidacionReader
{
    public function __construct(private Connection $db)
    {
    }

    public function existe(int $id): bool
    {
        return $this->db->table('hum_novedadespagos_cab')->where('id', $id)->exists();
    }

    /** @return array{anterior: int|null, siguiente: int|null} */
    public function vecinos(int $id): array
    {
        $anterior = $this->db->table('hum_novedadespagos_cab')->where('id', '<', $id)->max('id');
        $siguiente = $this->db->table('hum_novedadespagos_cab')->where('id', '>', $id)->min('id');

        return ['anterior' => $anterior === null ? null : (int) $anterior, 'siguiente' => $siguiente === null ? null : (int) $siguiente];
    }

    /** La retención activa que se calculó con esta preliquidación. */
    public function retencion(int $id): ?int
    {
        $retencion = $this->db->table('hum_retencionesfun_cab')->where('novedad_id', $id)->where('estado', 'S')->value('id');

        return $retencion === null ? null : (int) $retencion;
    }

    /**
     * @return array<string, mixed>|null  `liquidacion`, la que ya la pagó; `actual`, los pagos con los contratos y
     *     las novedades de hoy, y `cambios`, en qué difieren de los guardados: solo si está activa y sin pagar;
     *     `sinCalcular`, por qué no se pudo
     */
    public function leer(int $id): ?array
    {
        $cabecera = $this->db->table('hum_novedadespagos_cab')->where('id', $id)->first();
        if ($cabecera === null) {
            return null;
        }
        $mes = new Mes((int) $cabecera->vigencia, (int) $cabecera->mes);
        $guardada = $this->guardada($id);
        $abierta = $cabecera->estado === 'S' && (int) $cabecera->prenomina === 0;
        $actual = null;
        $sinCalcular = '';
        try {
            $actual = $abierta ? (new CalculoPreliquidacion($this->db))->de($this->formulario($id, $mes), $id) : null;
        } catch (SinVariablesGenerales | InvalidPreliquidacion $error) {
            // Se puede ver aunque hoy no se pueda calcular.
            $sinCalcular = $error->getMessage();
        }

        return [
            'id' => $id,
            'fecha' => (string) $cabecera->fecha_nueva,
            'mes' => sprintf('%04d-%02d', $mes->anio, $mes->mes),
            'descripcion' => (string) $cabecera->descripcion,
            'estado' => (string) $cabecera->estado,
            'horasMensuales' => (int) $cabecera->horas_mensuales,
            'liquidacion' => (int) $cabecera->prenomina ?: null,
            'retencion' => $this->retencion($id),
            ...$guardada->filas(),
            'sinCalcular' => $sinCalcular,
            'actual' => $actual?->filas(),
            'cambios' => $actual === null ? [] : self::cambios($guardada, $actual),
        ];
    }

    /** Los renglones como se guardaron. */
    public function guardada(int $id): ResultadoPreliquidacion
    {
        $filas = $this->renglones($id);
        $variables = VariablesPreliquidacion::leer($this->db);
        $nombres = $this->db->table('terceros')->whereIn('cedulanit', $filas->pluck('documento')->map(strval(...))->unique()->values())
            ->get(['cedulanit', ...TerceroRecord::NAME_COLUMNS])->keyBy('cedulanit')->map(static fn (object $tercero): string => TerceroRecord::name($tercero));
        $nombre = static fn (object $fila): string => $nombres[$fila->documento] ?? (string) $fila->documento;
        $cargos = $this->db->table('planaccargos')->whereIn('codcargo', $filas->pluck('cargo_id')->filter()->unique()->values())->pluck('nombrecargo', 'codcargo');

        return new ResultadoPreliquidacion(
            $this->sueldos($filas, $nombre, $cargos),
            $this->horas($id, $filas, $nombre),
            array_values($filas->reject(static fn (object $fila): bool => in_array($fila->tipo, VariablesPreliquidacion::PROPIAS, true))->map(static fn (object $fila): RenglonPago => new RenglonPago(
                variable: (string) $fila->tipo,
                nombreVariable: $variables->nombre((string) $fila->tipo),
                contrato: (int) $fila->idfun,
                documento: (string) $fila->documento,
                nombre: $nombre($fila),
                salario: (float) $fila->valorb,
                dias: (int) $fila->dias,
                valor: (float) $fila->valord,
                calculado: $fila->valor_calculado === null ? null : (float) $fila->valor_calculado,
                cuenta: (string) $fila->calculo,
                aviso: '',
                motivo: (string) $fila->motivo,
                aportes: Aportes::fromRow($fila),
            ))->all()),
        );
    }

    /** @return Collection<int, object> */
    public function renglones(int $id): Collection
    {
        return $this->db->table('hum_novedadespagos')->where('codigo', $id)->orderBy('id')->get();
    }

    /**
     * Lo que se escribió en ella, para volver a calcularla con los contratos y las novedades de
     * hoy. Los días de sueldo que se escribieron a mano se conservan, salvo si cambió de cargo, y las
     * prestaciones también, salvo las que tenían el valor calculado.
     */
    private function formulario(int $id, Mes $mes): PreliquidacionForm
    {
        $guardada = $this->guardada($id);
        $porContrato = [];
        foreach ($guardada->sueldos as $fila) {
            $porContrato[$fila->contrato][] = $fila;
        }
        $contratos = $porContrato === [] ? [] : (new NominaDelMes($this->db))->contratos($mes, array_keys($porContrato));
        $generales = $porContrato === [] ? [] : (new VariablesGeneralesRepository($this->db))->deVigencia($mes->anio)->valores;
        // Un auxilio en cero no se guarda: a quien pasa los topes, o no trabajó, no se le quitó.
        $auxilios = static fn (RenglonSueldo $fila): ?bool => $fila->auxilios || ($fila->laborados > 0 && $fila->salario <= max($generales['base_transporte'], $generales['base_alimentacion'])) ? $fila->auxilios : null;
        $sueldos = [];
        foreach ($porContrato as $contrato => $filas) {
            $tramos = array_map(static fn (TramoNomina $tramo): int => $tramo->cargo, $contratos[$contrato]->tramos ?? []);
            $cargos = array_map(static fn (RenglonSueldo $fila): ?int => $fila->cargo, $filas);
            // Las de antes no guardaban el cargo.
            if (count($filas) === 1 && count($tramos) === 1 && $cargos === [null]) {
                $cargos = $tramos;
            }
            sort($tramos);
            $ordenados = $cargos;
            sort($ordenados);
            if ($ordenados === $tramos || $tramos === []) {
                foreach ($filas as $indice => $fila) {
                    $sueldos[] = ['contrato' => $contrato, 'cargo' => $tramos === [] ? null : $cargos[$indice], 'dias' => $fila->dias, 'auxilios' => $auxilios($fila), 'aportes' => $fila->aportes];
                }

                continue;
            }
            $sueldos[] = ['contrato' => $contrato, 'cargo' => null, 'dias' => null, 'auxilios' => in_array(false, array_map($auxilios, $filas), true) ? false : null, 'aportes' => $filas[0]->aportes];
        }

        return new PreliquidacionForm(
            '',
            $mes,
            '',
            $sueldos,
            array_map(static fn (RenglonHoras $fila): array => ['contrato' => $fila->contrato, 'cargo' => $fila->cargo, 'horas' => $fila->horas, 'aportes' => $fila->aportes], $guardada->horas),
            array_map(static fn (RenglonPago $fila): array => ['variable' => $fila->variable, 'contrato' => $fila->contrato, 'dias' => $fila->dias, 'valor' => $fila->calculado !== null && abs($fila->calculado - $fila->valor) < 1 ? null : $fila->valor, 'anterior' => $fila->valor, 'motivo' => $fila->motivo, 'aportes' => $fila->aportes], $guardada->pagos),
        );
    }

    /**
     * Junta el sueldo con los auxilios del mismo cargo. Las de antes no guardaban el cargo: van
     * con el renglón de los mismos días.
     *
     * @param  Collection<int, object>  $filas
     * @param  callable(object): string  $nombre
     * @param  Collection<array-key, mixed>  $cargos  el nombre, por código
     * @return list<RenglonSueldo>
     */
    private function sueldos(Collection $filas, callable $nombre, Collection $cargos): array
    {
        $sueldos = [];
        foreach ($filas->whereIn('tipo', [VariablesPreliquidacion::SUELDO, VariablesPreliquidacion::ALIMENTACION, VariablesPreliquidacion::TRANSPORTE])->groupBy('idfun') as $delContrato) {
            $grupos = $delContrato->where('tipo', VariablesPreliquidacion::SUELDO)->values()->map(static fn (object $fila): array => ['sueldo' => $fila, 'auxilios' => []])->all();
            foreach ($delContrato->where('tipo', '<>', VariablesPreliquidacion::SUELDO) as $auxilio) {
                $cual = array_find_key($grupos, static fn (array $grupo): bool => $grupo['sueldo']->cargo_id === $auxilio->cargo_id && (int) $grupo['sueldo']->dias === (int) $auxilio->dias) ?? 0;
                $grupos[$cual]['auxilios'][$auxilio->tipo] = $auxilio;
            }
            foreach ($grupos as $grupo) {
                $fila = $grupo['sueldo'] ?? reset($grupo['auxilios']);
                $sueldos[] = new RenglonSueldo(
                    contrato: (int) $fila->idfun,
                    cargo: $fila->cargo_id === null ? null : (int) $fila->cargo_id,
                    documento: (string) $fila->documento,
                    nombre: $nombre($fila),
                    nombreCargo: trim((string) ($cargos[$fila->cargo_id] ?? '')),
                    salario: (float) $fila->valorb,
                    dias: (int) $fila->dias,
                    propuestos: null,
                    vacaciones: (int) $fila->dias_vacaciones,
                    incapacidad: (int) $fila->dias_incapacidad,
                    laborados: (int) $fila->dias_laborados,
                    sueldo: isset($grupo['sueldo']) ? (float) $grupo['sueldo']->valord : 0.0,
                    auxilios: $grupo['auxilios'] !== [],
                    alimentacion: (float) ($grupo['auxilios'][VariablesPreliquidacion::ALIMENTACION]->valord ?? 0),
                    transporte: (float) ($grupo['auxilios'][VariablesPreliquidacion::TRANSPORTE]->valord ?? 0),
                    aportes: Aportes::fromRow($fila),
                );
            }
        }

        return $sueldos;
    }

    /**
     * @param  Collection<int, object>  $filas
     * @param  callable(object): string  $nombre
     * @return list<RenglonHoras>
     */
    private function horas(int $id, Collection $filas, callable $nombre): array
    {
        $pagos = $filas->where('tipo', VariablesPreliquidacion::HORAS)->keyBy(static fn (object $fila): int => (int) $fila->idfun);

        return array_values($this->db->table('hum_novedadextras')->where('cab_id', $id)->orderBy('id')->get()->map(static function (object $fila) use ($pagos, $nombre): RenglonHoras {
            $pago = $pagos[(int) $fila->contrato_id] ?? null;

            return new RenglonHoras(
                contrato: (int) $fila->contrato_id,
                cargo: ($pago->cargo_id ?? null) === null ? null : (int) $pago->cargo_id,
                documento: (string) ($pago->documento ?? ''),
                nombre: $pago === null ? "Contrato {$fila->contrato_id}" : $nombre($pago),
                salario: (float) $fila->salario,
                horas: array_combine(array_column(TipoHora::cases(), 'value'), array_map(static fn (TipoHora $tipo): int => max(0, (int) $fila->{$tipo->columna()}), TipoHora::cases())),
                extras: (float) $fila->total_extra,
                recargos: (float) $fila->total_recargo,
                total: (float) $fila->total,
                aportes: Aportes::fromRow($fila),
            );
        })->all());
    }

    /** @return list<string> */
    private static function cambios(ResultadoPreliquidacion $guardada, ResultadoPreliquidacion $actual): array
    {
        $sueldos = static function (ResultadoPreliquidacion $resultado): array {
            $todos = [];
            foreach ($resultado->sueldos as $fila) {
                $antes = $todos[$fila->contrato] ?? ['valor' => 0.0, 'quitan' => 0, 'salarios' => []];
                $todos[$fila->contrato] = ['nombre' => $fila->nombre, 'valor' => $antes['valor'] + $fila->sueldo + $fila->alimentacion + $fila->transporte, 'quitan' => $antes['quitan'] + $fila->vacaciones + $fila->incapacidad, 'salarios' => [...$antes['salarios'], $fila->salario]];
            }

            return $todos;
        };
        $cambios = [];
        $antes = $sueldos($guardada);
        foreach ($sueldos($actual) as $contrato => $hoy) {
            if (! isset($antes[$contrato]) || abs($antes[$contrato]['valor'] - $hoy['valor']) < 1) {
                continue;
            }
            $porque = array_filter([
                $hoy['quitan'] === $antes[$contrato]['quitan'] ? '' : "sus novedades quitan {$hoy['quitan']} días y antes {$antes[$contrato]['quitan']}",
                $hoy['salarios'] == $antes[$contrato]['salarios'] ? '' : 'cambió su salario o su cargo',
            ]);
            $cambios[] = "{$hoy['nombre']}: el sueldo y sus auxilios pasan de ".Pesos::escribir($antes[$contrato]['valor']).' a '.Pesos::escribir($hoy['valor']).($porque === [] ? '.' : ', porque '.implode(' y ', $porque).'.');
        }
        $horas = array_column($guardada->horas, 'total', 'contrato');
        foreach ($actual->horas as $fila) {
            if (abs(($horas[$fila->contrato] ?? $fila->total) - $fila->total) >= 1) {
                $cambios[] = "{$fila->nombre}: las horas extras pasan de ".Pesos::escribir($horas[$fila->contrato]).' a '.Pesos::escribir($fila->total).'.';
            }
        }
        $pagos = [];
        foreach ($guardada->pagos as $fila) {
            $pagos["{$fila->variable}|{$fila->contrato}"] = $fila->valor;
        }
        foreach ($actual->pagos as $fila) {
            $valor = $pagos["{$fila->variable}|{$fila->contrato}"] ?? $fila->valor;
            if (abs($valor - $fila->valor) >= 1) {
                $cambios[] = "{$fila->nombre}: {$fila->nombreVariable} pasa de ".Pesos::escribir($valor).' a '.Pesos::escribir($fila->valor).'.';
            }
        }

        return $cambios;
    }
}
