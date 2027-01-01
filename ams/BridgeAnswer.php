<?php

declare(strict_types=1);

namespace AMS;

use Psr\Http\Message\ResponseInterface;

/**
 * What came of a message to AMS, or of a read of the bridge contract: it is
 * done, or it failed with a code whose prefix says what to do about it.
 * `temporary.*` is tried again, `config.*` stops every message until the
 * bridge is set up and `data.*` needs staff.
 *
 * It is done only with a 2xx, `ok` and an outcome the message expects: a
 * redirect, a page or an empty answer is not one. Otherwise its code says what
 * happened, whatever the status is. An error without a code does not come from
 * an AMS that speaks the contract, so it is tried again too: nothing may be
 * taken for refused that nobody read.
 */
final readonly class BridgeAnswer
{
    private const array KINDS = ['temporary', 'config', 'data'];

    /** Longest wait taken from a `Retry-After`: a day. */
    private const int MAX_RETRY_AFTER = 86400;

    /**
     * @param  string|null  $outcome  set only when it is done
     * @param  string|null  $code  set only when it failed
     * @param  string  $message  for staff
     * @param  array<string, mixed>|null  $body  null when it is not a JSON object
     * @param  int|null  $retryAfter  seconds AMS asked to wait
     */
    private function __construct(
        public ?string $outcome,
        public ?string $code,
        public string $message,
        public ?array $body = null,
        public ?int $retryAfter = null,
    ) {
    }

    /**
     * @param  list<string>  $outcomes  the ones the message expects
     */
    public static function read(ResponseInterface $response, array $outcomes): self
    {
        $status = $response->getStatusCode();
        $json = json_decode((string) $response->getBody(), true);
        $body = is_array($json) && ! array_is_list($json) ? $json : null;
        $message = is_string($body['message'] ?? null) ? trim($body['message']) : '';

        if ($status >= 200 && $status < 300 && ($body['ok'] ?? null) === true && in_array($body['outcome'] ?? null, $outcomes, true)) {
            return new self($body['outcome'], null, $message, $body);
        }

        $code = $body['code'] ?? null;
        if (is_string($code) && in_array(strstr($code, '.', true), self::KINDS, true)) {
            return new self(null, $code, $message !== '' ? $message : $code, $body, self::retryAfter($response));
        }

        [$code, $message] = match (true) {
            $status === 401, $status === 403 => ['config.token_invalid', 'AMS no acepta el token de esta entidad.'],
            $status === 404 => ['config.endpoint_missing', 'El AMS de esta entidad todavía no recibe este mensaje.'],
            $status === 429 => ['temporary.rate_limited', 'AMS está recibiendo demasiadas solicitudes.'],
            $status >= 500 => ['temporary.internal', 'AMS tuvo un error inesperado.'],
            default => ['temporary.unreadable', 'AMS respondió algo que Financiero no puede leer.'],
        };

        return new self(null, $code, $message, $body, self::retryAfter($response));
    }

    public static function unreachable(): self
    {
        return new self(null, 'temporary.unreachable', 'AMS no responde.');
    }

    /** AMS cannot be called at all: its address or its token is not set up here. */
    public static function notConfigured(): self
    {
        return new self(null, 'config.not_configured', 'Financiero no tiene configurada la conexión con AMS.');
    }

    public function isDone(): bool
    {
        return $this->outcome !== null;
    }

    public function isConfig(): bool
    {
        return str_starts_with((string) $this->code, 'config.');
    }

    public function isData(): bool
    {
        return str_starts_with((string) $this->code, 'data.');
    }

    /** What staff read of an answer that is not done. */
    public function forStaff(): string
    {
        return $this->isConfig() || $this->isData() ? $this->message : ApiException::NO_ANSWER;
    }

    private static function retryAfter(ResponseInterface $response): ?int
    {
        $value = trim($response->getHeaderLine('Retry-After'));
        $seconds = ctype_digit($value) ? (int) $value : (strtotime($value) ?: 0) - time();

        return $seconds > 0 ? min($seconds, self::MAX_RETRY_AFTER) : null;
    }
}
