<?php

declare(strict_types=1);

namespace Modules\Presupuesto\ConstitucionCierre;

/**
 * Las fechas de una constitución: el corte es el 31 de diciembre de la
 * vigencia; se constituye a más tardar el 20 de enero siguiente (Decreto 1068
 * de 2015, art. 2.8.1.7.3.2) y lo constituido fenece el 31 de diciembre de
 * ese año (art. 2.8.1.7.3.3). Las fechas van en aaaa-mm-dd.
 */
final readonly class PlazoConstitucion
{
    public string $corte;

    public string $limite;

    public string $fenece;

    public function __construct(public string $vigencia)
    {
        $siguiente = (int) $vigencia + 1;
        $this->corte = $vigencia.'-12-31';
        $this->limite = $siguiente.'-01-20';
        $this->fenece = $siguiente.'-12-31';
    }

    /** Antes del corte los saldos aún cambian: solo se pueden consultar. */
    public function abierto(string $hoy): bool
    {
        return $hoy >= $this->corte;
    }

    public function extemporanea(string $fecha): bool
    {
        return $fecha > $this->limite;
    }

    /**
     * @return array{corte: string, limite: string, fenece: string, abierto: bool}
     */
    public function toArray(string $hoy): array
    {
        return ['corte' => $this->corte, 'limite' => $this->limite, 'fenece' => $this->fenece, 'abierto' => $this->abierto($hoy)];
    }
}
