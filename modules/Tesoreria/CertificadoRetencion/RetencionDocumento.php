<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

/**
 * Una retención practicada en un documento de Tesorería.
 */
final readonly class RetencionDocumento
{
    public const string OBLIGACION = 'O';

    public const string EGRESO = 'E';

    public const string EGRESO_NO_PRESUPUESTAL = 'N';

    public const array SOURCES = [
        self::OBLIGACION => 'Obligación',
        self::EGRESO => 'Egreso',
        self::EGRESO_NO_PRESUPUESTAL => 'Egreso no presupuestal',
    ];

    /**
     * @param  string  $source  una llave de SOURCES
     * @param  int  $order  la obligación; 0 en un egreso no presupuestal
     * @param  string  $date  Y-m-d
     * @param  float  $base  el valor sujeto a retención
     */
    public function __construct(
        public string $source,
        public int $number,
        public int $order,
        public string $date,
        public string $concept,
        public string $code,
        public string $name,
        public float $base,
        public float $value,
    ) {
    }

    /**
     * Una fila de RetencionesReader o de `tesocertificados_retencion_det`, que
     * usan los mismos nombres.
     *
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (string) $row['origen'],
            (int) $row['documento'],
            (int) $row['id_orden'],
            (string) $row['fecha'],
            trim((string) $row['concepto']),
            (string) $row['codigo'],
            trim((string) $row['nombre']),
            round((float) $row['base'], 2),
            round((float) $row['valor'], 2),
        );
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    /**
     * @return array{source: string, source_label: string, number: int, order: int, date: string, concept: string, code: string, name: string, base: float, value: float}
     */
    public function toArray(): array
    {
        return [
            'source' => $this->source,
            'source_label' => $this->sourceLabel(),
            'number' => $this->number,
            'order' => $this->order,
            'date' => $this->date,
            'concept' => $this->concept,
            'code' => $this->code,
            'name' => $this->name,
            'base' => $this->base,
            'value' => $this->value,
        ];
    }
}
