<?php

declare(strict_types=1);

namespace Modules\Presupuesto\EjecucionGastosDependencia;

/**
 * Un movimiento con fecha de la vista `vw_ejecucion_gastos`, ya sumado por
 * fecha, cuenta, BPIN y fuente: lo que leen las gráficas y las
 * predicciones. `movimiento` es INICIAL, ADICION, REDUCCION, CREDITO,
 * CONTRACREDITO, DISPONIBILIDAD, DISPONIBILIDAD_LIBERADA, COMPROMISO,
 * COMPROMISO_LIBERADO, OBLIGACION, EGRESO o EGRESO_NOMINA.
 */
final readonly class RegistroEjecucion
{
    public function __construct(
        public string $movimiento,
        public string $fecha,
        public string $vigencia,
        public string $cuenta,
        public string $bpim,
        public string $fuente,
        public float $valor,
        public string $nombreFuente = '',
        public string $nombreCuenta = '',
    ) {
    }

    /**
     * @param  array<string, string>  $nombresFuentes
     * @param  array<string, string>  $nombresCuentas
     */
    public static function fromRow(object $fila, array $nombresFuentes = [], array $nombresCuentas = []): self
    {
        $fuente = trim((string) $fila->fuente);
        $cuenta = trim((string) $fila->cuenta);

        return new self(
            strtoupper(trim((string) $fila->movimiento)),
            (string) $fila->fecha,
            trim((string) $fila->vigencia),
            $cuenta,
            trim((string) $fila->bpim),
            $fuente,
            (float) $fila->valor,
            $nombresFuentes[$fuente] ?? '',
            $nombresCuentas[$cuenta] ?? '',
        );
    }

    /**
     * El mes del movimiento, `aaaa-mm`.
     */
    public function mes(): string
    {
        return substr($this->fecha, 0, 7);
    }

    /**
     * Si el movimiento es de un compromiso (suma) o de su liberación (resta):
     * el valor con signo, o null si no es de compromisos.
     */
    public function compromisoNeto(): ?float
    {
        return match ($this->movimiento) {
            'COMPROMISO' => $this->valor,
            'COMPROMISO_LIBERADO' => -$this->valor,
            default => null,
        };
    }

    public function esPago(): bool
    {
        return $this->movimiento === 'EGRESO' || $this->movimiento === 'EGRESO_NOMINA';
    }
}
