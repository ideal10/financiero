<?php

declare(strict_types=1);

namespace Modules\Tesoreria\PuenteAms;

use Modules\Contabilidad\Comprobante\ComprobanteKey;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AbonoAcuerdoService;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionLiquidacion;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\ContabilizacionReciboCaja;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * An AMS document financiero books, in one of its booking cycles: AMS may
 * reverse a booking and book the document again, and numbers each round from 0
 * (`booking_cycle`). The registry (RegistroContable) has one row per cycle.
 */
final readonly class DocumentoContable
{
    public const string CYCLE_FIELD = 'booking_cycle';

    public const string ELECTRONIC_PAYMENT = 'electronic_payment';

    public const string ICA_ELECTRONIC_PAYMENT = 'ica_electronic_payment';

    public const string AGREEMENT_PAYMENT = 'agreement_payment';

    public const string PAYROLL_SHEET = 'payroll_sheet';

    /** An ICA posting whose key does not name its document and cycle. */
    public const string ICA_POSTING = 'ica_tax_posting';

    /** Voucher type of each settlement, by document type. */
    public const array SETTLEMENTS = [
        'forgiveness' => ContabilizacionLiquidacion::FORGIVENESS,
        'exoneration' => ContabilizacionLiquidacion::EXONERATION,
        'exemption' => ContabilizacionLiquidacion::EXEMPTION,
    ];

    /** The longest payment id the previous registries hold. */
    private const int PAYMENT_ID_LENGTH = 26;

    private function __construct(
        public string $type,
        public string $id,
        public int $cycle,
        public ?string $previousTable = null,
        public ?self $payment = null,
    ) {
    }

    /**
     * @throws InvalidPayloadException when the id is missing or is not one
     */
    public static function electronicPayment(mixed $paymentId, int $cycle): self
    {
        if ((! is_string($paymentId) && ! is_int($paymentId)) || trim((string) $paymentId) === '') {
            throw new InvalidPayloadException('Falta el campo electronic_payment_id.');
        }
        if (strlen((string) $paymentId) > self::PAYMENT_ID_LENGTH) {
            throw new InvalidPayloadException('electronic_payment_id es demasiado largo.');
        }

        return new self(self::ELECTRONIC_PAYMENT, (string) $paymentId, $cycle, RegistroAnterior::ELECTRONIC_PAYMENTS);
    }

    /**
     * An electronic payment may pay several ICA installments, each with its
     * own receipt. AMS reverses the payment, not the installment.
     *
     * @throws InvalidPayloadException
     */
    public static function icaElectronicPayment(mixed $paymentId, int $liquidation, int $installment, int $cycle): self
    {
        $payment = self::electronicPayment($paymentId, $cycle);

        return new self(self::ICA_ELECTRONIC_PAYMENT, "{$payment->id}:{$liquidation}:{$installment}", $cycle, RegistroAnterior::ICA_PAYMENTS, $payment);
    }

    public static function agreementPayment(int $consecutive, int $cycle): self
    {
        return new self(self::AGREEMENT_PAYMENT, (string) $consecutive, $cycle, RegistroAnterior::AGREEMENT_PAYMENTS);
    }

    /**
     * @param  int  $voucherType  one of SETTLEMENTS
     */
    public static function settlement(int $voucherType, int $consecutive, int $cycle): self
    {
        return new self((string) array_search($voucherType, self::SETTLEMENTS, true), (string) $consecutive, $cycle, RegistroAnterior::SETTLEMENTS);
    }

    /**
     * The document and cycle an ICA `posting_key` names
     * (`declaration:01J…:voucher:0`), the same for a booking and its reversal.
     */
    public static function icaPosting(string $postingKey): self
    {
        return preg_match('/^([^:]{1,40}):(.+):voucher(?:_reversal)?:(\d{1,9})$/', $postingKey, $parts) === 1
            ? new self($parts[1], $parts[2], (int) $parts[3], RegistroAnterior::ICA_POSTINGS)
            : new self(self::ICA_POSTING, $postingKey, 0, RegistroAnterior::ICA_POSTINGS);
    }

    /**
     * The audit line of a payroll sheet: its creation is cycle 0, its voiding 1.
     */
    public static function payrollSheet(string $id, bool $isVoided): self
    {
        return new self(self::PAYROLL_SHEET, $id, $isVoided ? 1 : 0);
    }

    /** The document of a row of the registry. */
    public static function ofRegistry(string $type, string $id, int $cycle): self
    {
        return new self($type, $id, $cycle);
    }

    /**
     * The booking cycle of a request body.
     *
     * @param  array<mixed>  $input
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
     * The vouchers of a booking. None for a booking that had nothing to post.
     *
     * @param  array<string, mixed>  $reference
     * @return list<ComprobanteKey>
     */
    public function vouchers(array $reference): array
    {
        $receipts = array_map(
            fn (mixed $receipt): ComprobanteKey => new ComprobanteKey(ContabilizacionReciboCaja::VOUCHER_TYPE, (int) $receipt),
            array_values((array) ($reference['id_recibos'] ?? [])),
        );

        return match (true) {
            $this->type === self::AGREEMENT_PAYMENT => [$this->agreementVoucher($reference), ...$receipts],
            (int) ($reference['tipo_comp'] ?? 0) > 0 => [new ComprobanteKey((int) $reference['tipo_comp'], (int) $reference['numerotipo'])],
            default => $receipts,
        };
    }

    /** Whether its booking may write cash receipts. */
    public function booksReceipts(): bool
    {
        return in_array($this->previousTable, [RegistroAnterior::ELECTRONIC_PAYMENTS, RegistroAnterior::ICA_PAYMENTS, RegistroAnterior::AGREEMENT_PAYMENTS, RegistroAnterior::ICA_POSTINGS], true);
    }

    /**
     * The type 34 voucher of an agreement payment. The bookings made before
     * they kept its number have the payment's.
     *
     * @param  array<string, mixed>  $reference
     */
    public function agreementVoucher(array $reference): ComprobanteKey
    {
        return new ComprobanteKey(AbonoAcuerdoService::VOUCHER_TYPE, (int) ($reference['numerotipo'] ?? $this->id));
    }
}
