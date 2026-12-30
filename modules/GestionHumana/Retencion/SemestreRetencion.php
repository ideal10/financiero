<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

/**
 * El porcentaje fijo de un mes se calcula en el diciembre o el junio anterior,
 * con los doce meses que van antes de ese cálculo (artículo 386). Los meses van
 * como año * 12 + mes - 1.
 */
final readonly class SemestreRetencion
{
    private function __construct(public int $anioCalculo, public int $desde, public int $hasta)
    {
    }

    public static function de(int $anio, int $mes): self
    {
        $calculo = $mes <= 6 ? self::numero($anio - 1, 12) : self::numero($anio, 6);

        return new self(intdiv($calculo, 12), $calculo - 12, $calculo - 1);
    }

    public static function numero(int $anio, int $mes): int
    {
        return $anio * 12 + $mes - 1;
    }

    /** Los meses que llevaba vinculado al hacer el cálculo, hasta doce; cero si entró después. */
    public function mesesDesde(int $ingreso): int
    {
        return max(0, $this->hasta - max($this->desde, $ingreso) + 1);
    }
}
