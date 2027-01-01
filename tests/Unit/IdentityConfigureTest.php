<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\CentralMigrator;
use App\Identity\IdentityMode;
use App\TenantIdentityClient;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Identity\Oidc\ServesIssuer;

/**
 * The `identity-configure` CLI, run as a process. With TENANCY_ENABLED=true
 * it writes the SSO client and the mode into the tenant's central registry row (a
 * throwaway database). With tenancy off it writes `.env` next to the script,
 * so those cases run a copy of the script in a temporary directory (with
 * `vendor` linked) instead of touching the checkout's `.env`.
 */
final class IdentityConfigureTest extends TestCase
{
    use ServesIssuer;
    use ThrowawayDatabase;

    private const string TENANT_ID = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private const string OTHER_ID = '01JBCD2V8Q4R7S9T1W3X5Y7Z9B';

    /** Nobody listens there. */
    private const string UNREACHABLE = 'http://127.0.0.1:1';

    private const array CLIENT = [
        '--client-id=client-7',
        '--client-secret=s3cret-value',
        '--redirect-uri=https://demo.example.com/identity/callback',
        '--entity-id=01JENTITY00000000000000000',
    ];

    public function test_tenancy_on_writes_the_client_into_the_tenants_row(): void
    {
        $central = $this->centralDatabase();

        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), ['--tenant=demo', ...self::CLIENT], $this->tenancyEnvironment());

        $this->assertSame(0, $code, $errors);
        $this->assertSame([
            'identity_client_id' => 'client-7',
            'identity_client_secret' => 's3cret-value',
            'identity_redirect_uri' => 'https://demo.example.com/identity/callback',
            'identity_entity_id' => '01JENTITY00000000000000000',
        ], (new TenantIdentityClient($central))->find(self::TENANT_ID));
        $this->assertStringContainsString('of tenant demo ('.self::TENANT_ID.') in the central registry; .env was not changed.', $output);
        $this->assertStringContainsString('identity_client_id=client-7', $output);
        $this->assertStringNotContainsString('s3cret-value', $output.$errors);
    }

    public function test_tenancy_on_refuses_to_run_without_a_tenant(): void
    {
        $central = $this->centralDatabase();

        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), self::CLIENT, $this->tenancyEnvironment());

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('Missing: --tenant', $errors);
        $this->assertNull((new TenantIdentityClient($central))->find(self::TENANT_ID)['identity_client_id']);
    }

    public function test_tenancy_on_requires_every_client_setting(): void
    {
        $central = $this->centralDatabase();

        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), ['--tenant=demo', '--client-id=client-7'], $this->tenancyEnvironment());

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('Missing: --client-secret, --redirect-uri, --entity-id', $errors);
        $this->assertNull((new TenantIdentityClient($central))->find(self::TENANT_ID)['identity_client_id']);
    }

    public function test_an_unknown_tenant_is_refused(): void
    {
        $this->centralDatabase();

        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), ['--tenant=other', ...self::CLIENT], $this->tenancyEnvironment());

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('No tenant with domain other.', $errors);
    }

    public function test_tenancy_off_writes_the_four_keys_to_env_keeping_the_other_lines(): void
    {
        $directory = self::scriptCopy();
        file_put_contents("{$directory}/.env", "AMS_TOKEN=1|abc\nIDENTITY_ISSUER=https://accounts.test\nIDENTITY_CLIENT_ID=old-client\n");

        try {
            [$code, $output, $errors] = self::runIdentityConfigure("{$directory}/identity-configure", self::CLIENT, ['TENANCY_ENABLED' => 'false']);
            $env = (string) file_get_contents("{$directory}/.env");
        } finally {
            self::removeScriptCopy($directory);
        }

        $this->assertSame(0, $code, $errors);
        $this->assertSame(
            "AMS_TOKEN=1|abc\nIDENTITY_ISSUER=https://accounts.test\nIDENTITY_CLIENT_ID=client-7\n"
            ."IDENTITY_CLIENT_SECRET=s3cret-value\nIDENTITY_REDIRECT_URI=https://demo.example.com/identity/callback\nIDENTITY_ENTITY_ID=01JENTITY00000000000000000\n",
            $env,
        );
        $this->assertStringContainsString('Wrote IDENTITY_CLIENT_ID, IDENTITY_CLIENT_SECRET, IDENTITY_REDIRECT_URI, IDENTITY_ENTITY_ID to', $output);
        $this->assertStringContainsString('IDENTITY_CLIENT_ID=client-7', $output);
        $this->assertStringNotContainsString('s3cret-value', $output.$errors);
    }

    public function test_tenancy_off_creates_env_when_there_is_none(): void
    {
        $directory = self::scriptCopy();

        try {
            [$code, $output] = self::runIdentityConfigure("{$directory}/identity-configure", ['--tenant=demo', ...self::CLIENT], ['TENANCY_ENABLED' => 'false']);
            $env = (string) file_get_contents("{$directory}/.env");
        } finally {
            self::removeScriptCopy($directory);
        }

        $this->assertSame(0, $code);
        $this->assertStringStartsWith("IDENTITY_CLIENT_ID=client-7\nIDENTITY_CLIENT_SECRET=s3cret-value\n", $env);
        $this->assertStringContainsString('Ignored --tenant', $output);
    }

    public function test_tenancy_off_still_asks_for_every_client_setting(): void
    {
        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), ['--client-secret=x'], ['TENANCY_ENABLED' => 'false']);

        $this->assertSame(1, $code);
        $this->assertSame('', $output);
        $this->assertStringContainsString('Missing: --client-id, --redirect-uri, --entity-id', $errors);
        $this->assertStringNotContainsString('--tenant', $errors);
    }

    public function test_the_secret_can_come_from_standard_input_and_is_not_printed(): void
    {
        $central = $this->centralDatabase();
        $arguments = str_replace('s3cret-value', '-', ['--tenant=demo', ...self::CLIENT]);

        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), $arguments, $this->tenancyEnvironment(), "typed-secret\n");

        $this->assertSame(0, $code, $errors);
        $this->assertSame('typed-secret', (new TenantIdentityClient($central))->find(self::TENANT_ID)['identity_client_secret']);
        $this->assertStringNotContainsString('typed-secret', $output.$errors);
    }

    public function test_a_tenant_moves_to_ideal_10_after_the_check(): void
    {
        $settings = $this->tenantWithClient();
        $this->serveIssuer();

        [$code, $output, $errors] = $this->onTenancy(['--tenant=demo', '--check'], $this->issuerUrl);
        $this->assertSame([0, "demo: the sign-in through IDEAL.10 works (mode: default)\n"], [$code, $output], $errors);
        $this->assertNull($settings->mode(self::TENANT_ID));

        [$code, $output, $errors] = $this->onTenancy(['--tenant=demo', '--mode=idp'], $this->issuerUrl);
        $this->assertSame([0, "demo: default -> idp\n"], [$code, $output], $errors);
        $this->assertSame(IdentityMode::Idp, $settings->mode(self::TENANT_ID));
    }

    public function test_a_refused_switch_changes_nothing(): void
    {
        $settings = $this->tenantWithClient();

        [$code, $output, $errors] = $this->onTenancy(['--tenant=demo', '--mode=idp'], self::UNREACHABLE);

        $this->assertSame([1, ''], [$code, $output]);
        $this->assertStringStartsWith('demo: not changed: AMS issuer: GET http://127.0.0.1:1/.well-known/openid-configuration failed', $errors);
        $this->assertNull($settings->mode(self::TENANT_ID));
    }

    public function test_going_back_to_passwords_needs_neither_ams_nor_a_client(): void
    {
        $settings = new TenantIdentityClient($this->centralDatabase());
        $settings->saveMode(self::TENANT_ID, IdentityMode::Idp);

        foreach ([['--tenant=demo'], ['--all']] as $who) {
            $settings->saveMode(self::TENANT_ID, IdentityMode::Idp);

            [$code, $output, $errors] = $this->onTenancy([...$who, '--mode=legacy'], self::UNREACHABLE);

            $this->assertSame([0, "demo: idp -> legacy\n"], [$code, $output], $errors);
            $this->assertSame(IdentityMode::Legacy, $settings->mode(self::TENANT_ID));
        }
    }

    public function test_a_mode_nobody_knows_can_be_replaced(): void
    {
        $settings = new TenantIdentityClient($this->centralDatabase());
        $this->con?->query("UPDATE tenants SET identity_mode = 'ipd'");

        [$code, $output, $errors] = $this->onTenancy(['--tenant=demo', '--mode=legacy'], self::UNREACHABLE);

        $this->assertSame([0, "demo: ipd -> legacy\n"], [$code, $output], $errors);
        $this->assertSame(IdentityMode::Legacy, $settings->mode(self::TENANT_ID));
    }

    public function test_one_tenant_that_fails_does_not_stop_the_others(): void
    {
        $settings = $this->tenantWithClient();
        // "a-first" goes before, with the client of demo.
        $this->registerTenant(self::OTHER_ID, 'a-first');
        $settings->save(self::OTHER_ID, $settings->find(self::TENANT_ID));
        $this->serveIssuer();

        [$code, $output, $errors] = $this->onTenancy(['--all', '--mode=idp'], $this->issuerUrl);

        $this->assertSame([1, "demo: default -> idp\n"], [$code, $output]);
        $this->assertStringContainsString('a-first: not changed: The redirect URI https://demo.example.com/identity/callback is not of a-first', $errors);
        $this->assertSame([null, IdentityMode::Idp], [$settings->mode(self::OTHER_ID), $settings->mode(self::TENANT_ID)]);
    }

    public function test_default_is_checked_when_the_environment_says_idp(): void
    {
        $settings = $this->tenantWithClient();
        $settings->saveMode(self::TENANT_ID, IdentityMode::Legacy);

        [$code] = $this->onTenancy(['--tenant=demo', '--mode=default'], self::UNREACHABLE, ['IDENTITY_MODE' => 'idp']);
        $this->assertSame([1, IdentityMode::Legacy], [$code, $settings->mode(self::TENANT_ID)]);

        [$code] = $this->onTenancy(['--tenant=demo', '--mode=default'], self::UNREACHABLE, ['IDENTITY_MODE' => 'legacy']);
        $this->assertSame([0, null], [$code, $settings->mode(self::TENANT_ID)]);
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function wrongUses(): iterable
    {
        yield 'another mode' => [['--tenant=demo', '--mode=oauth'], '--mode must be idp, legacy or default.'];
        yield 'nobody' => [['--mode=legacy'], 'name one tenant with --tenant'];
        yield 'one and all' => [['--mode=legacy', '--tenant=demo', '--all'], 'name one tenant with --tenant'];
        yield 'an unknown tenant' => [['--mode=legacy', '--tenant=other'], 'No tenant with domain other.'];
        yield 'a mode and a client' => [['--tenant=demo', '--mode=legacy', ...self::CLIENT], 'separate runs'];
        yield 'a mode and the check' => [['--tenant=demo', '--mode=legacy', '--check'], 'separate runs'];
    }

    /**
     * @param  list<string>  $arguments
     */
    #[DataProvider('wrongUses')]
    public function test_wrong_uses_change_nothing(array $arguments, string $message): void
    {
        $settings = new TenantIdentityClient($this->centralDatabase());

        [$code, $output, $errors] = $this->onTenancy($arguments, self::UNREACHABLE);

        $this->assertSame([1, ''], [$code, $output]);
        $this->assertStringContainsString($message, $errors);
        $this->assertNull($settings->mode(self::TENANT_ID));
    }

    public function test_tenancy_off_writes_the_mode_to_env_after_the_check(): void
    {
        $this->serveIssuer();
        $client = "IDENTITY_CLIENT_ID=client-7\nIDENTITY_CLIENT_SECRET=s3cret-value\nIDENTITY_REDIRECT_URI=https://demo.example.com/identity/callback\nIDENTITY_ENTITY_ID=01JENTITY00000000000000000\n";
        $variables = static fn (string $issuer): array => ['TENANCY_ENABLED' => 'false', 'IDENTITY_ISSUER' => $issuer, ...parse_ini_string($client, scanner_mode: INI_SCANNER_RAW)];

        foreach ([
            // mode, issuer, exit code, .env afterwards
            ['idp', self::UNREACHABLE, 1, "A=1\n"],
            ['idp', $this->issuerUrl, 0, "A=1\nIDENTITY_MODE=idp\n"],
            ['legacy', self::UNREACHABLE, 0, "A=1\nIDENTITY_MODE=legacy\n"],
            ['default', self::UNREACHABLE, 0, "A=1\nIDENTITY_MODE=\n"],
        ] as [$mode, $issuer, $expected, $env]) {
            $directory = self::scriptCopy();
            file_put_contents("{$directory}/.env", "A=1\n");
            try {
                [$code, , $errors] = self::runIdentityConfigure("{$directory}/identity-configure", ["--mode={$mode}"], $variables($issuer));
                $this->assertSame([$expected, $env], [$code, file_get_contents("{$directory}/.env")], $errors);
            } finally {
                self::removeScriptCopy($directory);
            }
        }
    }

    public function test_tenancy_off_says_where_to_change_a_mode_the_container_sets(): void
    {
        [$code, $output, $errors] = self::runIdentityConfigure(self::script(), ['--mode=legacy'], ['TENANCY_ENABLED' => 'false', 'IDENTITY_MODE' => 'idp']);

        $this->assertSame([1, ''], [$code, $output]);
        $this->assertStringContainsString('The container sets IDENTITY_MODE=idp', $errors);
        $this->assertStringContainsString('restart it: IDENTITY_MODE=legacy', $errors);
    }

    public function test_tenancy_off_says_what_to_set_when_env_cannot_be_written(): void
    {
        foreach ([[['--mode=legacy'], 'IDENTITY_MODE=legacy'], [self::CLIENT, 'IDENTITY_CLIENT_ID=client-7']] as [$arguments, $line]) {
            $directory = self::scriptCopy();
            // The tests may run as root, who can write any file but not a folder.
            mkdir("{$directory}/.env");
            try {
                [$code, $output, $errors] = self::runIdentityConfigure("{$directory}/identity-configure", $arguments, ['TENANCY_ENABLED' => 'false']);
            } finally {
                rmdir("{$directory}/.env");
                self::removeScriptCopy($directory);
            }

            $this->assertSame([1, ''], [$code, $output]);
            $this->assertStringContainsString('nothing was saved', $errors);
            $this->assertStringContainsString($line, $errors);
            $this->assertStringNotContainsString('s3cret-value', $errors);
        }
    }

    /**
     * Tenant "demo" with a client of its own.
     */
    private function tenantWithClient(): TenantIdentityClient
    {
        $settings = new TenantIdentityClient($this->centralDatabase());
        $settings->save(self::TENANT_ID, [
            'identity_client_id' => 'client-7',
            'identity_client_secret' => 's3cret-value',
            'identity_redirect_uri' => 'https://demo.example.com/identity/callback',
            'identity_entity_id' => '01JENTITY00000000000000000',
        ]);

        return $settings;
    }

    /**
     * @param  list<string>  $arguments
     * @param  array<string, string>  $environment
     * @return array{0: int, 1: string, 2: string}
     */
    private function onTenancy(array $arguments, string $issuer, array $environment = []): array
    {
        return self::runIdentityConfigure(self::script(), $arguments, [...$this->tenancyEnvironment(), 'IDENTITY_ISSUER' => $issuer, ...$environment]);
    }

    private static function script(): string
    {
        return dirname(__DIR__, 2).'/identity-configure';
    }

    /**
     * A temporary directory holding a copy of the script and a `vendor` link
     * to the checkout's, so the script's `__DIR__/.env` is the temporary one.
     */
    private static function scriptCopy(): string
    {
        $directory = sys_get_temp_dir().'/identity-configure-'.bin2hex(random_bytes(4));
        mkdir($directory);
        copy(self::script(), "{$directory}/identity-configure");
        symlink(dirname(__DIR__, 2).'/vendor', "{$directory}/vendor");

        return $directory;
    }

    /**
     * Removes the three entries scriptCopy() and the script create; the
     * `vendor` link is removed, never what it points to.
     */
    private static function removeScriptCopy(string $directory): void
    {
        foreach (['.env', 'identity-configure', 'vendor'] as $entry) {
            if (is_file("{$directory}/{$entry}") || is_link("{$directory}/{$entry}")) {
                unlink("{$directory}/{$entry}");
            }
        }
        rmdir($directory);
    }

    /**
     * The throwaway database migrated as the central DB, with tenant "demo".
     */
    private function centralDatabase(): PDO
    {
        $this->throwawayDatabase();
        $central = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', getenv('PROPERTY_TAX_TEST_DB_HOST'), (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306), $this->database),
            (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC],
        );
        (new CentralMigrator($central, dirname(__DIR__, 2).'/Database/Central'))->migrate();
        $this->registerTenant(self::TENANT_ID, 'demo');

        return $central;
    }

    private function registerTenant(string $id, string $domain): void
    {
        $this->con?->query("INSERT INTO tenants (id, name, domain, db_host, db_database, db_username, db_password) VALUES ('{$id}', '{$domain}', '{$domain}', 'localhost', 'db_{$domain}', 'user', 'secret')");
    }

    /**
     * @return array<string, string>
     */
    private function tenancyEnvironment(): array
    {
        return [
            'TENANCY_ENABLED' => 'true',
            'DB_HOST' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'DB_PORT' => (string) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
            'DB_DATABASE' => (string) $this->database,
            'DB_USERNAME' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'DB_PASSWORD' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
        ];
    }

    /**
     * Runs `php <script>` with only $environment (plus PATH) set.
     *
     * @param  list<string>  $arguments
     * @param  array<string, string>  $environment
     * @return array{0: int, 1: string, 2: string} exit code, stdout, stderr
     */
    private static function runIdentityConfigure(string $script, array $arguments, array $environment, string $input = ''): array
    {
        $process = proc_open(
            [PHP_BINARY, $script, ...$arguments],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            null,
            ['PATH' => (string) getenv('PATH'), ...$environment],
        );
        fwrite($pipes[0], $input);
        fclose($pipes[0]);
        $output = (string) stream_get_contents($pipes[1]);
        $errors = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        return [proc_close($process), $output, $errors];
    }
}
