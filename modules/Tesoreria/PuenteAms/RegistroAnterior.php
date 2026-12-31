<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use App\Query;
use mysqli;
use mysqli_sql_exception;

/**
 * The row of a document in the registry its endpoint had before
 * `ams_registro_contable`. Every booking and reversal writes it too, so an
 * earlier release running beside this one, or after a rollback, sees what is
 * booked and cannot book it twice. To be dropped the release after this one,
 * with the class.
 *
 * Each table has one row per document, with its latest cycle, but for the ICA
 * postings, which have one per cycle.
 */
final readonly class RegistroAnterior
{
    public const string ELECTRONIC_PAYMENTS = 'ams_electronic_payment_vouchers';

    public const string ICA_PAYMENTS = 'ams_ica_payment_vouchers';

    public const string AGREEMENT_PAYMENTS = 'ams_agreement_payment_vouchers';

    public const string SETTLEMENTS = 'ams_settlement_vouchers';

    public const string ICA_POSTINGS = 'ams_ica_tax_postings';

    private const int DUPLICATE_COLUMN = 1060;

    /** Each table as it was created, but for the cycle columns. */
    private const array COLUMNS = [
        self::ELECTRONIC_PAYMENTS => 'electronic_payment_id VARCHAR(26) NOT NULL PRIMARY KEY, id_recibos INT NOT NULL, created_at DATETIME NOT NULL',
        self::ICA_PAYMENTS => 'electronic_payment_id VARCHAR(26) NOT NULL, id_industria INT NOT NULL, installment INT NOT NULL, id_recibos INT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (electronic_payment_id, id_industria, installment)',
        self::AGREEMENT_PAYMENTS => 'payment_consecutive INT NOT NULL PRIMARY KEY, id_recibos VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL',
        self::SETTLEMENTS => 'tipo_comp INT NOT NULL, ams_consecutive INT NOT NULL, numerotipo INT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (tipo_comp, ams_consecutive)',
        self::ICA_POSTINGS => 'posting_key VARCHAR(191) NOT NULL PRIMARY KEY, operation VARCHAR(20) NOT NULL, tipo_comp INT NOT NULL, numerotipo INT NOT NULL, created_at DATETIME NOT NULL',
    ];

    /** Added to a table that predates them: its bookings are active, of cycle 0. */
    private const array CYCLE_COLUMNS = [
        'booking_cycle' => 'INT NOT NULL DEFAULT 0',
        'reversed_at' => 'DATETIME NULL',
    ];

    private function __construct(private mysqli $connection, private DocumentoContable $document, private string $table)
    {
    }

    /**
     * Null for a document that never had a registry.
     */
    public static function of(mysqli $connection, DocumentoContable $document): ?self
    {
        return $document->previousTable === null ? null : new self($connection, $document, $document->previousTable);
    }

    /** Whether a new booking takes the place of the earlier one. */
    public function hasOneRow(): bool
    {
        return $this->table !== self::ICA_POSTINGS;
    }

    /** DDL ends an open transaction, so this goes before it. */
    public function createTable(): void
    {
        Query::execute($this->connection, "CREATE TABLE IF NOT EXISTS {$this->table} (".self::COLUMNS[$this->table].')');

        $existing = array_column(Query::select($this->connection, "SHOW COLUMNS FROM {$this->table}"), 'Field');
        $columns = $this->hasOneRow() ? self::CYCLE_COLUMNS : array_diff_key(self::CYCLE_COLUMNS, ['booking_cycle' => true]);
        foreach (array_diff_key($columns, array_flip($existing)) as $column => $type) {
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
     * The document's bookings, the latest cycle first.
     *
     * @return list<array{cycle: int, reference: array<string, mixed>, booked_at: string, reversed_at: string|null}>
     */
    public function bookings(bool $lock = false): array
    {
        if ($this->hasOneRow()) {
            [$where, $values] = $this->key(0);
        } else {
            // The keys of the other cycles differ only in their last number.
            [$where, $values] = ['posting_key = ? OR posting_key LIKE ?', [$this->postingKey(0), addcslashes($this->postingKeyPrefix(), '%_\\').'%']];
        }

        $bookings = [];
        foreach (Query::select($this->connection, "SELECT * FROM {$this->table} WHERE {$where}".($lock ? ' FOR UPDATE' : ''), $values) as $row) {
            $bookings[] = [
                'cycle' => $this->hasOneRow() ? (int) $row['booking_cycle'] : DocumentoContable::icaPosting((string) $row['posting_key'])->cycle,
                'reference' => $this->reference($row),
                'booked_at' => (string) $row['created_at'],
                'reversed_at' => $row['reversed_at'],
            ];
        }
        usort($bookings, fn (array $one, array $other): int => $other['cycle'] <=> $one['cycle']);

        return $bookings;
    }

    /**
     * @param  array<string, mixed>  $reference
     * @param  bool  $isKnown  whether bookings() found the document
     */
    public function save(int $cycle, array $reference, bool $isKnown): void
    {
        $columns = $this->columns($reference) + ($this->hasOneRow() ? ['booking_cycle' => $cycle] : []);
        [$where, $key] = $this->key($cycle);

        if ($isKnown && $this->hasOneRow()) {
            $set = implode(', ', array_map(fn (string $column): string => "{$column} = ?", array_keys($columns)));
            Query::execute($this->connection, "UPDATE {$this->table} SET {$set}, created_at = NOW(), reversed_at = NULL WHERE {$where}", [...array_values($columns), ...$key]);

            return;
        }

        $columns = [...$this->keyColumns($cycle), ...$columns];
        $names = implode(', ', array_keys($columns));
        $marks = str_repeat('?, ', count($columns));
        Query::execute($this->connection, "INSERT INTO {$this->table} ({$names}, created_at) VALUES ({$marks}NOW())", array_values($columns));
    }

    /** The booking of cycle $from is of cycle $to from now on. */
    public function moveTo(int $from, int $to): void
    {
        [$where, $key] = $this->key($from);
        $column = $this->hasOneRow() ? 'booking_cycle' : 'posting_key';
        Query::execute($this->connection, "UPDATE {$this->table} SET {$column} = ? WHERE {$where}", [$this->hasOneRow() ? $to : $this->postingKey($to), ...$key]);
    }

    public function markReversed(int $cycle): void
    {
        [$where, $key] = $this->key($cycle);
        // Its only row may already be of a later cycle.
        $isThisCycle = $this->hasOneRow() ? ' AND booking_cycle = ?' : '';
        Query::execute($this->connection, "UPDATE {$this->table} SET reversed_at = NOW() WHERE {$where}{$isThisCycle}", [...$key, ...($this->hasOneRow() ? [$cycle] : [])]);
    }

    /**
     * @return array{0: string, 1: list<scalar>}
     */
    private function key(int $cycle): array
    {
        $columns = $this->keyColumns($cycle);

        return [implode(' AND ', array_map(fn (string $column): string => "{$column} = ?", array_keys($columns))), array_values($columns)];
    }

    /**
     * @return array<string, scalar>
     */
    private function keyColumns(int $cycle): array
    {
        $id = $this->document->id;

        return match ($this->table) {
            self::ELECTRONIC_PAYMENTS => ['electronic_payment_id' => $id],
            self::ICA_PAYMENTS => array_combine(['electronic_payment_id', 'id_industria', 'installment'], [$this->document->payment?->id ?? '', ...array_slice(explode(':', $id), -2)]),
            self::AGREEMENT_PAYMENTS => ['payment_consecutive' => $id],
            self::SETTLEMENTS => ['tipo_comp' => DocumentoContable::SETTLEMENTS[$this->document->type], 'ams_consecutive' => $id],
            self::ICA_POSTINGS => ['posting_key' => $this->postingKey($cycle)],
        };
    }

    private function postingKey(int $cycle): string
    {
        return $this->document->type === DocumentoContable::ICA_POSTING ? $this->document->id : $this->postingKeyPrefix().$cycle;
    }

    private function postingKeyPrefix(): string
    {
        return "{$this->document->type}:{$this->document->id}:voucher:";
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function reference(array $row): array
    {
        return match ($this->table) {
            self::ELECTRONIC_PAYMENTS, self::ICA_PAYMENTS => ['id_recibos' => (int) $row['id_recibos']],
            self::AGREEMENT_PAYMENTS => ['id_recibos' => array_map(intval(...), json_decode((string) $row['id_recibos'], true) ?: [])],
            self::SETTLEMENTS, self::ICA_POSTINGS => ['tipo_comp' => (int) $row['tipo_comp'], 'numerotipo' => (int) $row['numerotipo']],
        };
    }

    /**
     * @param  array<string, mixed>  $reference
     * @return array<string, scalar>
     */
    private function columns(array $reference): array
    {
        return match ($this->table) {
            self::ELECTRONIC_PAYMENTS, self::ICA_PAYMENTS => ['id_recibos' => $reference['id_recibos']],
            self::AGREEMENT_PAYMENTS => ['id_recibos' => json_encode($reference['id_recibos'], JSON_THROW_ON_ERROR)],
            self::SETTLEMENTS => ['numerotipo' => $reference['numerotipo']],
            // The operation was only informative: nothing reads it.
            self::ICA_POSTINGS => ['operation' => 'booking', 'tipo_comp' => $reference['tipo_comp'], 'numerotipo' => $reference['numerotipo']],
        };
    }
}
