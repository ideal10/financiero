<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use App\Money\Cents;

/**
 * One line of an accounting voucher (`comprobante_det`). The names are those
 * the voucher screen shows next to each code, null when the code is not
 * found (only auxiliary accounts have a name). The amounts are decimal
 * text, as stored or as posted, so no digit is lost to PHP's float to
 * string precision. The other columns of `comprobante_det` (cheque, asset
 * number, quantity, warehouse location, cadastral code) default to what an
 * ordinary line stores.
 */
final readonly class ComprobanteLine
{
    public function __construct(
        public string $account,
        public string $thirdParty,
        public string $costCenter,
        public string $detail,
        public string $debit,
        public string $credit,
        public ?string $accountName = null,
        public ?string $thirdPartyName = null,
        public ?string $costCenterName = null,
        public string $cheque = '',
        public float $assetNumber = 0.0,
        public float $quantity = 0.0,
        public ?string $warehouseLocation = null,
        public string $cadastralCode = '',
    ) {
    }

    /**
     * A line to write, from amounts as numbers, kept as decimal text with
     * up to 10 decimals so the sums computed in the database are stored as
     * they were.
     *
     * @param  array{cheque?: string, asset_number?: float, quantity?: float, warehouse_location?: string|null, cadastral_code?: string}  $extra
     */
    public static function of(string $account, string $thirdParty, string $costCenter, string $detail, float $debit, float $credit, array $extra = []): self
    {
        return new self(
            $account,
            $thirdParty,
            $costCenter,
            $detail,
            self::amount($debit),
            self::amount($credit),
            cheque: $extra['cheque'] ?? '',
            assetNumber: $extra['asset_number'] ?? 0.0,
            quantity: $extra['quantity'] ?? 0.0,
            warehouseLocation: $extra['warehouse_location'] ?? null,
            cadastralCode: $extra['cadastral_code'] ?? '',
        );
    }

    /** A line to write, from amounts in cents. */
    public static function ofCents(string $account, string $thirdParty, string $costCenter, string $detail, int $debit, int $credit, string $cadastralCode = ''): self
    {
        return new self($account, $thirdParty, $costCenter, $detail, Cents::toString($debit), Cents::toString($credit), cadastralCode: $cadastralCode);
    }

    /**
     * The same line with debit and credit swapped, for a reversal.
     */
    public function swapped(): self
    {
        return new self(
            $this->account,
            $this->thirdParty,
            $this->costCenter,
            $this->detail,
            $this->credit,
            $this->debit,
            $this->accountName,
            $this->thirdPartyName,
            $this->costCenterName,
            $this->cheque,
            $this->assetNumber,
            $this->quantity,
            $this->warehouseLocation,
            $this->cadastralCode,
        );
    }

    /**
     * Not number_format(): it rounds the number before writing it, and from
     * PHP 8.4 that turns 665000 into 665000.0000000001.
     */
    private static function amount(float $value): string
    {
        $text = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');

        return $text === '-0' ? '0' : $text;
    }
}
