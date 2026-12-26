<?php

declare(strict_types=1);

namespace Modules\Almacen\SolicitudPaa;

use DateTimeImmutable;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\Paa;
use Modules\Almacen\Adquisiciones\TextoPaa;

/**
 * What a certificate request asks for: the date and value of the
 * certificate, the entry's UNSPSC codes it certifies and what else it says.
 */
final readonly class DatosSolicitudCertificado
{
    public const int COMPLEMENT_LENGTH = 500;

    /**
     * @param  string  $date  Y-m-d
     * @param  list<string>  $codes
     */
    public function __construct(
        public string $date,
        public float $value,
        public string $complement,
        public array $codes,
    ) {
    }

    /**
     * Reads date, value, complement and codes (separated by spaces).
     *
     * @param  array<array-key, mixed>  $input
     */
    public static function fromInput(array $input): self
    {
        $text = static fn (string $key): string => is_scalar($input[$key] ?? null) ? TextoPaa::line((string) $input[$key]) : '';
        $value = $text('value');

        return new self($text('date'), is_numeric($value) ? round((float) $value, 2) : 0.0, $text('complement'), TextoPaa::codes($text('codes')));
    }

    /**
     * @throws InvalidPaa with the first thing to correct
     */
    public function assertValid(Paa $entry, SaldoPaa $balance): void
    {
        self::assertDate($this->date, $entry->fiscalYear);
        $foreign = array_diff($this->codes, $entry->codes);
        $error = match (true) {
            $this->value <= 0 => 'El valor a certificar debe ser mayor que cero.',
            $this->value > $balance->available() => 'El valor a certificar no puede pasar del saldo: el PAA '.$entry->number.' tiene disponibles $'.number_format($balance->available(), 2).'.',
            $this->codes === [] => 'Elija por lo menos un código UNSPSC.',
            $foreign !== [] => 'No son códigos del PAA: '.implode(', ', $foreign).'.',
            mb_strlen($this->complement) > self::COMPLEMENT_LENGTH => 'La información complementaria admite hasta '.self::COMPLEMENT_LENGTH.' caracteres.',
            default => '',
        };
        if ($error !== '') {
            throw new InvalidPaa($error);
        }
    }

    /**
     * A certificate is dated within its entry's year.
     *
     * @throws InvalidPaa
     */
    public static function assertDate(string $date, string $fiscalYear): void
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidPaa('La fecha del certificado no es válida.');
        }
        if ($parsed->format('Y') !== $fiscalYear) {
            throw new InvalidPaa("La fecha del certificado debe ser de la vigencia {$fiscalYear}.");
        }
    }
}
