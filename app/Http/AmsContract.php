<?php

declare(strict_types=1);

namespace App\Http;

use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;

/**
 * The AMS bridge contract financiero speaks on api/*.php. Its example files
 * are in tests/Fixtures/AmsBridge/v1/, byte for byte the ones AMS has: a
 * change to the contract changes both copies and EXAMPLES_DIGEST together.
 */
final class AmsContract
{
    public const int VERSION = 1;

    /** `digest` of the example files' manifest.json. */
    public const string EXAMPLES_DIGEST = '14f8698d7df5cc6f42ffc8e7c8f70971874e01b3fe94658be86b2a39a52df30c';

    /**
     * What tells two contents under one idempotency key apart: AMS hashes the
     * same way. `user_document` is left out, as a retry may name another person.
     *
     * @param  array<mixed>  $body
     *
     * @throws InvalidPayloadException when an amount travels as a JSON decimal, which each side may write differently
     */
    public static function hash(array $body): string
    {
        unset($body['user_document']);

        return hash('sha256', json_encode(
            self::canonical($body),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_LINE_TERMINATORS | JSON_THROW_ON_ERROR,
        ));
    }

    private static function canonical(mixed $value): mixed
    {
        if (is_float($value)) {
            throw new InvalidPayloadException('Los valores deben llegar como texto, no como decimales de JSON.');
        }
        if (! is_array($value)) {
            return $value;
        }
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(self::canonical(...), $value);
    }
}
