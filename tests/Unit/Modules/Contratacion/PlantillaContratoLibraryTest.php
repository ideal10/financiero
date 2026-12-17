<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion;

use Modules\Contratacion\PlantillaContrato;
use Modules\Contratacion\PlantillaContratoLibrary;
use Modules\Contratacion\InvalidPlantillaContrato;
use App\Storage;
use App\Storage\Zone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class PlantillaContratoLibraryTest extends TestCase
{
    private const string TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9A';

    private const string OTHER_TENANT = '01JBCD2V8Q4R7S9T1W3X5Y7Z9B';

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
    }

    private function library(string $tenant = self::TENANT): PlantillaContratoLibrary
    {
        return new PlantillaContratoLibrary(Storage::forTenant($tenant, Zone::Assets));
    }

    public function test_templates_are_stored_under_the_legacy_file_names(): void
    {
        $this->assertSame('plantillas/ACTA_DE_INICIO.docx', PlantillaContrato::StartRecord->path());
        $this->assertSame('plantillas/MINUTA_CPS.docx', PlantillaContrato::ServicesContract->path());
    }

    public function test_the_missing_template_message_names_the_template_and_where_to_upload_it(): void
    {
        $this->assertSame(
            'La entidad no tiene cargada la plantilla "Acta de inicio". Cárguela en Parametrización > Presupuesto > Plantillas de contratos.',
            PlantillaContrato::StartRecord->missingMessage(),
        );
    }

    public function test_a_tenant_without_templates_lists_them_as_missing(): void
    {
        $templates = $this->library()->all();

        $this->assertSame(['ACTA_DE_INICIO', 'MINUTA_CPS'], array_column($templates, 'key'));
        $this->assertSame([false, false], array_column($templates, 'stored'));
        $this->assertSame([null, null], array_column($templates, 'download_url'));
        $this->assertNull($this->library()->localPath(PlantillaContrato::StartRecord));
    }

    public function test_an_uploaded_template_is_stored_for_its_tenant_only(): void
    {
        $this->library()->store(PlantillaContrato::StartRecord, $this->upload('Acta Rosalía.docx', $this->wordDocument('acta')));

        $stored = $this->library()->all()[0];
        $this->assertTrue($stored['stored']);
        $this->assertGreaterThan(0, $stored['size']);
        $this->assertStringContainsString('p=plantillas%2FACTA_DE_INICIO.docx', (string) $stored['download_url']);
        $this->assertFileExists((string) $this->library()->localPath(PlantillaContrato::StartRecord));

        $this->assertFalse($this->library(self::OTHER_TENANT)->all()[0]['stored']);
        $this->assertNull($this->library(self::OTHER_TENANT)->localPath(PlantillaContrato::StartRecord));
    }

    public function test_an_upload_replaces_the_template_the_tenant_had(): void
    {
        $library = $this->library();
        $library->store(PlantillaContrato::ServicesContract, $this->upload('v1.docx', $this->wordDocument('first')));
        $library->store(PlantillaContrato::ServicesContract, $this->upload('v2.docx', $this->wordDocument('second')));

        $zip = new ZipArchive();
        $zip->open((string) $library->localPath(PlantillaContrato::ServicesContract));
        $this->assertSame('second', $zip->getFromName('word/document.xml'));
        $zip->close();
    }

    public function test_a_removed_template_is_missing_again(): void
    {
        $library = $this->library();
        $library->store(PlantillaContrato::StartRecord, $this->upload('acta.docx', $this->wordDocument('acta')));

        $library->remove(PlantillaContrato::StartRecord);
        $library->remove(PlantillaContrato::StartRecord);

        $this->assertNull($library->localPath(PlantillaContrato::StartRecord));
    }

    /**
     * @return array<string, array{0: callable(self): array{name: string, tmp_name: string, error: int, size: int}, 1: string}>
     */
    public static function refusedUploads(): array
    {
        return [
            'no file' => [fn (self $test): array => ['name' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0], 'Seleccione el archivo de la plantilla.'],
            'too large for PHP' => [fn (self $test): array => ['name' => 'a.docx', 'tmp_name' => '', 'error' => UPLOAD_ERR_INI_SIZE, 'size' => 0], 'La plantilla no puede superar los 10 MB.'],
            'too large' => [fn (self $test): array => ['size' => PlantillaContratoLibrary::MAX_BYTES + 1] + $test->upload('a.docx', $test->wordDocument('x')), 'La plantilla no puede superar los 10 MB.'],
            'another extension' => [fn (self $test): array => $test->upload('acta.pdf', $test->wordDocument('x')), 'La plantilla debe ser un documento de Word (.docx).'],
            'renamed file' => [fn (self $test): array => $test->upload('acta.docx', $test->file('not a zip')), 'La plantilla debe ser un documento de Word (.docx).'],
            'zip without a document' => [fn (self $test): array => $test->upload('acta.docx', $test->zip(['readme.txt' => 'x'])), 'La plantilla debe ser un documento de Word (.docx).'],
        ];
    }

    /**
     * @param  callable(self): array{name: string, tmp_name: string, error: int, size: int}  $file
     */
    #[DataProvider('refusedUploads')]
    public function test_uploads_that_are_not_word_documents_are_refused(callable $file, string $message): void
    {
        try {
            $this->library()->store(PlantillaContrato::StartRecord, $file($this));
            $this->fail('store() accepted the upload');
        } catch (InvalidPlantillaContrato $e) {
            $this->assertSame($message, $e->getMessage());
        }

        $this->assertNull($this->library()->localPath(PlantillaContrato::StartRecord));
    }

    /**
     * @return array{name: string, tmp_name: string, error: int, size: int}
     */
    public function upload(string $name, string $tmp): array
    {
        return ['name' => $name, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => (int) filesize($tmp)];
    }

    /**
     * A minimal .docx package whose document part holds $body.
     */
    public function wordDocument(string $body): string
    {
        return $this->zip(['[Content_Types].xml' => '<Types/>', 'word/document.xml' => $body]);
    }

    /**
     * @param  array<string, string>  $entries
     */
    public function zip(array $entries): string
    {
        $file = $this->file('');
        $zip = new ZipArchive();
        $zip->open($file, ZipArchive::OVERWRITE);
        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }
        $zip->close();

        return $file;
    }

    public function file(string $contents): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'template-test-');
        file_put_contents($file, $contents);
        $this->temporaryFiles[] = $file;

        return $file;
    }
}
