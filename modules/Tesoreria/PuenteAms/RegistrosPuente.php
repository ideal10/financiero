<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use App\Http\AmsAnswer;
use App\Http\AmsRequest;
use App\Money\Cents;
use App\Query;
use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use Modules\Tesoreria\ReciboCaja\OrigenRecibo;
use Modules\Tesoreria\ReciboCaja\PagoRecibo;
use mysqli;

/**
 * What this side holds of the bridge, as it is today, for AMS to compare with
 * its own (api/bridge-records.php):
 *
 * - `invoices`: the copies of its property tax documents;
 * - `bookings`: every row of the registry (RegistroContable), with what its
 *   vouchers say in the books today;
 * - `receipts`: the cash receipts, of the desk and of AMS, annulled ones too.
 *
 * A page has up to `limit` records after the number in `after`, in its order.
 * The next one starts at `next_after`; a page with fewer records than the
 * limit is the last. `since` leaves out what is dated before it: the day the
 * invoice was issued, the booking was made for or the receipt collected.
 *
 * Nothing is corrected here.
 */
final readonly class RegistrosPuente
{
    private const int LONGEST_PAGE = 500;

    public function __construct(private AmsRequest $request)
    {
    }

    /**
     * @throws InvalidPayloadException
     */
    public function page(): AmsAnswer
    {
        $kind = $this->request->input['kind'] ?? null;
        $read = match ($kind) {
            'invoices' => $this->invoices(...),
            'bookings' => $this->bookings(...),
            'receipts' => $this->receipts(...),
            default => throw new InvalidPayloadException('kind debe ser invoices, bookings o receipts.'),
        };
        $after = $this->number('after', 0, 0, PHP_INT_MAX);
        $limit = $this->number('limit', self::LONGEST_PAGE, 1, self::LONGEST_PAGE);
        $since = ($this->request->input['since'] ?? '') === '' ? null : $this->request->date('since');

        $items = $read($this->request->mysqli(), $after, $limit, $since);

        return AmsAnswer::done('listed', 'Registros.', ['kind' => $kind, 'items' => array_values($items), 'next_after' => array_key_last($items) ?? $after]);
    }

    /**
     * @return array<int, array{consecutive: int, state: string, total: string, revision: int|null, synced_at: string|null}>
     *     by consecutive; an old copy has neither revision nor date
     */
    private function invoices(mysqli $connection, int $after, int $limit, ?string $since): array
    {
        (new CopiaLiquidacion($connection))->ensureColumns();
        $items = [];
        foreach (Query::select(
            $connection,
            "SELECT idpredial, estado, totaliquida, ams_revision, UNIX_TIMESTAMP(ams_synced_at) AS synced_at
               FROM tesoliquidapredial WHERE idpredial > ?".self::from('fecha', $since)." ORDER BY idpredial LIMIT {$limit}",
            [$after],
        ) as $row) {
            $items[(int) $row['idpredial']] = [
                'consecutive' => (int) $row['idpredial'],
                'state' => (string) $row['estado'],
                'total' => self::money($row['totaliquida']),
                'revision' => $row['ams_revision'] === null ? null : (int) $row['ams_revision'],
                'synced_at' => self::moment($row['synced_at']),
            ];
        }

        return $items;
    }

    /**
     * `active` says whether the booking counts: AMS did not reverse it, and
     * staff here left any of its vouchers standing. `debit` and `credit` are
     * read from the vouchers that stand, so an annulled booking has '0':
     *
     * - of one that collects, what came into the account of the money and what
     *   the other accounts took for it. Both are its `amount`;
     * - of any other, what its voucher adds up to on each side.
     *
     * @return array<int, array{document_type: string, document_id: string, booking_cycle: int, reference: array<string, mixed>|null, amount: string|null, debit: string, credit: string, booked_on: string|null, reversed_at: string|null, active: bool}>
     *     by row; the mark of a reversal that found nothing has no reference
     */
    private function bookings(mysqli $connection, int $after, int $limit, ?string $since): array
    {
        Query::execute($connection, RegistroContable::CREATE_TABLE);
        $rows = array_column(Query::select(
            $connection,
            'SELECT id, tipo_documento, documento, ciclo, referencia, valor, fecha, UNIX_TIMESTAMP(reversado_en) AS reversed_at
               FROM '.RegistroContable::TABLE.' WHERE id > ?'.self::from('COALESCE(fecha, creado_en)', $since)." ORDER BY id LIMIT {$limit}",
            [$after],
        ), null, 'id');
        $references = array_map(static fn (array $row): ?array => $row['referencia'] === null ? null : json_decode((string) $row['referencia'], true, flags: JSON_THROW_ON_ERROR), $rows);

        $vouchers = [];
        foreach ($rows as $id => $row) {
            $document = DocumentoContable::ofRegistry((string) $row['tipo_documento'], (string) $row['documento'], (int) $row['ciclo']);
            $vouchers[$id] = $references[$id] === null ? [] : $document->vouchers($references[$id]);
        }
        $reader = new ComprobanteReader($connection);
        $standing = $reader->standing(array_merge(...$vouchers));
        $totals = $reader->totalsByAccount($standing);
        $moneyAccounts = $this->moneyAccounts($connection, $standing);
        $isStanding = array_fill_keys(array_map(static fn (ComprobanteKey $voucher): string => $voucher->lineVoucherId(), $standing), true);

        $items = [];
        foreach ($rows as $id => $row) {
            $left = array_filter($vouchers[$id], static fn (ComprobanteKey $voucher): bool => isset($isStanding[$voucher->lineVoucherId()]));
            $debit = $credit = 0;
            // The receipt of an agreement payment adds nothing to its other voucher: it moves no money, and balances.
            foreach ($left as $voucher) {
                $moneyAccount = $moneyAccounts[$voucher->lineVoucherId()] ?? null;
                foreach ($totals[$voucher->lineVoucherId()] ?? [] as $account) {
                    $net = $account['debit'] - $account['credit'];
                    [$in, $out] = match (true) {
                        $moneyAccount === null => [$account['debit'], $account['credit']],
                        $account['account'] === $moneyAccount => [$net, 0],
                        default => [0, -$net],
                    };
                    $debit += $in;
                    $credit += $out;
                }
            }
            $items[$id] = [
                'document_type' => (string) $row['tipo_documento'],
                'document_id' => (string) $row['documento'],
                'booking_cycle' => (int) $row['ciclo'],
                'reference' => $references[$id],
                'amount' => $row['valor'] === null ? null : self::money($row['valor']),
                'debit' => Cents::toString($debit),
                'credit' => Cents::toString($credit),
                'booked_on' => $row['fecha'],
                'reversed_at' => self::moment($row['reversed_at']),
                'active' => $row['reversed_at'] === null && ($vouchers[$id] === [] || $left !== []),
            ];
        }

        return $items;
    }

    /**
     * `received` is the money that came in, and `amount` what it paid of the
     * document. They differ by what was short or in excess and by the desk's
     * charge per receipt, which only the notice to AMS tells apart: a receipt
     * from before the notices has it in `amount`.
     *
     * @return array<int, array{receipt_number: int, source_type: string|null, source_id: string|null, amount: string, received: string, collected_on: string, state: string}>
     *     by number
     */
    private function receipts(mysqli $connection, int $after, int $limit, ?string $since): array
    {
        OrigenRecibo::ensureColumns($connection);
        (new CopiaLiquidacion($connection))->ensureColumns();
        $messages = new SalidasRepository($connection);
        $messages->createTable();
        $rows = array_column(Query::select(
            $connection,
            "SELECT CAST(r.id_recibos AS UNSIGNED) AS numero, r.id_recaudo, r.tipo, r.usuario, r.valor, r.ajuste_tipo, r.ajuste_valor, r.fecha, r.estado, r.origen_tipo, r.origen_id, l.ams_document_type
               FROM tesoreciboscaja r LEFT JOIN tesoliquidapredial l ON l.idpredial = r.id_recaudo
              WHERE r.id_recibos > ?".self::from('r.fecha', $since)." ORDER BY r.id_recibos LIMIT {$limit}",
            [$after],
        ), null, 'numero');
        $told = $messages->bodies(array_map(AvisoReciboCaja::key(...), array_keys($rows)));

        return array_map(static function (array $row) use ($told): array {
            $received = Cents::nearest($row['valor']);
            $adjustment = Cents::nearest($row['ajuste_valor']);
            $amount = $received + match ((string) $row['ajuste_tipo']) {
                PagoRecibo::SHORT => $adjustment,
                PagoRecibo::EXCESS => -$adjustment,
                default => 0,
            };
            $origin = self::originOf($row);

            return [
                'receipt_number' => (int) $row['numero'],
                'source_type' => $origin?->type,
                'source_id' => $origin?->id,
                'amount' => $told[AvisoReciboCaja::key((int) $row['numero'])]['amount'] ?? Cents::toString($amount),
                'received' => Cents::toString($received),
                'collected_on' => (string) $row['fecha'],
                'state' => (string) $row['estado'],
            ];
        }, $rows);
    }

    /**
     * A receipt from before the origin collected what its type and number
     * say, but for those booked for AMS: their number may be of a payment.
     *
     * The payments to the agreements of this side have numbers of their own,
     * which others have in AMS. What AMS knows of their receipt is the
     * authorized invoice it collected.
     *
     * @param  array<string, mixed>  $row
     */
    private static function originOf(array $row): ?OrigenRecibo
    {
        if ($row['origen_tipo'] === OrigenRecibo::AGREEMENT_PAYMENT && $row['usuario'] !== 'AMS') {
            return new OrigenRecibo(OrigenRecibo::AUTHORIZED_INVOICE, (string) (int) $row['id_recaudo']);
        }
        if ($row['origen_tipo'] !== null) {
            return new OrigenRecibo((string) $row['origen_tipo'], (string) $row['origen_id']);
        }
        $type = TipoRecibo::tryFrom((string) $row['tipo']);

        return $type === null || $row['usuario'] === 'AMS' ? null : OrigenRecibo::ofDesk($type, (string) (int) $row['id_recaudo'], $row['ams_document_type']);
    }

    /**
     * The account where the money of each cash receipt came in.
     *
     * @param  list<ComprobanteKey>  $vouchers
     * @return array<string, string> by lineVoucherId(), only of receipts
     */
    private function moneyAccounts(mysqli $connection, array $vouchers): array
    {
        $receipts = array_column(array_filter($vouchers, static fn (ComprobanteKey $voucher): bool => $voucher->type === ContabilizacionReciboCaja::VOUCHER_TYPE), 'number');
        if ($receipts === []) {
            return [];
        }
        $accounts = [];
        foreach (Query::select(
            $connection,
            "SELECT CAST(id_recibos AS UNSIGNED) AS numero, IF(cuentabanco <> '', cuentabanco, cuentacaja) AS cuenta FROM tesoreciboscaja WHERE id_recibos IN (".implode(', ', array_fill(0, count($receipts), '?')).')',
            $receipts,
        ) as $row) {
            if ((string) $row['cuenta'] !== '') {
                $accounts[(new ComprobanteKey(ContabilizacionReciboCaja::VOUCHER_TYPE, (int) $row['numero']))->lineVoucherId()] = (string) $row['cuenta'];
            }
        }

        return $accounts;
    }

    /**
     * @throws InvalidPayloadException
     */
    private function number(string $field, int $default, int $min, int $max): int
    {
        $number = filter_var($this->request->input[$field] ?? $default, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);

        return $number === false ? throw new InvalidPayloadException("{$field} debe ser un entero desde {$min}".($max === PHP_INT_MAX ? '.' : " hasta {$max}.")) : $number;
    }

    /**
     * @param  string|null  $since  already checked: Y-m-d
     */
    private static function from(string $date, ?string $since): string
    {
        return $since === null ? '' : " AND {$date} >= '{$since}'";
    }

    private static function money(int|float|string $amount): string
    {
        return Cents::toString(Cents::nearest($amount));
    }

    private static function moment(int|string|null $timestamp): ?string
    {
        return $timestamp === null ? null : date('c', (int) $timestamp);
    }
}
