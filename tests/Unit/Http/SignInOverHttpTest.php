<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\CentralMigrator;
use App\Identity\IdentityMode;
use App\TenantIdentityClient;
use PDO;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\Oidc\TestIssuer;
use Tests\Unit\Modules\Administracion\AdministracionDatabase;

/**
 * Signing in through the front controller, against an issuer of this test and
 * with the session files of both requests: what a browser with somebody
 * else's session open ends up with.
 */
final class SignInOverHttpTest extends TestCase
{
    use AdministracionDatabase;
    use ServesApiScripts;

    private const string TENANT_ID = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private const string HOST = 'demo.example.com';

    private const string APP = 'http://'.self::HOST;

    private ?PDO $central = null;

    /** @var resource|null */
    private $issuer = null;

    private string $issuerAddress = '';

    private string $issuerFolder = '';

    /** @var list<string> */
    private array $sessions = [];

    #[After]
    protected function stopIssuer(): void
    {
        if ($this->issuer !== null) {
            proc_terminate($this->issuer);
            proc_close($this->issuer);
            $this->issuer = null;
        }
        $this->central = null;
        foreach ([...(glob("{$this->issuerFolder}/*") ?: []), ...$this->sessions] as $file) {
            if ($this->issuerFolder !== '' && is_file($file)) {
                unlink($file);
            }
        }
        if ($this->issuerFolder !== '') {
            rmdir($this->issuerFolder);
        }
    }

    public function test_the_token_opens_the_session_of_its_user(): void
    {
        $this->serve(IdentityMode::Idp);

        [$location, $session] = $this->signIn(['financiero_user' => TestIssuer::financieroUser(2, '200')]);

        $this->assertSame(self::APP.'/principal/inicio', $location);
        $this->assertStringContainsString('cedulausu|s:3:"200"', $session);
        $this->assertStringContainsString('login|b:1', $session);
    }

    public function test_a_user_who_is_not_linked_gets_the_page_that_says_so(): void
    {
        $this->serve(IdentityMode::Idp);

        [$location, $session] = $this->signIn(['financiero_user' => null, 'email' => 'ana@x.co']);

        $this->assertSame(self::APP.'/auth/login?sso=failed', $location);
        $this->assertStringContainsString('no está verificada para esta entidad', $session);
        $this->assertStringNotContainsString('login|', $session);
    }

    public function test_with_passwords_it_ends_the_open_session_and_shows_the_form(): void
    {
        $this->serve(IdentityMode::Legacy);
        $session = $this->openSession('login|b:1;id|s:1:"3";cedulausu|s:3:"300";');

        $this->assertSame([302, self::APP.'/auth/login'], $this->visit('identity/login', $session));
        $this->assertFileDoesNotExist($this->sessions[0]);
        $this->assertSame([302, self::APP.'/principal/inicio'], $this->visit('identity/callback?code=c&state=s', $session), 'not found');
    }

    /**
     * Goes to the issuer and comes back with a token of these claims.
     *
     * @param  array<string, mixed>  $claims
     * @return array{string, string} where the browser is sent, and its session
     */
    private function signIn(array $claims, string $session = ''): array
    {
        $id = $this->openSession($session);
        [, $location] = $this->visit('identity/login', $id);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertStringStartsWith("http://{$this->issuerAddress}/oauth/authorize?", $location);

        $token = TestIssuer::sign(TestIssuer::claims((string) $query['nonce'], time(), ['iss' => "http://{$this->issuerAddress}", ...$claims]));
        file_put_contents("{$this->issuerFolder}/token.json", json_encode(['access_token' => 'at', 'id_token' => $token]));

        [, $location] = $this->visit("identity/callback?code=c&state={$query['state']}", $id);

        return [$location, (string) file_get_contents((string) end($this->sessions))];
    }

    /**
     * A session of the tenant with these values, as PHP writes them.
     */
    private function openSession(string $values): string
    {
        $id = 'signintest'.bin2hex(random_bytes(8));
        $this->sessions[] = $this->sessionFile($id);
        file_put_contents($this->sessionFile($id), $values.'tenant_id|s:26:"'.self::TENANT_ID.'";');

        return $id;
    }

    private function sessionFile(string $id): string
    {
        return sys_get_temp_dir()."/sess_{$id}";
    }

    /**
     * @return array{int, string} the status and the Location
     */
    private function visit(string $url, string $session): array
    {
        [$path, $query] = array_pad(explode('?', $url, 2), 2, '');
        $context = stream_context_create(['http' => [
            'header' => 'Host: '.self::HOST."\r\nCookie: PHPSESSID={$session}",
            'ignore_errors' => true,
            'follow_location' => 0,
        ]]);
        $body = (string) file_get_contents("http://{$this->address}/index.php?url={$path}&{$query}", false, $context);
        $location = '';
        foreach (http_get_last_response_headers() ?? [] as $header) {
            if (stripos($header, 'Location: ') === 0) {
                $location = substr($header, 10);
            }
            // A sign-in gives the session another id.
            if (preg_match('/^Set-Cookie: PHPSESSID=([^;]+)/i', $header, $matches) === 1) {
                $this->sessions[] = $this->sessionFile($matches[1]);
            }
        }
        $status = (int) explode(' ', (http_get_last_response_headers() ?? [])[0] ?? '0 0')[1];
        $this->assertSame(302, $status, $body);

        return [$status, $location];
    }

    private function serve(IdentityMode $mode): void
    {
        $con = $this->createAdministracion();
        $con->query("CREATE TABLE configbasica (estado VARCHAR(1), depto VARCHAR(5), mnpio VARCHAR(5), sena_doc VARCHAR(20), cajac_doc VARCHAR(20), icbf_doc VARCHAR(20), istec_doc VARCHAR(20), esap_cod VARCHAR(20), arl_doc VARCHAR(20))");
        $con->query("INSERT INTO configbasica VALUES ('S', '', '', '', '', '', '', '', '')");
        $con->query('CREATE TABLE danemnpio (nom_mnpio VARCHAR(50), danemnpio VARCHAR(5), danedpto VARCHAR(5))');
        $this->serveIssuer();
        $this->registerTenant($mode);
        $this->serveScripts([
            'TENANCY_ENABLED' => 'true',
            // The tenant's own mode wins.
            'IDENTITY_MODE' => $mode === IdentityMode::Idp ? 'legacy' : 'idp',
            'IDENTITY_ISSUER' => "http://{$this->issuerAddress}",
            // The access log of the sign-in is not written anywhere.
            'STORAGE_PATH' => '/dev/null',
        ]);
    }

    /**
     * The throwaway database as the central one too, with tenant "demo".
     */
    private function registerTenant(IdentityMode $mode): void
    {
        $host = (string) getenv('PROPERTY_TAX_TEST_DB_HOST');
        $port = (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306);
        $user = (string) getenv('PROPERTY_TAX_TEST_DB_USER');
        $password = (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD');
        $this->central = new PDO("mysql:host={$host};port={$port};dbname={$this->database};charset=utf8mb4", $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        (new CentralMigrator($this->central, dirname(__DIR__, 3).'/Database/Central'))->migrate();
        $this->central->prepare("INSERT INTO tenants (id, name, domain, db_host, db_port, db_database, db_username, db_password) VALUES (?, 'Demo', 'demo', ?, ?, ?, ?, ?)")
            ->execute([self::TENANT_ID, $host, $port, $this->database, $user, $password]);
        $client = new TenantIdentityClient($this->central);
        $client->saveMode(self::TENANT_ID, $mode);
        $client->save(self::TENANT_ID, [
            'identity_client_id' => TestIssuer::CLIENT_ID,
            'identity_client_secret' => 'secret',
            'identity_redirect_uri' => self::APP.'/identity/callback',
            'identity_entity_id' => TestIssuer::ENTITY_ID,
        ]);
    }

    /**
     * An issuer that answers each of its addresses with a file.
     */
    private function serveIssuer(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($socket);
        $this->issuerAddress = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        $this->issuerFolder = sys_get_temp_dir().'/sign-in-issuer-'.bin2hex(random_bytes(6));
        mkdir($this->issuerFolder);
        $metadata = (string) json_encode(TestIssuer::metadata(), JSON_UNESCAPED_SLASHES);
        file_put_contents("{$this->issuerFolder}/openid-configuration.json", str_replace(TestIssuer::ISSUER, "http://{$this->issuerAddress}", $metadata));
        file_put_contents("{$this->issuerFolder}/jwks.json", json_encode(['keys' => TestIssuer::jwks()]));
        file_put_contents("{$this->issuerFolder}/router.php", "<?php readfile(__DIR__.'/'.basename(parse_url(\$_SERVER['REQUEST_URI'], PHP_URL_PATH)).'.json');");

        $discard = ['file', '/dev/null', 'w'];
        $issuer = proc_open([PHP_BINARY, '-S', $this->issuerAddress, "{$this->issuerFolder}/router.php"], [['file', '/dev/null', 'r'], $discard, $discard], $pipes);
        $this->assertNotFalse($issuer);
        $this->issuer = $issuer;
        for ($attempt = 0; $attempt < 100 && @file_get_contents("http://{$this->issuerAddress}/jwks") === false; $attempt++) {
            usleep(50_000);
        }
    }
}
