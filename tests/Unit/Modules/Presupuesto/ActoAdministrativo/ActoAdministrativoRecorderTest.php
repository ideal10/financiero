<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ActoAdministrativo;

use App\Audit\AuditContext;
use App\Storage;
use App\Storage\Zone;
use Closure;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoRecorder;
use Modules\Presupuesto\ActoAdministrativo\InvalidActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\ModificacionesActoQuery;
use Modules\Presupuesto\ActoAdministrativo\NuevoActoAdministrativo;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Presupuesto\PresupuestoInicial\VigenciaFinalizada;

final class ActoAdministrativoRecorderTest extends TestCase
{
    use ActoAdministrativoDatabase {
        tearDown as dropDatabase;
    }
    use VigenciaFinalizada;

    private const string TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    /** @var list<string> */
    private array $temporaryFiles = [];

    /** @var array<string, Closure(): mysqli> */
    private array $otherDatabases = [];

    protected function setUp(): void
    {
        Storage::fake();
        ini_set('error_log', '/dev/null');
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $file) {
            @unlink($file);
        }
        $this->dropDatabase();
    }

    public function test_an_act_is_saved_active_with_its_document_and_audited_with_what_was_saved(): void
    {
        $this->actoDatabase();

        $id = $this->recorder()->create($this->newAct(), $this->upload('acuerdo.final.PDF'), $this->audit());

        $row = $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->first();
        $this->assertSame([12, 'Traslado de gastos', '2026-04-01', '2026', 'S', 'M', 3, 0], [
            (int) $row->consecutivo, $row->numero_acuerdo, $row->fecha, $row->vigencia, $row->estado, $row->tipo, (int) $row->tipo_acto_adm, (int) $row->plan_acuerdo_id,
        ]);
        $this->assertSame([0.0, 1500.0, 200.0, 300.0], [(float) $row->valorinicial, (float) $row->valoradicion, (float) $row->valorreduccion, (float) $row->valortraslado]);
        $this->assertMatchesRegularExpression('/^ptto_acto_administrativo_[0-9a-f]{24}\.pdf$/', $row->archivo);
        $this->assertTrue($this->disk()->exists('assets/files/'.$row->archivo));

        $legacy = $this->db->table('ccpet_auditoria')->first();
        $this->assertSame([9, 'Crear', (string) $id, '1006'], [(int) $legacy->ccpet_funciones_id, $legacy->accion, $legacy->consecutivo, $legacy->cedula]);
        $audit = $this->db->table('auditoria')->first();
        $this->assertSame(['crear', 'Acto administrativo', (string) $id], [$audit->accion, $audit->nombre_funcion, $audit->consecutivo]);
        $detail = json_decode((string) $audit->detalle, true);
        $this->assertContains('Número|12', $detail['cabecera']);
        $this->assertContains('Tipo de acto|Por decreto', $detail['cabecera']);
        $this->assertContains('Adición|1,500.00', $detail['cabecera']);
        $this->assertContains('Documento|'.$row->archivo, $detail['cabecera']);
    }

    public function test_the_number_is_unique_per_act_type_and_fiscal_year_among_acts_that_are_not_annulled(): void
    {
        $this->actoDatabase();
        $this->act(12, ['tipo_acto_adm' => 3]);
        $this->act(12, ['tipo_acto_adm' => 1]);
        $this->act(13, ['tipo_acto_adm' => 3, 'estado' => 'N']);
        $this->act(14, ['tipo_acto_adm' => 3, 'vigencia' => '2025', 'fecha' => '2025-03-10']);

        $this->assertInvalid('El número ya existe, pruebe con otro.', fn () => $this->recorder()->create($this->newAct(), null, $this->audit()));
        $this->recorder()->create($this->newAct(['number' => '13']), null, $this->audit());
        $this->recorder()->create($this->newAct(['number' => '14']), null, $this->audit());

        $this->assertSame(6, $this->db->table('ccpetacuerdos')->count());
    }

    public function test_only_document_files_are_accepted_and_nothing_is_saved_otherwise(): void
    {
        $this->actoDatabase();

        $this->assertInvalid('El documento debe ser un archivo PDF, DOC, DOCX, XLS, XLSX, ODT, ODS.', fn () => $this->recorder()->create($this->newAct(), $this->upload('script.php'), $this->audit()));
        $this->assertInvalid('No se pudo recibir el documento, intente de nuevo.', fn () => $this->recorder()->create($this->newAct(), ['name' => 'a.pdf', 'tmp_name' => '', 'error' => UPLOAD_ERR_PARTIAL, 'size' => 0], $this->audit()));

        $this->assertSame(0, $this->db->table('ccpetacuerdos')->count());
    }

    public function test_a_failed_write_removes_the_stored_document(): void
    {
        $this->actoDatabase();
        $this->db->statement('DROP TABLE auditoria');

        try {
            $this->recorder()->create($this->newAct(), $this->upload('acta.pdf'), $this->audit());
            $this->fail('Se esperaba que fallara la escritura.');
        } catch (\Throwable) {
        }

        $this->assertSame(0, $this->db->table('ccpetacuerdos')->count());
        $this->assertSame([], $this->disk()->files('assets/files'));
    }

    public function test_an_edit_saves_every_field_keeps_the_document_and_audits_only_what_changed(): void
    {
        $this->actoDatabase();
        $id = $this->act(12, ['tipo_acto_adm' => 3, 'archivo' => 'ptto_acto_administrativo_viejo.pdf', 'valoradicion' => 1500]);

        $this->recorder()->update($id, $this->newAct(['date' => '2025-12-01', 'description' => 'Nueva descripción', 'reduction' => '0', 'transfer' => '0']), null, $this->audit());

        $row = $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->first();
        $this->assertSame(['2025-12-01', '2025', 'Nueva descripción', 'ptto_acto_administrativo_viejo.pdf'], [$row->fecha, $row->vigencia, $row->numero_acuerdo, $row->archivo]);
        $audit = $this->db->table('auditoria')->first();
        $this->assertSame('editar', $audit->accion);
        $this->assertSame(
            ['Id|'.$id, 'Fecha|2026-03-10 → 2025-12-01', 'Vigencia|2026 → 2025', 'Descripción|Acto 12 → Nueva descripción'],
            json_decode((string) $audit->detalle, true)['cabecera'],
        );
        $this->assertSame('Editar', $this->db->table('ccpet_auditoria')->value('accion'));
    }

    public function test_an_edit_with_a_new_document_replaces_it_and_keeps_the_old_file(): void
    {
        $this->actoDatabase();
        $id = $this->act(12, ['tipo_acto_adm' => 3, 'archivo' => 'ptto_acto_administrativo_viejo.pdf']);
        $this->disk()->put('assets/files/ptto_acto_administrativo_viejo.pdf', '%PDF');

        $this->recorder()->update($id, $this->newAct(), $this->upload('nuevo.docx'), $this->audit());

        $file = (string) $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->value('archivo');
        $this->assertStringEndsWith('.docx', $file);
        $this->assertTrue($this->disk()->exists('assets/files/ptto_acto_administrativo_viejo.pdf'));
    }

    public function test_an_annulled_act_cannot_be_edited_and_the_number_check_skips_the_act_itself(): void
    {
        $this->actoDatabase();
        $annulled = $this->act(12, ['tipo_acto_adm' => 3, 'estado' => 'N']);
        $active = $this->act(20, ['tipo_acto_adm' => 3]);

        $this->assertInvalid('El acto administrativo está anulado: no se puede modificar.', fn () => $this->recorder()->update($annulled, $this->newAct(), null, $this->audit()));
        $this->assertInvalid('El acto administrativo 99 no existe.', fn () => $this->recorder()->update(99, $this->newAct(), null, $this->audit()));
        $this->recorder()->update($active, $this->newAct(['number' => '20']), null, $this->audit());

        $this->assertSame('Traslado de gastos', $this->db->table('ccpetacuerdos')->where('id_acuerdo', $active)->value('numero_acuerdo'));
    }

    public function test_el_acto_que_liquida_un_presupuesto_inicial_finalizado_no_se_edita(): void
    {
        $this->actoDatabase();
        $id = $this->act(12, ['tipo' => 'I', 'tipo_acto_adm' => 3]);
        $otro = $this->act(13, ['tipo' => 'I', 'tipo_acto_adm' => 3]);
        $this->finalizarVigencia($this->db, '2026', $id);

        $this->assertInvalid(
            'El acto liquida el presupuesto inicial de 2026, que está finalizado: para editarlo, quite el finalizado en Liquidación del presupuesto inicial.',
            fn () => $this->recorder()->update($id, $this->newAct(), null, $this->audit()),
        );
        $this->recorder()->update($otro, $this->newAct(['number' => '13']), null, $this->audit());
        $this->assertSame(1, $this->db->table('auditoria')->count(), 'Solo se auditó la edición del otro acto.');
    }

    public function test_an_active_act_without_modifications_is_annulled_and_audited(): void
    {
        $this->actoDatabase();
        $id = $this->act(12);

        $this->assertNull($this->recorder()->annulRefusal($id));
        $this->recorder()->annul($id, $this->audit());

        $this->assertSame('N', $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->value('estado'));
        $audit = $this->db->table('auditoria')->first();
        $this->assertSame('anular', $audit->accion);
        $this->assertSame(['Id|'.$id, 'Estado|Activo → Anulado'], json_decode((string) $audit->detalle, true)['cabecera']);
        $this->assertSame('Anular', $this->db->table('ccpet_auditoria')->value('accion'));
    }

    public function test_an_act_used_by_a_modification_in_any_database_or_not_active_cannot_be_annulled(): void
    {
        $this->actoDatabase();
        $withTransfer = $this->act(1);
        $usedElsewhere = $this->act(2);
        $finished = $this->act(3, ['estado' => 'F']);
        $this->db->table('ccpet_traslados')->insert(['id_acuerdo' => $withTransfer, 'vigencia' => '2026', 'estado' => 'N']);
        $this->otherDatabases = ['CONCEJO' => function () use ($usedElsewhere): mysqli {
            /* Otra base de la red: una adición suya usa el id del acto $usedElsewhere. */
            return new class ($this->mysqli, $usedElsewhere) extends mysqli {
                public function __construct(private mysqli $inner, private int $used)
                {
                }

                public function execute_query(string $query, ?array $params = null): \mysqli_result|bool
                {
                    $count = str_contains($query, 'ccpet_adiciones') && ($params[0] ?? 0) === $this->used ? 1 : 0;

                    return $this->inner->query("SELECT {$count}");
                }
            };
        }];

        $modified = 'El acto administrativo ya tiene modificaciones, elimínelas antes de anular.';
        $this->assertSame($modified, $this->recorder()->annulRefusal($withTransfer));
        $this->assertSame($modified, $this->recorder()->annulRefusal($usedElsewhere));
        $this->assertSame('Solo se puede anular un acto administrativo activo; este está finalizado.', $this->recorder()->annulRefusal($finished));
        $this->assertSame('El acto administrativo que intenta anular no existe.', $this->recorder()->annulRefusal(99));
        $this->assertInvalid($modified, fn () => $this->recorder()->annul($withTransfer, $this->audit()));
        $this->assertSame('S', $this->db->table('ccpetacuerdos')->where('id_acuerdo', $withTransfer)->value('estado'));
    }

    public function test_a_network_database_that_cannot_be_read_blocks_the_annulment_without_failing(): void
    {
        $this->actoDatabase();
        $id = $this->act(12);
        $fails = fn (): mysqli => throw new \RuntimeException("Access denied for user 'x'");
        $this->otherDatabases = ['CONCEJO' => $fails, 'PERSONERIA' => $fails];

        $message = 'No se pudo revisar si el acto tiene modificaciones en las bases CONCEJO, PERSONERIA de la red; intente de nuevo o consulte a soporte.';
        $this->assertSame($message, $this->recorder()->annulRefusal($id));
        $this->assertInvalid($message, fn () => $this->recorder()->annul($id, $this->audit()));
        $this->assertSame('S', $this->db->table('ccpetacuerdos')->where('id_acuerdo', $id)->value('estado'));
    }

    /**
     * @param  array<string, string>  $values
     */
    private function newAct(array $values = []): NuevoActoAdministrativo
    {
        return NuevoActoAdministrativo::fromInput([
            'date' => '2026-04-01', 'act_type' => '3', 'agreement_type' => 'M', 'number' => '12', 'description' => 'Traslado de gastos',
            'initial' => '0', 'addition' => '1500', 'reduction' => '200', 'transfer' => '300', ...$values,
        ]);
    }

    private function recorder(): ActoAdministrativoRecorder
    {
        $own = fn (): mysqli => $this->mysqli;

        return new ActoAdministrativoRecorder($this->db, $this->disk(), new ModificacionesActoQuery(['propia' => $own, ...$this->otherDatabases]));
    }

    private function audit(): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(5, 343, 7, '10.0.0.1', '2026-04-01 08:00:00'), '1006', 'Ana', 'Acto administrativo');
    }

    private function disk(): Storage\Disk
    {
        return Storage::forTenant(self::TENANT, Zone::Uploads);
    }

    /**
     * @return array{name: string, tmp_name: string, error: int, size: int}
     */
    private function upload(string $name): array
    {
        $tmp = (string) tempnam(sys_get_temp_dir(), 'acto');
        file_put_contents($tmp, '%PDF-1.4');
        $this->temporaryFiles[] = $tmp;

        return ['name' => $name, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => 8];
    }

    private function assertInvalid(string $message, Closure $action): void
    {
        try {
            $action();
        } catch (InvalidActoAdministrativo $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }
        $this->fail('Se esperaba InvalidActoAdministrativo: '.$message);
    }
}
