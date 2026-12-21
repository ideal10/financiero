<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\ActoAdministrativo;

use App\Pdf\Issuer;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativo;
use Modules\Presupuesto\ActoAdministrativo\ActoAdministrativoPdf;
use Modules\Presupuesto\ActoAdministrativo\BusquedaActoAdministrativoFilters;
use Modules\Presupuesto\ActoAdministrativo\BusquedaActoAdministrativoPdf;
use Modules\Presupuesto\ActoAdministrativo\BusquedaActoAdministrativoSpreadsheet;
use Modules\Presupuesto\ActoAdministrativo\ListadoActosAdministrativos;
use PHPUnit\Framework\TestCase;

final class ExportacionActoAdministrativoTest extends TestCase
{
    public function test_the_totals_leave_annulled_acts_out_and_the_subtitle_names_the_filters(): void
    {
        $list = $this->list();

        $this->assertSame(['initial' => 1000.0, 'addition' => 500.0, 'reduction' => 0.0, 'transfer' => 20.0], $list->totals());
        $this->assertSame('Del 01/01/2026 al 31/12/2026 · Buscar: tras · 3 actos · Los totales no incluyen los anulados', $list->subtitle());
    }

    public function test_the_excel_lists_every_act_with_its_names_and_totals(): void
    {
        $sheet = (new BusquedaActoAdministrativoSpreadsheet(new Issuer('MUNICIPIO', '800123-1'), $this->list(), '19/12/2026 09:00'))->build()->getActiveSheet();

        $this->assertSame('ACTOS ADMINISTRATIVOS', $sheet->getCell('B3')->getValue());
        $this->assertSame(
            ['Id', 'Número', 'Vigencia', 'Fecha', 'Tipo de acto', 'Tipo de acuerdo', 'Descripción', 'Inicial', 'Adición', 'Reducción', 'Traslado', 'Estado'],
            $sheet->rangeToArray('A6:L6', null, false, false)[0],
        );
        $this->assertSame(['10/03/2026', 'Por decreto', 'Modificación', 'Activo'], [
            $sheet->getCell('D7')->getFormattedValue(), $sheet->getCell('E7')->getValue(), $sheet->getCell('F7')->getValue(), $sheet->getCell('L7')->getValue(),
        ]);
        $this->assertSame(['Anulado', 'TOTAL', 1000.0, 500.0, 20.0], [
            $sheet->getCell('L9')->getValue(), $sheet->getCell('A10')->getValue(), $sheet->getCell('H10')->getValue(), $sheet->getCell('I10')->getValue(), $sheet->getCell('K10')->getValue(),
        ]);
    }

    public function test_the_listing_pdf_and_the_act_pdf_render(): void
    {
        $issuer = new Issuer('Municipio de Prueba', '800000000');
        $listing = (new BusquedaActoAdministrativoPdf($issuer, $this->list(), null, 'jdoe', '10.0.0.1', '19/12/2026 09:00'))->build();
        $act = new ActoAdministrativoPdf($issuer, $this->act(1, 'I', 'N', initial: 1000.0), null, 'jdoe', '10.0.0.1', ['/nonexistent/anulado.png']);
        $modification = new ActoAdministrativoPdf($issuer, $this->act(2, 'M', 'S', addition: 500.0, description: str_repeat('Texto largo del acto. ', 40)));

        $this->assertStringStartsWith('%PDF-', $listing->render()->Output('', 'S'));
        $this->assertStringStartsWith('%PDF-', $act->render()->Output('', 'S'));
        $this->assertSame(1, $modification->render()->getNumPages());
    }

    private function list(): ListadoActosAdministrativos
    {
        return new ListadoActosAdministrativos(
            new BusquedaActoAdministrativoFilters('2026-01-01', '2026-12-31', 'tras'),
            [
                $this->act(3, 'M', 'S', addition: 500.0, transfer: 20.0),
                $this->act(2, 'I', 'F', initial: 1000.0),
                $this->act(1, 'M', 'N', addition: 999.0),
            ],
        );
    }

    private function act(int $id, string $agreementType, string $status, float $initial = 0.0, float $addition = 0.0, float $transfer = 0.0, string $description = 'Traslado'): ActoAdministrativo
    {
        return new ActoAdministrativo($id, $id * 10, '2026', '2026-03-10', 3, $agreementType, $description, $initial, $addition, 0.0, $transfer, '', $status);
    }
}
