<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\CentralMigrator;
use App\Http\Controllers\Auth\LoginController;
use App\Identity\IdentityMode;
use App\TenantIdentityClient;
use PDO;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\Oidc\ServesIssuer;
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
    use ServesIssuer;

    private const string TENANT_ID = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private const string HOST = 'demo.example.com';

    private const string APP = 'http://'.self::HOST;

    private ?PDO $central = null;

    /** @var list<string> */
    private array $sessions = [];

    /** The file the migrations of a sign-in leave. */
    private string $migrationsLock = '';

    #[After]
    protected function removeSessions(): void
    {
        foreach (array_filter([...$this->sessions, $this->migrationsLock], is_file(...)) as $file) {
            unlink($file);
        }
        $this->central = null;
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

    public function test_nothing_is_left_of_the_session_another_person_had_open(): void
    {
        $this->serve(IdentityMode::Idp);

        foreach ([TestIssuer::financieroUser(2, '200'), null] as $user) {
            [, $session] = $this->signIn(['financiero_user' => $user], 'login|b:1;id|s:1:"3";cedulausu|s:3:"300";of_another_screen|s:4:"left";');

            $this->assertStringNotContainsString('300', $session);
            $this->assertStringNotContainsString('of_another_screen', $session);
            $this->assertSame($user !== null, str_contains($session, 'login|b:1'));
            $this->assertStringContainsString('tenant_id|s:26:"'.self::TENANT_ID.'"', $session);
        }
    }

    public function test_whoever_comes_straight_from_ams_brings_the_database_up_to_date(): void
    {
        $this->serve(IdentityMode::Idp);
        $this->con?->query('CREATE TABLE teso_funciones (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL)');
        $migrations = fn (): int => (int) $this->con?->query("SELECT COUNT(*) FROM migrations WHERE migration LIKE '%example_migration_table.php'")->fetch_column();
        $this->assertSame(0, $migrations());

        [$location] = $this->signIn(['financiero_user' => TestIssuer::financieroUser(2, '200')]);

        $this->assertSame(self::APP.'/principal/inicio', $location);
        $this->assertGreaterThan(0, $migrations(), 'the pending migrations');
        $this->assertSame('Otros Recaudos', $this->con?->query('SELECT nombre FROM teso_funciones')->fetch_column());
    }

    public function test_an_answer_nobody_asked_for_does_not_end_the_open_session(): void
    {
        $this->serve(IdentityMode::Idp);
        $session = $this->openSession('login|b:1;id|s:1:"3";');

        $this->visit('identity/callback?code=c&state=unknown', $session);

        $this->assertStringContainsString('login|b:1', (string) file_get_contents($this->sessions[0]));
    }

    public function test_when_ams_does_not_answer_nobody_goes_on_with_the_open_session(): void
    {
        $this->serve(IdentityMode::Idp);
        $this->stopIssuer();
        $session = $this->openSession('login|b:1;id|s:1:"3";cedulausu|s:3:"300";');

        [, $location] = $this->visit('identity/login', $session);

        $this->assertSame(self::APP.'/auth/login?sso=failed', $location);
        $this->assertStringContainsString('No fue posible comunicarse con IDEAL.10', $this->sessionOf($session));
        $this->assertStringNotContainsString('login|', $this->sessionOf($session));
        $this->assertStringNotContainsString('300', $this->sessionOf($session));
    }

    public function test_a_tenant_without_a_client_does_not_use_the_one_of_the_environment(): void
    {
        $this->serve(IdentityMode::Idp, [
            'IDENTITY_CLIENT_ID' => TestIssuer::CLIENT_ID,
            'IDENTITY_CLIENT_SECRET' => 'of-another-entity',
            'IDENTITY_REDIRECT_URI' => 'https://other.example.com/identity/callback',
            'IDENTITY_ENTITY_ID' => TestIssuer::ENTITY_ID,
        ]);
        $this->assertSame(200, $this->call('identity-users', token: 'secret', headers: ['Host: '.self::HOST])[0]);
        (new TenantIdentityClient($this->central ?? self::fail('No central database.')))->save(self::TENANT_ID, array_fill_keys(TenantIdentityClient::COLUMNS, null));

        $this->assertAnswer(403, ['code' => 'config.token_invalid'], $this->call('identity-users', token: 'of-another-entity', headers: ['Host: '.self::HOST]));

        $session = $this->openSession('');
        $this->assertSame([302, self::APP.'/auth/login?sso=failed'], $this->visit('identity/login', $session));
        $this->assertStringContainsString('no está configurado', $this->sessionOf($session));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function revocations(): iterable
    {
        yield 'deactivated' => ["UPDATE usuarios SET est_usu = '2' WHERE id_usu = 2"];
        yield 'deleted' => ['DELETE FROM usuarios WHERE id_usu = 2'];
        yield 'without a role' => ['UPDATE usuarios SET id_rol = 99 WHERE id_usu = 2'];
    }

    #[DataProvider('revocations')]
    public function test_a_user_who_may_no_longer_enter_loses_the_open_session(string $revocation): void
    {
        $this->serve(IdentityMode::Idp);
        $open = 'login|b:1;id|s:1:"2";idusuario|i:2;cedulausu|s:3:"200";';
        $session = $this->openSession($open);
        $this->visit('identity/callback?code=c&state=unknown', $session);
        $this->assertStringContainsString('login|b:1', $this->sessionOf($session));

        $this->con?->query($revocation);
        $this->visit('identity/callback?code=c&state=unknown', $session);

        $this->assertStringNotContainsString('login|', $this->sessionOf($session));
        $this->assertStringNotContainsString('200', $this->sessionOf($session));
        // The pages that do not go through the front controller.
        foreach (['principal.php', 'ams-treasury.php'] as $page) {
            $context = stream_context_create(['http' => ['header' => 'Host: '.self::HOST."\r\nCookie: PHPSESSID=".$this->openSession($open), 'ignore_errors' => true, 'follow_location' => 0]]);
            file_get_contents("http://{$this->address}/{$page}", false, $context);
            $this->assertStringContainsString(' 302 ', (http_get_last_response_headers() ?? [])[0] ?? '', $page);
        }
    }

    public function test_with_passwords_an_open_session_is_left_as_it_is(): void
    {
        $this->serve(IdentityMode::Legacy);
        $session = $this->openSession('login|b:1;id|s:1:"2";idusuario|i:2;');
        $this->con?->query("UPDATE usuarios SET est_usu = '2' WHERE id_usu = 2");

        $this->visit('identity/callback?code=c&state=unknown', $session);

        $this->assertStringContainsString('login|b:1', $this->sessionOf($session));
    }

    public function test_passwords_work_again_after_going_back(): void
    {
        $this->serve(IdentityMode::Idp);
        $this->con?->query("UPDATE usuarios SET pass_usu = SHA2('Clave 123', 256) WHERE id_usu = 2");
        $client = new TenantIdentityClient($this->central ?? self::fail('No central database.'));
        $this->assertSame(['status' => false, 'msg' => LoginController::PASSWORD_LOGIN_REFUSED], $this->logIn());

        $client->saveMode(self::TENANT_ID, IdentityMode::Legacy);

        $this->assertSame(['status' => true, 'msg' => 'Sesión iniciada.'], $this->logIn());
    }

    public function test_with_passwords_it_ends_the_open_session_and_shows_the_form(): void
    {
        $this->serve(IdentityMode::Legacy);
        $session = $this->openSession('login|b:1;id|s:1:"3";cedulausu|s:3:"300";');

        $this->assertSame([302, self::APP.'/auth/login'], $this->visit('identity/login', $session));
        $this->assertFileDoesNotExist($this->sessions[0]);
        $this->assertSame([302, self::APP.'/principal/inicio'], $this->visit('identity/callback?code=c&state=s', $session), 'not found');
    }

    public function test_before_the_central_migration_everyone_follows_the_environment(): void
    {
        $this->serve(IdentityMode::Idp, ['IDENTITY_MODE' => 'legacy']);
        $this->central?->exec('ALTER TABLE tenants DROP COLUMN identity_mode');

        $this->assertSame([302, self::APP.'/auth/login'], $this->visit('identity/login', $this->openSession('')));
        $this->assertSame(200, $this->call('identity-users', token: 'secret', headers: ['Host: '.self::HOST])[0]);

        $this->stopServer();
        $this->serveScripts(['TENANCY_ENABLED' => 'true', 'IDENTITY_MODE' => 'idp', 'IDENTITY_ISSUER' => $this->issuerUrl, 'STORAGE_PATH' => '/dev/null']);

        $this->assertStringStartsWith("{$this->issuerUrl}/oauth/authorize?", $this->visit('identity/login', $this->openSession(''))[1]);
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
        $this->assertStringStartsWith("{$this->issuerUrl}/oauth/authorize?", $location);
        $this->issuerGives((string) $query['nonce'], $claims);

        [, $location] = $this->visit("identity/callback?code=c&state={$query['state']}", $id);

        return [$location, (string) file_get_contents((string) end($this->sessions))];
    }

    /**
     * Ana's username and password, as the sign-in form sends them.
     *
     * @return array<string, mixed>|null
     */
    private function logIn(): ?array
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => 'Host: '.self::HOST."\r\nContent-Type: application/x-www-form-urlencoded\r\nCookie: PHPSESSID=".$this->openSession(''),
            'content' => http_build_query(['usuario' => 'ana', 'contrasena' => 'Clave 123']),
            'ignore_errors' => true,
        ]]);
        $answer = json_decode((string) file_get_contents("http://{$this->address}/index.php?url=Auth/Login/loginUser", false, $context), true);
        $this->rememberSessions();

        return $answer;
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

    private function sessionOf(string $id): string
    {
        return (string) file_get_contents($this->sessionFile($id));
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
        }
        $this->rememberSessions();
        $status = (int) explode(' ', (http_get_last_response_headers() ?? [])[0] ?? '0 0')[1];
        $this->assertSame(302, $status, $body);

        return [$status, $location];
    }

    /**
     * A sign-in gives the session another id.
     */
    private function rememberSessions(): void
    {
        foreach (http_get_last_response_headers() ?? [] as $header) {
            if (preg_match('/^Set-Cookie: PHPSESSID=([^;]+)/i', $header, $matches) === 1) {
                $this->sessions[] = $this->sessionFile($matches[1]);
            }
        }
    }

    /**
     * @param  array<string, string>  $environment
     */
    private function serve(IdentityMode $mode, array $environment = []): void
    {
        $con = $this->createAdministracion();
        $this->migrationsLock = dirname(__DIR__, 3)."/logs/migrator_{$this->database}.lock";
        $con->query("CREATE TABLE configbasica (estado VARCHAR(1), depto VARCHAR(5), mnpio VARCHAR(5), sena_doc VARCHAR(20), cajac_doc VARCHAR(20), icbf_doc VARCHAR(20), istec_doc VARCHAR(20), esap_cod VARCHAR(20), arl_doc VARCHAR(20))");
        $con->query("INSERT INTO configbasica VALUES ('S', '', '', '', '', '', '', '', '')");
        $con->query('CREATE TABLE danemnpio (nom_mnpio VARCHAR(50), danemnpio VARCHAR(5), danedpto VARCHAR(5))');
        $this->serveIssuer();
        $this->registerTenant($mode);
        $this->serveScripts([
            'TENANCY_ENABLED' => 'true',
            // The tenant's own mode wins.
            'IDENTITY_MODE' => $mode === IdentityMode::Idp ? 'legacy' : 'idp',
            'IDENTITY_ISSUER' => $this->issuerUrl,
            // The access log of the sign-in is not written anywhere.
            'STORAGE_PATH' => '/dev/null',
            ...$environment,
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
}
