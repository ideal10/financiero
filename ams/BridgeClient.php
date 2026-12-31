<?php

declare(strict_types=1);

namespace AMS;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Calls AMS with the bridge contract (App\Http\AmsContract): its headers, a
 * time limit the caller sets, no redirects, and whatever comes back read as a
 * BridgeAnswer. It never throws: a call that fails is an answer too.
 */
final readonly class BridgeClient
{
    private const int CONTRACT = 1;

    /** Seconds to wait for the connection, less when the call has less. */
    private const float CONNECT_SECONDS = 3;

    private GuzzleClient $http;

    public function __construct(?GuzzleClient $http = null)
    {
        $this->http = $http ?? new GuzzleClient();
    }

    /**
     * @param  list<string>  $outcomes  see BridgeAnswer::read()
     * @param  float  $seconds  the most it may take
     */
    public function get(string $path, array $outcomes, float $seconds): BridgeAnswer
    {
        return $this->call('GET', $path, $outcomes, $seconds, ['X-Correlation-Id' => self::correlationId()]);
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  string  $key  the message's, the same on every retry
     * @param  string  $correlationId  the same on every retry
     * @param  list<string>  $outcomes
     */
    public function post(string $path, array $body, string $key, string $correlationId, array $outcomes, float $seconds): BridgeAnswer
    {
        return $this->call('POST', $path, $outcomes, $seconds, ['Idempotency-Key' => $key, 'X-Correlation-Id' => $correlationId], $body);
    }

    public static function correlationId(): string
    {
        return (string) Str::ulid();
    }

    /**
     * @param  list<string>  $outcomes
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>|null  $body
     */
    private function call(string $method, string $path, array $outcomes, float $seconds, array $headers, ?array $body = null): BridgeAnswer
    {
        try {
            $url = ams_api($path);
            $token = ams_service_token();
        } catch (RuntimeException $e) {
            error_log("[ams-bridge] {$method} {$path}: {$e->getMessage()}");

            return BridgeAnswer::notConfigured();
        }

        try {
            return BridgeAnswer::read($this->http->request($method, $url, [
                'headers' => [...$headers, 'Authorization' => "Bearer {$token}", 'Accept' => 'application/json', 'X-Bridge-Contract' => (string) self::CONTRACT],
                'allow_redirects' => false,
                'http_errors' => false,
                'connect_timeout' => min(self::CONNECT_SECONDS, $seconds),
                'timeout' => $seconds,
                ...($body === null ? [] : ['json' => $body]),
            ]), $outcomes);
        } catch (GuzzleException $e) {
            error_log("[ams-bridge] {$method} {$path}: {$e->getMessage()}");

            return BridgeAnswer::unreachable();
        }
    }
}
