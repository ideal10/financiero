<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

use Modules\Planeacion\InformeSgp\ParticipacionSgp;
use Modules\Planeacion\InformeSgp\RecursoSgp;

/** Lo que un contrato compromete, ejecuta y paga con una fuente del SGP. */
final readonly class FuenteContrato
{
    public function __construct(
        public string $codigo,
        public string $nombre,
        public ParticipacionSgp $participacion,
        public RecursoSgp $recurso,
        public float $compromiso,
        public float $obligacion,
        public float $pago,
    ) {
    }

    /**
     * Las cifras de ReporteContratosSgp::CIFRAS, en su orden.
     *
     * @return array{compromiso: float, obligacion: float, saldo: float, pago: float, por_pagar: float}
     */
    public function cifras(): array
    {
        return [
            'compromiso' => $this->compromiso,
            'obligacion' => $this->obligacion,
            'saldo' => round($this->compromiso - $this->obligacion, 2),
            'pago' => $this->pago,
            'por_pagar' => round($this->obligacion - $this->pago, 2),
        ];
    }

    /**
     * @param  list<self>  $fuentes
     * @return array{compromiso: float, obligacion: float, saldo: float, pago: float, por_pagar: float}
     */
    public static function sumar(array $fuentes): array
    {
        $filas = array_map(static fn (self $fuente): array => $fuente->cifras(), $fuentes);
        $suma = static fn (string $campo): float => round(array_sum(array_column($filas, $campo)), 2);

        return ['compromiso' => $suma('compromiso'), 'obligacion' => $suma('obligacion'), 'saldo' => $suma('saldo'), 'pago' => $suma('pago'), 'por_pagar' => $suma('por_pagar')];
    }

    /**
     * @return array<string, string|float>
     */
    public function toArray(): array
    {
        return ['codigo' => $this->codigo, 'nombre' => $this->nombre, 'participacion' => $this->participacion->nombre(), 'recurso' => $this->recurso->nombre(), ...$this->cifras()];
    }
}
