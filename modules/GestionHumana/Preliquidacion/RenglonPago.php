<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Preliquidacion;

/** Cualquier otro pago: una prestación o lo que se escribe a mano. */
final readonly class RenglonPago
{
    /**
     * @param  float|null  $calculado  el que da el sistema; null si esa variable no se calcula
     * @param  string  $cuenta  de dónde sale, o por qué no se calcula
     * @param  string  $motivo  por qué se paga otro valor
     */
    public function __construct(
        public string $variable,
        public string $nombreVariable,
        public int $contrato,
        public string $documento,
        public string $nombre,
        public float $salario,
        public int $dias,
        public float $valor,
        public ?float $calculado,
        public string $cuenta,
        public string $aviso,
        public string $motivo,
        public Aportes $aportes,
    ) {
    }

    /** @return array<string, mixed>  como la muestra la pantalla */
    public function fila(): array
    {
        return ['aportes' => $this->aportes->activos] + get_object_vars($this);
    }
}
