<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\AtencionCiudadano;

use App\Query;
use App\Storage;
use Modules\Mipg\AtencionCiudadano\InvalidRadicacion;
use Modules\Mipg\AtencionCiudadano\RadicacionRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class RadicacionRecorderTest extends TestCase
{
    use FilingTables;

    private const string NOW = '2026-03-02 09:30:00';

    private const string FOLDER = 'informacion/documentosradicados/RA/';

    protected function setUp(): void
    {
        Storage::fake();
    }

    public function test_a_new_filing_is_saved_with_its_responsibles_files_and_audit(): void
    {
        $con = $this->filingDatabase();

        $number = $this->recorder($con)->create(self::filing(), [self::upload('queja.pdf'), self::upload('queja.pdf', 'otro')], '200', self::NOW, self::auditContext());

        $this->assertSame(2026000001, $number);
        $this->assertSame(
            [['codigobarras' => '2026000001', 'fechar' => '2026-03-02', 'horar' => '09:30:00', 'usuarior' => '200', 'fechalimite' => '2026-03-12', 'descripcionr' => "Queja por el alumbrado d'el barrio", 'documento' => '2026000001.zip', 'narchivosad' => 100, 'estado' => 'AN', 'estado2' => 0, 'tipot' => 'RA']],
            Query::select($con, 'SELECT codigobarras, fechar, horar, usuarior, fechalimite, descripcionr, documento, narchivosad, estado, estado2, tipot FROM planacradicacion'),
        );
        $this->assertSame([['100', 'AN', 'RA'], ['200', 'LN', 'RA']], $this->responsibleRows($con));
        $this->assertSame(['queja.pdf', 'queja-2.pdf'], array_column(Query::select($con, 'SELECT nomarchivo FROM planacarchivosad ORDER BY idarchivoad'), 'nomarchivo'));
        $this->assertSame('otro', Storage::uploads()->get(self::FOLDER.'2026000001/queja-2.pdf'));
        $this->assertTrue(Storage::uploads()->exists(self::FOLDER.'2026000001.zip'));

        $audit = $this->lastAudit($con);
        $this->assertSame('crear', $audit['accion']);
        $this->assertContains('Tercero|MARIA LOPEZ', $audit['detalle']['cabecera']);
        $this->assertSame(['100|TESORERO|Responder', '200|SECRETARIO|Solo lectura'], $audit['detalle']['detalle']['contenido']);
    }

    public function test_the_number_follows_the_last_filing_of_the_year_not_the_tasks(): void
    {
        $con = $this->filingDatabase();
        $this->insertFiling($con, 2025000090, ['fechar' => '2025-05-01']);
        $this->insertFiling($con, 2026000007);
        $this->insertFiling($con, 2026000050, ['tipot' => 'TR']);

        $this->assertSame(2026000008, $this->create($con));
    }

    public function test_quirk_a_new_filing_does_not_need_the_file_its_type_asks_for(): void
    {
        $con = $this->filingDatabase();

        $number = $this->create($con, ['tipo' => '1']);

        $this->assertSame([], Query::select($con, 'SELECT * FROM planacarchivosad'));
        $this->expectExceptionMessage(RadicacionRecorder::NEEDS_FILE);
        $this->recorder($con)->update($number, self::filing(['tipo' => '1']), [], '200', self::NOW, self::auditContext());
    }

    public function test_a_sender_without_document(): void
    {
        $con = $this->filingDatabase();
        $number = $this->create($con, ['documento' => '', 'nombre' => 'VECINO', 'telefono' => '555']);
        $senders = fn (): array => array_column(Query::select($con, 'SELECT nombre FROM planradicacionsindoc'), 'nombre');
        $this->assertSame(['VECINO'], $senders());

        $this->update($con, $number, ['documento' => '900']);
        $this->assertSame([], $senders());

        $this->update($con, $number, ['documento' => '', 'nombre' => 'OTRO VECINO']);
        $this->assertSame(['OTRO VECINO'], $senders());
    }

    public function test_a_sender_without_document_is_refused_where_it_cannot_be_kept(): void
    {
        $con = $this->filingDatabase();
        $con->query('DROP TABLE planradicacionsindoc');

        $this->expectExceptionMessage('cierre sesión');
        $this->create($con, ['documento' => '', 'nombre' => 'VECINO']);
    }

    public function test_a_failed_file_saves_nothing(): void
    {
        $con = $this->filingDatabase();
        try {
            $this->recorder($con)->create(self::filing(), [self::upload('bien.pdf'), self::upload('mal.php')], '200', self::NOW, self::auditContext());
            $this->fail('The executable file was accepted.');
        } catch (InvalidRadicacion $e) {
            $this->assertStringContainsString('mal.php', $e->getMessage());
        }

        $this->assertSame([], Query::select($con, 'SELECT * FROM planacradicacion'));
        $this->assertSame([], Query::select($con, 'SELECT * FROM auditoria'));
        $this->assertFalse(Storage::uploads()->exists(self::FOLDER.'2026000001/bien.pdf'));
    }

    public function test_who_is_not_an_active_employee_cannot_be_responsible(): void
    {
        $this->expectExceptionMessage('El responsable 900');
        $this->create($this->filingDatabase(), ['responsables' => self::responsibles(['900', 20, 'E'])]);
    }

    public function test_the_folios_are_a_number_where_the_column_is_one(): void
    {
        $con = $this->filingDatabase(numericKind: true);
        $this->assertSame(2026000001, $this->create($con));

        $this->expectExceptionMessage('folios');
        $this->create($con, ['folios' => '2 y un CD']);
    }

    public function test_an_edit_keeps_the_rows_of_who_stays_and_the_task_with_the_same_number(): void
    {
        $con = $this->filingDatabase();
        $number = $this->recorder($con)->create(self::filing(), [self::upload('a.pdf')], '200', self::NOW, self::auditContext());
        $this->insertFiling($con, $number, ['tipot' => 'TR', 'descripcionr' => 'Tarea']);
        $this->insertResponsible($con, $number, ['tipot' => 'TR', 'usuariocon' => '200']);
        $file = (string) Query::select($con, 'SELECT idarchivoad FROM planacarchivosad')[0]['idarchivoad'];

        $this->recorder($con)->update(
            $number,
            self::filing(['descripcion' => 'Nueva', 'responsables' => self::responsibles(['100', 10, 'E']), 'archivos_quitados' => "[{$file}]"]),
            [self::upload('b.pdf')],
            '100',
            '2026-03-04 10:00:00',
            self::auditContext(),
        );

        $this->assertSame([['descripcionr' => 'Nueva', 'fechalimite' => '2026-03-12'], ['descripcionr' => 'Tarea', 'fechalimite' => '2026-03-20']], Query::select($con, 'SELECT descripcionr, fechalimite FROM planacradicacion ORDER BY id'));
        $this->assertSame([['100', 'AN', 'RA'], ['200', 'AN', 'TR']], $this->responsibleRows($con));
        $this->assertSame([['fechasig' => '2026-03-02', 'usuarioasig' => '200']], Query::select($con, "SELECT fechasig, usuarioasig FROM planacresponsables WHERE tipot = 'RA'"));
        $this->assertSame(['b.pdf'], array_column(Query::select($con, 'SELECT nomarchivo FROM planacarchivosad'), 'nomarchivo'));
        $this->assertTrue(Storage::uploads()->exists(self::FOLDER.$number.'/b.pdf'));

        $audit = $this->lastAudit($con);
        $this->assertSame(["Radicación|{$number}", "Descripción|Queja por el alumbrado d'el barrio → Nueva", 'Archivos|a.pdf → b.pdf'], $audit['detalle']['cabecera']);
        $this->assertSame(['Eliminada|200|SECRETARIO|Solo lectura'], $audit['detalle']['detalle']['contenido']);
    }

    public function test_quirk_a_new_type_counts_its_deadline_from_the_day_of_the_edit(): void
    {
        $con = $this->filingDatabase();
        $number = $this->create($con, ['tipo' => '2']);

        $this->update($con, $number, ['tipo' => '3'], '2026-03-05 08:00:00');

        $this->assertSame('2026-03-15', Query::select($con, 'SELECT fechalimite FROM planacradicacion')[0]['fechalimite']);
    }

    public function test_a_filing_somebody_saw_cannot_be_edited(): void
    {
        $con = $this->filingDatabase();
        $number = $this->create($con);
        $con->query("UPDATE planacradicacion SET estado2 = '2'");

        $this->expectExceptionMessage(RadicacionRecorder::NOT_EDITABLE);
        $this->update($con, $number);
    }

    public function test_annulling_touches_only_the_filing_and_is_audited(): void
    {
        $con = $this->filingDatabase();
        $number = $this->create($con);
        $con->query("UPDATE planacradicacion SET estado2 = '2'");
        $this->insertFiling($con, $number, ['tipot' => 'TR']);

        $this->recorder($con)->annul($number, self::auditContext());

        $this->assertSame([['RA', 3], ['TR', 0]], array_map(array_values(...), Query::select($con, 'SELECT tipot, estado2 FROM planacradicacion ORDER BY id')));
        $this->assertSame([['100', 'AN', 'RA'], ['200', 'LN', 'RA']], $this->responsibleRows($con));
        $audit = $this->lastAudit($con);
        $this->assertSame(['anular', 'Estado|Sin responder → Anulado'], [$audit['accion'], $audit['detalle']['cabecera'][2]]);

        $this->expectExceptionMessage(RadicacionRecorder::ALREADY_ANNULLED);
        $this->recorder($con)->annul($number, self::auditContext());
    }

    public function test_annulling_what_does_not_exist(): void
    {
        $this->expectExceptionMessage('La radicación 5 no existe.');
        $this->recorder($this->filingDatabase())->annul(5, self::auditContext());
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function create(mysqli $con, array $changes = []): int
    {
        return $this->recorder($con)->create(self::filing($changes), [], '200', self::NOW, self::auditContext());
    }

    /**
     * @param  array<string, string>  $changes
     */
    private function update(mysqli $con, int $number, array $changes = [], string $now = self::NOW): void
    {
        $this->recorder($con)->update($number, self::filing($changes), [], '200', $now, self::auditContext());
    }

    /**
     * @return list<list<mixed>>
     */
    private function responsibleRows(mysqli $con): array
    {
        return array_map(array_values(...), Query::select($con, 'SELECT usuariocon, estado, tipot FROM planacresponsables ORDER BY codigo'));
    }

    /**
     * @return array{accion: string, detalle: array<string, mixed>}
     */
    private function lastAudit(mysqli $con): array
    {
        $row = Query::select($con, 'SELECT accion, detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0];

        return ['accion' => (string) $row['accion'], 'detalle' => json_decode((string) $row['detalle'], true)];
    }
}
