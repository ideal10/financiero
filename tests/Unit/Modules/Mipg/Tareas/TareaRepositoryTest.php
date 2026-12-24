<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Tareas;

use App\Pdf\Issuer;
use App\Storage;
use Modules\Mipg\Tareas\TareaListado;
use Modules\Mipg\Tareas\TareaSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

final class TareaRepositoryTest extends TestCase
{
    use TaskTables;

    protected function setUp(): void
    {
        Storage::fake();
    }

    public function test_the_pending_ones_come_by_group_and_the_closest_deadline_first(): void
    {
        $con = $this->taskDatabase();
        $this->assign($con, 1, '2026-04-30');
        $this->assign($con, 2, '2026-03-05');
        $this->assign($con, 3, '2026-03-12', 'AR');
        $this->assign($con, 4, '2026-03-01', 'LN');
        $this->assign($con, 5, '2026-03-01', 'CN', kind: 'TR');
        $this->assign($con, 6, '0000-00-00');
        $this->assign($con, 7, '2026-03-05', 'AC');
        $this->assign($con, 8, '2026-03-05', annulled: true);
        $this->assign($con, 9, '2026-03-05', user: '200');

        $result = $this->tasks()->search('100', new TareaSearch());

        $this->assertSame(['5 vencidas', '2 vencidas', '3 pronto', '1 pendientes', '6 pendientes', '4 leer'], array_map(fn (array $row): string => $row['number'].' '.$row['group'], $result['rows']));
        $this->assertSame(6, $result['total']);
        $this->assertSame(6, $this->tasks()->pendingCount('100'));
        $this->assertSame([false, 'DIAZ LUIS'], [$result['rows'][0]['external'], $result['rows'][0]['person']]);
        $this->assertSame([8, 7], array_column($this->tasks()->search('100', new TareaSearch(finished: true))['rows'], 'number'));
    }

    public function test_the_deadlines_of_the_agenda_are_the_pending_ones_between_two_dates(): void
    {
        $con = $this->taskDatabase();
        $this->assign($con, 1, '2026-03-20');
        $this->assign($con, 2, '2026-03-05', kind: 'TR');
        $this->assign($con, 3, '2026-03-12', 'AC');
        $this->assign($con, 4, '2026-04-01');
        $this->assign($con, 5, '2026-03-12', user: '200');

        $deadlines = $this->tasks()->deadlines('100', '2026-03-01', '2026-03-31');

        $this->assertSame(['2026-03-05', '2026-03-20'], array_column($deadlines, 'date'));
        $this->assertSame([false, true], array_column($deadlines, 'external'));
    }

    public function test_the_filters(): void
    {
        $con = $this->taskDatabase();
        $this->assign($con, 1, '2026-04-30', title: 'Informe 50%');
        $this->assign($con, 2, '2026-04-30', kind: 'TR', title: 'Informe 500');
        $this->assign($con, 3, '2026-04-30', title: 'Acta', assigned: '2026-01-15');
        $numbers = fn (array $input): array => array_column($this->tasks()->search('100', TareaSearch::fromInput($input))['rows'], 'number');

        $this->assertSame([1, 2], $numbers(['texto' => 'informe']));
        $this->assertSame([1], $numbers(['texto' => '50%']), 'the wildcards are plain text');
        $this->assertSame([2], $numbers(['clase' => 'TR']));
        $this->assertSame([3], $numbers(['fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-01-31']));
    }

    public function test_the_task_of_a_filing_does_not_mix_with_the_internal_one_of_its_number(): void
    {
        $con = $this->taskDatabase();
        $this->assign($con, 1, '2026-04-30', title: 'Externa');
        $this->assign($con, 1, '2026-04-30', kind: 'TR', title: 'Interna', user: '200');

        $this->assertSame(['Externa'], array_column($this->tasks()->search('100', new TareaSearch())['rows'], 'title'));
        $this->assertSame('Externa', $this->tasks()->find('100', 1)['filing']->description ?? null);
        $this->assertSame('Interna', $this->tasks()->find('200', 2)['filing']->description ?? null);
        $this->assertNull($this->tasks()->find('200', 1));
    }

    public function test_the_detail_says_who_redirected_it_and_reads_the_legacy_line_breaks(): void
    {
        $con = $this->taskDatabase();
        $number = $this->taskRecorder($con)->create(self::task(), [], '100', self::NOW, self::auditContext());
        $this->taskRecorder($con)->respond(1, self::response('redirigir', 'Le toca a Eva', '300'), [], '100', self::NOW, self::auditContext());
        $con->query("UPDATE planacresponsables SET respuesta = 'Uno&lt;br/&gt;Dos' WHERE codigo = 2");

        $task = $this->tasks()->find('300', 3);

        $this->assertSame(['Le toca a Eva', 'Redirigida', 'PEREZ ANA'], [$task['own']['query'], $task['status']->expects, $task['own']['assigned_by']]);
        $byId = array_column($task['history'], null, 'id');
        $this->assertSame('Redirigida a RUIZ EVA', $byId[1]['status_label']);
        $this->assertSame("Uno\nDos", $byId[2]['answer']);

        $this->taskRecorder($con)->respond(3, self::response('contestar'), [], '300', self::NOW, self::auditContext());
        $byId = array_column($this->tasks()->find('300', 3)['history'], null, 'id');
        $this->assertSame(['Redirigida a RUIZ EVA', 'Contestada'], [$byId[1]['status_label'], $byId[3]['status_label']]);
        $this->assertSame($number, $this->tasks()->find('300', 3)['filing']->number);
    }

    public function test_who_assigned_and_also_answers_did_not_redirect_it(): void
    {
        $con = $this->taskDatabase();
        $this->taskRecorder($con)->create(self::task(['responsables' => '[{"documento":"100","cargo":10,"responde":1},{"documento":"300","cargo":20,"responde":1}]']), [], '100', self::NOW, self::auditContext());
        $this->taskRecorder($con)->respond(1, self::response('contestar'), [], '100', self::NOW, self::auditContext());

        $this->assertSame('Contestada', array_column($this->tasks()->find('100', 1)['history'], null, 'id')[1]['status_label']);
    }

    public function test_the_ones_the_user_assigned_with_their_progress(): void
    {
        $con = $this->taskDatabase();
        $both = '[{"documento":"100","cargo":10,"responde":1},{"documento":"200","cargo":20,"responde":1}]';
        $first = $this->taskRecorder($con)->create(self::task(['responsables' => $both]), [], '300', self::NOW, self::auditContext());
        $second = $this->taskRecorder($con)->create(self::task(), [], '300', self::NOW, self::auditContext());
        $this->insertFiling($con, 2026000050, ['usuarior' => '300']);
        $this->taskRecorder($con)->respond(1, self::response('contestar'), [], '100', self::NOW, self::auditContext());
        $list = fn (bool $finished): array => $this->tasks()->search('300', new TareaSearch(TareaSearch::ASSIGNED, $finished))['rows'];

        $this->assertSame([[$first, '1 de 2 contestaron'], [$second, 'Sin contestar']], array_map(fn (array $row): array => [$row['number'], $row['progress']], $list(false)));
        $this->assertSame('PEREZ ANA, DIAZ LUIS', $list(false)[0]['person']);
        $this->assertSame([], $list(true));

        $this->taskRecorder($con)->respond(2, self::response('contestar'), [], '200', self::NOW, self::auditContext());
        $this->assertSame([[$first, 'Terminada']], array_map(fn (array $row): array => [$row['number'], $row['status_label']], $list(true)));
        $this->assertSame('2 de 2 contestaron', $this->tasks()->findAssigned('300', $first)['progress'] ?? null);
        $this->assertNull($this->tasks()->findAssigned('100', $first));
    }

    public function test_a_task_is_seen_by_whoever_holds_its_position(): void
    {
        $con = $this->taskDatabase();
        $this->assign($con, 1, '2026-03-20', user: '200');

        $this->assertSame([[1, 'DIAZ LUIS']], $this->seenBy('300'));
        $this->assertSame([[1, '']], $this->seenBy('200'));
        $this->assertSame([], $this->seenBy('100'));
        $this->assertSame(1, $this->tasks()->pendingCount('300'));
        $this->assertSame('DIAZ LUIS', $this->tasks()->find('300', 1)['own']['name'] ?? null);
        $this->assertNull($this->tasks()->find('100', 1));
        $this->assertSame(['2026-03-20'], array_column($this->tasks()->deadlines('300', '2026-03-01', '2026-03-31'), 'date'));
    }

    public function test_who_leaves_the_position_leaves_its_open_tasks_and_keeps_the_finished_ones(): void
    {
        $con = $this->taskDatabase();
        $this->assign($con, 1, '2026-03-20', user: '200');
        $this->assign($con, 2, '2026-03-20', 'AC', user: '200');
        $con->query("UPDATE planestructura_terceros SET estado = 'N' WHERE cedulanit = '200'");

        $this->assertSame([], $this->seenBy('200'));
        $this->assertNull($this->tasks()->find('200', 1));
        $this->assertSame([[2, '']], $this->seenBy('200', finished: true));
        $this->assertSame([[1, 'DIAZ LUIS']], $this->seenBy('300'));
        $this->assertSame([[2, 'DIAZ LUIS']], $this->seenBy('300', finished: true));
    }

    public function test_a_task_of_a_position_nobody_holds_stays_with_its_employee(): void
    {
        $con = $this->taskDatabase();
        $this->assign($con, 1, '2026-03-20', user: '200');
        $con->query("UPDATE planestructura_terceros SET estado = 'N' WHERE codcargo = '20'");

        $this->assertSame([[1, '']], $this->seenBy('200'));
        $this->assertSame([], $this->seenBy('300'));
    }

    public function test_who_was_assigned_it_too_only_sees_their_own(): void
    {
        $con = $this->taskDatabase();
        $this->taskRecorder($con)->create(self::task(['responsables' => '[{"documento":"200","cargo":20,"responde":1},{"documento":"300","cargo":20,"responde":1}]']), [], '100', self::NOW, self::auditContext());

        $this->assertSame([1], array_column($this->tasks()->search('200', new TareaSearch())['rows'], 'code'));
        $this->assertSame([2], array_column($this->tasks()->search('300', new TareaSearch())['rows'], 'code'));
        $this->assertNull($this->tasks()->find('300', 1));
    }

    public function test_the_excel_and_the_pdf_print_the_rows(): void
    {
        $con = $this->taskDatabase();
        $this->assign($con, 1, '2026-03-05', title: 'Informe');
        $search = new TareaSearch();
        $listing = new TareaListado(new Issuer('ALCALDIA', '800', ''), $search->labels(), $this->tasks()->search('100', $search)['rows'], '10/03/2026 09:30');

        $cells = array_merge(...$listing->spreadsheet()->getActiveSheet()->toArray());
        $this->assertContains('Informe', $cells);
        $this->assertContains('Venció hace 5 días', $cells);
        $this->assertStringStartsWith('%PDF', $listing->pdf('ana', '10.0.0.1')->Output('tareas.pdf', 'S'));
    }

    /**
     * @return list<array{int, string}> the number of each task and in whose name it is, when it is not theirs
     */
    private function seenBy(string $document, bool $finished = false): array
    {
        return array_map(fn (array $row): array => [$row['number'], $row['holder']], $this->tasks()->search($document, new TareaSearch(finished: $finished))['rows']);
    }

    private function assign(mysqli $con, int $number, string $limit, string $status = 'AN', bool $annulled = false, string $user = '100', string $kind = 'RA', string $title = 'Tarea', string $assigned = '2026-03-02'): void
    {
        $this->insertFiling($con, $number, ['fechalimite' => $limit, 'tipot' => $kind, 'descripcionr' => $title, 'estado2' => $annulled ? 3 : 0]);
        $this->insertResponsible($con, $number, ['estado' => $status, 'usuariocon' => $user, 'usuarioasig' => '200', 'codcargo' => $user === '100' ? 10 : 20, 'tipot' => $kind, 'fechasig' => $assigned]);
    }
}
