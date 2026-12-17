<?php

declare(strict_types=1);

namespace Modules\Tesoreria\OrdenPago;

/**
 * The payment orders listed on the accounts-payable settlements screen
 * (liquidaciones CxP), as exported to PDF.
 */
final readonly class ListadoOrdenesPago
{
    private const array STATUSES = [
        'S' => 'Activo',
        'N' => 'Anulado',
        'P' => 'Pagado',
        'R' => 'Reversado',
    ];

    /**
     * @param  list<array{number: string, fiscalYear: string, budgetRegistration: string, beneficiary: string, concept: string, amount: float, date: string, status: string}>  $rows
     */
    public function __construct(public array $rows)
    {
    }

    /**
     * Reads the rows the screen posts as JSON (id_orden, vigencia, id_rp,
     * nombre, conceptorden, valorrp, fecha, estado).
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
                'number' => (string) ($row['id_orden'] ?? ''),
                'fiscalYear' => (string) ($row['vigencia'] ?? ''),
                'budgetRegistration' => (string) ($row['id_rp'] ?? ''),
                'beneficiary' => (string) ($row['nombre'] ?? ''),
                'concept' => (string) ($row['conceptorden'] ?? ''),
                'amount' => (float) ($row['valorrp'] ?? 0),
                'date' => (string) ($row['fecha'] ?? ''),
                'status' => self::statusLabel((string) ($row['estado'] ?? '')),
            ];
        }

        return new self($rows);
    }

    /**
     * The label of a payment order status code: S, N, P or R.
     */
    public static function statusLabel(string $status): string
    {
        return self::STATUSES[$status] ?? 'Desconocido';
    }

    public function total(): float
    {
        return array_sum(array_column($this->rows, 'amount'));
    }
}
