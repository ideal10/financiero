<?php

declare(strict_types=1);

namespace Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\WriteGuard;
use mysqli;

/**
 * The AMS user behind a voucher request. Every AMS endpoint that writes a
 * voucher, but for electronic payments, must send the document
 * (`user_document`) of the AMS user who made the change, and the voucher is
 * written only if that user's period is open in financiero
 * (`dominios` PERMISO_MODIFICA_DOC), as for a financiero user.
 */
final class UsuarioAms
{
    public const string FIELD = 'user_document';

    /**
     * @param  array<string, mixed>  $input  the request body
     *
     * @throws InvalidPayloadException when the request names no user
     */
    public static function document(array $input): string
    {
        $document = $input[self::FIELD] ?? null;
        if (! is_scalar($document) || trim((string) $document) === '') {
            throw new InvalidPayloadException('Missing field: '.self::FIELD);
        }

        return trim((string) $document);
    }

    /**
     * @param  array<string, mixed>  $input  the request body
     *
     * @throws InvalidPayloadException when the request names no user
     */
    public static function guard(mysqli $connection, array $input): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($connection), self::document($input));
    }
}
