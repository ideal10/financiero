<?php

declare(strict_types=1);

namespace Modules\Presupuesto\RevisionRecaudo;

/**
 * Un documento de tesorería con lo que recaudó y lo que sumó en el presupuesto
 * de ingresos.
 *
 * Lo que no lleva presupuesto es lo de los conceptos sin rubro. Nunca es más de
 * lo que falta: si el concepto tenía rubro cuando se recaudó y hoy no, lo que
 * pasó está bien.
 */
final readonly class RecaudoRevisado
{
    /** Los documentos van en pesos y sus líneas del presupuesto en centavos: menos de dos pesos es redondeo. */
    private const float TOLERANCIA = 2.0;

    private float $deTerceros;

    private float $sinRubro;

    /**
     * @param  string  $origen  una clave de OrigenRecaudo
     * @param  float  $deTerceros  lo de los conceptos de terceros sin rubro
     * @param  float  $sinRubro  lo de los conceptos propios sin rubro
     * @param  list<string>  $conceptos  los conceptos sin rubro, "84 PROUNILLANOS"
     * @param  float  $otraVigencia  lo que está en el presupuesto con una vigencia que no es la del periodo
     */
    public function __construct(
        public string $origen,
        public string $numero,
        public string $fecha,
        public string $tercero,
        public string $detalle,
        public float $tesoreria,
        public float $presupuesto,
        float $deTerceros = 0.0,
        float $sinRubro = 0.0,
        public array $conceptos = [],
        public float $otraVigencia = 0.0,
        public string $enlace = '',
        public bool $isPorClasificar = false,
    ) {
        $falta = max(0.0, $tesoreria - $presupuesto);
        $falta = $falta < self::TOLERANCIA ? 0.0 : $falta;
        $this->deTerceros = round(min($deTerceros, $falta), 2);
        $this->sinRubro = round(min($sinRubro, $falta - $this->deTerceros), 2);
    }

    /** Lo recaudado que no tiene rubro a donde pasar. */
    public function noLleva(): float
    {
        return round($this->deTerceros + $this->sinRubro, 2);
    }

    /** Lo que falta por pasar; negativo si pasó de más. */
    public function diferencia(): float
    {
        return round($this->tesoreria - $this->noLleva() - $this->presupuesto, 2);
    }

    public function estado(): EstadoRevision
    {
        $diferencia = $this->diferencia();

        return match (true) {
            $this->isPorClasificar => EstadoRevision::PorClasificar,
            $diferencia <= -self::TOLERANCIA => EstadoRevision::PasoDeMas,
            $diferencia >= self::TOLERANCIA => abs($this->presupuesto) < self::TOLERANCIA ? EstadoRevision::NoPaso : EstadoRevision::PasoDeMenos,
            $this->sinRubro >= self::TOLERANCIA => EstadoRevision::SinRubro,
            $this->deTerceros >= self::TOLERANCIA => EstadoRevision::NoLleva,
            default => EstadoRevision::Completo,
        };
    }

    /** Por qué quedó así, si se sabe. */
    public function motivo(): string
    {
        $pasado = $this->presupuesto + $this->noLleva();

        return implode('. ', array_filter([
            $this->isPorClasificar ? 'Falta identificar de qué es' : '',
            abs($this->otraVigencia) >= self::TOLERANCIA ? 'Está en el presupuesto con otra vigencia' : '',
            $this->diferencia() < 0 && $this->tesoreria > 0 && abs($pasado - 2 * $this->tesoreria) < self::TOLERANCIA ? 'Pasó dos veces' : '',
            $this->noLleva() > 0 && $this->conceptos !== [] ? 'Sin rubro: '.implode(', ', $this->conceptos) : '',
        ]));
    }

    /**
     * @return array{origen: string, numero: string, fecha: string, tercero: string, detalle: string, tesoreria: float, no_lleva: float, presupuesto: float, diferencia: float, estado: string, estado_nombre: string, tono: string, motivo: string, enlace: string}
     */
    public function toArray(): array
    {
        $estado = $this->estado();

        return [
            'origen' => OrigenRecaudo::nombres()[$this->origen],
            'numero' => $this->numero,
            'fecha' => $this->fecha,
            'tercero' => $this->tercero,
            'detalle' => $this->detalle,
            'tesoreria' => $this->tesoreria,
            'no_lleva' => $this->noLleva(),
            'presupuesto' => $this->presupuesto,
            'diferencia' => $this->diferencia(),
            'estado' => $estado->value,
            'estado_nombre' => $estado->etiqueta(),
            'tono' => $estado->tono(),
            'motivo' => $this->motivo(),
            'enlace' => $this->enlace,
        ];
    }
}
