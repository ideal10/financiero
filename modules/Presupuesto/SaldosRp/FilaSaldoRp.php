<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SaldosRp;

/**
 * Una fila del reporte: un RP en un rubro o, en el acumulado, el RP entero
 * (sin rubro). `valor` ya descuenta lo reversado.
 */
final readonly class FilaSaldoRp
{
    public function __construct(
        public string $contrato,
        public string $rp,
        public string $vigencia,
        public string $cdp,
        public string $concepto,
        public string $fecha,
        public string $documento,
        public string $tercero,
        public float $valor,
        public float $obligado,
        public ?RubroRp $rubro = null,
    ) {
    }

    /** Lo del RP que no se ha obligado. */
    public function saldo(): float
    {
        return round($this->valor - $this->obligado, 2) + 0.0;
    }

    public function fechaMostrada(): string
    {
        return implode('/', array_reverse(explode('-', $this->fecha)));
    }

    /**
     * La fila como la recibe la pantalla; los campos del rubro solo van en el
     * reporte por rubro.
     *
     * @return array<string, string|float>
     */
    public function toArray(): array
    {
        $fila = ['fecha' => $this->fechaMostrada(), 'saldo' => $this->saldo()] + get_object_vars($this);
        unset($fila['rubro']);

        return $fila + ($this->rubro === null ? [] : get_object_vars($this->rubro));
    }
}
