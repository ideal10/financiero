<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ClasificadorIngresos;

/**
 * Un rubro como lo guarda un clasificador de ingresos
 * (`ccpet_clasificadoringresos_det.rubros`, tipo C): siempre con todas sus
 * partes, `cuenta-fuente-dependencia-vigencia-medio`, sin importar cuáles
 * muestre la configuración de rubros, porque con ellas filtran las
 * ejecuciones. Los más viejos son `cuenta-fuente` y valen para cualquier
 * dependencia, vigencia del gasto y medio de pago.
 */
final readonly class RubroClasificador
{
    public function __construct(
        public string $cuenta,
        public string $fuente,
        public string $dependencia = '',
        public string $vigenciaGasto = '',
        public string $medioPago = '',
    ) {
    }

    /**
     * Las partes se leen desde el final: la cuenta puede llevar un guion, el de
     * su auxiliar (`1.1.02-01`).
     */
    public static function desdeCodigo(string $codigo): self
    {
        $partes = explode('-', trim($codigo));
        if (count($partes) >= 5 && in_array(end($partes), ['CSF', 'SSF', ''], true)) {
            [$fuente, $dependencia, $vigenciaGasto, $medioPago] = array_splice($partes, -4);

            return new self(implode('-', $partes), $fuente, $dependencia, $vigenciaGasto, $medioPago);
        }
        $fuente = count($partes) > 1 ? (string) array_pop($partes) : '';

        return new self(implode('-', $partes), $fuente);
    }

    /** Si vale solo para una dependencia, una vigencia del gasto y un medio de pago. */
    public function esCompleto(): bool
    {
        return $this->dependencia !== '' || $this->vigenciaGasto !== '' || $this->medioPago !== '';
    }

    public function cuentaFuente(): string
    {
        return $this->cuenta.'-'.$this->fuente;
    }

    public function codigo(): string
    {
        return $this->esCompleto()
            ? implode('-', [$this->cuenta, $this->fuente, $this->dependencia, $this->vigenciaGasto, $this->medioPago])
            : $this->cuentaFuente();
    }
}
