<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReporteLegalizaciones;

/**
 * Una obligación de comisión con lo que se legalizó, lo que se devolvió y lo que
 * falta: una fila del reporte.
 */
final readonly class Comision
{
    /** Los estados según el saldo; la condición de cada uno está en ReporteLegalizacionesQuery. */
    public const array STATUSES = [
        'PENDIENTE' => 'Sin legalizar',
        'PARCIAL' => 'Con saldo',
        'CERRADA' => 'Sin saldo',
        'EXCEDIDA' => 'Excedida',
    ];

    /**
     * @param  string  $date  la de la obligación, Y-m-d
     * @param  float  $net  el valor de la obligación menos sus retenciones
     * @param  float  $balance  $net − $settled − $refunded; negativo si se pasó
     * @param  string  $status  una clave de STATUSES
     * @param  list<array{number: int, date: string, value: float}>  $settlements  las legalizaciones que no están anuladas
     * @param  list<array{number: int, date: string, value: float}>  $refunds  las devoluciones que no están anuladas
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $thirdParty,
        public string $thirdPartyName,
        public string $purpose,
        public float $net,
        public float $settled,
        public float $refunded,
        public float $balance,
        public string $status,
        public array $settlements = [],
        public array $refunds = [],
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'third_party' => $this->thirdParty,
            'third_party_name' => $this->thirdPartyName,
            'purpose' => $this->purpose,
            'net' => $this->net,
            'settled' => $this->settled,
            'refunded' => $this->refunded,
            'balance' => $this->balance,
            'status' => $this->status,
            'settlements' => $this->settlements,
            'refunds' => $this->refunds,
        ];
    }
}
