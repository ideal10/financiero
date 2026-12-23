<?php

declare(strict_types=1);

namespace Modules\Planeacion\SolicitudProyecto;

use DateTimeImmutable;
use Modules\Planeacion\Documentos\Renglon;

/**
 * Lo que se escribió en el formulario de una solicitud, ya revisado: lo que
 * depende de la base (que el proyecto tenga ese recurso) lo revisa
 * SolicitudProyectoRecorder. El total y el vencimiento se calculan aquí, no
 * se reciben.
 */
final readonly class NuevaSolicitud
{
    /** Los días que tiene una solicitud para certificarse. */
    public const int DIAS_VIGENCIA = 120;

    /**
     * @param  list<Renglon>  $renglones
     * @param  list<array{proyecto: int, indicador: string, descripcion: string}>  $actividades
     * @param  list<array{vigencia: string, sector: string, fuente: string, proyecto: string, valor: float}>  $futuras
     *
     * @throws InvalidSolicitudProyecto
     */
    public function __construct(
        public string $fecha,
        public int $solicita,
        public string $objeto,
        public array $renglones,
        public array $actividades,
        public string $acuerdo = '',
        public string $objetoFuturas = '',
        public array $futuras = [],
    ) {
        $dia = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($dia === false || $dia->format('Y-m-d') !== $fecha) {
            throw new InvalidSolicitudProyecto('Escriba la fecha de la solicitud.', 'fecha');
        }
        if ($solicita <= 0) {
            throw new InvalidSolicitudProyecto('Elija el área que solicita.', 'solicita');
        }
        if ($objeto === '') {
            throw new InvalidSolicitudProyecto('Escriba el objeto.', 'objeto');
        }
        $this->revisarRenglones();
        $this->revisarFuturas();
    }

    /**
     * @param  array<array-key, mixed>  $input  fecha, solicita, objeto, renglones, actividades, acuerdo, objeto_futuras y futuras
     *
     * @throws InvalidSolicitudProyecto
     */
    public static function fromInput(array $input): self
    {
        $texto = static fn (array $origen, string $campo): string => is_scalar($origen[$campo] ?? null) ? trim((string) $origen[$campo]) : '';
        $filas = static fn (string $campo): array => array_values(array_filter(is_array($input[$campo] ?? null) ? $input[$campo] : [], is_array(...)));

        return new self(
            $texto($input, 'fecha'),
            (int) $texto($input, 'solicita'),
            $texto($input, 'objeto'),
            array_map(Renglon::fromInput(...), $filas('renglones')),
            array_map(static fn (array $fila): array => [
                'proyecto' => (int) $texto($fila, 'proyecto'), 'indicador' => $texto($fila, 'indicador'), 'descripcion' => $texto($fila, 'descripcion'),
            ], $filas('actividades')),
            $texto($input, 'acuerdo'),
            $texto($input, 'objeto_futuras'),
            array_map(static fn (array $fila): array => [
                'vigencia' => $texto($fila, 'vigencia'), 'sector' => $texto($fila, 'sector'), 'fuente' => $texto($fila, 'fuente'), 'proyecto' => $texto($fila, 'proyecto'),
                'valor' => round((float) str_replace(',', '', $texto($fila, 'valor')), 2),
            ], $filas('futuras')),
        );
    }

    public function vigencia(): string
    {
        return substr($this->fecha, 0, 4);
    }

    public function vencimiento(): string
    {
        return (new DateTimeImmutable($this->fecha))->modify('+'.self::DIAS_VIGENCIA.' days')->format('Y-m-d');
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (Renglon $renglon): float => $renglon->valor, $this->renglones)), 2);
    }

    public function totalFuturas(): float
    {
        return round(array_sum(array_column($this->futuras, 'valor')), 2);
    }

    private function revisarRenglones(): void
    {
        if ($this->renglones === []) {
            throw new InvalidSolicitudProyecto('Agregue al menos un recurso de un proyecto.', 'renglones');
        }
        $vistos = [];
        $indicadores = [];
        foreach ($this->renglones as $renglon) {
            if ($renglon->proyecto <= 0 || $renglon->indicador === '' || $renglon->meta === '' || $renglon->fuente === '') {
                throw new InvalidSolicitudProyecto('Hay un recurso sin proyecto, indicador, meta o fuente.', 'renglones');
            }
            if ($renglon->valor <= 0) {
                throw new InvalidSolicitudProyecto('Escriba un valor mayor que cero en '.$renglon->describir().'.', 'renglones');
            }
            if (isset($vistos[$renglon->llave()])) {
                throw new InvalidSolicitudProyecto('Está repetida '.$renglon->describir().'. Deje un solo renglón con el valor completo.', 'renglones');
            }
            $vistos[$renglon->llave()] = true;
            $indicadores["{$renglon->proyecto}|{$renglon->indicador}"] = $renglon->indicador;
        }
        foreach ($this->actividades as $actividad) {
            if ($actividad['descripcion'] === '') {
                throw new InvalidSolicitudProyecto("Hay una actividad vacía en el indicador {$actividad['indicador']}.", 'actividades');
            }
            if (! isset($indicadores["{$actividad['proyecto']}|{$actividad['indicador']}"])) {
                throw new InvalidSolicitudProyecto("Hay una actividad de un indicador sin recursos: {$actividad['indicador']}.", 'actividades');
            }
        }
        foreach ($indicadores as $llave => $indicador) {
            if (array_filter($this->actividades, static fn (array $actividad): bool => "{$actividad['proyecto']}|{$actividad['indicador']}" === $llave) === []) {
                throw new InvalidSolicitudProyecto("Agregue al menos una actividad al indicador {$indicador}.", 'actividades');
            }
        }
    }

    private function revisarFuturas(): void
    {
        foreach ($this->futuras as $futura) {
            if (preg_match('/^\d{4}$/', $futura['vigencia']) !== 1 || $futura['vigencia'] <= $this->vigencia()) {
                throw new InvalidSolicitudProyecto("Las vigencias futuras deben ser posteriores a {$this->vigencia()}.", 'futuras');
            }
            if ($futura['valor'] <= 0) {
                throw new InvalidSolicitudProyecto("Escriba un valor mayor que cero en la vigencia futura {$futura['vigencia']}.", 'futuras');
            }
        }
        if ($this->futuras !== [] && $this->acuerdo === '') {
            throw new InvalidSolicitudProyecto('Escriba el número del acuerdo que autoriza las vigencias futuras.', 'acuerdo');
        }
    }
}
