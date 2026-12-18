<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Cdp;

use App\Providers\DatabaseServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use LogicException;
use Modules\Presupuesto\Cdp\ConsecutivoCdp;
use PHPUnit\Framework\TestCase;

final class ConsecutivoCdpTest extends TestCase
{
    use CdpBasicoDatabase;

    public function test_it_reserves_the_highest_create_number_of_the_year_plus_one(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 41]);
        $this->seedCdpHeader(['consvigencia' => 90, 'tipo_mov' => '401']);
        $this->seedCdpHeader(['consvigencia' => 77, 'vigencia' => 2025]);

        $numbers = $this->db->transaction(fn (): array => [
            (new ConsecutivoCdp($this->db))->reserve('2026'),
            (new ConsecutivoCdp($this->db))->reserve('2024'),
        ]);

        $this->assertSame([42, 1], $numbers);
    }

    public function test_it_needs_a_transaction_so_the_lock_lasts_until_the_insert(): void
    {
        $this->cdpDatabase();

        $this->expectException(LogicException::class);

        (new ConsecutivoCdp($this->db))->reserve('2026');
    }

    public function test_a_second_save_waits_for_the_first_and_then_takes_the_next_number(): void
    {
        $this->cdpDatabase();
        $this->seedCdpHeader(['consvigencia' => 41]);
        $other = $this->secondUser();
        $other->statement('SET SESSION innodb_lock_wait_timeout = 1');

        $this->db->beginTransaction();
        $this->assertSame(42, (new ConsecutivoCdp($this->db))->reserve('2026'));

        $other->beginTransaction();
        try {
            (new ConsecutivoCdp($other))->reserve('2026');
            $this->fail('The second save read the number while the first one held it.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
        } finally {
            $other->rollBack();
        }

        $this->seedCdpHeader(['consvigencia' => 42]);
        $this->db->commit();

        $this->assertSame(43, $other->transaction(fn (): int => (new ConsecutivoCdp($other))->reserve('2026')));
        $other->disconnect();
    }

    /**
     * A connection of its own to the throwaway database, as another user's
     * request would have: throwawayConnection() hands back the same one.
     */
    private function secondUser(): Connection
    {
        $capsule = new Capsule(new Container());
        $capsule->addConnection(DatabaseServiceProvider::connectionConfig([
            'host' => (string) getenv('PROPERTY_TAX_TEST_DB_HOST'),
            'port' => (int) (getenv('PROPERTY_TAX_TEST_DB_PORT') ?: 3306),
            'database' => (string) $this->database,
            'username' => (string) getenv('PROPERTY_TAX_TEST_DB_USER'),
            'password' => (string) getenv('PROPERTY_TAX_TEST_DB_PASSWORD'),
        ]), 'second');

        return $capsule->getConnection('second');
    }
}
