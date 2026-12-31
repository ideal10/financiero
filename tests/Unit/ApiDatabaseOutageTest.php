<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The api/*.php endpoints with the database down, run in PHP's built-in
 * server. They used to answer 200 with a line of text, which AMS took for a
 * success, so what it had sent was lost.
 */
final class ApiDatabaseOutageTest extends TestCase
{
    /** @param  array<string, mixed>|null  $body */
    #[DataProvider('endpoints')]
    public function test_an_endpoint_answers_an_error_in_json(string $endpoint, ?array $body): void
    {
        $address = $this->freeAddress();
        $discard = ['file', '/dev/null', 'w'];
        $server = proc_open([PHP_BINARY, '-S', $address, '-t', dirname(__DIR__, 2)], [['file', '/dev/null', 'r'], $discard, $discard], $pipes, null, [
            ...getenv(), 'TENANCY_ENABLED' => 'false', 'AMS_INBOUND_TOKEN' => 'test-token',
            // Nothing listens on the port of the database.
            'DB_HOST' => '127.0.0.1', 'DB_PORT' => explode(':', $this->freeAddress())[1], 'DB_DATABASE' => 'none', 'DB_USERNAME' => 'none', 'DB_PASSWORD' => 'none',
        ]);
        $this->assertNotFalse($server);

        try {
            $this->waitFor($address);
            $answer = (string) file_get_contents("http://{$address}/api/{$endpoint}.php", false, stream_context_create(['http' => [
                'method' => $body === null ? 'GET' : 'POST',
                'header' => "Content-Type: application/json\r\nAuthorization: Bearer test-token",
                'content' => $body === null ? '' : (string) json_encode($body),
                'ignore_errors' => true,
            ]]));
            $status = (int) explode(' ', http_get_last_response_headers()[0] ?? '0 0')[1];
        } finally {
            proc_terminate($server);
            proc_close($server);
        }

        $body = json_decode($answer, true);

        $this->assertSame([503, 'temporary.database_unavailable', 'La base de datos no está disponible.'], [$status, $body['code'], $body['error']]);
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>|null}>
     */
    public static function endpoints(): iterable
    {
        yield 'a read' => ['treasury-bank-accounts', null];
        yield 'the state of an invoice' => ['property-tax-liquidation-state', ['consecutive' => 1, 'state' => 'P']];
        yield 'one that connects outside its try block' => ['payroll-sheet-audit', ['accion' => 'crear', 'payroll_sheet_id' => '1', 'username' => 'ana', 'ip' => '127.0.0.1']];
    }

    private function freeAddress(): string
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($socket);
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        return $address;
    }

    private function waitFor(string $address): void
    {
        for ($attempt = 0; $attempt < 100; $attempt++) {
            $connection = @stream_socket_client("tcp://{$address}", $code, $message, 1);
            if ($connection !== false) {
                fclose($connection);

                return;
            }
            usleep(50_000);
        }
        $this->fail('The test server did not start.');
    }
}
