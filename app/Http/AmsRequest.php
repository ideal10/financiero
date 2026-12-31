<?php

declare(strict_types=1);

namespace App\Http;

use App\Database;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use mysqli;
use RuntimeException;
use Throwable;

/**
 * What AMS sent to an api/*.php endpoint, once AmsEndpoint has checked who
 * sends it: the body of a POST or the query of a GET.
 */
final class AmsRequest
{
    private ?mysqli $connection = null;

    /**
     * @param  array<mixed>  $input
     */
    public function __construct(public readonly array $input)
    {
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
