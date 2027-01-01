<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\CentralMigrator;
use App\TenantAmsTokens;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * What AmsEndpoint checks and answers for every api/*.php script: the token,
 * the method, the body, the tenant, the failures it cannot name and the log.
 */
final class AmsEndpointTest extends TestCase
{
    use ServesApiScripts;
    use ThrowawayDatabase;

    private const string TENANT_ID = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private const string HOST = 'Host: demo.example.com';

    public function test_a_request_without_the_entitys_token_is_refused(): void
    {
        $this->serve();

        $this->assertSame([401, $this->failure('config.token_missing', 'La solicitud llegó sin token.')], $this->call('health', token: null));
        $this->assertSame([403, $this->failure('config.token_invalid', 'El token no es el de esta entidad.')], $this->call('health', token: 'wrong'));
    }

    public function test_the_method_and_the_body_are_checked_before_the_handler(): void
    {
        $this->serve();

        $this->assertSame(
            [422, $this->failure('data.payload_invalid', 'Este servicio se llama con POST.')],
            $this->call('property-tax-liquidations'),
        );
        $this->assertSame(
            [422, $this->failure('data.payload_invalid', 'Este servicio se llama con GET.')],
            $this->call('health', []),
        );
        $this->assertSame(
            [422, $this->failure('data.payload_invalid', 'El cuerpo de la solicitud debe ser un objeto JSON.')],
            $this->call('property-tax-liquidations', '"one"'),
        );
        $this->assertSame(
            [422, $this->failure('data.payload_invalid', 'Este mensaje no admite simulación.')],
            $this->call('property-tax-liquidations', [], headers: ['X-Bridge-Dry-Run: 1']),
        );
    }

    public function test_a_payload_without_a_payer_has_its_own_code(): void
    {
        $this->serve();

        $this->assertSame(
            [422, $this->failure('data.payer_missing', 'El predio no tiene propietario principal.')],
            $this->call('property-tax-liquidations', ['consecutive' => 1, 'cadastral_code' => '0101']),
        );
    }

    public function test_an_unexpected_failure_says_nothing_of_it_and_logs_it_with_the_correlation_id(): void
    {
        $this->serverLog = (string) tempnam(sys_get_temp_dir(), 'ams-log-');
        $this->serve();

        $answer = $this->call('cash-receipt?receipt=1', headers: ['X-Correlation-Id: 01JGF0000000000000000000CR', 'X-Bridge-Contract: 1']);

        $this->assertSame([500, $this->failure('temporary.internal', 'Error inesperado.', true)], $answer);
        $log = (string) file_get_contents($this->serverLog);
        $this->assertStringContainsString('[ams-bridge] cash-receipt correlation=01JGF0000000000000000000CR key=- 500 temporary.internal', $log);
        $this->assertStringContainsString('tesoreciboscaja', $log);
    }

    public function test_an_unreachable_database_is_tried_again_and_health_says_so(): void
    {
        $this->throwawayDatabase();
        $this->serveScripts(['DB_PORT' => '1']);

        $this->assertSame(
            [503, $this->failure('temporary.database_unavailable', 'La base de datos no está disponible.', true)],
            $this->call('cash-receipt?receipt=1'),
        );
        // The ones that read through the query builder.
        $this->assertAnswer(503, ['code' => 'temporary.database_unavailable'], $this->call('open-years'));
        $this->assertAnswer(503, ['code' => 'temporary.database_unavailable'], $this->call('payroll-approvals?fiscal_year=2026&month=12'));
        $this->assertAnswer(503, ['code' => 'temporary.database_unavailable'], $this->call('bridge-records?kind=bookings'));
        $this->assertAnswer(200, [
            'ok' => true, 'status' => 'ok', 'database' => false, 'code' => null,
            'message' => 'La base de datos no está disponible.',
            'accounts' => ['missing' => []], 'period' => ['open_today' => false],
        ], $this->call('health'));
    }

    public function test_a_php_warning_does_not_reach_the_answer(): void
    {
        $this->serve();

        // "Array to string conversion".
        $this->assertSame([200, []], $this->call('terceros-search?q[]=ana'));
    }

    public function test_why_the_database_cannot_be_reached_is_logged_and_not_answered(): void
    {
        $this->throwawayDatabase();
        $this->serverLog = (string) tempnam(sys_get_temp_dir(), 'ams-log-');
        $this->serveScripts(['DB_PASSWORD' => 'not-the-password']);

        foreach (['cash-receipt?receipt=1', 'health'] as $endpoint) {
            file_put_contents($this->serverLog, '');
            $this->assertStringNotContainsString('Access denied', (string) json_encode($this->call($endpoint)));
            $this->assertStringContainsString('Access denied', (string) file_get_contents($this->serverLog), $endpoint);
        }
    }

    /**
     * A script outside AmsEndpoint would answer without the token check or
     * the envelope; the name it gives is the one in the log.
     */
    public function test_every_script_runs_in_the_endpoint_under_its_own_name(): void
    {
        $scripts = glob(dirname(__DIR__, 3).'/api/*.php') ?: [];
        $this->assertNotSame([], $scripts);

        foreach ($scripts as $script) {
            $name = basename($script, '.php');
            $this->assertMatchesRegularExpression("/^AmsEndpoint::(get|post)\\('{$name}', /m", (string) file_get_contents($script), $name);
        }
    }

    public function test_a_service_that_does_not_exist_answers_json(): void
    {
        $this->serve();

        $this->assertSame(
            [404, $this->failure('config.endpoint_missing', 'Financiero no tiene este servicio.')],
            $this->requestPath('/index.php?url=api/open-years-of-nobody'),
        );
    }

    public function test_an_unknown_tenant_is_a_configuration_failure(): void
    {
        $this->centralDatabase();
        $this->serveScripts(['TENANCY_ENABLED' => 'true']);

        $this->assertSame(
            [404, $this->failure('config.tenant_unknown', 'Financiero no reconoce esta entidad.')],
            $this->call('health', headers: ['Host: nobody.example.com']),
        );
    }

    public function test_a_rotated_inbound_token_is_accepted_until_its_hours_run_out(): void
    {
        $central = $this->centralDatabase();
        $tokens = new TenantAmsTokens($central);
        $tokens->save(self::TENANT_ID, ['ams_inbound_token' => 'first-token']);
        $this->serveScripts(['TENANCY_ENABLED' => 'true']);
        $status = fn (string $token): int => $this->call('health', token: $token, headers: [self::HOST])[0];
        $this->assertSame([200, 403], [$status('first-token'), $status('second-token')]);

        $tokens->save(self::TENANT_ID, ['ams_inbound_token' => 'second-token']);

        $this->assertSame([200, 200, 403], [$status('second-token'), $status('first-token'), $status(self::TOKEN)]);

        // Saving the same token again keeps the one it replaced.
        $tokens->save(self::TENANT_ID, ['ams_inbound_token' => 'second-token']);
        $this->assertSame(200, $status('first-token'));

        $central->exec('UPDATE tenants SET ams_inbound_token_previous_until = UTC_TIMESTAMP() - INTERVAL 1 MINUTE');

        $this->assertSame([200, 403], [$status('second-token'), $status('first-token')]);
    }

    public function test_tokens_are_saved_in_a_central_database_that_was_not_migrated_yet(): void
    {
        $central = $this->centralDatabase();
        (require dirname(__DIR__, 3).'/Database/Central/2026_12_31_000000_add_previous_ams_inbound_token_to_tenants_table.php')->down($central);
        $tokens = new TenantAmsTokens($central);

        $tokens->save(self::TENANT_ID, ['ams_inbound_token' => 'first-token']);
        $tokens->save(self::TENANT_ID, ['ams_inbound_token' => 'second-token']);
        $this->serveScripts(['TENANCY_ENABLED' => 'true']);

        $this->assertSame(200, $this->call('health', token: 'second-token', headers: [self::HOST])[0]);
        $this->assertSame(403, $this->call('health', token: 'first-token', headers: [self::HOST])[0]);
    }

    private function serve(): void
    {
        $this->throwawayDatabase();
        $this->serveScripts();
    }

    /**
     * The throwaway database migrated as the central DB, with tenant "demo"
     * whose own database it is too.
     */
    private function centralDatabase(): PDO
    {
        $this->throwawayDatabase();
        $host = (string) getenv('PROPERTY_TAX_TEST_DB_HOST');
        $port = (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306);
        $user = (string) getenv('PROPERTY_TAX_TEST_DB_USER');
        $password = (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD');
        $central = new PDO("mysql:host={$host};port={$port};dbname={$this->database};charset=utf8mb4", $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        (new CentralMigrator($central, dirname(__DIR__, 3).'/Database/Central'))->migrate();
        $central->prepare("INSERT INTO tenants (id, name, domain, db_host, db_port, db_database, db_username, db_password) VALUES (?, 'Demo', 'demo', ?, ?, ?, ?, ?)")
            ->execute([self::TENANT_ID, $host, $port, $this->database, $user, $password]);

        return $central;
    }

    /**
     * @return array<string, mixed>
     */
    private function failure(string $code, string $message, bool $retryable = false): array
    {
        return ['ok' => false, 'outcome' => null, 'code' => $code, 'retryable' => $retryable, 'message' => $message, 'error' => $message];
    }
}
