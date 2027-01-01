<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * api/identity-users.php and api/identity-verify.php, which AMS's sign-in
 * calls with the secret of the entity's client.
 */
final class IdentityEndpointsTest extends TestCase
{
    use ServesApiScripts;
    use ThrowawayDatabase;

    private const string SECRET = 'client-secret';

    private const array CLIENT = [
        'IDENTITY_MODE' => '',
        'IDENTITY_ISSUER' => 'https://accounts.test',
        'IDENTITY_CLIENT_ID' => '01JCLIENT00000000000000000',
        'IDENTITY_CLIENT_SECRET' => self::SECRET,
        'IDENTITY_REDIRECT_URI' => 'https://acme.financiero.test/identity/callback',
        'IDENTITY_ENTITY_ID' => '01JENTITY00000000000000000',
    ];

    private const array ANA = ['id' => 7, 'document' => '52.123.456', 'username' => 'APEREZ', 'name' => 'Ana pérez', 'email' => 'ana@acme.gov.co', 'active' => true];

    private const array NOT_VERIFIED = [
        'ok' => true, 'outcome' => 'not_verified', 'code' => null, 'retryable' => false,
        'message' => 'El usuario o la contraseña no coinciden.', 'user' => null,
    ];

    public function test_the_users_come_by_pages_in_order_of_id(): void
    {
        $this->serve();

        $this->assertSame([200, [
            'ok' => true, 'outcome' => 'listed', 'code' => null, 'retryable' => false, 'message' => 'Usuarios.',
            'users' => [
                self::ANA,
                ['id' => 9, 'document' => '0', 'username' => 'CAJA', 'name' => 'Caja', 'email' => null, 'active' => false],
            ],
            'next' => 9,
        ]], $this->request('identity-users?after=0&limit=2'));

        [, $second] = $this->request('identity-users?after=9&limit=2');
        $this->assertSame([[11, false], [12, true]], array_map(static fn (array $user): array => [$user['id'], $user['active']], $second['users']), 'the role of 11 was deleted');
        $this->assertSame(12, $second['next']);

        $this->assertAnswer(200, ['users' => [], 'next' => null], $this->request('identity-users?after=12&limit=2'));
        [, $all] = $this->request('identity-users');
        $this->assertSame([7, 9, 11, 12], array_column($all['users'], 'id'));
        $this->assertNull($all['next']);
    }

    public function test_one_user_is_read_by_id_and_support_never(): void
    {
        $this->serve();

        $this->assertAnswer(200, ['outcome' => 'listed', 'users' => [self::ANA], 'next' => null], $this->request('identity-users?id=7'));
        $this->assertAnswer(200, ['outcome' => 'listed', 'users' => [], 'next' => null], $this->request('identity-users?id=404'));
        $this->assertAnswer(200, ['outcome' => 'listed', 'users' => [], 'next' => null], $this->request('identity-users?id=1'));
    }

    public function test_wrong_parameters_are_refused(): void
    {
        $this->serve();

        foreach (['after=0&id=7', 'limit=5&id=7', 'limit=0', 'limit=501', 'limit=x', 'after=-1', 'after[]=1', 'id=0', 'id=', 'id=7x'] as $query) {
            $this->assertAnswer(422, ['ok' => false, 'code' => 'data.payload_invalid'], $this->request("identity-users?{$query}"));
        }
        $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $this->request('identity-users', []));
    }

    public function test_a_hashed_and_a_plain_password_verify(): void
    {
        $this->serve();
        $verified = [200, ['ok' => true, 'outcome' => 'verified', 'code' => null, 'retryable' => false, 'message' => 'Usuario verificado.', 'user' => self::ANA]];

        $this->assertSame($verified, $this->request('identity-verify', ['username' => 'aperez', 'password' => 'Clave 123']));
        // Cleaned as the sign-in screen cleans both.
        $this->assertSame($verified, $this->request('identity-verify', ['username' => " a'perez ", 'password' => "Cl'ave  123"]));
        $this->assertAnswer(200, ['outcome' => 'verified'], $this->request('identity-verify', ['username' => 'plano', 'password' => 'texto ñ']));
        $this->assertSame('texto ñ', $this->con?->query('SELECT pass_usu FROM usuarios WHERE id_usu = 12')->fetch_column(), 'the plain password is not changed');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function wrongCredentials(): iterable
    {
        yield 'another password' => ['aperez', 'otra'];
        yield 'the stored hash typed as the password' => ['aperez', hash('sha256', 'Clave 123')];
        yield 'nobody' => ['nadie', 'Clave 123'];
        yield 'a name the table cannot hold' => ['😀', 'Clave 123'];
        yield 'a name in an alphabet the table cannot hold' => ['漢字', 'Clave 123'];
        yield 'inactive' => ['caja', 'Clave 123'];
        yield 'deleted role' => ['sinrol', 'Clave 123'];
        yield 'the support account' => ['ideal', 'Clave 123'];
        yield 'a password that is cleaned to nothing' => ['vacia', "'"];
        yield 'a password that is cleaned to nothing, against the hash of nothing' => ['vaciada', "'"];
        yield 'an injection' => ["aperez' OR '1'='1", "' OR '1'='1"];
    }

    #[DataProvider('wrongCredentials')]
    public function test_everything_else_gets_the_same_answer(string $username, string $password): void
    {
        $this->serve();
        $this->con?->query("INSERT INTO usuarios VALUES (20, 'Vacía', '5', 'vacia', '', 3, '1', '', ''), (21, 'Vaciada', '6', 'vaciada', SHA2('', 256), 3, '1', '', '')");

        $this->assertSame([200, self::NOT_VERIFIED], $this->request('identity-verify', ['username' => $username, 'password' => $password]));
    }

    public function test_a_missing_or_long_field_is_refused(): void
    {
        $this->serve();

        foreach ([
            ['username' => 'aperez'],
            ['password' => 'x'],
            ['username' => '', 'password' => 'x'],
            ['username' => 'aperez', 'password' => ['x']],
            ['username' => 'aperez', 'password' => str_repeat('ñ', 256)],
        ] as $body) {
            $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $this->request('identity-verify', $body));
        }
        $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $this->request('identity-verify'));
    }

    public function test_only_the_secret_of_the_entitys_client_is_accepted(): void
    {
        $this->serve(['IDENTITY_MODE' => 'idp']);

        foreach (['identity-users' => null, 'identity-verify' => ['username' => 'aperez', 'password' => 'Clave 123']] as $endpoint => $body) {
            $this->assertSame(200, $this->request($endpoint, $body)[0]);
            $this->assertAnswer(401, ['code' => 'config.token_missing'], $this->call($endpoint, $body, token: null));
            $this->assertAnswer(403, ['code' => 'config.token_invalid', 'message' => 'El token no es el de esta entidad.'], $this->call($endpoint, $body, token: self::TOKEN));
        }
        $this->assertAnswer(403, ['code' => 'config.token_invalid'], $this->call('health', token: self::SECRET));
    }

    public function test_without_a_client_nobody_is_accepted(): void
    {
        $this->serve(['IDENTITY_CLIENT_SECRET' => '']);

        $this->assertAnswer(403, ['code' => 'config.token_invalid', 'message' => 'Financiero no tiene configurado el ingreso con IDEAL.10.'], $this->request('identity-users'));
    }

    /**
     * @return array{0: int, 1: array<mixed>}
     */
    private function request(string $endpoint, mixed $body = null): array
    {
        return $this->call($endpoint, $body, self::SECRET);
    }

    /**
     * @param  array<string, string>  $environment
     */
    private function serve(array $environment = []): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE usuarios (id_usu INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nom_usu VARCHAR(100) NOT NULL, cc_usu VARCHAR(20) NOT NULL, usu_usu VARCHAR(50) NOT NULL UNIQUE, pass_usu VARCHAR(200) NOT NULL, id_rol INT NOT NULL, est_usu VARCHAR(1) NOT NULL, foto_usu VARCHAR(100) NOT NULL, correo VARCHAR(200) NOT NULL) DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci');
        $con->query('CREATE TABLE roles (id_rol INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nom_rol VARCHAR(100) NOT NULL) DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci');
        $con->query("INSERT INTO roles VALUES (1, 'ADMINISTRADOR'), (3, 'CONTADOR')");
        $hash = hash('sha256', 'Clave 123');
        $con->query("INSERT INTO usuarios VALUES
            (1, 'IDEAL 10', '900633164', 'ideal', '{$hash}', 1, '1', '', ''),
            (7, 'Ana pérez', ' 52.123.456 ', 'APEREZ', '{$hash}', 3, '1', 'ana.png', 'ana@acme.gov.co'),
            (9, 'Caja', '0', 'CAJA', '{$hash}', 3, '2', '', ' '),
            (11, 'Sin rol', '77', 'sinrol', '{$hash}', 40, '1', '', ''),
            (12, 'Plano', '88', 'plano', 'texto ñ', 3, '1', '', '')");
        $this->serveScripts([...self::CLIENT, ...$environment]);
    }
}
