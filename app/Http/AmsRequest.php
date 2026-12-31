<?php

declare(strict_types=1);

namespace App\Http;

use App\Database;
use App\Money\Cents;
use DateTimeImmutable;
use InvalidArgumentException;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use mysqli;
use RuntimeException;
use Throwable;

/**
 * What AMS sent to an api/*.php endpoint, once AmsEndpoint has checked who
 * sends it: the body of a POST or the query of a GET, and what the headers of
 * the bridge contract say of the message.
 */
final class AmsRequest
{
    private ?mysqli $connection = null;

    /**
     * @param  array<mixed>  $input
     * @param  string|null  $key  `Idempotency-Key`, the same on every retry; an AMS older than the contract sends none
     * @param  int  $contract  the version AMS speaks, 0 when it is older than the contract
     * @param  bool  $isDryRun  AMS asks what would be booked, and nothing is saved
     */
    public function __construct(
        public readonly array $input,
        public readonly ?string $key = null,
        public readonly int $contract = 0,
        public readonly bool $isDryRun = false,
    ) {
    }

    /**
     * Tells this content from another one sent under the same key; null
     * without a key, as there is nothing to compare it with.
     *
     * @throws InvalidPayloadException
     */
    public function hash(): ?string
    {
        return $this->key === null ? null : AmsContract::hash($this->input);
    }

    /**
     * @throws InvalidPayloadException when the field is not a date
     */
    public function date(string $field): string
    {
        $value = $this->input[$field] ?? null;
        $date = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new InvalidPayloadException("{$field} debe ser una fecha AAAA-MM-DD.");
        }

        return $value;
    }

    /**
     * A property tax amount of the message, in cents. The contract sends whole
     * pesos as text; an AMS older than it, any number.
     *
     * @param  string  $name  how the amount is named to staff
     *
     * @throws InvalidPayloadException
     */
    public function cents(mixed $amount, string $name): int
    {
        if ($this->contract > 0) {
            return is_string($amount) && preg_match('/^\d{1,13}$/D', $amount) === 1
                ? Cents::fromString($amount)
                : throw new InvalidPayloadException("{$name} debe ser un valor en pesos enteros, sin signo y como texto.");
        }

        try {
            return is_int($amount) || is_float($amount) || is_string($amount) ? Cents::nearest($amount) : throw new InvalidArgumentException();
        } catch (InvalidArgumentException) {
            throw new InvalidPayloadException("{$name} debe ser un número.");
        }
    }

    /**
     * The tenant's connection, opened on first use, so a request refused for
     * what it carries needs no database.
     *
     * @throws AmsFailure when the database cannot be reached; why goes only to the log
     */
    public function mysqli(): mysqli
    {
        try {
            return $this->connection ??= Database::mysqli();
        } catch (RuntimeException $e) {
            error_log('[ams-bridge] no se puede conectar: '.$e->getMessage());

            throw new AmsFailure(AmsAnswer::DATABASE_UNAVAILABLE, previous: $e);
        }
    }

    /**
     * Every field must be there with a value.
     *
     * @param  list<string>  $fields
     *
     * @throws AmsFailure when there is no payer, which staff fix on the property
     * @throws InvalidPayloadException
     */
    public function requireFields(array $fields): void
    {
        foreach ($fields as $field) {
            if (! isset($this->input[$field]) || $this->input[$field] === '' || $this->input[$field] === []) {
                throw $field === 'payer_identification'
                    ? new AmsFailure(AmsAnswer::PAYER_MISSING)
                    : new InvalidPayloadException("Falta el campo {$field}.");
            }
        }
    }

    /**
     * Ends the transaction a failed handler left open: the connection is
     * persistent, so its locks would outlive the request.
     */
    public function rollback(): void
    {
        try {
            $this->connection?->rollback();
        } catch (Throwable) {
            // A lost connection has already rolled back.
        }
    }
}
