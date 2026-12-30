<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Pdf\Issuer;
use App\Spreadsheet\ListingSpreadsheet;
use Modules\Administracion\Auditoria\AuditoriaPdf;
use Modules\Administracion\Auditoria\AuditoriaSpreadsheet;
use Modules\Administracion\Auditoria\RegistroAuditoria;
use PHPUnit\Framework\TestCase;

final class AuditoriaExportTest extends TestCase
{
    public function test_the_spreadsheet_has_every_record_with_its_date_and_time_apart(): void
    {
        $sheet = (new AuditoriaSpreadsheet(new Issuer('ALCALDÍA', '800'), 'Módulo: Tesoreria', self::records(3), '28/12/2026 10:00'))->build()->getActiveSheet();
        $row = ListingSpreadsheet::HEADER_ROW + 1;

        $this->assertSame('Módulo: Tesoreria   ·   Generado el 28/12/2026 10:00', $sheet->getCell('B4')->getValue());
        $this->assertSame(
            ['1', 'Tesoreria', 'Egresos', 'Egresos ccpet', 'Ana', 'Cajero', 'Sin clasificar', '0245', '18/12/2026', '03:42PM', '1.1.1.1'],
            array_map(static fn (string $column): string => $sheet->getCell($column.$row)->getFormattedValue(), range('A', 'K')),
        );
        $this->assertSame('3 registros', $sheet->getCell('A'.($row + 3))->getValue());
    }

    public function test_the_pdf_is_built_over_several_pages(): void
    {
        $pdf = (new AuditoriaPdf(new Issuer('ALCALDÍA', '800'), 'Sin filtros', self::records(60)))->build()->render();

        $this->assertGreaterThan(1, $pdf->getNumPages());
        $this->assertStringStartsWith('%PDF', $pdf->Output('', 'S'));
    }

    /**
     * @return list<RegistroAuditoria>
     */
    private static function records(int $count): array
    {
        return array_map(
            static fn (int $id): RegistroAuditoria => new RegistroAuditoria($id, 'Tesoreria', 'Egresos', 'Egresos ccpet', '', 'Ana', 'Cajero', '0245', '2026-12-18 15:42:10', '1.1.1.1', false),
            range(1, $count),
        );
    }
}
