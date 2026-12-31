<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\MesContrato;
use Modules\GestionHumana\Contrato\NominaDelMes;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\Contrato\TramoNomina;
use Modules\GestionHumana\Prestacion\InvalidPrestacion;
use Modules\GestionHumana\Prestacion\PrestacionesPreliquidacion;
use Modules\GestionHumana\Prestacion\ResultadoPrestacion;
use Modules\GestionHumana\VariablesGenerales\SinVariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;
use Modules\GestionHumana\VariablesGenerales\VariablesGeneralesRepository;

/**
 * Lo que vale cada pago de una preliquidación. Es la única cuenta: la usan la pantalla mientras
 * se escribe y el guardado (docs/es/gestion-humana/preliquidacion.md).
 */
final readonly class CalculoPreliquidacion
{
    public function __construct(private Connection $db)
    {
    }

    /**
     * @param  int  $id  0 si es nueva
     * @param  bool  $guardar  si se exige lo que falta: los días que no caben y el motivo de otro valor
     *
     * @throws InvalidPreliquidacion
     * @throws SinVariablesGenerales si el año no las tiene
     */
    public function de(PreliquidacionForm $form, int $id = 0, bool $guardar = false): ResultadoPreliquidacion
    {
        $variables = VariablesPreliquidacion::leer($this->db);
        $generales = (new VariablesGeneralesRepository($this->db))->deVigencia($form->mes->anio);
        $pedidos = array_values(array_unique(array_column([...$form->sueldos, ...$form->horas, ...$form->pagos], 'contrato')));
        $contratos = (new NominaDelMes($this->db))->contratos($form->mes, $pedidos);
        foreach ($pedidos as $contrato) {
            if (! isset($contratos[$contrato])) {
                throw new InvalidPreliquidacion("El contrato $contrato no existe.");
            }
        }

        return new ResultadoPreliquidacion(
            $this->sueldos($form, $id, $guardar, $contratos, $generales, $variables),
            $this->horas($form, $id, $contratos, $variables),
            $this->pagos($form, $id, $guardar, $contratos, $variables),
        );
    }

    /**
     * @param  array<int, MesContrato>  $contratos
     * @return list<RenglonSueldo>
     */
    private function sueldos(PreliquidacionForm $form, int $id, bool $guardar, array $contratos, VariablesGenerales $generales, VariablesPreliquidacion $variables): array
    {
        $otras = $form->sueldos === [] ? [] : $this->otras($form, $id);
        $filas = [];
        foreach ($form->sueldos as $escrito) {
            $contrato = $contratos[$escrito['contrato']];
            $tramos = $escrito['cargo'] === null ? $contrato->tramos : array_filter([$contrato->tramo($escrito['cargo'])]);
            // Quien no trabajó ese mes sale en cero: se le pueden escribir los días.
            foreach ($tramos === [] ? [null] : $tramos as $tramo) {
                $fila = $this->sueldo($escrito, $contrato, $tramo, $generales, $variables, $otras[$contrato->id] ?? null);
                $llave = "{$fila->contrato}|{$fila->cargo}";
                if (isset($filas[$llave])) {
                    throw new InvalidPreliquidacion("{$fila->nombre} está dos veces en Sueldo con el mismo cargo.");
                }
                $filas[$llave] = $fila;
            }
        }
        if ($guardar) {
            $dias = [];
            foreach ($filas as $fila) {
                $dias[$fila->contrato] = ($dias[$fila->contrato] ?? 0) + $fila->dias;
                if ($dias[$fila->contrato] > $contratos[$fila->contrato]->periodo) {
                    throw new InvalidPreliquidacion("{$fila->nombre} tiene {$dias[$fila->contrato]} días de sueldo. El mes de la nómina tiene {$contratos[$fila->contrato]->periodo}.", 'dias');
                }
            }
        }

        return array_values($filas);
    }

    /** @param  array{contrato: int, cargo: int|null, dias: int|null, auxilios: bool|null, aportes: Aportes|null}  $escrito */
    private function sueldo(array $escrito, MesContrato $contrato, ?TramoNomina $tramo, VariablesGenerales $generales, VariablesPreliquidacion $variables, ?int $otra): RenglonSueldo
    {
        $salario = $tramo->salario ?? $contrato->salario;
        $propuestos = $tramo->dias ?? 0;
        $dias = $escrito['dias'] ?? $propuestos;
        $vacaciones = $tramo->vacaciones ?? 0;
        $incapacidad = $tramo->incapacidad ?? 0;
        $laborados = max(0, $dias - $vacaciones - $incapacidad);
        $parte = static fn (float $mensual): float => round($mensual / $contrato->periodo * $laborados);
        // Una mesada pensional no lleva auxilios.
        $auxilios = $escrito['auxilios'] ?? $contrato->vinculacion !== TipoVinculacion::Pensionado;
        $auxilio = static fn (string $nombre): float => $auxilios && $salario <= $generales->valores["base_$nombre"] ? $parte($generales->valores[$nombre]) : 0.0;

        return new RenglonSueldo(
            contrato: $contrato->id,
            cargo: $tramo->cargo ?? $contrato->cargo,
            documento: $contrato->documento,
            nombre: $contrato->nombre,
            nombreCargo: $tramo->nombreCargo ?? $contrato->nombreCargo,
            salario: $salario,
            dias: $dias,
            propuestos: $propuestos,
            vacaciones: $vacaciones,
            incapacidad: $incapacidad,
            laborados: $laborados,
            sueldo: $parte($salario),
            auxilios: $auxilios,
            alimentacion: $auxilio('alimentacion'),
            transporte: $auxilio('transporte'),
            aportes: $escrito['aportes'] ?? $variables->aportes(VariablesPreliquidacion::SUELDO),
            avisos: [
                ...$contrato->avisos,
                ...($salario > 0 ? [] : ['su cargo no tiene salario este año']),
                ...($contrato->tramos === [] && $contrato->avisos === [] ? ['no trabajó este mes, según su contrato'] : []),
                // También avisa si el retiro o el cambio de cargo se registró después de guardarla.
                ...($tramo === null || $dias === $propuestos ? [] : ["su contrato da $propuestos días este mes y se pagan $dias"]),
                ...($otra === null ? [] : ["ya tiene sueldo de este mes en la preliquidación $otra"]),
            ],
        );
    }

    /**
     * @param  array<int, MesContrato>  $contratos
     * @return list<RenglonHoras>
     */
    private function horas(PreliquidacionForm $form, int $id, array $contratos, VariablesPreliquidacion $variables): array
    {
        $mensuales = $form->horas === [] ? 0 : (new HorasPreliquidacion($this->db))->de($form->mes->anio, $id);
        $filas = [];
        foreach ($form->horas as $escrito) {
            $contrato = $contratos[$escrito['contrato']];
            if (isset($filas[$contrato->id])) {
                throw new InvalidPreliquidacion("{$contrato->nombre} está dos veces en Horas extras.");
            }
            $tramo = $escrito['cargo'] === null ? null : $contrato->tramo($escrito['cargo']);
            $salario = $tramo->salario ?? $contrato->salario;
            try {
                $pago = PagoHoras::calcular($salario, $mensuales, $escrito['horas']);
            } catch (InvalidHoras $error) {
                throw new InvalidPreliquidacion("{$contrato->nombre}: {$error->getMessage()}", 'horas');
            }
            $filas[$contrato->id] = new RenglonHoras(
                contrato: $contrato->id,
                cargo: $tramo->cargo ?? $contrato->cargo,
                documento: $contrato->documento,
                nombre: $contrato->nombre,
                salario: $salario,
                horas: self::enteras($escrito['horas']),
                extras: $pago->extras,
                recargos: $pago->recargos,
                total: $pago->total(),
                aportes: $escrito['aportes'] ?? $variables->aportes(VariablesPreliquidacion::HORAS),
                cargos: count($contrato->tramos) < 2 ? [] : array_map(static fn (TramoNomina $tramo): array => ['code' => $tramo->cargo, 'name' => $tramo->nombreCargo], $contrato->tramos),
                avisos: count($contrato->tramos) < 2 ? [] : ['cambió de cargo este mes: escoja con cuál salario se pagan'],
            );
        }

        return array_values($filas);
    }

    /**
     * @param  array<int, MesContrato>  $contratos
     * @return list<RenglonPago>
     */
    private function pagos(PreliquidacionForm $form, int $id, bool $guardar, array $contratos, VariablesPreliquidacion $variables): array
    {
        if ($form->pagos === []) {
            return [];
        }
        $prestaciones = new PrestacionesPreliquidacion($this->db);
        $calculos = $prestaciones->calcular($form->mes->anio, $form->mes->mes, $id);
        $filas = [];
        foreach ($form->pagos as $escrito) {
            $contrato = $contratos[$escrito['contrato']];
            $variable = $escrito['variable'];
            if (in_array($variable, VariablesPreliquidacion::PROPIAS, true) || (! $variables->activa($variable) && $id === 0)) {
                throw new InvalidPreliquidacion("La variable $variable no se puede agregar en Otros pagos.");
            }
            if (isset($filas["$variable|{$contrato->id}"])) {
                throw new InvalidPreliquidacion("{$contrato->nombre} está dos veces en {$variables->nombre($variable)}.");
            }
            /** @var ResultadoPrestacion|null $calculo */
            $calculo = $calculos[$variable][$contrato->id] ?? null;
            $filas["$variable|{$contrato->id}"] = new RenglonPago(
                variable: $variable,
                nombreVariable: $variables->nombre($variable),
                contrato: $contrato->id,
                documento: $contrato->documento,
                nombre: $contrato->nombre,
                salario: $contrato->salario,
                dias: $escrito['dias'] ?? (($calculo->dias ?? 0) ?: $contrato->periodo),
                valor: $escrito['valor'] ?? $calculo->valor ?? $escrito['anterior'] ?? 0.0,
                calculado: $calculo?->valor,
                cuenta: $calculo->cuenta ?? '',
                aviso: $calculo->aviso ?? '',
                motivo: $escrito['motivo'],
                aportes: $escrito['aportes'] ?? $variables->aportes($variable),
            );
        }
        $filas = array_values($filas);
        try {
            $revisados = $prestaciones->revisar(array_map(static fn (RenglonPago $fila): array => ['variable' => $fila->variable, 'contrato' => $fila->contrato, 'nombre' => $fila->nombre, 'valor' => $fila->valor, 'motivo' => $fila->motivo], $filas), $form->mes->anio, $form->mes->mes, $id, $guardar);
        } catch (InvalidPrestacion $error) {
            throw new InvalidPreliquidacion($error->getMessage(), 'motivo');
        }

        return array_map(static fn (RenglonPago $fila, array $revisado): RenglonPago => new RenglonPago(...[...get_object_vars($fila), ...$revisado]), $filas, $revisados);
    }

    /**
     * Las otras preliquidaciones activas del mes que ya pagan sueldo.
     *
     * @return array<int, int>  la última, por contrato
     */
    private function otras(PreliquidacionForm $form, int $id): array
    {
        return $this->db->table('hum_novedadespagos AS p')->join('hum_novedadespagos_cab AS c', 'c.id', '=', 'p.codigo')
            ->where('c.estado', 'S')->where('c.id', '<>', $id)->where('p.tipo', VariablesPreliquidacion::SUELDO)
            ->whereRaw('CAST(c.vigencia AS UNSIGNED) = ? AND CAST(c.mes AS UNSIGNED) = ?', [$form->mes->anio, $form->mes->mes])
            ->orderBy('c.id')->pluck('c.id', 'p.idfun')->mapWithKeys(static fn (int|float|string $cual, int|float|string $contrato): array => [(int) $contrato => (int) $cual])->all();
    }

    /**
     * @param  array<string, mixed>  $horas
     * @return array<string, int>
     */
    private static function enteras(array $horas): array
    {
        return array_combine(array_column(TipoHora::cases(), 'value'), array_map(static fn (TipoHora $tipo): int => (int) ($horas[$tipo->value] ?? 0), TipoHora::cases()));
    }
}
