<?php

declare(strict_types=1);

namespace Modules\Presupuesto\AuxiliarComprobantes;

/**
 * El auxiliar por comprobante leído: los filtros, los comprobantes y sus
 * totales.
 */
final readonly class AuxiliarComprobantes
{
    public const string TITULO = 'Auxiliar por comprobante';

    /**
     * @param  list<Comprobante>  $comprobantes
     * @param  array<string, string>  $nombres  los nombres de la fuente, la dependencia y la vigencia del gasto
     */
    public function __construct(
        public FiltrosComprobantes $filtros,
        public array $comprobantes,
        public array $nombres = [],
    ) {
    }

    public function titulo(): string
    {
        return self::TITULO.' - '.FiltrosComprobantes::TIPOS[$this->filtros->tipo];
    }

    public function valor(): float
    {
        return round(array_sum(array_map(fn (Comprobante $comprobante): float => $comprobante->valor, $this->comprobantes)), 2);
    }

    public function valorReversado(): float
    {
        return round(array_sum(array_map(fn (Comprobante $comprobante): float => $comprobante->valorReversado, $this->comprobantes)), 2);
    }

    /**
     * El valor menos lo reversado: lo que suma la celda de la ejecución.
     */
    public function neto(): float
    {
        return round($this->valor() - $this->valorReversado(), 2);
    }

    /**
     * @return list<array{etiqueta: string, valor: float}>
     */
    public function resumen(): array
    {
        return [
            ['etiqueta' => 'Valor', 'valor' => $this->valor()],
            ['etiqueta' => 'Reversado', 'valor' => $this->valorReversado()],
            ['etiqueta' => 'Neto', 'valor' => $this->neto()],
        ];
    }

    /**
     * El rubro para el encabezado: la cuenta, o el indicador y el BPIN.
     */
    public function rubro(): string
    {
        $filtros = $this->filtros;
        if ($filtros->esInversion()) {
            return 'Indicador '.$filtros->indicador.' · BPIN '.$filtros->bpin.' · Cuenta '.$filtros->cuenta;
        }

        return $filtros->cuenta !== '' ? 'Cuenta '.$filtros->cuenta : 'Todas las cuentas';
    }

    /**
     * La fuente, la dependencia, la vigencia del gasto y el medio de pago,
     * con sus nombres.
     */
    public function clasificadores(): string
    {
        $filtros = $this->filtros;
        $nombre = fn (string $codigo, string $clave): string => $codigo === '' ? 'Todas' : trim($codigo.' '.($this->nombres[$clave] ?? ''));

        return implode(' · ', [
            'Fuente '.$nombre($filtros->fuente, 'fuente'),
            'Dependencia '.$nombre($filtros->dependencia, 'dependencia'),
            'Vig. gasto '.$nombre($filtros->vigenciaGasto, 'vigencia_gasto'),
            'Medio '.($filtros->medioPago !== '' ? $filtros->medioPago : 'Todos'),
        ]);
    }

    public function nombreArchivo(string $extension): string
    {
        return 'auxiliar-comprobantes-'.$this->filtros->tipo.'-'.$this->filtros->fechaInicial.'-'.$this->filtros->fechaFinal.'.'.$extension;
    }
}
