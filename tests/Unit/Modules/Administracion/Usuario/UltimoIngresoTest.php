<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Usuario;

use App\Storage;
use App\Storage\Disk;
use App\Storage\Zone;
use Modules\Administracion\Usuario\UltimoIngreso;
use PHPUnit\Framework\TestCase;

final class UltimoIngresoTest extends TestCase
{
    private const string TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private Disk $logs;

    protected function setUp(): void
    {
        Storage::fake();
        $this->logs = Storage::forTenant(self::TENANT, Zone::Private);
    }

    public function test_it_is_the_last_login_of_the_most_recent_day(): void
    {
        $this->login('ANA', '251231', '23:59:59');
        $this->login('ANA', '261230', '08:07:11');
        $this->login('ANA', '261230', '14:20:05');
        $this->login('ANA', '261229', '18:00:00');

        $this->assertSame('2026-12-30 14:20:05', $this->last('Ana'));
    }

    public function test_only_the_logins_of_that_username_count(): void
    {
        $this->login('ANA1', '261230', '08:00:00');
        $this->login('ANAMARIA', '261230', '09:00:00');
        $this->login('ANA', '261201', '10:00:00');
        $this->login('ANA', '261202', '11:00:00', 'OTRA ACCION');

        $this->assertSame('2026-12-01 10:00:00', $this->last('ana'));
        $this->login('ANA RUIZ', '261215', '07:30:00');
        $this->assertSame('2026-12-15 07:30:00', $this->last('ANA RUIZ'), 'El nombre del archivo va sin espacios.');
    }

    public function test_it_says_nothing_without_logins(): void
    {
        $this->assertSame('', $this->last('ANA'), 'Sin la carpeta.');
        $this->login('BETO', '261230', '08:00:00');
        $this->assertSame(['', ''], [$this->last('ANA'), $this->last('')]);
    }

    private function last(string $username): string
    {
        return (new UltimoIngreso($this->logs))->of($username);
    }

    /**
     * La línea que escribe setLog().
     */
    private function login(string $username, string $day, string $time, string $action = 'USUARIO INICIA SESION EN EL SISTEMA'): void
    {
        $line = str_pad($time, 10).'<->PRI<->V<->'.str_pad($username, 15).'<->'.str_pad($action, 50).'<->10.0.0.1';
        $this->logs->append('logs/'.str_replace(' ', '', "log{$username}{$day}").'.TXT', $line."\r\n");
    }
}
