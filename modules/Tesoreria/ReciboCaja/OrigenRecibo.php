<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ReciboCaja;

use App\Database\MissingColumns;
use App\Query;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\PuenteAms\DocumentoContable;
use Modules\Tesoreria\PuenteAms\DocumentoPredial;
use mysqli;

/**
 * What a cash receipt collected, and so who undoes it: `id_recaudo` alone does
 * not say, as a property tax document, an agreement payment and an ICA slip
 * may have the same number (`tesoreciboscaja.origen_tipo` and `origen_id`).
 *
 * The receipts of before the columns have none, and what they collected is
 * inferred from their type and their number, as always.
 */
final readonly class OrigenRecibo
{
    /** Collected at the cash desk; `id` is the number in `id_recaudo`. */
    public const string INVOICE = DocumentoPredial::INVOICE;

    public const string AUTHORIZED_INVOICE = DocumentoPredial::AUTHORIZED_INVOICE;

    public const string ICA_LIQUIDATION = 'ica_liquidation';

    public const string OTHER_COLLECTION = 'other_collection';

    /** Booked for AMS; `id` is the document's there. */
    public const string ELECTRONIC_PAYMENT = 'electronic_payment';

    public const string AGREEMENT_PAYMENT = 'agreement_payment';

    public const string ICA_SLIP = 'ica_slip';

    /** The migration adds them too. */
    public const array COLUMNS = [
        'origen_tipo' => 'VARCHAR(30) NULL',
        'origen_id' => 'VARCHAR(40) NULL',
    ];

    /**
     * A condition: the receipt of the parameter does not say what it
     * collected. Only then may an agreement claim it by its number
     * (`tesoacuerdopredial.recibo`, which today is an account statement's).
     */
    public const string IS_INFERRED = 'NOT EXISTS (SELECT 1 FROM tesoreciboscaja AS con_origen WHERE con_origen.id_recibos = ? AND con_origen.origen_tipo IS NOT NULL)';

    public function __construct(public string $type, public string $id)
    {
    }

    /** DDL ends an open transaction, so this goes before it. */
    public static function ensureColumns(mysqli $connection): void
    {
        MissingColumns::add($connection, 'tesoreciboscaja', self::COLUMNS);
    }

    /**
     * What a receipt of the cash desk collects.
     *
     * @param  string|null  $propertyTaxDocument  INVOICE or AUTHORIZED_INVOICE
     */
    public static function ofDesk(TipoRecibo $type, string $settlement, ?string $propertyTaxDocument = null): self
    {
        return new self(match ($type) {
            TipoRecibo::PropertyTax => $propertyTaxDocument ?? self::INVOICE,
            TipoRecibo::IndustryAndCommerce => self::ICA_LIQUIDATION,
            TipoRecibo::Other => self::OTHER_COLLECTION,
        }, $settlement);
    }

    /**
     * What a receipt booked for AMS collected. An installment of an ICA
     * payment is of the payment, which is what AMS reverses.
     */
    public static function ofAms(DocumentoContable $document): self
    {
        return new self(match ($document->type) {
            DocumentoContable::ELECTRONIC_PAYMENT, DocumentoContable::ICA_ELECTRONIC_PAYMENT => self::ELECTRONIC_PAYMENT,
            DocumentoContable::AGREEMENT_PAYMENT => self::AGREEMENT_PAYMENT,
            default => self::ICA_SLIP,
        }, substr($document->payment->id ?? $document->id, 0, 40));
    }

    /** Null when the receipt does not say, or does not exist. */
    public static function of(mysqli $connection, int $receipt): ?self
    {
        $row = Query::select($connection, 'SELECT origen_tipo, origen_id FROM tesoreciboscaja WHERE id_recibos = ? AND origen_tipo IS NOT NULL', [(string) $receipt])[0] ?? null;

        return $row === null ? null : new self((string) $row['origen_tipo'], (string) $row['origen_id']);
    }

    public function save(mysqli $connection, int $receipt): void
    {
        Query::execute($connection, 'UPDATE tesoreciboscaja SET origen_tipo = ?, origen_id = ? WHERE id_recibos = ?', [$this->type, $this->id, (string) $receipt]);
    }

    /**
     * How AMS undoes what the receipt collected, for the message that refuses
     * to annul it here; '' when the cash desk may.
     */
    public function undoneInAms(): string
    {
        return match ($this->type) {
            self::ELECTRONIC_PAYMENT => 'de un pago electrónico: se reversa en AMS',
            self::ICA_SLIP => 'de un recibo de pago de industria y comercio de AMS: se anula allá',
            self::AGREEMENT_PAYMENT => 'de un abono a un acuerdo de pago de predial, que AMS administra: se anula reversando el abono',
            default => '',
        };
    }
}
