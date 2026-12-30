<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Retencion;

/**
 * La retención en la fuente sobre pagos laborales, con la UVT de un año
 * (Estatuto Tributario, artículos 206, 383 y 385 a 388; Decreto 1625 de 2016,
 * artículos 1.2.4.1.3 a 1.2.4.1.6).
 *
 * Los topes de 790 y 1.340 UVT son del año: se llevan los meses anteriores, no
 * una doceava parte por mes.
 */
final readonly class CalculadoraRetencion
{
    /** [desde, tarifa, impuesto acumulado], en UVT. */
    private const array TABLA = [[2300, 0.39, 770], [945, 0.37, 268], [640, 0.35, 162], [360, 0.33, 69], [150, 0.28, 10], [95, 0.19, 0]];

    private const int DEPENDIENTES = 32;

    private const int VIVIENDA = 100;

    private const int MEDICINA = 16;

    private const int EXENTA_ANUAL = 790;

    private const int TOPE_ANUAL = 1340;

    private const int MESADA_EXENTA = 1000;

    public function __construct(public float $uvt)
    {
    }

    /** El impuesto de la tabla del artículo 383, en pesos. */
    public function tabla(float $base): float
    {
        $enUvt = $base / $this->uvt;
        foreach (self::TABLA as [$desde, $tarifa, $acumulado]) {
            if ($enUvt > $desde) {
                return (($enUvt - $desde) * $tarifa + $acumulado) * $this->uvt;
            }
        }

        return 0.0;
    }

    /**
     * Procedimiento 1: la tabla sobre lo del mes, y aparte sobre la prima de Navidad.
     *
     * @param  float  $exentaUsada  de exentaUsada(), con los meses anteriores del año
     * @return array{mes: Depuracion, navidad: Depuracion|null, mesada: float, retencion: float, retencionNavidad: float}
     */
    public function procedimiento1(PagosMes $mes, Deducciones $deducciones, float $exentaUsada = 0): array
    {
        $delMes = $this->depurar($mes->laboral, $mes->aportes, $deducciones, $exentaUsada, $exentaUsada);
        $navidad = $mes->navidad > 0
            ? $this->depurar($mes->navidad, 0, new Deducciones(), $exentaUsada + $delMes->exenta, $exentaUsada + $delMes->aceptado)
            : null;
        $mesada = $this->mesadaGravada($mes->mesada);

        return [
            'mes' => $delMes,
            'navidad' => $navidad,
            'mesada' => $mesada,
            'retencion' => $this->tabla($delMes->base() + $mesada),
            'retencionNavidad' => $navidad === null ? 0.0 : $this->tabla($navidad->base()),
        ];
    }

    /**
     * Procedimiento 2: el porcentaje fijo del semestre sobre todo lo del mes.
     *
     * @return array{mes: Depuracion, mesada: float, retencion: float}
     */
    public function procedimiento2(PagosMes $mes, Deducciones $deducciones, float $porcentaje, float $exentaUsada = 0): array
    {
        $delMes = $this->depurar($mes->laboral + $mes->navidad, $mes->aportes, $deducciones, $exentaUsada, $exentaUsada);
        $mesada = $this->mesadaGravada($mes->mesada);

        return ['mes' => $delMes, 'mesada' => $mesada, 'retencion' => ($delMes->base() + $mesada) * $porcentaje];
    }

    /**
     * El porcentaje fijo: lo pagado en los meses anteriores al cálculo, depurado,
     * entre 13 si son doce meses o entre los meses que lleva (artículo 386).
     *
     * @param  list<PagosMes>  $pagos
     * @param  int  $meses  los que lleva vinculado, hasta doce
     */
    public function porcentajeFijo(array $pagos, int $meses, Deducciones $deducciones): float
    {
        $suma = PagosMes::suma($pagos);
        $mesadas = array_sum(array_map(fn (PagosMes $mes): float => $this->mesadaGravada($mes->mesada), $pagos));
        $base = $this->depurar($suma->laboral + $suma->navidad, $suma->aportes, $deducciones, 0, 0, $meses)->base() + $mesadas;
        $promedio = $base / ($meses >= 12 ? 13 : max(1, $meses));

        return $promedio > 0 ? $this->tabla($promedio) / $promedio : 0.0;
    }

    /**
     * La parte exenta del 25 % que ya se tomó en los meses anteriores del año.
     * No conoce las deducciones de esos meses, así que las cuenta en cero.
     *
     * @param  iterable<PagosMes>  $anteriores
     */
    public function exentaUsada(iterable $anteriores): float
    {
        $usada = 0.0;
        foreach ($anteriores as $mes) {
            $usada += $this->depurar($mes->laboral + $mes->navidad, $mes->aportes, new Deducciones(), $usada, $usada)->exenta;
        }

        return $usada;
    }

    private function depurar(float $ingresos, float $aportes, Deducciones $deducciones, float $exentaUsada, float $aceptadoUsado, int $meses = 1): Depuracion
    {
        $neto = max(0.0, $ingresos - $aportes);
        $dependientes = $deducciones->dependientes ? min(0.10 * $ingresos, self::DEPENDIENTES * $this->uvt * $meses) : 0.0;
        $vivienda = min($deducciones->vivienda, self::VIVIENDA * $this->uvt) * $meses;
        $medicina = min($deducciones->medicina, self::MEDICINA * $this->uvt) * $meses;
        $exenta = min(0.25 * max(0.0, $neto - $dependientes - $vivienda - $medicina), max(0.0, self::EXENTA_ANUAL * $this->uvt - $exentaUsada));
        $aceptado = min($dependientes + $vivienda + $medicina + $exenta, 0.40 * $neto, max(0.0, self::TOPE_ANUAL * $this->uvt - $aceptadoUsado));

        return new Depuracion($ingresos, $aportes, $dependientes, $vivienda, $medicina, $exenta, $aceptado);
    }

    private function mesadaGravada(float $mesada): float
    {
        return max(0.0, $mesada - self::MESADA_EXENTA * $this->uvt);
    }
}
