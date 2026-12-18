<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use App\Providers\DatabaseServiceProvider;
use Illuminate\Container\Container;
use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use Modules\Planeacion\Agenda\AgendaCatalog;
use Modules\Planeacion\Agenda\Evento;
use Modules\Planeacion\Agenda\EventoRepository;
use Modules\Planeacion\Agenda\Recordatorio;
use Modules\Planeacion\Agenda\RecordatorioRepository;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The agenda repositories against a uniquely named database, created on the
 * MariaDB/MySQL server of TEST_DB_HOST (_PORT, _USER, _PASSWORD) and dropped
 * after each test. Skipped when TEST_DB_HOST is not set.
 */
final class AgendaRepositoriesDatabaseTest extends TestCase
{
    private ?mysqli $connection = null;

    private ?string $database = null;

    private ?Capsule $capsule = null;

    protected function setUp(): void
    {
        $host = getenv('TEST_DB_HOST');
        if ($host === false || $host === '') {
            $this->markTestSkipped('TEST_DB_HOST is not set.');
        }

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, (string) getenv('TEST_DB_USER'), (string) getenv('TEST_DB_PASSWORD'), '', (int) (getenv('TEST_DB_PORT') ?: 3306));
        $this->connection->set_charset('utf8');
        $this->database = 'agenda_test_'.bin2hex(random_bytes(6));
        $this->connection->query("CREATE DATABASE `{$this->database}`");
        $this->connection->select_db($this->database);

        $this->connection->query(
            'CREATE TABLE agenda (
                usremitente VARCHAR(20) NOT NULL, usrecibe VARCHAR(20) NOT NULL, fechaevento DATE NOT NULL,
                horainicial TIME NOT NULL, horafinal TIME NOT NULL, evento VARCHAR(5) NOT NULL, descripcion VARCHAR(200) NOT NULL,
                prioridad VARCHAR(5) NOT NULL, tiempoalerta VARCHAR(10) NOT NULL, frecuencia VARCHAR(10) NOT NULL,
                fechaverificacion VARCHAR(20) NOT NULL, estado VARCHAR(1) NOT NULL
            )'
        );
        $this->connection->query(
            'CREATE TABLE alertasdiarias (
                codigo INT NOT NULL, usuario VARCHAR(20) NOT NULL, fechaevento DATE NOT NULL, fechainicio DATETIME NOT NULL,
                frecuencia VARCHAR(10) NOT NULL, descripcion VARCHAR(200) NOT NULL, fechaverificacion VARCHAR(20) NOT NULL,
                estado VARCHAR(1) NOT NULL
            )'
        );
        $this->connection->query(
            'CREATE TABLE dominios (
                nombre_dominio VARCHAR(50) NOT NULL, valor_inicial VARCHAR(20) NOT NULL, valor_final VARCHAR(20) NULL,
                descripcion_valor VARCHAR(100) NOT NULL
            )'
        );
    }

    protected function tearDown(): void
    {
        $this->capsule?->getDatabaseManager()->disconnect('tenant');
        $this->capsule = null;
        if ($this->connection !== null && $this->database !== null) {
            $this->connection->query("DROP DATABASE `{$this->database}`");
            $this->connection->close();
        }

        $this->connection = null;
        $this->database = null;
    }

    /**
     * The test database through illuminate/database, configured as the
     * tenant connection is.
     */
    private function db(): Connection
    {
        if ($this->capsule !== null) {
            return $this->capsule->getConnection('tenant');
        }

        DatabaseServiceProvider::bindParametersAsStrings();
        $capsule = new Capsule(new Container());
        $capsule->addConnection(DatabaseServiceProvider::connectionConfig([
            'host' => (string) getenv('TEST_DB_HOST'),
            'port' => (int) (getenv('TEST_DB_PORT') ?: 3306),
            'database' => (string) $this->database,
            'username' => (string) getenv('TEST_DB_USER'),
            'password' => (string) getenv('TEST_DB_PASSWORD'),
        ]), 'tenant');
        $this->capsule = $capsule;

        return $capsule->getConnection('tenant');
    }

    private static function event(string $date, string $start, string $end, string $description = 'Comité'): Evento
    {
        return new Evento($date, $start, $end, '2', '1', $description, 0, 5, '00:30');
    }

    public function test_events_are_created_found_listed_updated_and_deleted_per_user(): void
    {
        $events = new EventoRepository($this->db());
        $events->create('100', self::event('2026-11-17', '10:00:00', '11:00:00'));
        $events->create('100', self::event('2026-11-17', '08:00:00', '09:00:00'));
        $events->create('200', self::event('2026-11-17', '08:00:00', '09:00:00', 'Otro usuario'));

        $this->assertEquals(self::event('2026-11-17', '08:00:00', '09:00:00'), $events->find('100', '2026-11-17', '08:00:00'));
        $this->assertNull($events->find('100', '2026-11-18', '08:00:00'));
        $this->assertSame(['08:00:00', '10:00:00'], array_map(fn (Evento $event): string => $event->startTime, $events->on('100', '2026-11-17')));

        $events->update('100', '2026-11-17', '08:00:00', self::event('2026-11-20', '14:00:00', '15:00:00', 'Movido'));
        $this->assertNull($events->find('100', '2026-11-17', '08:00:00'));
        $this->assertSame('Movido', $events->find('100', '2026-11-20', '14:00:00')?->description);

        $events->delete('100', '2026-11-20', '14:00:00');
        $this->assertNull($events->find('100', '2026-11-20', '14:00:00'));
        $this->assertSame('Otro usuario', $events->find('200', '2026-11-17', '08:00:00')?->description);
    }

    public function test_counts_upcoming_and_dates_with_events(): void
    {
        $events = new EventoRepository($this->db());
        $events->create('100', self::event('2026-11-10', '08:00:00', '09:00:00'));
        $events->create('100', self::event('2026-11-17', '09:00:00', '10:00:00'));
        $events->create('100', self::event('2026-11-20', '08:00:00', '09:00:00'));
        $events->create('100', self::event('2026-11-17', '07:00:00', '08:00:00'));
        $this->connection->query("UPDATE agenda SET estado = 'C' WHERE fechaevento = '2026-11-20'");

        $this->assertSame(['total' => 4, 'overdue' => 1, 'pending' => 2], $events->counts('100', '2026-11-17'));
        $this->assertSame(
            [['2026-11-17', '07:00:00'], ['2026-11-17', '09:00:00']],
            array_map(fn (Evento $event): array => [$event->date, $event->startTime], $events->upcoming('100', '2026-11-17')),
        );

        $dates = $events->datesWithEvents('100', '2026-11-01', '2026-11-17');
        sort($dates);
        $this->assertSame(['2026-11-10', '2026-11-17'], $dates);
    }

    public function test_reminders_get_the_next_code_and_show_up_while_active(): void
    {
        $this->connection->query("INSERT INTO alertasdiarias VALUES (41, '200', '2026-12-01', '2026-11-01 08:00:00', '01:00', 'Otro', '', 'A')");
        $reminders = new RecordatorioRepository($this->db());

        $id = $reminders->create('100', new Recordatorio('2026-11-30', '2026-11-20', 9, '01:00', 'Pagar la nómina'));
        $this->assertSame('42', $id);
        $this->assertEquals(new Recordatorio('2026-11-30', '2026-11-20', 9, '01:00', 'Pagar la nómina', '42'), $reminders->find('100', $id));
        $this->assertNull($reminders->find('200', $id));

        $this->assertSame([], $reminders->activeOn('100', '2026-11-19'));
        $this->assertSame(['42'], array_map(fn (Recordatorio $reminder): ?string => $reminder->id, $reminders->activeOn('100', '2026-11-20')));
        $this->assertSame([], $reminders->activeOn('100', '2026-12-01'));

        $reminders->update('100', $id, new Recordatorio('2026-12-05', '2026-12-01', 17, '00:15', 'Pagar la prima'));
        $this->assertEquals(new Recordatorio('2026-12-05', '2026-12-01', 17, '00:15', 'Pagar la prima', '42'), $reminders->find('100', $id));
    }

    public function test_the_catalog_reads_types_and_priorities_from_dominios(): void
    {
        $this->connection->query(
            "INSERT INTO dominios VALUES
                ('TIPO_EVENTO_AG', '10', NULL, 'Capacitación'), ('TIPO_EVENTO_AG', '2', NULL, 'Reunión'),
                ('PRIORIDAD_EVENTOS_AG', '1', '#dc3545', 'Alta'), ('OTRO', '1', NULL, 'Ignorado')"
        );
        $catalog = new AgendaCatalog($this->db());

        $this->assertSame(['2', '10'], array_map(strval(...), array_keys($catalog->eventTypes())));
        $this->assertSame('Reunión', $catalog->eventTypes()['2']->label);
        $this->assertSame('#dc3545', $catalog->priorities()['1']->color);
        $this->assertSame('', $catalog->eventTypes()['10']->color);
    }
}
