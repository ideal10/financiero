<?php

namespace AMS;

class ApiException extends \RuntimeException
{
    /** What staff read when AMS gave no answer that can be used. */
    public const string NO_ANSWER = 'AMS no responde. Intente de nuevo en unos minutos.';

    /** @var int 0 when nothing came back */
    public $statusCode;

    /** @var array|null */
    public $responseBody;

    public function __construct(string $message, int $statusCode, ?array $responseBody = null, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);

        $this->statusCode = $statusCode;
        $this->responseBody = $responseBody;
    }

    /**
     * Whether AMS says it does not have what was asked. A 404 without the
     * contract's code says nothing of it: it is a page, a wrong address or an
     * AMS without that service.
     */
    public function isMissing(): bool
    {
        return $this->statusCode === 404 && str_starts_with($this->code(), 'data.');
    }

    /**
     * What to show instead of an empty list: AMS's own words when it refused
     * for something staff can look into, and otherwise that it does not answer.
     */
    public function forStaff(): string
    {
        $message = $this->responseBody['message'] ?? null;

        return is_string($message) && trim($message) !== '' && preg_match('/^(config|data)\./', $this->code()) === 1
            ? 'AMS respondió: '.trim($message)
            : self::NO_ANSWER;
    }

    private function code(): string
    {
        $code = $this->responseBody['code'] ?? null;

        return is_string($code) ? $code : '';
    }
}
