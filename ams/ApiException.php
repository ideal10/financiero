<?php

namespace AMS;

class ApiException extends \RuntimeException
{
    /** @var int */
    public $statusCode;

    /** @var array|null */
    public $responseBody;

    public function __construct(string $message, int $statusCode, ?array $responseBody = null)
    {
        parent::__construct($message);

        $this->statusCode = $statusCode;
        $this->responseBody = $responseBody;
    }
}
