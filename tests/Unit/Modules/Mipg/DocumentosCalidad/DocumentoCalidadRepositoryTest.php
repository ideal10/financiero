<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\DocumentosCalidad;

use App\Storage;
use Modules\Mipg\DocumentosCalidad\DocumentoCalidadRepository;
use PHPUnit\Framework\TestCase;

final class DocumentoCalidadRepositoryTest extends TestCase
{
    use DocumentoCalidadTables;

    private const string FOLDER = 'informacion/calidad_documental/documentos/';

    private function repository(): DocumentoCalidadRepository
    {
        $this->qualityDatabase();
        Storage::fake();
        $files = Storage::uploads();
        $files->put(self::FOLDER . 'GFI-50223-PO-001.pdf', 'uno');
        $files->put(self::FOLDER . 'GFI-50223-PR-007.docx', 'siete');
        $files->put('informacion/calidad_documental/cambios/GFI-50223-PO-001.txt', "Se ajustó\n");

        return new DocumentoCalidadRepository($this->throwawayConnection(), $files);
    }

    public function test_a_document_carries_its_version_responsible_changes_and_file(): void
    {
        $this->assertSame([
            'code' => 'GFI-50223-PO-001', 'sequence' => 1, 'process' => 2, 'type' => 1, 'policy' => 2, 'alternate_code' => 'A-1', 'title' => 'POLÍTICA',
            'is_repealed' => false, 'is_in_improvement' => true, 'improvement_on' => '2024-06-01', 'version' => '1.2', 'approved_on' => '2024-05-06',
            'responsible_identification' => '100', 'responsible_name' => 'ANA PEREZ', 'is_change' => true, 'changes' => 'Se ajustó', 'file' => 'GFI-50223-PO-001.pdf',
        ], $this->repository()->documents()[0]);
    }

    public function test_a_document_that_points_to_the_row_of_another_gets_the_file_with_its_own_code(): void
    {
        [, $withoutRow, $withoutFile] = $this->repository()->documents();

        $this->assertSame(['GFI-50223-PR-007', 'GFI-50223-PR-007.docx', '', null, true], [$withoutRow['code'], $withoutRow['file'], $withoutRow['version'], $withoutRow['approved_on'], $withoutRow['is_repealed']]);
        $this->assertSame([18, null, ''], [$withoutFile['process'], $withoutFile['file'], $withoutFile['responsible_name']]);
    }

    public function test_the_catalogs_and_the_code_of_the_entity(): void
    {
        $repository = $this->repository();

        $this->assertSame('50223', $repository->entityCode());
        $this->assertSame([['number' => 1, 'name' => 'POLITICA', 'prefix' => 'PO', 'is_active' => true], ['number' => 4, 'name' => 'PROCEDIMIENTO', 'prefix' => 'PR', 'is_active' => false]], $repository->types());
        $this->assertSame([['number' => 2, 'name' => 'POLÍTICA DE RIESGO', 'is_active' => true], ['number' => 10, 'name' => 'OTRA', 'is_active' => false]], $repository->policies());
    }
}
