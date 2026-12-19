<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use App\Audit\AuditContext;
use App\Storage;
use App\Storage\Zone;
use Modules\Contratacion\RegistroContrato\DocumentoContrato;
use Modules\Contratacion\RegistroContrato\DocumentoContratoStore;
use Modules\Contratacion\RegistroContrato\InvalidRegistroContrato;
use Modules\Presupuesto\Cdp\AuditoriaCdp;
use PHPUnit\Framework\TestCase;

final class DocumentoContratoStoreTest extends TestCase
{
    use RegistroContratoDatabase {
        tearDown as dropDatabase;
    }

    private const string TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    /** @var list<string> */
    private array $temporaryFiles = [];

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

    public function test_a_pdf_is_stored_under_the_legacy_name_with_who_uploaded_it_and_is_audited(): void
    {
        $this->registroDatabase();
        $this->db->table('ccp_registro_contrato_documentos')->insert(['id' => 0, 'codigo' => 8, 'nombre_tipo' => 'precontractual', 'tipo' => 'estudio_previo', 'ruta' => 'legacy.pdf', 'fecha' => '2026-01-05']);

        $first = $this->attach(DocumentoContrato::PlanCompras, 'certificado.v2.PDF');
        $second = $this->attach(DocumentoContrato::PlanCompras, 'otro.pdf');

        $this->assertMatchesRegularExpression('/^precontractual_certificado_plan_compras_8_[0-9a-f]{12}\.pdf$/', $first);
        $this->assertTrue($this->disk()->exists('informacion/proyectos/temp/'.$second));
        $this->assertSame([0, 1, 2], $this->db->table('ccp_registro_contrato_documentos')->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id)->all());
        $row = $this->db->table('ccp_registro_contrato_documentos')->where('ruta', $second)->first();
        $this->assertSame(['Ana', '2026-03-10 08:00:00', 'S'], [$row->subido_por, $row->subido_en, $row->estado]);

        $files = $this->store()->files(8);
        $this->assertSame([DocumentoContrato::PlanCompras->value, DocumentoContrato::EstudioPrevio->value], array_keys($files));
        $this->assertSame([[$second, 'Certificado de plan de compras']], array_map(fn (array $file): array => [$file['file'], $file['name']], $files[DocumentoContrato::PlanCompras->value]));
        $this->assertNotNull($files[DocumentoContrato::PlanCompras->value][0]['url']);

        $audit = $this->db->table('auditoria')->orderBy('id')->first();
        $this->assertSame(['crear', 'Registro de contratos', '5'], [$audit->accion, $audit->nombre_funcion, $audit->consecutivo]);
        $this->assertStringContainsString('Archivo subido', $audit->detalle);
        $this->assertStringContainsString('Certificado de plan de compras', $audit->detalle);
    }

    public function test_only_pdf_files_are_accepted(): void
    {
        $this->registroDatabase();

        $this->expectException(InvalidRegistroContrato::class);
        $this->expectExceptionMessage('El archivo de "Matriz de riesgos" debe ser un PDF.');

        $this->attach(DocumentoContrato::MatrizRiesgos, 'matriz.pdf.exe');
    }

    public function test_otro_and_informes_keep_every_file_with_its_name(): void
    {
        $this->registroDatabase();
        $this->db->table('ccp_registro_contrato_documentos')->insert(['id' => 0, 'codigo' => 8, 'nombre_tipo' => 'postcontractual', 'tipo' => 'informes', 'ruta' => 'legacy.pdf']);

        $this->attach(DocumentoContrato::Informes, 'enero.pdf', ' Informe de enero ');
        $this->attach(DocumentoContrato::Informes, 'febrero.pdf', 'Informe de febrero');
        $this->attach(DocumentoContrato::OtroContractual, 'poliza.pdf', 'Póliza');

        $files = $this->store()->files(8);
        $this->assertSame(['Informes', 'Informe de enero', 'Informe de febrero'], array_column($files[DocumentoContrato::Informes->value], 'name'));
        $this->assertSame(['Póliza'], array_column($files[DocumentoContrato::OtroContractual->value], 'name'));
        $this->assertTrue(DocumentoContrato::OtroPrecontractual->takesMany());
        $this->assertFalse(DocumentoContrato::ActaInicio->takesMany());
    }

    public function test_a_file_of_a_kind_that_takes_many_needs_a_name(): void
    {
        $this->registroDatabase();

        $this->expectException(InvalidRegistroContrato::class);
        $this->expectExceptionMessage('Cada archivo de "Informes" necesita un nombre.');

        $this->attach(DocumentoContrato::Informes, 'enero.pdf', ' ');
    }

    public function test_deleting_marks_the_file_keeps_the_pdf_and_restoring_brings_it_back(): void
    {
        $this->registroDatabase();
        $older = $this->attach(DocumentoContrato::ActaInicio, 'a.pdf');
        $latest = $this->attach(DocumentoContrato::ActaInicio, 'b.pdf');

        $this->store()->detach(8, 5, $latest, $this->audit('Luis'));

        $this->assertSame([$older], array_column($this->store()->files(8)[DocumentoContrato::ActaInicio->value], 'file'));
        $this->assertTrue($this->disk()->exists('informacion/proyectos/temp/'.$latest));
        $history = $this->store()->history(8)[DocumentoContrato::ActaInicio->value];
        $this->assertSame([
            [$latest, 'N', false, 'Ana', 'Luis', '2026-03-10 08:00:00'],
            [$older, 'S', true, 'Ana', '', ''],
        ], array_map(fn (array $v): array => [$v['file'], $v['status'], $v['current'], $v['uploadedBy'], $v['deletedBy'], $v['deletedOn']], $history));
        $this->assertSame('eliminar', $this->db->table('auditoria')->orderByDesc('id')->value('accion'));

        $this->store()->restore(8, 5, $latest, $this->audit('Luis'));

        $this->assertSame([$latest], array_column($this->store()->files(8)[DocumentoContrato::ActaInicio->value], 'file'));
        $this->assertSame(['S', ''], array_values((array) $this->db->table('ccp_registro_contrato_documentos')->where('ruta', $latest)->select('estado', 'eliminado_por')->first()));
        $this->assertSame('editar', $this->db->table('auditoria')->orderByDesc('id')->value('accion'));
        $this->assertStringContainsString('Archivo restaurado', $this->db->table('auditoria')->orderByDesc('id')->value('detalle'));
    }

    public function test_a_file_is_changed_only_in_its_registration_and_state(): void
    {
        $this->registroDatabase();
        $file = $this->attach(DocumentoContrato::Informes, 'enero.pdf', 'Enero');

        $this->assertRefused('El archivo no existe en este registro.', fn () => $this->store()->detach(9, 5, $file, $this->audit()));
        $this->assertRefused('El archivo no está eliminado.', fn () => $this->store()->restore(8, 5, $file, $this->audit()));
        $this->store()->detach(8, 5, $file, $this->audit());
        $this->assertRefused('El archivo ya está eliminado.', fn () => $this->store()->detach(8, 5, $file, $this->audit()));
        $this->assertSame([], $this->store()->files(8));
        $this->assertCount(1, $this->store()->history(8)[DocumentoContrato::Informes->value]);
    }

    public function test_before_the_migrations_the_files_are_listed_and_what_needs_them_is_refused(): void
    {
        $this->registroDatabase();
        $this->db->statement('ALTER TABLE ccp_registro_contrato_documentos DROP COLUMN nombre, DROP COLUMN subido_por, DROP COLUMN subido_en, DROP COLUMN estado, DROP COLUMN eliminado_por, DROP COLUMN eliminado_en');

        $file = $this->attach(DocumentoContrato::ActaInicio, 'acta.pdf');

        $this->assertSame(['Acta de inicio'], array_column($this->store()->files(8)[DocumentoContrato::ActaInicio->value], 'name'));
        $this->assertSame('S', $this->store()->history(8)[DocumentoContrato::ActaInicio->value][0]['status']);
        $this->assertRefused('Para eliminar o restaurar archivos hay que actualizar la base de datos: cierre sesión y vuelva a ingresar.', fn () => $this->store()->detach(8, 5, $file, $this->audit()));
        $this->assertRefused('Para guardar los archivos de "Informes" con su nombre hay que actualizar la base de datos: cierre sesión y vuelva a ingresar.', fn () => $this->attach(DocumentoContrato::Informes, 'enero.pdf', 'Enero'));
    }

    private function attach(DocumentoContrato $kind, string $fileName, string $name = ''): string
    {
        return $this->store()->attach(8, 5, $kind, $this->upload($fileName), $name, $this->audit());
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
            $this->fail('Expected a refusal: '.$message);
        } catch (InvalidRegistroContrato $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }

    private function audit(string $user = 'Ana'): AuditoriaCdp
    {
        return new AuditoriaCdp(new AuditContext(11, 339, 7, '10.0.0.1', '2026-03-10 08:00:00'), '1006', $user, 'Registro de contratos');
    }

    private function store(): DocumentoContratoStore
    {
        return new DocumentoContratoStore($this->db, $this->disk());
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
        $tmp = (string) tempnam(sys_get_temp_dir(), 'doc');
        file_put_contents($tmp, '%PDF-1.4');
        $this->temporaryFiles[] = $tmp;

        return ['name' => $name, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => 8];
    }
}
