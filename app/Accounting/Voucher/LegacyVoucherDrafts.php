<?php

declare(strict_types=1);

namespace App\Accounting\Voucher;

use App\Accounting\ClosedPeriod;
use mysqli;

/**
 * The vouchers the legacy helpers are building in this request.
 * `setComprobanteCab()` opens one, `setComprobanteDet()` adds its lines and
 * `guardarComprobante()` writes it through VoucherStore, so a screen that
 * used to write the header and each line as it went now writes the whole
 * voucher, checked, at once.
 */
final class LegacyVoucherDrafts
{
    public const string NOT_OPENED = 'No se abrió el comprobante antes de agregarle líneas.';

    /** @var array<string, VoucherDraft> */
    private static array $drafts = [];

    public static function open(VoucherKey $key, string $date, string $concept, bool $replaces = false): VoucherDraft
    {
        return self::$drafts[self::id($key)] = new VoucherDraft($key, $date, $concept, $replaces);
    }

    /**
     * @throws InvalidVoucherWrite when the voucher was not opened
     */
    public static function get(VoucherKey $key): VoucherDraft
    {
        return self::$drafts[self::id($key)] ?? throw new InvalidVoucherWrite(self::NOT_OPENED);
    }

    /**
     * Writes the voucher and forgets it, whether it was written or refused.
     *
     * @throws InvalidVoucherWrite
     */
    public static function save(VoucherKey $key, mysqli $connection, WriteGuard $guard): StoredVoucher
    {
        $draft = self::get($key);
        unset(self::$drafts[self::id($key)]);

        return $draft->save(new VoucherStore($connection), $guard);
    }

    /**
     * Writes every open voucher, in the order they were opened, and forgets
     * them all, written or not. A screen whose document makes several
     * vouchers calls it inside one transaction on $connection, so they are
     * written together or not at all.
     *
     * @return list<StoredVoucher>
     *
     * @throws InvalidVoucherWrite
     */
    public static function saveAll(mysqli $connection, WriteGuard $guard): array
    {
        $drafts = self::$drafts;
        self::$drafts = [];
        $store = new VoucherStore($connection);

        return array_values(array_map(static fn (VoucherDraft $draft): StoredVoucher => $draft->save($store, $guard), $drafts));
    }

    /**
     * Writes the voucher for the session's user (`$_SESSION['cedulausu']`),
     * answering as the legacy screens do.
     *
     * @return array{status: bool, msg: string}
     */
    public static function saveForUser(VoucherKey $key, mysqli $connection, string $userDocument): array
    {
        try {
            self::save($key, $connection, WriteGuard::forUser(new ClosedPeriod($connection), $userDocument));

            return ['status' => true, 'msg' => ''];
        } catch (InvalidVoucherWrite $e) {
            return ['status' => false, 'msg' => $e->getMessage()];
        }
    }

    /**
     * Annuls the active voucher (header and lines) for the session's user,
     * answering as the legacy screens do. A document without an active
     * voucher has nothing to annul.
     *
     * @return array{status: bool, msg: string}
     */
    public static function annulForUser(VoucherKey $key, mysqli $connection, string $userDocument): array
    {
        try {
            if ((new VoucherReader($connection))->activeHeaderExists($key)) {
                (new VoucherStore($connection))->annul($key, WriteGuard::forUser(new ClosedPeriod($connection), $userDocument));
            }

            return ['status' => true, 'msg' => ''];
        } catch (InvalidVoucherWrite $e) {
            return ['status' => false, 'msg' => $e->getMessage()];
        }
    }

    /**
     * Forgets a voucher that will not be written (its document failed).
     */
    public static function forget(VoucherKey $key): void
    {
        unset(self::$drafts[self::id($key)]);
    }

    /**
     * Forgets every open voucher (between tests).
     */
    public static function reset(): void
    {
        self::$drafts = [];
    }

    private static function id(VoucherKey $key): string
    {
        return $key->lineVoucherId();
    }
}
