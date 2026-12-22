<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Agenda;

use App\Query;
use DateTimeImmutable;
use DateTimeZone;
use Modules\Planeacion\Agenda\AgendaCatalog;
use Modules\Planeacion\Agenda\Aviso;
use Modules\Planeacion\Agenda\AvisoRecorder;
use Modules\Planeacion\Agenda\EstadoEvento;
use Modules\Planeacion\Agenda\Evento;
use Modules\Planeacion\Agenda\EventoRecorder;
use Modules\Planeacion\Agenda\EventoRepository;
use Modules\Planeacion\Agenda\EventoSearch;
use Modules\Planeacion\Agenda\InvalidAgendaInput;
use Modules\Planeacion\Agenda\Recordatorio;
use Modules\Planeacion\Agenda\RecordatorioRecorder;
use Modules\Planeacion\Agenda\RecordatorioRepository;
use mysqli;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

/**
 * The agenda against a throwaway database that starts with the legacy
 * tables and runs the real migration. In separate processes because the
 * migration takes the name of the legacy Mysql class.
 */
#[RunTestsInSeparateProcesses]
final class AgendaRepositoriesDatabaseTest extends TestCase
{
    use AgendaTables;

    private static function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable($time, new DateTimeZone('America/Bogota'));
    }

    private function events(): EventoRepository
    {
        return new EventoRepository($this->throwawayConnection());
    }

    private function recorder(mysqli $con): EventoRecorder
    {
        return new EventoRecorder($con, new AgendaCatalog($this->throwawayConnection()));
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    private function create(mysqli $con, array $changes = [], string $user = '100'): int
    {
        return $this->recorder($con)->create($user, EventoInputTest::parse($changes), self::auditContext());
    }

    /**
     * @return list<string> what $user is told at $time
     */
    private function notices(string $user, string $time): array
    {
        return array_map(
            fn (Aviso $notice): string => "{$notice->kind}: {$notice->title}",
            (new AvisoRecorder($this->throwawayConnection(), $this->events()))->take($user, self::at($time)),
        );
    }

    public function test_the_migration_keeps_the_old_events_and_reads_their_notice(): void
    {
        $con = $this->agendaDatabase();

        $this->assertSame([[60, null], [32 * 1440, '2016-01-01 08:00:00']], array_map(
            fn (array $row): array => [(int) $row['aviso_minutos'], $row['fechaverificacion']],
            Query::select($con, 'SELECT aviso_minutos, fechaverificacion FROM agenda ORDER BY id'),
        ));
    }

    public function test_a_new_event_is_saved_with_its_guests_and_audit(): void
    {
        $con = $this->agendaDatabase();
        $id = $this->create($con, ['description' => "Comité d'hacienda", 'guests' => '["200"]']);

        $event = $this->events()->find('100', $id);
        $this->assertSame(["Comité d'hacienda", 'Sala 2', 15, null, true], [$event->description, $event->place, $event->noticeMinutes, $event->series, $event->isOwn()]);
        $this->assertFalse($this->events()->find('200', $id)->isOwn());
        $this->assertNull($this->events()->find('300', $id));
        $this->assertSame([['document' => '200', 'name' => 'DIAZ LUIS']], array_map(fn (array $guest): array => ['document' => $guest['document'], 'name' => $guest['name']], $this->events()->guests($id)));
        $audit = self::lastAudit($con);
        $this->assertSame(['crear', (string) $id, ['200']], [$audit['accion'], $audit['consecutivo'], $audit['lineas']]);
        $this->assertContains('Tipo|Reunión', $audit['cabecera']);
        $this->assertContains('Aviso|15 minutos antes, cada 00:30', $audit['cabecera']);
    }

    public function test_only_the_owner_changes_it(): void
    {
        $con = $this->agendaDatabase();
        $id = $this->create($con, ['guests' => '["200"]']);
        $audits = self::auditCount($con);
        $recorder = $this->recorder($con);

        foreach (['200', '300'] as $other) {
            foreach ([
                fn () => $recorder->update($other, $id, EventoInputTest::parse(), false, self::auditContext()),
                fn () => $recorder->setDone($other, $id, true, self::auditContext()),
                fn () => $recorder->postpone($other, $id, '2026-12-01', '08:00:00', self::at('2026-11-01'), self::auditContext()),
                fn () => $recorder->delete($other, $id, false, self::auditContext()),
            ] as $write) {
                try {
                    $write();
                    $this->fail('Someone else changed it.');
                } catch (InvalidAgendaInput $e) {
                    $this->assertSame(EventoRecorder::NOT_YOURS, $e->getMessage());
                }
            }
        }
        $this->assertSame($audits, self::auditCount($con));
    }

    public function test_editing_audits_what_changed_and_asks_the_guests_again_only_if_it_moves(): void
    {
        $con = $this->agendaDatabase();
        $id = $this->create($con, ['guests' => '["200", "300"]']);
        $recorder = $this->recorder($con);
        $recorder->answer('200', $id, true, false, self::at('2026-11-01'), self::auditContext());
        $this->assertSame(['editar', ['Respuesta|Sin responder → Aceptó']], [self::lastAudit($con)['accion'], array_slice(self::lastAudit($con)['cabecera'], -1)]);

        $recorder->update('100', $id, EventoInputTest::parse(['place' => 'Sala 3', 'guests' => '["200"]']), false, self::auditContext());
        $this->assertContains('Lugar|Sala 2 → Sala 3', self::lastAudit($con)['cabecera']);
        $this->assertSame('aceptada', $this->events()->guests($id)[0]['answer']->value);
        $this->assertCount(1, $this->events()->guests($id));

        $recorder->update('100', $id, EventoInputTest::parse(['date' => '2026-11-18', 'guests' => '["200"]']), false, self::auditContext());
        $this->assertSame('pendiente', $this->events()->guests($id)[0]['answer']->value);
    }

    public function test_a_series_is_changed_and_deleted_from_one_event_on(): void
    {
        $con = $this->agendaDatabase();
        $first = $this->create($con, ['repeat' => 'semanal', 'repeat_until' => '2026-12-08', 'guests' => '["200"]']);
        $dates = fn (string $user): array => array_map(fn (Evento $event): string => $event->date.' '.$event->description, $this->events()->between($user, '2026-11-01', '2026-12-31'));
        $this->assertCount(4, $dates('200'));
        $second = $this->events()->between('100', '2026-11-24', '2026-11-24')[0];
        $this->assertSame($first, $second->series);

        $this->recorder($con)->update('100', $second->id, EventoInputTest::parse(['date' => '2026-11-25', 'description' => 'Movido', 'guests' => '["200"]']), true, self::auditContext());
        $this->assertSame(['2026-11-17 Comité de hacienda', '2026-11-25 Movido', '2026-12-02 Movido', '2026-12-09 Movido'], $dates('100'));

        $this->recorder($con)->delete('100', $this->events()->between('100', '2026-12-02', '2026-12-02')[0]->id, true, self::auditContext());
        $this->assertSame(['2026-11-17 Comité de hacienda', '2026-11-25 Movido'], $dates('200'));
        $this->assertSame('eliminar', self::lastAudit($con)['accion']);
        $this->assertContains('Alcance|Este y los siguientes (2 eventos)', self::lastAudit($con)['cabecera']);
    }

    public function test_done_reopened_and_postponed(): void
    {
        $con = $this->agendaDatabase();
        $id = $this->create($con);
        $recorder = $this->recorder($con);

        $recorder->setDone('100', $id, true, self::auditContext());
        $this->assertContains('Estado|Pendiente → Cumplido', self::lastAudit($con)['cabecera']);
        $this->assertFalse($this->events()->find('100', $id)->isPending);
        $recorder->setDone('100', $id, false, self::auditContext());

        $recorder->postpone('100', $id, '2026-11-19', '14:00:00', self::at('2026-11-17 10:00:00'), self::auditContext());
        $event = $this->events()->find('100', $id);
        $this->assertSame(['2026-11-19', '14:00:00', '15:30:00'], [$event->date, $event->startTime, $event->endTime]);

        foreach (['2026-11-17' => '09:00:00', '2026-11-20' => '23:30:00'] as $date => $time) {
            try {
                $recorder->postpone('100', $id, $date, $time, self::at('2026-11-17 10:00:00'), self::auditContext());
                $this->fail('It was postponed.');
            } catch (InvalidAgendaInput) {
                $this->assertSame('2026-11-19', $this->events()->find('100', $id)->date);
            }
        }
    }

    public function test_a_declined_event_leaves_the_agenda_and_one_that_ended_cannot_be_answered(): void
    {
        $con = $this->agendaDatabase();
        $id = $this->create($con, ['guests' => '["200"]']);
        $this->assertCount(1, $this->events()->invitations('200', self::at('2026-11-17 09:00:00')));

        $this->recorder($con)->answer('200', $id, false, false, self::at('2026-11-16'), self::auditContext());
        $this->assertSame([], $this->events()->between('200', '2026-11-01', '2026-11-30'));
        $this->assertCount(1, $this->events()->between('100', '2026-11-01', '2026-11-30'));

        $this->expectExceptionMessage('El evento ya pasó.');
        $this->recorder($con)->answer('200', $id, true, false, self::at('2026-11-17 09:30:00'), self::auditContext());
    }

    public function test_the_status_follows_the_hour_in_the_counts_the_home_and_the_search(): void
    {
        $con = $this->agendaDatabase();
        $this->create($con, ['description' => 'Mañana', 'date' => '2026-11-18', 'priority' => '2']);
        $this->create($con, ['description' => '100% listo', 'start_time' => '07:00', 'end_time' => '07:30']);
        $this->create($con, ['description' => 'Comité', 'guests' => '["200"]', 'type' => '3']);
        $names = fn (array $events): array => array_map(fn (Evento $event): string => $event->description, $events);
        $search = fn (string $user, array $filters): array => $names($this->events()->search($user, EventoSearch::fromInput($filters), self::at('2026-11-17 09:30:00'))['rows']);

        $this->assertSame(['Comité', 'Mañana'], $names($this->events()->upcoming('100', self::at('2026-11-17 09:29:59'))));
        $this->assertSame(['Mañana'], $names($this->events()->upcoming('100', self::at('2026-11-17 09:30:00'))));
        $this->assertSame(['pending' => 1, 'overdue' => 2], $this->events()->counts('100', self::at('2026-11-17 09:30:00')));
        $this->assertSame(['pending' => 0, 'overdue' => 0], $this->events()->counts('200', self::at('2026-11-17 09:30:00')));

        $this->assertSame(['Mañana', 'Comité', '100% listo'], $search('100', []));
        $this->assertSame(['Comité', '100% listo'], $search('100', ['status' => EstadoEvento::Overdue->value]));
        $this->assertSame(['Comité'], $search('200', ['status' => EstadoEvento::Done->value]));
        $this->assertSame(['100% listo'], $search('100', ['text' => '0%']));
        $this->assertSame(['Comité'], $search('100', ['type' => '3']));
        $this->assertSame(['Mañana'], $search('100', ['priority' => '2', 'from' => '2026-11-18', 'to' => '2026-11-18']));
        $this->assertSame([], $search('100', ['text' => "' OR 1=1 -- "]));
    }

    public function test_a_notice_is_given_once_and_again_with_its_frequency(): void
    {
        $con = $this->agendaDatabase();
        $id = $this->create($con, ['guests' => '["200"]', 'notice_every' => '00:15']);

        $this->assertSame([], $this->notices('100', '2026-11-17 07:44:59'));
        $this->assertSame(['evento: Comité de hacienda'], $this->notices('100', '2026-11-17 07:45:00'));
        $this->assertSame([], $this->notices('100', '2026-11-17 07:46:00'));
        $this->assertSame(['evento: Comité de hacienda'], $this->notices('100', '2026-11-17 08:00:00'));
        $this->assertSame([], $this->notices('100', '2026-11-17 09:30:00'));

        $this->assertSame(['invitacion: Comité de hacienda', 'evento: Comité de hacienda'], $this->notices('200', '2026-11-17 07:50:00'));
        $this->assertSame([], $this->notices('200', '2026-11-17 07:51:00'));

        $this->recorder($con)->postpone('100', $id, '2026-11-18', '08:00:00', self::at('2026-11-17 08:00:00'), self::auditContext());
        $this->assertSame(['invitacion: Comité de hacienda'], $this->notices('200', '2026-11-17 09:00:00'));
        $this->assertSame(['evento: Comité de hacienda'], $this->notices('100', '2026-11-18 07:45:00'));
    }

    public function test_a_series_is_announced_with_a_single_invitation(): void
    {
        $con = $this->agendaDatabase();
        $this->create($con, ['repeat' => 'semanal', 'repeat_until' => '2026-12-08', 'guests' => '["200"]']);

        $this->assertSame(['invitacion: Comité de hacienda'], $this->notices('200', '2026-11-01 08:00:00'));
        $this->assertSame([], $this->notices('200', '2026-11-01 08:01:00'));
    }

    public function test_a_reminder_is_told_every_day_from_its_hour_until_eight(): void
    {
        $con = $this->agendaDatabase();
        (new RecordatorioRecorder($con))->create('100', new Recordatorio('2026-11-30', '2026-11-20', 9, '01:00', 'Nómina'), self::auditContext());

        $this->assertSame([], $this->notices('100', '2026-11-20 08:59:00'));
        $this->assertSame(['recordatorio: Nómina'], $this->notices('100', '2026-11-20 19:30:00'));
        $this->assertSame([], $this->notices('100', '2026-11-20 20:30:00'));
        $this->assertSame([], $this->notices('100', '2026-11-21 08:00:00'));
        $this->assertSame(['recordatorio: Nómina'], $this->notices('100', '2026-11-21 09:00:00'));
        $this->assertSame([], $this->notices('100', '2026-11-21 09:59:00'));
        $this->assertSame(['recordatorio: Nómina'], $this->notices('100', '2026-11-21 10:00:00'));
        $this->assertSame([], $this->notices('100', '2026-12-01 10:00:00'));
    }

    public function test_reminders_belong_to_their_user_and_are_audited(): void
    {
        $con = $this->agendaDatabase();
        $con->query("INSERT INTO alertasdiarias VALUES (41, '200', '2026-12-01', '2026-11-01 08:00:00', '01:00', 'Otro', NULL, 'A')");
        $recorder = new RecordatorioRecorder($con);
        $reminders = new RecordatorioRepository($this->throwawayConnection());

        $id = $recorder->create('100', new Recordatorio('2026-11-30', '2026-11-20', 9, '01:00', 'Nómina'), self::auditContext());
        $this->assertSame('42', $id);
        $this->assertNull($reminders->find('200', $id));
        $this->assertSame([[], ['42'], []], array_map(fn (string $date): array => array_map(fn (Recordatorio $reminder): ?string => $reminder->id, $reminders->activeOn('100', $date)), ['2026-11-19', '2026-11-20', '2026-12-01']));

        $recorder->update('100', $id, new Recordatorio('2026-12-05', '2026-12-01', 17, '00:15', 'Prima'), self::auditContext());
        $this->assertContains('Descripción|Nómina → Prima', self::lastAudit($con)['cabecera']);
        $recorder->setDone('100', $id, true, self::auditContext());
        $this->assertContains('Estado|Activo → Cumplido', self::lastAudit($con)['cabecera']);
        $recorder->delete('100', $id, self::auditContext());
        $this->assertSame([], $reminders->all('100'));
        $this->assertContains('Descripción|Prima', self::lastAudit($con)['cabecera']);

        $this->expectException(InvalidAgendaInput::class);
        $recorder->delete('100', '41', self::auditContext());
    }

    public function test_the_catalog_reads_types_and_priorities_from_dominios(): void
    {
        $this->agendaDatabase();
        $catalog = new AgendaCatalog($this->throwawayConnection());

        $this->assertSame(['2', '3', '10'], array_map(strval(...), array_keys($catalog->eventTypes())));
        $this->assertSame([true, false], [$catalog->eventTypes()['2']->active, $catalog->eventTypes()['3']->active]);
        $this->assertSame('#dc3545', $catalog->priorities()['1']->color);
    }
}
