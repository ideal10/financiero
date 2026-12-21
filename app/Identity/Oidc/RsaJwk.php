<?php

declare(strict_types=1);

namespace App\Identity\Oidc;

use InvalidArgumentException;

/**
 * Turns an RSA JWK (`n`, `e`) into a PEM public key ext-openssl can verify
 * with, by DER-encoding its SubjectPublicKeyInfo. No JWT package needed.
 */
final class RsaJwk
{
    /** DER of AlgorithmIdentifier { rsaEncryption, NULL }. */
    private const string RSA_ALGORITHM = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";

    /**
     * @param  array<string, mixed>  $jwk
     *
     * @throws InvalidArgumentException when the JWK is not an RSA public key
     */
    public static function toPem(array $jwk): string
    {
        $modulus = is_string($jwk['n'] ?? null) ? Base64Url::decode($jwk['n']) : null;
        $exponent = is_string($jwk['e'] ?? null) ? Base64Url::decode($jwk['e']) : null;

        if (($jwk['kty'] ?? null) !== 'RSA' || $modulus === null || $exponent === null || $modulus === '' || $exponent === '') {
            throw new InvalidArgumentException('Not an RSA public JWK.');
        }

        $rsaPublicKey = self::sequence(self::integer($modulus).self::integer($exponent));
        $subjectPublicKey = "\x03".self::length(strlen($rsaPublicKey) + 1)."\x00".$rsaPublicKey;
        $der = self::sequence(self::RSA_ALGORITHM.$subjectPublicKey);

        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($der), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private static function integer(string $bytes): string
    {
        $bytes = ltrim($bytes, "\x00");
        if ($bytes === '' || ord($bytes[0]) > 0x7f) {
            $bytes = "\x00".$bytes;
        }

        return "\x02".self::length(strlen($bytes)).$bytes;
    }

    private static function sequence(string $contents): string
    {
        return "\x30".self::length(strlen($contents)).$contents;
    }

    private static function length(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($bytes)).$bytes;
    }
}
