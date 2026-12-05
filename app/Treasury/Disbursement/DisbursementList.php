<?php

declare(strict_types=1);

namespace App\Treasury\Disbursement;

/**
 * The disbursements listed on the check-issuing screen (girar cheques), as
 * exported to PDF.
 */
final readonly class DisbursementList
{
    private const array STATUSES = [
        'S' => 'Activo',
        'N' => 'Anulado',
        'R' => 'Reversado',
    ];

    /**
     * @param  list<array{number: string, paymentOrder: string, beneficiary: string, date: string, amount: float, concept: string, paymentMethod: string, status: string}>  $rows
     */
    public function __construct(public array $rows)
    {
    }

    /**
     * Reads the rows the screen posts as JSON (id_egreso, id_orden, nombre,
     * fecha, valortotal, concepto, pago, estado).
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
                'number' => (string) ($row['id_egreso'] ?? ''),
                'paymentOrder' => (string) ($row['id_orden'] ?? ''),
                'beneficiary' => (string) ($row['nombre'] ?? ''),
                'date' => (string) ($row['fecha'] ?? ''),
                'amount' => (float) ($row['valortotal'] ?? 0),
                'concept' => (string) ($row['concepto'] ?? ''),
                'paymentMethod' => (string) ($row['pago'] ?? ''),
                'status' => self::statusLabel((string) ($row['estado'] ?? '')),
            ];
        }

        return new self($rows);
    }

    /**
     * The label of a disbursement status code: S, N or R.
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
