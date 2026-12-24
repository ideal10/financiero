<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Tareas;

use App\Query;
use App\Storage;
use Modules\Mipg\AtencionCiudadano\InvalidRadicacion;
use Modules\Mipg\Tareas\InvalidTarea;
use Modules\Mipg\Tareas\TareaRecorder;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TareaRecorderTest extends TestCase
{
    use TaskTables;

    private const string FOLDER = 'informacion/documentosradicados/';

    protected function setUp(): void
    {
        Storage::fake();
    }

    public function test_a_new_task_is_saved_with_its_people_files_and_audit(): void
    {
        $con = $this->taskDatabase();
        $this->insertFiling($con, 2026000040);
        $this->insertFiling($con, 2026000007, ['tipot' => 'TR']);

        $number = $this->taskRecorder($con)->create(self::task(), [self::upload('guia.pdf')], '300', self::NOW, self::auditContext());

        $this->assertSame(2026000008, $number, 'it follows the last task, not the last filing');
        $this->assertSame(
            [['codigobarras' => '2026000008', 'fechar' => '2026-03-10', 'horar' => '09:30:00', 'usuarior' => '300', 'tipor' => 5, 'fechalimite' => '2026-03-20', 'descripcionr' => "Informe d'el mes", 'documento' => '2026000008.zip', 'estado' => 'AN', 'estado2' => 0]],
            Query::select($con, "SELECT codigobarras, fechar, horar, usuarior, tipor, fechalimite, descripcionr, documento, estado, estado2 FROM planacradicacion WHERE numeror = 2026000008 AND tipot = 'TR'"),
        );
        $this->assertSame('100:AN 200:LN', $this->statuses($con, $number));
        $this->assertSame('Ingresos', Query::select($con, 'SELECT proceso FROM planacresponsables ORDER BY codigo')[0]['proceso']);
        $this->assertTrue(Storage::uploads()->exists(self::FOLDER.'TR/2026000008/guia.pdf'));

        $audit = $this->audited($con);
        $this->assertSame(['crear', TareaRecorder::AUDIT_FUNCTION, '2026000008'], [$audit['accion'], $audit['nombre_funcion'], $audit['consecutivo']]);
        $this->assertContains('Archivos|guia.pdf', $audit['detalle']['cabecera']);
        $this->assertSame(['100|TESORERO|Responder|Ingresos', '200|SECRETARIO|Solo lectura|'], $audit['detalle']['detalle']['contenido']);
    }

    public function test_the_first_task_of_the_year(): void
    {
        $con = $this->taskDatabase();
        $this->insertFiling($con, 2025000090, ['fechar' => '2025-05-01', 'tipot' => 'TR']);

        $this->assertSame(2026000001, $this->create($con));
    }

    public function test_a_failed_file_saves_nothing(): void
    {
        $con = $this->taskDatabase();
        try {
            $this->taskRecorder($con)->create(self::task(), [self::upload('bien.pdf'), self::upload('mal.php')], '300', self::NOW, self::auditContext());
            $this->fail('The executable file was accepted.');
        } catch (InvalidRadicacion) {
        }
        $this->assertSame([], Query::select($con, 'SELECT id FROM planacradicacion'));
        $this->assertFalse(Storage::uploads()->exists(self::FOLDER.'TR/2026000001/bien.pdf'));

        $this->create($con);
        try {
            $this->taskRecorder($con)->respond(1, self::response('contestar'), [self::upload('bien.pdf'), self::upload('mal.php')], '100', self::NOW, self::auditContext());
            $this->fail('The executable file was accepted.');
        } catch (InvalidRadicacion) {
        }
        $this->assertSame('100:AN 200:LN', $this->statuses($con, 2026000001));
        $this->assertFalse(Storage::uploads()->exists(self::FOLDER.'responsables/TR/1/bien.pdf'));
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function refusedTasks(): array
    {
        return [
            'the type of a filing' => [['tipo' => '1'], 'El tipo de tarea no existe'],
            'a past deadline' => [['fecha_limite' => '2026-03-09'], 'anterior a hoy'],
            'who is not an active employee' => [['responsables' => '[{"documento":"900","cargo":20,"responde":1}]'], '900 no es un funcionario activo'],
        ];
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('refusedTasks')]
    public function test_a_task_that_cannot_be_created(array $changes, string $message): void
    {
        $con = $this->taskDatabase();
        $this->expectException(InvalidTarea::class);
        $this->expectExceptionMessage($message);
        $this->taskRecorder($con)->create(self::task($changes), [], '300', self::NOW, self::auditContext());
    }

    public function test_answering_finishes_it_with_its_files_and_copies(): void
    {
        $con = $this->taskDatabase();
        $number = $this->create($con);

        $this->taskRecorder($con)->respond(1, self::response('contestar', "Primera\nSegunda", '300'), [self::upload('informe.pdf')], '100', self::NOW, self::auditContext());

        $this->assertSame('100:AC 200:LN 300:LN', $this->statuses($con, $number));
        $this->assertSame('AC/2', $this->filingStatus($con, $number));
        $this->assertSame([['fechares' => '2026-03-10', 'horresp' => '09:30:00', 'respuesta' => "Primera\nSegunda", 'idhistory' => 2]], Query::select($con, 'SELECT fechares, horresp, respuesta, idhistory FROM planacresponsables WHERE codigo = 1'));
        $this->assertTrue(Storage::uploads()->exists(self::FOLDER.'responsables/TR/1/informe.pdf'));
        $this->assertSame([['nomarchivo' => 'informe.pdf']], Query::select($con, 'SELECT nomarchivo FROM planarchresponsables WHERE codresponsable = 1'));

        $audit = $this->audited($con);
        $this->assertSame('editar', $audit['accion']);
        $this->assertContains('Acción|Contestó', $audit['detalle']['cabecera']);
        $this->assertContains('Estado|Pendiente → Contestada', $audit['detalle']['cabecera']);
        $this->assertSame(['Agregada|300|SECRETARIO'], $audit['detalle']['detalle']['contenido']);
    }

    public function test_quirk_the_first_answer_marks_the_whole_task_as_answered(): void
    {
        $con = $this->taskDatabase();
        $number = $this->create($con, ['responsables' => '[{"documento":"100","cargo":10,"responde":1},{"documento":"200","cargo":20,"responde":1}]']);

        $this->respond($con, 1, 'contestar', '100');

        $this->assertSame('100:AC 200:AN', $this->statuses($con, $number));
        $this->assertSame('AC/2', $this->filingStatus($con, $number));
        $this->respond($con, 2, 'contestar', '200');
        $this->assertSame('100:AC 200:AC', $this->statuses($con, $number));
    }

    public function test_a_consult_leaves_it_open_and_its_answer_does_not_finish_it(): void
    {
        $con = $this->taskDatabase();
        $number = $this->create($con);

        $this->respond($con, 1, 'consultar', '100', '300');
        $this->assertSame('100:AN 200:LN 300:CN', $this->statuses($con, $number));
        $this->assertSame(['Texto', ''], array_values(Query::select($con, 'SELECT consulta, respuesta FROM planacresponsables WHERE codigo = 3')[0]));

        $this->respond($con, 3, 'contestar', '300');
        $this->assertSame('100:AN 200:LN 300:CS', $this->statuses($con, $number));
        $this->assertSame('AN/2', $this->filingStatus($con, $number));
    }

    public function test_a_consult_cannot_be_redirected(): void
    {
        $con = $this->taskDatabase();
        $this->create($con, ['responsables' => '[{"documento":"100","cargo":10,"responde":1}]']);
        $this->respond($con, 1, 'consultar', '100', '300');

        $this->expectExceptionMessage(TareaRecorder::CLOSED);
        $this->respond($con, 2, 'redirigir', '300', '200');
    }

    public function test_redirecting_hands_it_over(): void
    {
        $con = $this->taskDatabase();
        $number = $this->create($con);

        $this->respond($con, 1, 'redirigir', '100', '300');

        $this->assertSame('100:AC 200:LN 300:AR', $this->statuses($con, $number));
        $this->assertSame('AN/2', $this->filingStatus($con, $number));
        $this->respond($con, 3, 'contestar', '300');
        $this->assertSame('AC/2', $this->filingStatus($con, $number));
    }

    public function test_sharing_it_alone_is_saved_and_leaves_it_open(): void
    {
        $con = $this->taskDatabase();
        $number = $this->create($con);

        $this->taskRecorder($con)->respond(1, self::response('compartir', '', '300'), [], '100', self::NOW, self::auditContext());

        $this->assertSame('100:AN 200:LN 300:LN', $this->statuses($con, $number));
        $this->assertContains('Acción|Compartió', $this->audited($con)['detalle']['cabecera']);
    }

    public function test_nobody_gets_the_same_task_twice(): void
    {
        $con = $this->taskDatabase();
        $this->create($con);

        $this->expectExceptionMessage('200 ya tiene esta tarea');
        $this->respond($con, 1, 'consultar', '100', '200');
    }

    public function test_only_who_has_it_can_answer(): void
    {
        $con = $this->taskDatabase();
        $this->create($con);

        $this->expectExceptionMessage(TareaRecorder::NOT_YOURS);
        $this->respond($con, 1, 'contestar', '200');
    }

    public function test_who_holds_the_same_position_answers_it_and_is_left_as_its_employee(): void
    {
        $con = $this->taskDatabase();
        $number = $this->create($con, ['responsables' => '[{"documento":"200","cargo":20,"responde":1}]']);

        $this->respond($con, 1, 'contestar', '300');

        $this->assertSame('300:AC', $this->statuses($con, $number));
        $this->assertContains('Funcionario|200 → 300', $this->audited($con)['detalle']['cabecera']);
        $this->expectExceptionMessage(TareaRecorder::CLOSED);
        $this->respond($con, 1, 'contestar', '200');
    }

    public function test_who_redirects_consults_or_reads_for_the_position_is_left_as_its_employee(): void
    {
        $con = $this->taskDatabase();
        $redirected = $this->create($con, ['responsables' => '[{"documento":"200","cargo":20,"responde":1}]']);
        $consulted = $this->create($con, ['responsables' => '[{"documento":"200","cargo":20,"responde":1}]']);
        $shared = $this->create($con, ['responsables' => '[{"documento":"200","cargo":20,"responde":1}]']);
        $read = $this->create($con);

        $this->respond($con, 1, 'redirigir', '300', '100');
        $this->respond($con, 2, 'consultar', '300', '100');
        $this->respond($con, 3, 'compartir', '300', '100');
        $this->assertNotContains('Funcionario|200 → 300', $this->audited($con)['detalle']['cabecera'], 'sharing leaves it as it was');
        $this->taskRecorder($con)->markRead(5, '300', self::NOW, self::auditContext());

        $this->assertSame('300:AC 100:AR', $this->statuses($con, $redirected));
        $this->assertSame('300:AN 100:CN', $this->statuses($con, $consulted));
        $this->assertSame('200:AN 100:LN', $this->statuses($con, $shared));
        $this->assertSame('100:AN 300:LS', $this->statuses($con, $read));
    }

    public function test_it_cannot_be_sent_to_oneself(): void
    {
        $con = $this->taskDatabase();
        $this->create($con, ['responsables' => '[{"documento":"200","cargo":20,"responde":1}]']);

        $this->expectExceptionMessage('No puede enviarse la tarea a usted mismo.');
        $this->respond($con, 1, 'redirigir', '300', '300');
    }

    public function test_what_is_closed_cannot_be_answered(): void
    {
        $con = $this->taskDatabase();
        $number = $this->create($con);
        $this->taskRecorder($con)->annul($number, '300', self::auditContext());

        $this->expectExceptionMessage(TareaRecorder::CLOSED);
        $this->respond($con, 1, 'contestar', '100');
    }

    public function test_reading_marks_only_what_had_to_be_read(): void
    {
        $con = $this->taskDatabase();
        $this->insertFiling($con, 2026000001, ['estado' => 'LN']);
        $this->insertResponsible($con, 2026000001, ['estado' => 'LN', 'usuariocon' => '100']);
        $this->insertResponsible($con, 2026000001, ['estado' => 'LN', 'usuariocon' => '200', 'codcargo' => 20]);
        $read = fn (int $code, string $user) => $this->taskRecorder($con)->markRead($code, $user, self::NOW, self::auditContext());

        $read(1, '100');
        $this->assertSame('100:LS 200:LN', $this->statuses($con, 2026000001, 'RA'));
        $this->assertSame('LN/2', $this->filingStatus($con, 2026000001, 'RA'));
        $read(2, '200');
        $this->assertSame('LS/2', $this->filingStatus($con, 2026000001, 'RA'));

        $number = $this->create($con);
        $audits = count(Query::select($con, 'SELECT id FROM auditoria'));
        $read(3, '100');
        $this->assertSame('100:AN 200:LN', $this->statuses($con, $number));
        $this->assertCount($audits, Query::select($con, 'SELECT id FROM auditoria'));
    }

    public function test_answering_a_filing_does_not_touch_the_task_with_its_number(): void
    {
        $con = $this->taskDatabase();
        $number = $this->create($con);
        $this->insertFiling($con, $number);
        $this->insertResponsible($con, $number, ['usuariocon' => '100']);

        $this->taskRecorder($con)->respond(3, self::response('consultar', 'Duda', '200'), [self::upload('duda.pdf')], '100', self::NOW, self::auditContext());

        $this->assertSame('100:AN 200:CN', $this->statuses($con, $number, 'RA'));
        $this->assertSame('AN/2', $this->filingStatus($con, $number, 'RA'));
        $this->assertSame('AN/0', $this->filingStatus($con, $number));
        $this->assertTrue(Storage::uploads()->exists(self::FOLDER.'responsables/RA/3/duda.pdf'));
    }

    public function test_only_who_assigned_it_annuls_it_and_once(): void
    {
        $con = $this->taskDatabase();
        $number = $this->create($con);
        $annul = fn (string $user) => $this->taskRecorder($con)->annul($number, $user, self::auditContext());

        try {
            $annul('100');
            $this->fail('Somebody else annulled it.');
        } catch (InvalidTarea) {
        }
        $annul('300');
        $this->assertSame('AN/3', $this->filingStatus($con, $number));
        $this->assertSame('100:AN 200:LN', $this->statuses($con, $number));
        $this->assertSame('anular', $this->audited($con)['accion']);

        $this->expectExceptionMessage('ya está anulada');
        $annul('300');
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function create(mysqli $con, array $changes = []): int
    {
        return $this->taskRecorder($con)->create(self::task($changes), [], '300', self::NOW, self::auditContext());
    }

    private function respond(mysqli $con, int $code, string $action, string $user, string ...$people): void
    {
        $this->taskRecorder($con)->respond($code, self::response($action, 'Texto', ...$people), [], $user, self::NOW, self::auditContext());
    }
}
