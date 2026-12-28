<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

/**
 * Las retenciones de un certificado, documento por documento, y su resumen por
 * retención, que es lo que se imprime.
 *
 * Solo se totaliza lo retenido: una misma base lleva varias retenciones, y
 * sumarla diría que se pagó más.
 */
final readonly class RetencionesPracticadas
{
    /**
     * @param  list<RetencionDocumento>  $documents
     */
    public function __construct(public array $documents)
    {
    }

    /**
     * @return list<array{code: string, name: string, base: float, value: float, count: int}>  por código
     */
    public function byRetention(): array
    {
        $summary = [];
        foreach ($this->documents as $document) {
            $line = $summary['c'.$document->code] ?? ['code' => $document->code, 'name' => $document->name, 'base' => 0.0, 'value' => 0.0, 'count' => 0];
            $line['base'] = round($line['base'] + $document->base, 2);
            $line['value'] = round($line['value'] + $document->value, 2);
            $line['count']++;
            $summary['c'.$document->code] = $line;
        }
        ksort($summary, SORT_STRING);

        return array_values($summary);
    }

    public function total(): float
    {
        return round(array_sum(array_map(static fn (RetencionDocumento $document): float => $document->value, $this->documents)), 2);
    }

    /** Si certifican lo mismo: las mismas retenciones, con las mismas bases y valores. */
    public function matches(self $other): bool
    {
        $amounts = static fn (self $set): array => array_map(static fn (array $line): array => [$line['code'], $line['base'], $line['value']], $set->byRetention());

        return $amounts($this) === $amounts($other);
    }

    /**
     * @return array{retentions: list<array{code: string, name: string, base: float, value: float, count: int}>, documents: list<array<string, mixed>>, total: float}
     */
    public function toArray(): array
    {
        return [
            'retentions' => $this->byRetention(),
            'documents' => array_map(static fn (RetencionDocumento $document): array => $document->toArray(), $this->documents),
            'total' => $this->total(),
        ];
    }
}
