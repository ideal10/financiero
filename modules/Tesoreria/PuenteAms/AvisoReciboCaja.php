<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use AMS\BridgeClient;
use App\Money\Cents;
use Modules\Tesoreria\ReciboCaja\PagoRecibo;
use mysqli;

/**
 * What AMS is told of the cash receipts of property tax: that one collected a
 * document, and that it was annulled. It is queued in the transaction of the
 * receipt or of its annulment, and delivered after the commit.
 *
 * AMS gets the payment of the whole document, and beside it the money that
 * came in: received = amount + desk_fee − what was short + what was in excess.
 */
final readonly class AvisoReciboCaja
{
    private SalidasRepository $messages;

    private SalidasSender $sender;

    public function __construct(mysqli $connection, BridgeClient $ams = new BridgeClient())
    {
        $this->messages = new SalidasRepository($connection);
        $this->sender = new SalidasSender($connection, $ams);
    }

    /** DDL ends an open transaction, so this goes before it. */
    public function ensureTable(): void
    {
        $this->messages->createTable();
    }

    /**
     * @param  int  $fee  the charge per receipt, in cents
     * @param  string  $date  the receipt's, Y-m-d
     * @param  string  $user  who saved it
     * @param  string  $ip  from where
     */
    public function collected(int $receipt, DocumentoPredial $document, PagoRecibo $payment, int $fee, string $date, string $user, string $ip): void
    {
        $this->messages->queue(TipoSalida::PaymentReceipt, self::key($receipt), self::group((string) $document->type, $document->consecutive), [
            'document_type' => $document->type,
            'consecutive' => $document->consecutive,
            'amount' => Cents::toString($document->total),
            'received' => Cents::toString($payment->received),
            'desk_fee' => Cents::toString($fee),
            'adjustment' => $payment->kind === '' ? null : [
                'kind' => $payment->kind === PagoRecibo::SHORT ? 'short' : 'excess',
                'amount' => Cents::toString($payment->difference),
            ],
            'collected_on' => $date,
            'receipt_number' => $receipt,
            'allocation' => array_map(static fn (array $part): array => [...$part, 'amount' => Cents::toString($part['amount'])], $document->allocation()),
            'ip' => $ip,
        ], $user);
    }

    /**
     * @param  string  $date  of the annulment, Y-m-d
     */
    public function annulled(int $receipt, string $documentType, int $consecutive, string $date, string $user): void
    {
        $this->messages->queueReversal(TipoSalida::PaymentReceiptReversal, self::reversalKey($receipt), self::key($receipt), self::group($documentType, $consecutive), [
            'receipt_key' => self::key($receipt),
            'receipt_number' => $receipt,
            'document_type' => $documentType,
            'consecutive' => $consecutive,
            'reversed_on' => $date,
        ], $user);
    }

    /**
     * Sends what the document of a receipt just saved owes.
     *
     * @return string how the receipt's notice is, for staff
     */
    public function tellCollected(int $receipt, DocumentoPredial $document): string
    {
        $this->sender->deliver(self::group((string) $document->type, $document->consecutive));

        return $this->sender->notice(self::key($receipt));
    }

    /**
     * The same for a receipt just annulled.
     *
     * @return string '' when AMS never knew of the receipt
     */
    public function tellAnnulled(int $receipt, string $documentType, int $consecutive): string
    {
        $this->sender->deliver(self::group($documentType, $consecutive));

        return $this->sender->notice(self::reversalKey($receipt));
    }

    /**
     * Sends what is still owed of a document, whose type may not be known, and
     * says whether AMS knows everything of it.
     */
    public function settle(int $consecutive): bool
    {
        $isSettled = true;
        foreach ([DocumentoPredial::INVOICE, DocumentoPredial::AUTHORIZED_INVOICE] as $type) {
            $group = self::group($type, $consecutive);
            if ($this->messages->hasUndelivered($group)) {
                $this->sender->deliver($group);
                $isSettled = $isSettled && ! $this->messages->hasUndelivered($group);
            }
        }

        return $isSettled;
    }

    /** A receipt number is never used again, so its first cycle is the only one. */
    private static function key(int $receipt): string
    {
        return "fin:receipt:{$receipt}:0";
    }

    private static function reversalKey(int $receipt): string
    {
        return self::key($receipt).':reversal';
    }

    private static function group(string $documentType, int $consecutive): string
    {
        return "{$documentType}:{$consecutive}";
    }
}
