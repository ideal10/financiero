<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Organizacion;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Mipg\ParametroTables;
use Tests\Unit\Http\OldAnswerKeys;

/**
 * The HTTP contract with AMS's document management: api/organization.php,
 * run in PHP's built-in server against the throwaway database.
 */
final class OrganizationEndpointTest extends TestCase
{
    use ParametroTables;
    use OldAnswerKeys;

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

    public function test_the_dependencies_and_employees_are_read_with_the_token(): void
    {
        $this->serve();

        [$status, $body] = $this->get(self::TOKEN);

        $this->assertSame(200, $status);
        $this->assertSame(['dependencies', 'employees'], array_keys($body));
        $this->assertSame(['code' => 1, 'name' => 'DESPACHO', 'is_active' => true], $body['dependencies'][0]);
        $this->assertSame(['identification_number' => '100', 'name' => 'ANA PEREZ', 'position' => 'Alcalde', 'dependency_code' => 1], $body['employees'][0]);
        $this->assertSame([403, ['error' => 'El token no es el de esta entidad.']], $this->get('wrong'));
    }

    public function test_a_database_failure_is_not_an_empty_organization(): void
    {
        $this->serve();
        $this->throwawayConnection()->statement('DROP TABLE planestructura_terceros');

        $this->assertSame([500, ['error' => 'Error inesperado.']], $this->get(self::TOKEN));
    }

    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function get(string $token): array
    {
        $context = stream_context_create(['http' => ['header' => "Authorization: Bearer {$token}", 'ignore_errors' => true]]);
        $response = (string) file_get_contents("http://{$this->address}/api/organization.php", false, $context);
        $headers = http_get_last_response_headers() ?? [];

        return [(int) explode(' ', $headers[0] ?? '0 0')[1], self::oldKeys(json_decode($response, true) ?? ['body' => $response])];
    }

    private function serve(): void
    {
        $this->parameterDatabase();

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
        $this->fail('The built-in server did not start.');
    }
}
