<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Procesos;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Http\OldAnswerKeys;

/**
 * The HTTP contract with AMS, the owner of the processes:
 * api/quality-processes.php and api/quality-processes-save.php, run in PHP's
 * built-in server against the throwaway database.
 */
final class ProcessesEndpointTest extends TestCase
{
    use ProcesoTables;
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

    public function test_ams_takes_the_processes_over_and_saves_them(): void
    {
        $this->serve();

        [$status, $body] = $this->request('quality-processes');
        $this->assertSame(200, $status);
        $this->assertSame(['id' => 1, 'name' => 'PLANEACIÓN', 'classification' => '1', 'prefix' => 'PLA', 'is_active' => true, 'ams_id' => null], $body['processes'][0]);
        $this->assertSame([['process' => '9', 'documents' => 2]], $body['orphan_documents']);

        $save = 'quality-processes-save';
        $this->assertSame(409, $this->request($save, ['process' => self::process()])[0]);
        $this->assertSame([200, ['ok' => true, 'handed_over' => 3]], $this->request($save, ['processes' => self::copies(), 'user_document' => '100']));
        $this->assertSame([201, ['ok' => true, 'id' => 10, 'created' => true]], $this->request($save, ['process' => self::process(), 'user_document' => '100']));
        $this->assertSame([200, ['ok' => true, 'id' => 10, 'created' => false]], $this->request($save, ['process' => self::process(['name' => 'EVALUACIÓN'])]));
        $this->assertSame([422, ['error' => 'Falta el nombre.']], $this->request($save, ['process' => self::process(['name' => ''])]));
        $this->assertSame(409, $this->request($save, ['process' => self::process(['prefix' => 'ARC'])])[0]);
        $this->assertSame('EVALUACIÓN', $this->request('quality-processes')[1]['processes'][3]['name']);

        $users = $this->throwawayConnection()->select('SELECT usuario_id FROM auditoria ORDER BY id');
        $this->assertSame([7, 7, 0], array_map(static fn (object $row): int => (int) $row->usuario_id, $users), 'The user with the document AMS sends, or nobody.');
    }

    public function test_the_token_and_the_body_are_required(): void
    {
        $this->serve();

        $this->assertSame([403, ['error' => 'El token no es el de esta entidad.']], $this->request('quality-processes', token: 'wrong'));
        $this->assertSame([403, ['error' => 'El token no es el de esta entidad.']], $this->request('quality-processes-save', ['processes' => self::copies()], 'wrong'));
        $this->assertSame(422, $this->request('quality-processes-save', [])[0]);
        $this->assertSame(422, $this->request('quality-processes-save', ['processes' => ['x']])[0]);
    }

    public function test_a_database_failure_is_not_an_empty_catalog(): void
    {
        $this->serve();
        $this->throwawayConnection()->statement('DROP TABLE calprocesos');

        $this->assertSame([500, ['error' => 'Error inesperado.']], $this->request('quality-processes'));
        $this->assertSame([500, ['error' => 'Error inesperado.']], $this->request('quality-processes-save', ['process' => self::process()]));
    }

    /**
     * @param  array<string, mixed>|null  $body  null for a GET
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function request(string $endpoint, ?array $body = null, string $token = self::TOKEN): array
    {
        $context = stream_context_create(['http' => [
            'method' => $body === null ? 'GET' : 'POST',
            'header' => "Authorization: Bearer {$token}\r\nContent-Type: application/json",
            'content' => $body === null ? '' : json_encode($body),
            'ignore_errors' => true,
        ]]);
        $response = (string) file_get_contents("http://{$this->address}/api/{$endpoint}.php", false, $context);
        $headers = http_get_last_response_headers() ?? [];

        return [(int) explode(' ', $headers[0] ?? '0 0')[1], self::oldKeys(json_decode($response, true) ?? ['body' => $response])];
    }

    private function serve(): void
    {
        $this->processDatabase();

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
