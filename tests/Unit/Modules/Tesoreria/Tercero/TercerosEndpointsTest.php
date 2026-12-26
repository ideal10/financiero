<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Tercero;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;

/**
 * The HTTP contract of the third-party endpoints AMS calls: the names of
 * api/terceros.php and api/terceros-search.php, run in PHP's built-in
 * server against the throwaway database.
 */
final class TercerosEndpointsTest extends TestCase
{
    use TerceroDatabase;

    private const string TOKEN = 'test-token';

    /** @var resource|null */
    private $server = null;

    private string $address = '';

    #[After]
    protected function stopServer(): void
    {
        if ($this->server !== null) {
            proc_terminate($this->server);
            proc_close($this->server);
            $this->server = null;
        }
    }

    /**
     * The database gives the document type as an integer, so comparing it
     * with '31' took every company for a person and left it without a name.
     */
    public function test_the_search_and_the_single_read_name_companies_and_people(): void
    {
        $this->serve();
        $this->storedThirdParty(1, '900', ['tipodoc' => 31, 'persona' => 1, 'razonsocial' => 'ACME SAS']);
        $this->storedThirdParty(2, '901', ['tipodoc' => 31, 'nombre1' => 'LUIS', 'apellido1' => 'ROA']);
        $this->storedThirdParty(3, '1006', ['nombre1' => 'ANA', 'apellido1' => 'PEREZ']);

        foreach (['900' => 'ACME SAS', '901' => 'LUIS ROA', '1006' => 'ANA PEREZ'] as $document => $name) {
            [$status, $found] = $this->get('terceros-search', "q={$document}");
            $this->assertSame([200, [$name]], [$status, array_column($found, 'name')]);
            $this->assertSame($name, $this->get('terceros', "cedulanit={$document}")[1]['name']);
        }
        $this->assertSame(['900'], array_column($this->get('terceros-search', 'q=acme')[1], 'identification_number'));
    }

    /**
     * Both lookups give a third party as TerceroRecord::summary() does: a
     * taxpayer saved by the screens ("1") is a taxpayer.
     */
    public function test_the_search_and_the_single_read_give_the_same_summary(): void
    {
        $this->serve();
        $this->storedThirdParty(1, '900', ['tipodoc' => 31, 'persona' => 1, 'razonsocial' => 'ACME SAS', 'contribuyente' => '1']);

        $expected = [
            'identification_number' => '900', 'document_type' => '31', 'name' => 'ACME SAS', 'address' => 'CALLE 1', 'phone' => null,
            'mobile_phone' => null, 'email' => null, 'department_code' => '41', 'municipality_code' => '001', 'tax_regime' => '2',
            'is_taxpayer' => true, 'is_active' => true,
        ];
        $this->assertSame([200, $expected], $this->get('terceros', 'cedulanit=900'));
        $this->assertSame([200, [$expected]], $this->get('terceros-search', 'q=900'));
    }

    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function get(string $endpoint, string $query, string $token = self::TOKEN): array
    {
        return $this->request('GET', "/api/{$endpoint}.php?{$query}", $token);
    }

    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function request(string $method, string $path, string $token, ?string $content = null): array
    {
        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => "Content-Type: application/json\r\nAuthorization: Bearer {$token}",
            'content' => $content ?? '',
            'ignore_errors' => true,
        ]]);
        $response = (string) file_get_contents("http://{$this->address}{$path}", false, $context);
        $headers = http_get_last_response_headers() ?? [];

        return [(int) explode(' ', $headers[0] ?? '0 0')[1], json_decode($response, true) ?? ['body' => $response]];
    }

    /**
     * Starts the endpoints on a free local port, connected to a new database.
     */
    private function serve(): void
    {
        $this->terceroDatabase();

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
        ];
        $discard = ['file', '/dev/null', 'w'];
        $server = proc_open([PHP_BINARY, '-S', $this->address, '-t', dirname(__DIR__, 5)], [['file', '/dev/null', 'r'], $discard, $discard], $pipes, null, $environment);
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
}
