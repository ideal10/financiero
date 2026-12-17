<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\ClosedPeriod;
use mysqli;
use Throwable;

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
     * Writes the voucher again from its document for the session's user (a
     * reflect page): the draft, opened to replace the stored voucher, is
     * written, and annulled when the document is, header and lines, all in
     * one transaction: the caller's when one is open on $connection (the
     * caller then rolls it back on a refusal), its own otherwise. Answers as
     * the legacy screens do.
     *
     * @return array{status: bool, msg: string}
     */
    public static function reflectForUser(VoucherKey $key, mysqli $connection, string $userDocument, bool $isActive): array
    {
        $guard = WriteGuard::forUser(new ClosedPeriod($connection), $userDocument);
        $ownsTransaction = (int) ($connection->query('SELECT @@in_transaction')->fetch_row()[0] ?? 0) === 0;
        if ($ownsTransaction) {
            $connection->begin_transaction();
        }
        try {
            $draft = self::get($key);
            unset(self::$drafts[self::id($key)]);
            $draft->reflect(new VoucherStore($connection), $guard, $isActive);
            if ($ownsTransaction) {
                $connection->commit();
            }

            return ['status' => true, 'msg' => ''];
        } catch (InvalidVoucherWrite $e) {
            if ($ownsTransaction) {
                $connection->rollback();
            }

            return ['status' => false, 'msg' => $e->getMessage()];
        } catch (Throwable $e) {
            if ($ownsTransaction) {
                $connection->rollback();
            }

            throw $e;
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
