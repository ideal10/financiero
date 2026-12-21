<?php

declare(strict_types=1);

namespace Modules\Presupuesto\DiferenciaFuentes;

/**
 * Diferencia entre fuentes de financiamiento de una vigencia: los ingresos y
 * los gastos del presupuesto inicial por fuente, como los calcula
 * ResumenPresupuestoInicialQuery::resumen(). Lo leen el PDF y el Excel.
 */
final readonly class ReporteDiferenciaFuentes
{
    public const string TITULO = 'Diferencia entre fuentes de financiamiento';

    /**
     * @param  list<array{codigo: string, nombre: string, ingresos: float, funcionamiento: float, inversion: float, gastos: float, diferencia: float}>  $fuentes
     * @param  list<string>  $sinLeer  las bases de la red que no se pudieron abrir
     */
    public function __construct(
        public string $vigencia,
        public array $fuentes,
        public float $ingresos,
        public float $funcionamiento,
        public float $inversion,
        public float $gastos,
        public float $diferencia,
        public int $descuadradas,
        public array $sinLeer,
    ) {
    }

    /**
     * @param  array{
     *     ingresos: float, funcionamiento: float, inversion: float, gastos: float, diferencia: float,
     *     fuentes: list<array{codigo: string, nombre: string, ingresos: float, funcionamiento: float, inversion: float, gastos: float, diferencia: float}>,
     *     fuentes_descuadradas: int, sin_leer: list<string>
     * }  $resumen
     */
    public static function fromResumen(string $vigencia, array $resumen): self
    {
        return new self(
            $vigencia,
            $resumen['fuentes'],
            $resumen['ingresos'],
            $resumen['funcionamiento'],
            $resumen['inversion'],
            $resumen['gastos'],
            $resumen['diferencia'],
            $resumen['fuentes_descuadradas'],
            $resumen['sin_leer'],
        );
    }

    /**
     * Una fuente cuadra cuando la diferencia, ya redondeada a dos decimales, es cero.
     *
     * @param  array{diferencia: float}  $fuente
     */
    public static function descuadrada(array $fuente): bool
    {
        return abs($fuente['diferencia']) >= 0.005;
    }

    /**
     * El nombre del archivo de la legacy: comparativo_fuentes_<vigencia>.
     */
    public function nombreArchivo(string $extension): string
    {
        return 'comparativo_fuentes_'.$this->vigencia.'.'.$extension;
    }

    /**
     * "Todas cuadran", "1 descuadrada" o "N descuadradas"; "Sin captura" sin fuentes.
     */
    public function estado(): string
    {
        return match (true) {
            $this->fuentes === [] => 'Sin captura',
            $this->descuadradas === 0 => 'Todas cuadran',
            default => $this->descuadradas.' descuadrada'.($this->descuadradas === 1 ? '' : 's'),
        };
    }

    /**
     * La nota de las bases que no se pudieron leer, o '' si se leyeron todas.
     */
    public function notaSinLeer(): string
    {
        return $this->sinLeer === [] ? '' : 'No se pudo leer la base de '.implode(', ', $this->sinLeer).': sus gastos no están incluidos.';
    }
}
