<?php

declare(strict_types=1);

namespace App\Inventory\Procurement;

/**
 * The annual procurement plan (plan anual de adquisiciones) entries listed
 * on its search screen, as exported to PDF.
 */
final readonly class ProcurementPlanList
{
    /**
     * @param  list<array{code: string, description: string, startDate: string, duration: string, procurementMethod: string, fundingSource: string, estimatedValue: float, currentYearValue: float, responsible: string}>  $rows
     */
    public function __construct(public array $rows)
    {
    }

    /**
     * Reads the rows the screen posts as JSON (codigo, descripcion, fecha,
     * duracion_estimada, dias, nombre_modalidad, nombre_fuente,
     * valor_estimado, valor_vigencia, contacto_respon).
     *
     * @param  array<array-key, mixed>  $data
     */
    public static function fromScreen(array $data): self
    {
        $rows = [];
        foreach ($data as $row) {
            if (! is_array($row)) {
                continue;
            }

            $rows[] = [
                'code' => (string) ($row['codigo'] ?? ''),
                'description' => (string) ($row['descripcion'] ?? ''),
                'startDate' => self::date((string) ($row['fecha'] ?? '')),
                'duration' => self::duration((int) ($row['duracion_estimada'] ?? 0), (int) ($row['dias'] ?? 0)),
                'procurementMethod' => ProcurementMethod::label((string) ($row['nombre_modalidad'] ?? '')),
                'fundingSource' => (string) ($row['nombre_fuente'] ?? ''),
                'estimatedValue' => (float) ($row['valor_estimado'] ?? 0),
                'currentYearValue' => (float) ($row['valor_vigencia'] ?? 0),
                'responsible' => trim((string) preg_replace('/\s+/u', ' ', (string) ($row['contacto_respon'] ?? ''))),
            ];
        }

        return new self($rows);
    }

    /**
     * The estimated duration as the screen reads it: "3 meses y 15 días".
     */
    public static function duration(int $months, int $days): string
    {
        return $months.' '.($months === 1 ? 'mes' : 'meses').' y '.$days.' '.($days === 1 ? 'día' : 'días');
    }

    public function estimatedTotal(): float
    {
        return array_sum(array_column($this->rows, 'estimatedValue'));
    }

    public function currentYearTotal(): float
    {
        return array_sum(array_column($this->rows, 'currentYearValue'));
    }

    /**
     * A Y-m-d date as d/m/Y; anything else is kept as given.
     */
    private static function date(string $date): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) === 1
            ? $parts[3].'/'.$parts[2].'/'.$parts[1]
            : $date;
    }
}
