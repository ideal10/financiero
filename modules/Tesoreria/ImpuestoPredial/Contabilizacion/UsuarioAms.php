<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;

/**
 * The AMS user behind a voucher request. Every AMS message that writes a
 * voucher, but for the ones AMS may send by itself (guardOrAnyUser()), must
 * bring the document (`user_document`) of the AMS user who made the change, and the voucher is
 * written only if that user's period is open in financiero
 * (`dominios` PERMISO_MODIFICA_DOC), as for a financiero user.
 */
final class UsuarioAms
{
    public const string FIELD = 'user_document';

    /**
     * @param  array<string, mixed>  $input  the request body
     *
     * @throws MissingUser when the request names no user
     */
    public static function document(array $input): string
    {
        $document = $input[self::FIELD] ?? null;
        if (! is_scalar($document) || trim((string) $document) === '') {
            throw new MissingUser('Falta el campo '.self::FIELD.'.');
        }

        return trim((string) $document);
    }

    /**
     * @param  array<string, mixed>  $input  the request body
     *
     * @throws MissingUser when the request names no user
     */
    public static function guard(mysqli $connection, array $input): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($connection), self::document($input));
    }

    /**
     * For what AMS may do by itself (an electronic payment, its reversal, an
     * ICA posting): with nobody named, the period must be open for at least
     * one user.
     *
     * @param  array<string, mixed>  $input  the request body
     *
     * @throws MissingUser when the request names a user without a document
     */
    public static function guardOrAnyUser(mysqli $connection, array $input): WriteGuard
    {
        return array_key_exists(self::FIELD, $input)
            ? self::guard($connection, $input)
            : WriteGuard::forAnyUser(new PeriodoCerrado($connection));
    }
}
