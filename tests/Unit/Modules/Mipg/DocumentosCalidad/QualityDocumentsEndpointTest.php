<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\DocumentosCalidad;

use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Http\OldAnswerKeys;

/**
 * The HTTP contract with AMS, which copies the documents:
 * api/quality-documents.php and api/quality-document-file.php, run in PHP's
 * built-in server against the throwaway database.
 */
final class QualityDocumentsEndpointTest extends TestCase
{
    use DocumentoCalidadTables;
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

    public function test_ams_reads_the_documents_with_its_token(): void
    {
        $this->serve();

        [$status, $body] = $this->get('quality-documents');
        $this->assertSame([200, ['entity_code', 'types', 'policies', 'documents'], '50223'], [$status, array_keys($body), $body['entity_code']]);
        $this->assertSame(['GFI-50223-PO-001', 'GFI-50223-PR-007', 'XXX-50223-PR-008'], array_column($body['documents'], 'code'));
        $this->assertSame([403, ['error' => 'El token no es el de esta entidad.']], $this->get('quality-documents', 'wrong'));
        $this->assertSame([403, ['error' => 'El token no es el de esta entidad.']], $this->get('quality-document-file', 'wrong'));
    }

    public function test_a_file_that_is_not_there_or_is_outside_its_folder_is_not_found(): void
    {
        $this->serve();

        foreach (['', '?name=nada.pdf', '?name=../../../composer.json', '?name[]=x'] as $query) {
            $this->assertSame([404, ['error' => 'No existe ese archivo.']], $this->get('quality-document-file', self::TOKEN, $query));
        }
    }

    public function test_a_database_failure_is_not_an_empty_list(): void
    {
        $this->serve();
        $this->throwawayConnection()->statement('DROP TABLE calgestiondoc');

        $this->assertSame([500, ['error' => 'Error inesperado.']], $this->get('quality-documents'));
    }

    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function get(string $endpoint, string $token = self::TOKEN, string $query = ''): array
    {
        $context = stream_context_create(['http' => ['header' => "Authorization: Bearer {$token}", 'ignore_errors' => true]]);
        $response = (string) file_get_contents("http://{$this->address}/api/{$endpoint}.php{$query}", false, $context);
        $headers = http_get_last_response_headers() ?? [];

        return [(int) explode(' ', $headers[0] ?? '0 0')[1], self::oldKeys(json_decode($response, true) ?? ['body' => $response])];
    }

    private function serve(): void
    {
        $this->qualityDatabase();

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
