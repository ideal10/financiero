<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\Attributes\After;

/**
 * Runs the api/*.php scripts in PHP's built-in server against the throwaway
 * database of the test (ThrowawayDatabase), with tenancy off, and calls them
 * as AMS does.
 */
trait ServesApiScripts
{
    private const string TOKEN = 'test-token';

    /** @var resource|null */
    private $server = null;

    private string $address = '';

    /** Where the server writes what it logs, when a test reads it. */
    private ?string $serverLog = null;

    #[After]
    protected function stopServer(): void
    {
        if ($this->server !== null) {
            proc_terminate($this->server);
            proc_close($this->server);
            $this->server = null;
        }
        if ($this->serverLog !== null) {
            unlink($this->serverLog);
        }
    }

    /**
     * Starts the server. Call throwawayDatabase() first; $environment
     * overrides the variables the scripts run with.
     *
     * @param  array<string, string>  $environment
     */
    private function serveScripts(array $environment = []): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($socket);
        $this->address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        $environment = [
            ...getenv(),
            'TENANCY_ENABLED' => 'false',
            'AMS_INBOUND_TOKEN' => self::TOKEN,
            'DB_HOST' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'DB_PORT' => getenv('PROPERTY_TAX_TEST_DB_PORT') ?: '3306',
            'DB_DATABASE' => (string) $this->database,
            'DB_USERNAME' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'DB_PASSWORD' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
            ...$environment,
        ];
        $discard = ['file', '/dev/null', 'w'];
        // PHP shows its errors here, so a test sees one that reaches an answer.
        $settings = ['-d', 'display_errors=1', '-d', 'error_reporting=-1', ...($this->serverLog === null ? [] : ['-d', "error_log={$this->serverLog}"])];
        $server = proc_open([PHP_BINARY, ...$settings, '-S', $this->address, '-t', dirname(__DIR__, 3)], [['file', '/dev/null', 'r'], $discard, $discard], $pipes, null, $environment);
        $this->assertNotFalse($server);
        $this->server = $server;

        for ($attempt = 0; $attempt < 100; $attempt++) {
            $connection = @stream_socket_client("tcp://{$this->address}", $code, $message, 1);
            if ($connection !== false) {
                fclose($connection);

                return;
            }
            usleep(50_000);
        }
        $this->fail('The test server did not start.');
    }

    /**
     * A GET of the endpoint, or a POST of $body as JSON (a string is sent as
     * it is).
     *
     * @param  list<string>  $headers
     * @return array{0: int, 1: array<mixed>}
     */
    private function call(string $endpoint, mixed $body = null, ?string $token = self::TOKEN, array $headers = []): array
    {
        [$path, $query] = array_pad(explode('?', $endpoint, 2), 2, null);

        return $this->requestPath("/api/{$path}.php".($query === null ? '' : "?{$query}"), $body, $token, $headers);
    }

    /**
     * @param  list<string>  $headers
     * @return array{0: int, 1: array<mixed>}
     */
    private function requestPath(string $path, mixed $body = null, ?string $token = self::TOKEN, array $headers = []): array
    {
        $headers = ['Content-Type: application/json', ...$headers];
        if ($token !== null) {
            $headers[] = "Authorization: Bearer {$token}";
        }

        $context = stream_context_create(['http' => [
            'method' => $body === null ? 'GET' : 'POST',
            'header' => implode("\r\n", $headers),
            'content' => $body === null || is_string($body) ? (string) $body : json_encode($body, JSON_THROW_ON_ERROR),
            'ignore_errors' => true,
            'follow_location' => 0,
        ]]);
        $response = (string) file_get_contents("http://{$this->address}{$path}", false, $context);
        $status = (int) explode(' ', (http_get_last_response_headers() ?? [])[0] ?? '0 0')[1];

        return [$status, json_decode($response, true) ?? ['body' => $response]];
    }

    /**
     * The answer has the status and, among whatever else it carries, these
     * keys with these values.
     *
     * @param  array<string, mixed>  $keys
     * @param  array{0: int, 1: array<mixed>}  $answer
     */
    private function assertAnswer(int $status, array $keys, array $answer): void
    {
        $found = array_intersect_key($answer[1], $keys);
        ksort($keys);
        ksort($found);

        $this->assertSame([$status, $keys], [$answer[0], $found], (string) json_encode($answer[1]));
    }
}
