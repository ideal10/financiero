<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Descuento;

/** Una cuota guardada, con la nómina y el egreso donde ya está. */
final readonly class CuotaDescuento
{
    /**
     * @param  string  $mes  AAAA-MM
     * @param  int|null  $liquidacion  el pago de empleados que ya la descontó
     * @param  int|null  $aprobacion  la nómina aprobada con que se pagó
     */
    public function __construct(
        public int $id,
        public int $numero,
        public string $mes,
        public float $valor,
        public string $tipoPago,
        public bool $pagada,
        public ?int $liquidacion = null,
        public ?int $aprobacion = null,
        public ?int $egreso = null,
        public string $cuentaPresupuestal = '',
    ) {
    }

    /** Todavía no está en ninguna nómina: solo así se puede cambiar. */
    public function pendiente(): bool
    {
        return ! $this->pagada && $this->liquidacion === null;
    }

    public function estado(): string
    {
        return match (true) {
            $this->pagada => 'pagada',
            $this->liquidacion !== null => 'en_nomina',
            default => 'pendiente',
        };
    }

    /** @return array<string, int|float|string|null>  la fila de la pantalla */
    public function fila(): array
    {
        return [
            'id' => $this->id, 'cuota' => $this->numero, 'mes' => $this->mes, 'valor' => $this->valor, 'tipo_pago' => $this->tipoPago, 'estado' => $this->estado(),
            'liquidacion' => $this->liquidacion, 'aprobacion' => $this->aprobacion, 'egreso' => $this->egreso, 'cuenta' => $this->cuentaPresupuestal,
        ];
    }

    /** @return array{mes: string, valor: float, tipo_pago: string, estado: string}  como la lee LimiteLibranza */
    public function paraCupo(): array
    {
        return ['mes' => $this->mes, 'valor' => $this->valor, 'tipo_pago' => $this->tipoPago, 'estado' => $this->pagada ? 'P' : 'S'];
    }
}
