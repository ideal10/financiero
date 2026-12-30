<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

/** Lo que un empleado recibió en un mes, separado como lo pide la retención. */
final readonly class PagosMes
{
    /**
     * @param  float  $aportes  salud, pensión y fondo de solidaridad que se le descontaron, sin los de la mesada
     * @param  float  $retenido  la retención en la fuente que ya se le descontó
     */
    public function __construct(
        public float $laboral = 0,
        public float $navidad = 0,
        public float $mesada = 0,
        public float $sinRetencion = 0,
        public float $aportes = 0,
        public float $retenido = 0,
    ) {
    }

    public static function pago(string $variable, float $valor, float $aportes = 0, float $retenido = 0): self
    {
        $clase = ClasePago::de($variable);

        return new self(
            laboral: $clase === ClasePago::Laboral ? $valor : 0.0,
            navidad: $clase === ClasePago::PrimaNavidad ? $valor : 0.0,
            mesada: $clase === ClasePago::Mesada ? $valor : 0.0,
            sinRetencion: $clase === ClasePago::SinRetencion ? $valor : 0.0,
            aportes: $clase === ClasePago::Mesada ? 0.0 : $aportes,
            retenido: $retenido,
        );
    }

    public function mas(self $otro): self
    {
        return new self(
            $this->laboral + $otro->laboral,
            $this->navidad + $otro->navidad,
            $this->mesada + $otro->mesada,
            $this->sinRetencion + $otro->sinRetencion,
            $this->aportes + $otro->aportes,
            $this->retenido + $otro->retenido,
        );
    }

    /** @param  iterable<self>  $meses */
    public static function suma(iterable $meses): self
    {
        $suma = new self();
        foreach ($meses as $mes) {
            $suma = $suma->mas($mes);
        }

        return $suma;
    }

    /** Lo que puede pagar retención. */
    public function gravable(): float
    {
        return $this->laboral + $this->navidad + $this->mesada;
    }
}
