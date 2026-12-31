<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use App\Http\AmsAnswer;
use App\Http\AmsFailure;
use App\Http\AmsRequest;
use App\Money\Cents;
use App\Query;
use Closure;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use mysqli;
use mysqli_sql_exception;
use Throwable;

/**
 * What financiero has booked for AMS, one row per document and booking cycle
 * (DocumentoContable). It is what makes a repeated, late or crossed message
 * safe:
 *
 * - a document is looked for before anything else is checked, so an answer
 *   other than a success or a temporary failure proves it is not booked;
 * - a repeat answers what was booked, and another content under the same
 *   `Idempotency-Key` is refused;
 * - a reversal that finds nothing leaves a mark (a row with `reversado_en` and
 *   no `referencia`), so the booking, if it arrives late, is refused.
 *
 * Every write also goes to the document's previous registry, which wins where
 * the two differ (RegistroAnterior).
 */
final readonly class RegistroContable
{
    public const string TABLE = 'ams_registro_contable';

    /**
     * The migration runs this too. The table must be there before anybody
     * signs in, which is what runs the migrations.
     */
    public const string CREATE_TABLE = 'CREATE TABLE IF NOT EXISTS '.self::TABLE.' (
        id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        tipo_documento VARCHAR(40) NOT NULL,
        documento VARCHAR(191) NOT NULL,
        ciclo INT NOT NULL,
        llave VARCHAR(191) NULL,
        huella CHAR(64) NULL,
        referencia TEXT NULL,
        valor DECIMAL(20,2) NULL,
        fecha DATE NULL,
        creado_en DATETIME NOT NULL,
        reversado_en DATETIME NULL,
        llave_reversion VARCHAR(191) NULL,
        UNIQUE KEY documento_ciclo (tipo_documento, documento, ciclo)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci';

    private const int DUPLICATE_KEY = 1062;

    /**
     * @param  AmsRequest  $request  the message being answered: its key, its content and whether it is a dry run
     */
    public function __construct(private mysqli $connection, private AmsRequest $request)
    {
    }

    /**
     * Books the document once per cycle.
     *
     * @param  Closure(): AsientoContable  $prepare  checks the message and builds its voucher, writing nothing
     *
     * @throws AmsFailure when the key has another content, or the booking was already reversed
     */
    public function book(DocumentoContable $document, Closure $prepare): AmsAnswer
    {
        $hash = $this->request->hash();
        $this->createTables([$document]);

        try {
            $known = $this->known($document);

            return $this->transaction(function () use ($document, $hash, $prepare, $known): AmsAnswer {
                $earlier = $this->earlierBooking($document, $hash, $known);
                if ($earlier !== null) {
                    return $earlier;
                }

                $entry = $prepare();
                if ($this->request->isDryRun) {
                    return AmsAnswer::wouldBook($entry->entries());
                }

                $reference = ($entry->write)();
                $this->saveOrigin($document, $reference);
                RegistroAnterior::of($this->connection, $document)?->save($document->cycle, $reference, $known['previously']);
                $this->insert($document, ['llave' => $this->request->key, 'huella' => $hash, 'referencia' => self::json($reference), 'valor' => Cents::toString($entry->amount), 'fecha' => $entry->date]);

                return AmsAnswer::booked(['already_processed' => false, ...$reference]);
            });
        } catch (Throwable $failure) {
            if ($failure instanceof mysqli_sql_exception && $failure->getCode() !== self::DUPLICATE_KEY) {
                throw $failure;
            }

            // Another request for the document may have booked or reversed it meanwhile, and that be what
            // stopped this one (its number is taken, its installment paid): then that is the answer.
            $known = $this->known($document);

            return $this->transaction(fn (): AmsAnswer => $this->earlierBooking($document, $hash, $known) ?? throw $failure);
        }
    }

    /**
     * Undoes every booking of the documents up to their cycle, all or
     * nothing. A document with none keeps a mark.
     *
     * @param  non-empty-list<DocumentoContable>  $documents
     * @param  Closure(DocumentoContable, array<string, mixed>): void  $undo  undoes what a reference names; a voucher staff already annulled is not an error
     * @return array<string, mixed> for AmsAnswer::reversed(), with the reference of the last document that had one
     *
     * @throws AmsFailure for a dry run
     */
    public function reverse(array $documents, Closure $undo): array
    {
        if ($this->request->isDryRun) {
            throw AmsFailure::noDryRun();
        }
        $this->createTables($documents);

        try {
            return $this->reverseAll($documents, $undo);
        } catch (mysqli_sql_exception $race) {
            if ($race->getCode() !== self::DUPLICATE_KEY) {
                throw $race;
            }

            // A booking, or this same reversal, arrived between the look and the mark.
            return $this->reverseAll($documents, $undo);
        }
    }

    /**
     * Records something that is written once per cycle and never reversed.
     *
     * @param  Closure(): array{reference: array<string, mixed>, isNew: bool}  $write  writes it, or finds it written before this registry existed
     *
     * @throws AmsFailure when the key has another content
     */
    public function record(DocumentoContable $document, string $message, Closure $write): AmsAnswer
    {
        $hash = $this->request->hash();
        $this->createTables([$document]);
        $answer = fn (array $reference, bool $isReplay): AmsAnswer => AmsAnswer::done('recorded', $message, [...$reference, 'replayed' => $isReplay]);
        $recorded = function () use ($document, $hash, $answer): ?AmsAnswer {
            $row = array_find($this->rows($document), fn (FilaRegistro $row): bool => $row->cycle === $document->cycle);
            $this->assertSameContent($row === null ? [] : [$row], $hash);

            return $row === null ? null : $answer($row->reference ?? [], true);
        };

        try {
            return $recorded() ?? $this->transaction(function () use ($document, $hash, $write, $answer): AmsAnswer {
                // First, so of two requests at once the second waits here instead of writing.
                $this->insert($document, ['llave' => $this->request->key, 'huella' => $hash, 'fecha' => date('Y-m-d')]);
                $id = $this->connection->insert_id;
                ['reference' => $reference, 'isNew' => $isNew] = $write();
                $this->update((int) $id, ['referencia' => self::json($reference)]);

                return $answer($reference, ! $isNew);
            });
        } catch (mysqli_sql_exception $race) {
            return $race->getCode() === self::DUPLICATE_KEY ? $recorded() ?? throw $race : throw $race;
        }
    }

    /**
     * The ICA installments an electronic payment has paid, the latest first.
     *
     * @return list<DocumentoContable>
     */
    public function icaInstallmentsOf(DocumentoContable $payment): array
    {
        $this->createTables([DocumentoContable::icaElectronicPayment($payment->id, 0, 0, 0)]);
        // ';' follows ':', so this is every document that starts with the payment's id and a colon.
        $documents = array_column(Query::select(
            $this->connection,
            'SELECT DISTINCT documento FROM '.self::TABLE.' WHERE tipo_documento = ? AND documento > ? AND documento < ?',
            [DocumentoContable::ICA_ELECTRONIC_PAYMENT, "{$payment->id}:", "{$payment->id};"],
        ), 'documento');
        $previous = array_map(
            fn (array $row): string => "{$payment->id}:{$row['id_industria']}:{$row['installment']}",
            Query::select($this->connection, 'SELECT id_industria, installment FROM '.RegistroAnterior::ICA_PAYMENTS.' WHERE electronic_payment_id = ?', [$payment->id]),
        );

        $installments = array_map(
            fn (string $document): array => array_map(intval(...), array_slice(explode(':', $document), -2)),
            array_unique([...$documents, ...$previous]),
        );
        rsort($installments);

        return array_map(fn (array $one): DocumentoContable => DocumentoContable::icaElectronicPayment($payment->id, $one[0], $one[1], $payment->cycle), $installments);
    }

    /**
     * The answer the document's earlier bookings already give, or null when
     * it is to be booked.
     *
     * @param  array{here: bool, previously: bool}  $known
     *
     * @throws AmsFailure
     */
    private function earlierBooking(DocumentoContable $document, ?string $hash, array $known): ?AmsAnswer
    {
        $rows = $this->lockedRows($document, $known);
        $this->assertSameContent($rows, $hash);

        $isReversed = fn (FilaRegistro $row): bool => $row->isReversed && $row->cycle >= $document->cycle;
        // Locking the payment's row, or its gap, makes its reversal wait for this booking, and then find it.
        if (array_any($rows, $isReversed) || ($document->payment !== null && array_any($this->rows($document->payment, lock: true), $isReversed))) {
            throw self::bookingReversed();
        }

        $active = array_find($rows, fn (FilaRegistro $row): bool => $row->isActive());
        if ($active === null) {
            return null;
        }

        if ($this->stands($document, $active)) {
            if ($document->cycle > $active->cycle) {
                // It is that cycle's from now on: the reversal of the earlier one, if it arrives late, must not touch it.
                RegistroAnterior::of($this->connection, $document)?->moveTo($active->cycle, $document->cycle);
                $this->update($active->id, ['ciclo' => $document->cycle, 'llave' => $this->request->key, 'huella' => $hash]);
            }

            return AmsAnswer::booked(['already_processed' => true, ...$active->reference ?? []]);
        }

        // Staff annulled its voucher in financiero. That ends its cycle, and only a later one books again.
        if ($document->cycle <= $active->cycle) {
            throw self::bookingReversed();
        }
        $this->markReversed($document, $active);

        return null;
    }

    /**
     * @param  non-empty-list<DocumentoContable>  $documents
     * @param  Closure(DocumentoContable, array<string, mixed>): void  $undo
     * @return array<string, mixed>
     */
    private function reverseAll(array $documents, Closure $undo): array
    {
        $known = array_map($this->known(...), $documents);

        return $this->transaction(function () use ($documents, $known, $undo): array {
            $reversed = $repeated = $marked = null;
            foreach ($documents as $index => $document) {
                $rows = $this->lockedRows($document, $known[$index]);
                $active = array_find($rows, fn (FilaRegistro $row): bool => $row->isActive() && $row->cycle <= $document->cycle);
                // The nearest cycle that is not before the reversed one.
                $covering = array_last(array_filter($rows, fn (FilaRegistro $row): bool => $row->cycle >= $document->cycle));

                if ($active !== null) {
                    $undo($document, $active->reference ?? []);
                    $this->markReversed($document, $active, $covering === null ? $document->cycle : $active->cycle);
                    $reversed = $active->reference ?? [];
                } elseif ($covering === null) {
                    $this->insert($document, ['llave_reversion' => $this->request->key], isReversed: true);
                    $marked = ['replayed' => false];
                } elseif ($covering->reference === null) {
                    $marked ??= ['replayed' => true];
                } else {
                    // Active, it is a later cycle's: this reversal has nothing to say of it.
                    $repeated = $covering->isReversed ? $covering->reference : [];
                }
            }

            return match (true) {
                $reversed !== null => ['already_reversed' => false, ...$reversed],
                $repeated !== null => ['already_reversed' => true, ...$repeated],
                default => ['nothing_to_reverse' => true, ...$marked ?? []],
            };
        });
    }

    /**
     * Ends the booking of a row. A reversal of a later cycle takes the row
     * there, so that cycle, if its booking arrives late, is over too.
     */
    private function markReversed(DocumentoContable $document, FilaRegistro $row, ?int $cycle = null): void
    {
        $cycle ??= $row->cycle;
        $previous = RegistroAnterior::of($this->connection, $document);
        $previous?->markReversed($row->cycle);
        if ($cycle !== $row->cycle) {
            $previous?->moveTo($row->cycle, $cycle);
        }
        Query::execute(
            $this->connection,
            'UPDATE '.self::TABLE.' SET reversado_en = NOW(), llave_reversion = ?, ciclo = ? WHERE id = ?',
            [$this->request->key, $cycle, $row->id],
        );
    }

    /**
     * Whether staff left any of the booking's vouchers standing.
     */
    private function stands(DocumentoContable $document, FilaRegistro $row): bool
    {
        $vouchers = $document->vouchers($row->reference ?? []);
        $reader = new ComprobanteReader($this->connection);

        return $vouchers === [] || array_any($vouchers, $reader->stands(...));
    }

    /**
     * @param  list<FilaRegistro>  $rows
     *
     * @throws AmsFailure
     */
    private function assertSameContent(array $rows, ?string $hash): void
    {
        foreach ($rows as $row) {
            if ($hash !== null && $row->hash !== null && $row->key === $this->request->key && $row->hash !== $hash) {
                throw new AmsFailure(AmsAnswer::IDEMPOTENCY_CONFLICT);
            }
        }
    }

    private static function bookingReversed(): AmsFailure
    {
        return new AmsFailure(AmsAnswer::BOOKING_REVERSED, data: ['already_reversed' => true]);
    }

    /**
     * @param  list<DocumentoContable>  $documents
     */
    private function createTables(array $documents): void
    {
        Query::execute($this->connection, self::CREATE_TABLE);
        foreach ($documents as $document) {
            RegistroAnterior::of($this->connection, $document)?->createTable();
            if ($document->booksReceipts()) {
                OrigenRecibo::ensureColumns($this->connection);
            }
        }
    }

    /**
     * The cash receipts of a booking say which document they are of.
     *
     * @param  array<string, mixed>  $reference
     */
    private function saveOrigin(DocumentoContable $document, array $reference): void
    {
        foreach ($document->vouchers($reference) as $voucher) {
            if ($voucher->type === ContabilizacionReciboCaja::VOUCHER_TYPE) {
                OrigenRecibo::ofAms($document)->save($this->connection, $voucher->number);
            }
        }
    }

    /**
     * Which registries know the document. Asked before the transaction, as
     * only rows that exist are locked: locking the gap of a missing one would
     * deadlock two first bookings.
     *
     * @return array{here: bool, previously: bool}
     */
    private function known(DocumentoContable $document): array
    {
        return [
            'here' => $this->rows($document) !== [],
            'previously' => (RegistroAnterior::of($this->connection, $document)?->bookings() ?? []) !== [],
        ];
    }

    /**
     * The document's rows, the latest cycle first, locked until the
     * transaction ends and brought in step with its previous registry.
     *
     * @param  array{here: bool, previously: bool}  $known
     * @return list<FilaRegistro>
     */
    private function lockedRows(DocumentoContable $document, array $known): array
    {
        // Always the previous registry first, which is the one an earlier release locks.
        $previous = $known['previously'] ? RegistroAnterior::of($this->connection, $document) : null;
        $bookings = $previous?->bookings(lock: true) ?? [];
        $rows = $known['here'] || $known['previously'] ? $this->rows($document, lock: $known['here']) : [];

        return $previous !== null && $this->adopt($document, $rows, $bookings, $previous->hasOneRow()) ? $this->rows($document, lock: true) : $rows;
    }

    /**
     * Brings the rows in step with the previous registry: only an earlier
     * release can have made them differ, so what that registry says is right.
     *
     * @param  list<FilaRegistro>  $rows
     * @param  list<array{cycle: int, reference: array<string, mixed>, booked_at: string, reversed_at: string|null}>  $bookings
     * @return bool whether something changed
     */
    private function adopt(DocumentoContable $document, array $rows, array $bookings, bool $hasOneRow): bool
    {
        $isAdopted = false;
        foreach ($bookings as $booking) {
            $sameCycle = array_find($rows, fn (FilaRegistro $row): bool => $row->cycle === $booking['cycle']);
            $row = $sameCycle ?? ($hasOneRow ? array_find($rows, fn (FilaRegistro $row): bool => $row->names($booking['reference'])) : null);

            $isSameContent = $row?->names($booking['reference']) ?? false;
            if ($row !== null && $isSameContent && $row->cycle === $booking['cycle'] && $row->isReversed === ($booking['reversed_at'] !== null)) {
                continue;
            }

            $isAdopted = true;
            $values = ['referencia' => self::json($isSameContent ? $row->reference ?? [] : $booking['reference']), 'creado_en' => $booking['booked_at'], 'reversado_en' => $booking['reversed_at']];
            if ($hasOneRow) {
                // The one booking it keeps took the place of any other.
                foreach ($rows as $other) {
                    if ($other !== $row && $other->isActive()) {
                        $this->update($other->id, ['reversado_en' => $booking['booked_at']]);
                    }
                }
            }
            $row === null
                ? $this->insert($document, $values, cycle: $booking['cycle'])
                : $this->update($row->id, [...$values, 'ciclo' => $booking['cycle'], ...($isSameContent ? [] : ['llave' => null, 'huella' => null, 'valor' => null, 'fecha' => null])]);
        }

        return $isAdopted;
    }

    /**
     * @return list<FilaRegistro> the latest cycle first
     */
    private function rows(DocumentoContable $document, bool $lock = false): array
    {
        return array_map(FilaRegistro::fromRow(...), Query::select(
            $this->connection,
            'SELECT id, ciclo, llave, huella, referencia, reversado_en FROM '.self::TABLE.' WHERE tipo_documento = ? AND documento = ? ORDER BY ciclo DESC'.($lock ? ' FOR UPDATE' : ''),
            [$document->type, $document->id],
        ));
    }

    /**
     * @param  array<string, scalar|null>  $values
     */
    private function insert(DocumentoContable $document, array $values, bool $isReversed = false, ?int $cycle = null): void
    {
        $now = date('Y-m-d H:i:s');
        $values = [
            'tipo_documento' => $document->type,
            'documento' => $document->id,
            'ciclo' => $cycle ?? $document->cycle,
            'creado_en' => $now,
            ...($isReversed ? ['reversado_en' => $now] : []),
            ...$values,
        ];
        $marks = implode(', ', array_fill(0, count($values), '?'));
        Query::execute($this->connection, 'INSERT INTO '.self::TABLE.' ('.implode(', ', array_keys($values)).") VALUES ({$marks})", array_values($values));
    }

    /**
     * @param  array<string, scalar|null>  $values
     */
    private function update(int $id, array $values): void
    {
        $set = implode(', ', array_map(fn (string $column): string => "{$column} = ?", array_keys($values)));
        Query::execute($this->connection, 'UPDATE '.self::TABLE." SET {$set} WHERE id = ?", [...array_values($values), $id]);
    }

    /**
     * @param  array<string, mixed>  $reference
     */
    private static function json(array $reference): string
    {
        return json_encode($reference, JSON_THROW_ON_ERROR);
    }

    /**
     * A dry run keeps nothing, not even what it adopted.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    private function transaction(Closure $work): mixed
    {
        $this->connection->begin_transaction();
        try {
            $result = $work();
            $this->request->isDryRun ? $this->connection->rollback() : $this->connection->commit();

            return $result;
        } catch (Throwable $e) {
            $this->connection->rollback();

            throw $e;
        }
    }
}
