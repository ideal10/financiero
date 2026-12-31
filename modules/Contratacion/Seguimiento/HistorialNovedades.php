<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

/**
 * Las novedades vigentes de un contrato y lo que dicen de él: si está
 * suspendido, terminado o liquidado, hasta cuándo va y cuánto ha avanzado.
 */
final readonly class HistorialNovedades
{
    /** @var list<Novedad>  por fecha y, el mismo día, en el orden en que se registraron */
    public array $vigentes;

    /**
     * @param  list<Novedad>  $todas  también las anuladas
     */
    public function __construct(public array $todas = [])
    {
        $vigentes = array_values(array_filter($todas, static fn (Novedad $novedad): bool => $novedad->vigente));
        usort($vigentes, static fn (Novedad $una, Novedad $otra): int => [$una->fecha, $una->id] <=> [$otra->fecha, $otra->id]);
        $this->vigentes = $vigentes;
    }

    /** Las de esa fecha o antes. */
    public function hasta(string $corte): self
    {
        return new self(array_values(array_filter($this->todas, static fn (Novedad $novedad): bool => $novedad->fecha <= $corte)));
    }

    public function ultima(TipoNovedad ...$tipos): ?Novedad
    {
        return array_find(array_reverse($this->vigentes), static fn (Novedad $novedad): bool => in_array($novedad->tipo, $tipos, true));
    }

    public function estaSuspendido(): bool
    {
        return $this->ultima(TipoNovedad::Suspension, TipoNovedad::Reinicio)?->tipo === TipoNovedad::Suspension;
    }

    public function estaTerminado(): bool
    {
        return $this->ultima(TipoNovedad::Terminacion) !== null;
    }

    public function estaLiquidado(): bool
    {
        return $this->ultima(TipoNovedad::Liquidacion) !== null;
    }

    /** La fecha del acta de inicio o, si no hay, la del registro. */
    public function inicio(string $registrado): string
    {
        return $this->ultima(TipoNovedad::Inicio)?->fecha ?? $registrado;
    }

    /**
     * Hasta cuándo va el contrato: la última prórroga o reinicio que la cambió
     * y, si se terminó, el día en que se terminó.
     *
     * @param  string  $registrada  la del registro con sus adiciones, que vale si es posterior a la de las prórrogas
     */
    public function terminacion(string $registrada): string
    {
        $terminada = $this->ultima(TipoNovedad::Terminacion);
        if ($terminada !== null) {
            return $terminada->fecha;
        }
        $cambios = array_filter($this->vigentes, static fn (Novedad $novedad): bool => $novedad->tipo->cambiaTerminacion() && $novedad->hasta !== '');

        return max($registrada, ...array_values(array_map(static fn (Novedad $novedad): string => $novedad->hasta, $cambios)), ...['']);
    }

    /** El avance físico del último informe de supervisión, de 0 a 100. */
    public function avance(): ?float
    {
        return $this->ultima(TipoNovedad::Informe)?->avance;
    }

    /**
     * @return list<Novedad>
     */
    public function polizas(): array
    {
        return array_values(array_filter($this->vigentes, static fn (Novedad $novedad): bool => $novedad->tipo === TipoNovedad::Poliza));
    }

    /**
     * Revisa que la novedad siga a las que ya hay.
     *
     * @param  string  $inicio  el inicio del registro
     * @param  string  $terminacion  la del registro con sus adiciones
     * @param  string  $hoy  aaaa-mm-dd
     *
     * @throws InvalidNovedad
     */
    public function revisar(Novedad $nueva, string $inicio, string $terminacion, string $hoy): void
    {
        $tipo = $nueva->tipo;
        $rechazar = static fn (string $mensaje, string $campo = 'tipo'): never => throw new InvalidNovedad($mensaje, $campo);
        if ($nueva->fecha > $hoy) {
            $rechazar('La fecha no puede ser posterior a hoy.', 'fecha');
        }
        if ($this->estaLiquidado() && ! in_array($tipo, [TipoNovedad::Observacion, TipoNovedad::Poliza], true)) {
            $rechazar('El contrato ya está liquidado: solo admite pólizas y observaciones.');
        }
        if ($this->estaTerminado() && in_array($tipo, [TipoNovedad::Inicio, TipoNovedad::Suspension, TipoNovedad::Reinicio, TipoNovedad::Prorroga, TipoNovedad::Cesion, TipoNovedad::Terminacion], true)) {
            $rechazar('El contrato ya tiene la terminación registrada.');
        }
        if ($tipo === TipoNovedad::Inicio && $this->ultima(TipoNovedad::Inicio) !== null) {
            $rechazar('El contrato ya tiene acta de inicio.');
        }
        if ($tipo === TipoNovedad::Suspension && $this->estaSuspendido()) {
            $rechazar('El contrato ya está suspendido: registre primero el reinicio.');
        }
        if ($tipo === TipoNovedad::Reinicio && ! $this->estaSuspendido()) {
            $rechazar('El contrato no está suspendido.');
        }
        if (in_array($tipo, [TipoNovedad::Suspension, TipoNovedad::Reinicio, TipoNovedad::Prorroga, TipoNovedad::Cesion, TipoNovedad::Terminacion, TipoNovedad::Liquidacion], true)) {
            $anterior = $this->ultima(TipoNovedad::Inicio, TipoNovedad::Suspension, TipoNovedad::Reinicio, TipoNovedad::Terminacion);
            if ($nueva->fecha < $this->inicio($inicio)) {
                $rechazar('La fecha es anterior al inicio del contrato, el '.Fecha::mostrar($this->inicio($inicio)).'.', 'fecha');
            }
            if ($anterior !== null && $nueva->fecha < $anterior->fecha) {
                $rechazar('La fecha es anterior a la última novedad ('.$anterior->tipo->nombre().', '.Fecha::mostrar($anterior->fecha).').', 'fecha');
            }
        }
        if ($nueva->hasta !== '' && $nueva->hasta < $nueva->fecha) {
            $rechazar('Es anterior a la fecha de la novedad.', 'hasta');
        }
        $actual = $this->terminacion($terminacion);
        if ($nueva->hasta !== '' && ($tipo === TipoNovedad::Prorroga ? $nueva->hasta <= $actual : $tipo === TipoNovedad::Reinicio && $nueva->hasta < $actual)) {
            $rechazar('Debe ser posterior a la terminación actual, el '.Fecha::mostrar($actual).'.', 'hasta');
        }
        $avance = $tipo === TipoNovedad::Informe ? $this->informeAnterior($nueva->fecha)?->avance : null;
        if ($avance !== null && $nueva->avance < $avance) {
            $rechazar('El informe anterior ya reportó '.str_replace('.', ',', (string) $avance).' %. Si está mal, anúlelo primero.', 'avance');
        }
    }

    /**
     * Si se puede anular: quitarla no puede dejar otra sin sentido.
     *
     * @throws InvalidNovedad
     */
    public function revisarAnulacion(Novedad $novedad): void
    {
        $posterior = fn (TipoNovedad ...$tipos): bool => array_any($this->vigentes, static fn (Novedad $otra): bool => [$otra->fecha, $otra->id] > [$novedad->fecha, $novedad->id] && in_array($otra->tipo, $tipos, true));
        $falta = match ($novedad->tipo) {
            TipoNovedad::Suspension => $posterior(TipoNovedad::Reinicio) ? 'el reinicio' : '',
            TipoNovedad::Reinicio => $posterior(TipoNovedad::Suspension) ? 'la suspensión que le sigue' : '',
            default => '',
        };
        if ($falta !== '') {
            throw new InvalidNovedad("Anule primero {$falta}.");
        }
    }

    private function informeAnterior(string $fecha): ?Novedad
    {
        return array_find(array_reverse($this->vigentes), static fn (Novedad $novedad): bool => $novedad->tipo === TipoNovedad::Informe && $novedad->fecha <= $fecha);
    }
}
