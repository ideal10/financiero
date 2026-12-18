<?php

declare(strict_types=1);

namespace Modules\Tesoreria\Egreso;

/**
 * How a disbursement pays: by cheque or transfer from a bank account, in
 * cash from the treasury's cash account, or, for an order without the
 * financial system, through a payment medium (`tesomediodepago`).
 *
 * `account` is the accounting account credited; `bankAccount` the bank
 * account number (`tesobancosctas.ncuentaban`), empty in cash or through a
 * medium; `document` the cheque or transfer number.
 */
final readonly class FormaPago
{
    public const string CHEQUE = 'cheque';

    public const string TRANSFER = 'transferencia';

    public const string CASH = 'caja';

    public const string MEDIUM = 'medio';

    public const array LABELS = [
        self::CHEQUE => 'Cheque',
        self::TRANSFER => 'Transferencia',
        self::CASH => 'Efectivo',
        self::MEDIUM => 'Medio de pago',
    ];

    public function __construct(
        public string $type,
        public string $account,
        public string $bankAccount = '',
        public string $document = '',
        public string $mediumId = '',
    ) {
    }

    /**
     * `tesoegresos.pago`: the type, empty when paid through a medium.
     */
    public function storedType(): string
    {
        return $this->type === self::MEDIUM ? '' : $this->type;
    }

    public static function label(string $storedType, string $mediumId): string
    {
        if ($storedType === '' && $mediumId !== '') {
            return self::LABELS[self::MEDIUM];
        }

        return self::LABELS[$storedType] ?? ucfirst($storedType);
    }
}
