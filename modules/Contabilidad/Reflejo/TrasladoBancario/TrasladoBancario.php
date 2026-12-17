<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Reflejo\TrasladoBancario;

/**
 * A bank transfer (`tesotraslados_cab` and its lines) as the reflect screen
 * reads it: its header, the network member it left from and whether the
 * current database is that member (an outgoing transfer) or the one it
 * arrives at (an incoming one).
 */
final readonly class TrasladoBancario
{
    public const string OUTGOING = 'SALIDA';

    public const string INCOMING = 'ENTRADA';

    /**
     * @param  string  $date  Y-m-d
     * @param  string  $status  S (active), N (annulled) or R (reversed)
     * @param  string  $localCode  the code of the current database in the network (the first internal member)
     * @param  string  $transferAccount  the treasury transfer account (`tesoparametros.cuentatraslado`)
     * @param  list<TrasladoBancarioLine>  $lines
     */
    public function __construct(
        public int $number,
        public string $date,
        public string $concept,
        public string $status,
        public string $originCode,
        public string $originName,
        public string $localCode,
        public string $transferAccount,
        public array $lines,
    ) {
    }

    /**
     * An annulled transfer annuls its voucher; any other status keeps it
     * active, a reversed one included.
     */
    public function isActive(): bool
    {
        return $this->status !== 'N';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'S' => 'ACTIVO',
            'N' => 'ANULADO',
            'R' => 'REVERSADO',
            default => '',
        };
    }

    /**
     * SALIDA when the transfer left from the current database, ENTRADA when
     * it left from another member, blank when it names no origin.
     */
    public function direction(): string
    {
        if ($this->originCode === '') {
            return '';
        }

        return $this->isLocalOrigin() ? self::OUTGOING : self::INCOMING;
    }

    /**
     * Whether the current database is the origin. The codes are compared
     * as the legacy page compared them (loosely, so "01" and "1" match).
     */
    public function isLocalOrigin(): bool
    {
        return $this->localCode == $this->originCode;
    }

    /**
     * Whether the voucher is booked as an internal transfer. The legacy page
     * decided it once, from the type of the last line it listed, and booked
     * every line that way.
     */
    public function isPostedAsInternal(): bool
    {
        $label = null;
        foreach ($this->lines as $line) {
            $label = $line->typeLabel() ?? $label;
        }

        return $label === 'Interno';
    }

    public function total(): float
    {
        return array_sum(array_map(fn (TrasladoBancarioLine $line): float => $line->value, $this->lines));
    }

    /**
     * @return array{number: int, date: string, concept: string, status: string, status_label: string, is_active: bool, direction: string, origin_code: string, origin_name: string, total: float, lines: list<array<string, string|float|null>>}
     */
    public function toArray(): array
    {
        return [
            'number' => $this->number,
            'date' => $this->date,
            'concept' => $this->concept,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'is_active' => $this->isActive(),
            'direction' => $this->direction(),
            'origin_code' => $this->originCode,
            'origin_name' => $this->originName,
            'total' => $this->total(),
            'lines' => array_map(fn (TrasladoBancarioLine $line): array => $line->toArray($this->originCode, $this->originName), $this->lines),
        ];
    }
}
