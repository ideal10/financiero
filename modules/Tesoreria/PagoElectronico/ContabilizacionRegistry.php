<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PagoElectronico;

use App\Query;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use mysqli;
use mysqli_sql_exception;
use Throwable;

/**
 * The electronic payments AMS has booked, one row each, which is what makes a
 * replay safe. There is one table per kind of payment: property tax, with one
 * booking per payment, and industry and commerce (ICA), with one per
 * installment paid.
 *
 * AMS may reverse a booking (PagoElectronicoReversal) and book the payment
 * again. Each round is a cycle, which AMS numbers from 0 (`booking_cycle`).
 * The row keeps the latest cycle and, once reversed, `reversed_at`; only a
 * higher cycle books again, so a late replay of a reversed booking never does.
 */
final readonly class ContabilizacionRegistry
{
    public const string CYCLE_FIELD = 'booking_cycle';

    private const int DUPLICATE_COLUMN = 1060;

    private const int DUPLICATE_KEY = 1062;

    /** The cycle columns, for a table created before they existed. */
    private const array CYCLE_COLUMNS = [
        'booking_cycle' => 'INT NOT NULL DEFAULT 0',
        'reversed_at' => 'DATETIME NULL',
    ];

    /**
     * @param  list<string>  $documentColumns  what identifies a booking besides the payment
     */
    private function __construct(
        private mysqli $connection,
        public string $table,
        private array $documentColumns,
    ) {
    }

    public static function propertyTax(mysqli $connection): self
    {
        return new self($connection, 'ams_electronic_payment_vouchers', []);
    }

    public static function industryAndCommerce(mysqli $connection): self
    {
        return new self($connection, 'ams_ica_payment_vouchers', ['id_industria', 'installment']);
    }

    /**
     * The booking cycle of a request body.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidPayloadException
     */
    public static function cycle(array $input, ?int $default = null): int
    {
        $cycle = $input[self::CYCLE_FIELD] ?? $default;
        if ($cycle === null) {
            throw new InvalidPayloadException('Falta el campo '.self::CYCLE_FIELD.'.');
        }
        $cycle = is_bool($cycle) ? false : filter_var($cycle, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
        if ($cycle === false) {
            throw new InvalidPayloadException(self::CYCLE_FIELD.' debe ser un entero no negativo.');
        }

        return $cycle;
    }

    /**
     * Books the payment once per cycle: $write writes the receipt and returns
     * its number, in the same transaction as the registry row. Returns the
     * endpoint's response body.
     *
     * @param  array<string, int>  $document  the values of the document columns
     * @param  callable(): int  $write
     * @return array<string, bool|int>
     */
    public function book(string $paymentId, array $document, int $cycle, callable $write): array
    {
        $this->createTable();
        $isKnown = $this->find($paymentId, $document) !== null;

        $this->connection->begin_transaction();
        try {
            // Only a row that exists is locked: locking the gap of a missing one would deadlock two first bookings.
            $booking = $isKnown ? $this->find($paymentId, $document, lock: true) : null;

            if ($booking !== null && $booking['reversed_at'] === null) {
                $this->adoptCycle($paymentId, $document, $booking, $cycle);
                $this->connection->commit();

                return ['ok' => true, 'already_processed' => true, 'id_recibos' => (int) $booking['id_recibos']];
            }
            if ($booking !== null && $cycle <= (int) $booking['booking_cycle']) {
                $this->connection->rollback();

                return ['ok' => true, 'already_reversed' => true];
            }

            $receipt = $write();
            $booking === null
                ? $this->insert($paymentId, $document, $cycle, $receipt)
                : $this->replace($paymentId, $document, $cycle, $receipt);
            $this->connection->commit();

            return ['ok' => true, 'already_processed' => false, 'id_recibos' => $receipt];
        } catch (Throwable $e) {
            $this->connection->rollback();

            // Two requests for the same payment raced; the other one recorded it.
            if ($e instanceof mysqli_sql_exception && $e->getCode() === self::DUPLICATE_KEY) {
                return ['ok' => true, 'already_processed' => true];
            }

            throw $e;
        }
    }

    /**
     * The payment's bookings, the latest installment first. None when nothing
     * was ever booked in this installation.
     *
     * @return list<array<string, mixed>>
     */
    public function bookingsOf(string $paymentId): array
    {
        if (Query::select($this->connection, "SHOW TABLES LIKE '{$this->table}'") === []) {
            return [];
        }
        $this->addCycleColumns();
        $order = $this->documentColumns === [] ? '' : ' ORDER BY '.implode(' DESC, ', $this->documentColumns).' DESC';

        return Query::select($this->connection, "SELECT * FROM {$this->table} WHERE electronic_payment_id = ?{$order}", [$paymentId]);
    }

    /**
     * Locks the booking until the transaction ends and returns it as it is now.
     *
     * @param  array<string, mixed>  $booking  from bookingsOf()
     * @return array<string, mixed>|null
     */
    public function lock(array $booking): ?array
    {
        return $this->find((string) $booking['electronic_payment_id'], $this->documentOf($booking), lock: true);
    }

    /**
     * Marks the booking as reversed by cycle $cycle. A booking older than the
     * reversal takes its cycle, so that cycle, if it arrives late, is over too.
     *
     * @param  array<string, mixed>  $booking
     */
    public function markReversed(array $booking, int $cycle): void
    {
        $this->update((string) $booking['electronic_payment_id'], $this->documentOf($booking), 'booking_cycle = ?, reversed_at = NOW()', [max($cycle, (int) $booking['booking_cycle'])]);
    }

    private function createTable(): void
    {
        $columns = implode('', array_map(fn (string $column): string => "{$column} INT NOT NULL, ", $this->documentColumns));
        $cycle = implode('', array_map(fn (string $column, string $type): string => "{$column} {$type}, ", array_keys(self::CYCLE_COLUMNS), self::CYCLE_COLUMNS));
        $key = implode(', ', ['electronic_payment_id', ...$this->documentColumns]);
        Query::execute(
            $this->connection,
            "CREATE TABLE IF NOT EXISTS {$this->table} (
                electronic_payment_id VARCHAR(26) NOT NULL, {$columns}id_recibos INT NOT NULL, created_at DATETIME NOT NULL, {$cycle}PRIMARY KEY ({$key})
            )",
        );
        $this->addCycleColumns();
    }

    /** Adds the cycle columns to a table that predates them: its bookings are active, of cycle 0. */
    private function addCycleColumns(): void
    {
        $existing = array_column(Query::select($this->connection, "SHOW COLUMNS FROM {$this->table}"), 'Field');
        foreach (array_diff_key(self::CYCLE_COLUMNS, array_flip($existing)) as $column => $type) {
            try {
                Query::execute($this->connection, "ALTER TABLE {$this->table} ADD COLUMN {$column} {$type}");
            } catch (mysqli_sql_exception $e) {
                // Another request added it meanwhile.
                if ($e->getCode() !== self::DUPLICATE_COLUMN) {
                    throw $e;
                }
            }
        }
    }

    /**
     * @param  array<string, int>  $document
     * @return array<string, mixed>|null
     */
    private function find(string $paymentId, array $document, bool $lock = false): ?array
    {
        [$where, $values] = $this->key($paymentId, $document);

        return Query::select($this->connection, "SELECT * FROM {$this->table} WHERE {$where}".($lock ? ' FOR UPDATE' : ''), $values)[0] ?? null;
    }

    /**
     * An active booking found by a higher cycle is that cycle's from now on:
     * the reversal of the earlier one, if it arrives late, must not touch it.
     *
     * @param  array<string, int>  $document
     * @param  array<string, mixed>  $booking
     */
    private function adoptCycle(string $paymentId, array $document, array $booking, int $cycle): void
    {
        if ($cycle > (int) $booking['booking_cycle']) {
            $this->update($paymentId, $document, 'booking_cycle = ?', [$cycle]);
        }
    }

    /**
     * @param  array<string, int>  $document
     */
    private function insert(string $paymentId, array $document, int $cycle, int $receipt): void
    {
        $columns = implode(', ', ['electronic_payment_id', ...$this->documentColumns, 'id_recibos', 'booking_cycle', 'created_at']);
        $values = [...$this->key($paymentId, $document)[1], $receipt, $cycle];
        $marks = str_repeat('?, ', count($values));
        Query::execute($this->connection, "INSERT INTO {$this->table} ({$columns}) VALUES ({$marks}NOW())", $values);
    }

    /**
     * @param  array<string, int>  $document
     */
    private function replace(string $paymentId, array $document, int $cycle, int $receipt): void
    {
        $this->update($paymentId, $document, 'id_recibos = ?, booking_cycle = ?, created_at = NOW(), reversed_at = NULL', [$receipt, $cycle]);
    }

    /**
     * @param  array<string, int>  $document
     * @param  list<int>  $values
     */
    private function update(string $paymentId, array $document, string $set, array $values): void
    {
        [$where, $key] = $this->key($paymentId, $document);
        Query::execute($this->connection, "UPDATE {$this->table} SET {$set} WHERE {$where}", [...$values, ...$key]);
    }

    /**
     * @param  array<string, int>  $document
     * @return array{0: string, 1: list<string|int>}
     */
    private function key(string $paymentId, array $document): array
    {
        $where = implode(' AND ', array_map(fn (string $column): string => "{$column} = ?", ['electronic_payment_id', ...$this->documentColumns]));

        return [$where, [$paymentId, ...array_map(fn (string $column): int => $document[$column], $this->documentColumns)]];
    }

    /**
     * @param  array<string, mixed>  $booking
     * @return array<string, int>
     */
    private function documentOf(array $booking): array
    {
        return array_map(intval(...), array_intersect_key($booking, array_flip($this->documentColumns)));
    }
}
