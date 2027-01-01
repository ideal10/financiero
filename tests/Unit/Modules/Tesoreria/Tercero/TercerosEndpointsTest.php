<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Tercero;

use Modules\Tesoreria\Tercero\TerceroBridge;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Http\OldAnswerKeys;

/**
 * The HTTP contract of the third-party endpoints AMS calls: the names of
 * api/terceros.php and api/terceros-search.php, and AMS's parties through
 * api/terceros-save.php, api/terceros-records.php and
 * api/terceros-fingerprints.php, run in PHP's built-in server against the
 * throwaway database.
 */
final class TercerosEndpointsTest extends TestCase
{
    use TerceroDatabase;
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

    public function test_a_third_party_is_created_then_updated_and_read_back(): void
    {
        $this->serve();

        [$status, $body] = $this->post('terceros-save', $this->input());
        $this->assertSame(201, $status);
        $this->assertTrue($body['created']);
        $this->assertSame(['1006', 'ANA PEREZ', 1], [$body['tercero']['identification_number'], $body['tercero']['name'], $body['tercero']['financiero_id']]);

        [$status, $body] = $this->post('terceros-save', ['identification_number' => '1006', 'mobile_phone' => '300', 'expected_fingerprint' => $body['tercero']['fingerprint']]);
        $this->assertSame(200, $status);
        $this->assertFalse($body['created']);
        $this->assertSame('300', $body['tercero']['mobile_phone']);

        [$status, $records] = $this->get('terceros-records', 'identification_numbers[]=1006&identification_numbers[]=404');
        $this->assertSame(200, $status);
        $this->assertSame([$body['tercero']], $records['items']);

        [$status, $page] = $this->get('terceros-fingerprints', 'limit=1');
        $this->assertSame([200, ['items' => [['identification_number' => '1006', 'fingerprint' => $body['tercero']['fingerprint']]], 'next_after' => '1006']], [$status, $page]);
        $this->assertSame([200, ['items' => [], 'next_after' => null]], $this->get('terceros-fingerprints', 'after=1006'));
    }

    /**
     * The example of the contract with AMS, value by value: what it sends and
     * each answer that depends on the third party.
     */
    public function test_a_save_and_its_answers_are_those_of_the_contract(): void
    {
        $example = json_decode((string) file_get_contents(dirname(__DIR__, 4).'/Fixtures/AmsBridge/v1/terceros_save.json'), true, flags: JSON_THROW_ON_ERROR);
        $answers = array_column($example['answers'], null, 'name');
        $answer = static fn (string $name): array => [$answers[$name]['status'], self::oldKeys(['error' => $answers[$name]['body']['message'], ...$answers[$name]['body']])];
        $saved = static fn (string $name): array => [$answer($name)[0], array_diff_key($answer($name)[1], ['error' => ''])];
        $this->serve();

        $this->assertSame($saved('created'), $this->post('terceros-save', array_diff_key($example['request'], ['expected_fingerprint' => ''])));

        $this->db->table('terceros')->update(['celular' => '']);
        $this->assertSame($saved('updated'), $this->post('terceros-save', $example['request']), 'The fingerprint sent is the one of the third party before the change.');

        $this->db->table('terceros')->update(['direccion' => 'CALLE 2']);
        $this->assertSame($answer('conflict'), $this->post('terceros-save', $example['request']));
        $this->assertSame($answer('payload_invalid'), $this->post('terceros-save', array_diff_key($example['request'], ['identification_number' => ''])));
    }

    public function test_conflicts_and_invalid_requests_are_refused(): void
    {
        $this->serve();
        $this->storedThirdParty(5, '1006', ['nombre1' => 'ANA', 'apellido1' => 'PEREZ', 'email' => 'a@x.co']);

        [$status, $body] = $this->post('terceros-save', ['identification_number' => '1006', 'email' => 'b@x.co', 'expected_fingerprint' => str_repeat('0', 64)]);
        $this->assertSame([409, TerceroBridge::CHANGED, 'a@x.co'], [$status, $body['error'], $body['tercero']['email']]);

        $this->assertSame([422, ['error' => 'Falta el campo identification_number.']], $this->post('terceros-save', ['email' => 'b@x.co']));
        $this->assertSame([422, ['error' => 'El cuerpo de la solicitud debe ser un objeto JSON.']], $this->post('terceros-save', 'x'));
        $this->assertSame([422, ['error' => 'after debe ser un documento y limit un entero positivo.']], $this->get('terceros-fingerprints', 'limit=-1'));
        $this->assertSame([403, ['error' => 'El token no es el de esta entidad.']], $this->post('terceros-save', $this->input(), 'wrong'));
        $this->assertSame([403, ['error' => 'El token no es el de esta entidad.']], $this->get('terceros-records', 'identification_numbers[]=1006', 'wrong'));
        $this->assertSame('a@x.co', $this->db->table('terceros')->value('email'));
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
     * @return array<string, mixed>
     */
    private function input(): array
    {
        return [
            'identification_number' => '1006', 'document_type' => '13', 'person_type' => 'natural', 'tax_regime' => '2',
            'first_name' => 'Ana', 'first_surname' => 'Perez', 'address' => 'Calle 1', 'department_code' => '41',
            'municipality_code' => '001', 'email' => 'ana@x.co', 'is_taxpayer' => true,
        ];
    }

    /**
     * @return array{0: int, 1: array<string, mixed>}
     */
    private function post(string $endpoint, mixed $body, string $token = self::TOKEN): array
    {
        return $this->request('POST', "/api/{$endpoint}.php", $token, json_encode($body, JSON_THROW_ON_ERROR));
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

        return [(int) explode(' ', $headers[0] ?? '0 0')[1], self::oldKeys(json_decode($response, true) ?? ['body' => $response])];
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
