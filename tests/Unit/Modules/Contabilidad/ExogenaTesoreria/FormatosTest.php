<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ExogenaTesoreria;

use Modules\Contabilidad\ExogenaTesoreria\Formato\DocumentoForm;
use Modules\Contabilidad\ExogenaTesoreria\Formato\DocumentoRecorder;
use Modules\Contabilidad\ExogenaTesoreria\Formato\DocumentoRepository;
use Modules\Contabilidad\ExogenaTesoreria\Formato\ExcelDian;
use Modules\Contabilidad\ExogenaTesoreria\Formato\FilaExogena;
use Modules\Contabilidad\ExogenaTesoreria\Formato\FormatoExogena;
use Modules\Contabilidad\ExogenaTesoreria\Formato\GeneradorExogena;
use Modules\Contabilidad\ExogenaTesoreria\Formato\ListadoEgresos;
use Modules\Contabilidad\ExogenaTesoreria\InvalidExogenaTesoreria;
use mysqli;
use PHPUnit\Framework\TestCase;

final class FormatosTest extends TestCase
{
    use TesoreriaTables;

    public function test_1001_takes_live_payment_orders_and_repeats_a_withholding_per_entity_destination(): void
    {
        $con = $this->treasuryDatabase();
        $con->query("INSERT INTO tesoordenpago (id_orden, fecha, vigencia, tercero, conceptorden, valorpagar, estado) VALUES (1, '2025-02-01', '2025', '100', 'Obra', 1000, 'S'), (2, '2025-03-01', '2025', '900', 'Anulada', 5, 'N'), (3, '2025-04-01', '2025', '900', 'Reversada', 5, 'R'), (4, '2024-04-01', '2024', '900', 'Otro año', 5, 'S')");
        $con->query("INSERT INTO tesoretenciones VALUES ('1', 'R1', '0'), ('2', 'R2', '1')");
        $con->query("INSERT INTO tesoretenciones_det VALUES ('R1', 'N'), ('R1', 'N'), ('R2', 'N'), ('R2', 'M')");
        $con->query("INSERT INTO tesoordenpago_retenciones VALUES ('1', 1, 25), ('2', 1, 4)");

        $rows = $this->generate(FormatoExogena::F1001);

        $this->assertCount(1, $rows);
        $this->assertSame([1, 1000.0, 50.0, 4.0, 'EG', 'EGRESOS Obra'], [$rows[0]->egreso, $rows[0]->valor, $rows[0]->retefte, $rows[0]->reteiva, $rows[0]->fuente, $rows[0]->detalle]);
        $shown = $rows[0]->toArray('PEÑA ANA');
        $this->assertSame([0, 'CXP OBRA', 'S'], [$shown['egreso'], $shown['descripcion'], $shown['estado']]);
    }

    public function test_1001_takes_egresses_when_the_parameter_says_so(): void
    {
        $con = $this->treasuryDatabase();
        $con->query('UPDATE tesoparametros SET conta_pago = 2');
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, valortotal, valorpago, concepto, tercero, estado) VALUES (7, 1, '2025-02-01', '2025', 1000, 900, 'Pago', '100', 'S'), (8, 2, '2025-02-01', '2025', 50, 50, 'Anulado', '100', 'N')");

        $rows = $this->generate(FormatoExogena::F1001);

        $this->assertCount(1, $rows);
        $this->assertSame([7, 1, 1000.0, 'EGRESOS Pago'], [$rows[0]->egreso, $rows[0]->orden, $rows[0]->valor, $rows[0]->detalle]);
    }

    public function test_parafiscal_1001_takes_the_fiscal_parameter_party_and_shows_the_amount_as_withholding(): void
    {
        $con = $this->payroll();

        $rows = $this->generate(FormatoExogena::F1001Y2276);

        $this->assertCount(2, $rows);
        $byParty = array_column(array_map(static fn (FilaExogena $row): array => [$row->tercero, $row], $rows), 1, 0);
        $this->assertSame(['900', 40.0, 0.0, '', 'EN'], [$byParty['900']->tercero, $byParty['900']->valor, $byParty['900']->retefte, $byParty['900']->concepto, $byParty['900']->fuente]);
        $this->assertSame(40.0, $byParty['900']->toArray('')['retefte']);

        $result = $this->recorder()->create(FormatoExogena::F1001Y2276, $this->form(), FilaExogena::fingerprint($rows), ['', ''], $this->audit());

        $this->assertSame(['id' => 1, 'saved' => 2, 'skipped' => 0], $result);
        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM exogena_det_1001_2276'));
    }

    public function test_2276_proposes_the_internal_code_and_repeats_the_egress_withholding(): void
    {
        $this->payroll();

        $rows = $this->generate(FormatoExogena::F2276);

        $this->assertSame([['01', '101', 2000.0, 80.0, '100'], ['02', '', 30.0, 80.0, '100']], array_map(static fn (FilaExogena $row): array => [$row->tipo, $row->concepto, $row->valor, $row->retefte, $row->tercero], $this->byType($rows)));
    }

    public function test_1009_takes_unpaid_orders_and_the_balance_of_partly_paid_ones(): void
    {
        $con = $this->treasuryDatabase();
        $con->query("INSERT INTO tesoordenpago (id_orden, fecha, vigencia, tercero, conceptorden, valorpagar, estado) VALUES (1, '2025-01-01', '2025', '100', 'Sin pago', 100, 'S'), (5, '2025-01-01', '2025', '100', 'Anulada', 100, 'N'), (2, '2025-01-01', '2025', '100', 'Parcial', 100, 'S'), (3, '2025-01-01', '2025', '100', 'Pagada', 100, 'S'), (4, '2025-01-01', '2025', '100', 'Reversada', 100, 'R')");
        $con->query("INSERT INTO tesoegresos (id_egreso, id_orden, fecha, vigencia, valortotal, valorpago, concepto, tercero, estado) VALUES (7, 2, '2025-02-01', '2025', 30, 30, 'x', '100', 'S'), (8, 3, '2025-02-01', '2025', 100, 100, 'x', '100', 'S')");
        $con->query('INSERT INTO tesoegresos_det (id_egreso, id_orden) VALUES (7, 2)');

        $rows = $this->generate(FormatoExogena::F1009);

        $this->assertSame([[2, 70.0], [1, 100.0]], array_map(static fn (FilaExogena $row): array => [$row->orden, $row->valor], $rows));
    }

    public function test_saving_checks_the_lines_and_writes_an_audit(): void
    {
        $con = $this->payroll();
        $rows = $this->generate(FormatoExogena::F2276);

        $result = $this->recorder()->create(FormatoExogena::F2276, $this->form(), FilaExogena::fingerprint($rows), ['101', '102'], $this->audit());

        $this->assertSame(['id' => 1, 'saved' => 2, 'skipped' => 0], $result);
        $this->assertSame([['1', '2026-01-15', '2025', 'Exógena', 'S']], $this->rows($con, 'SELECT * FROM exogena_cab_2276'));
        $this->assertSame([['crear', '1']], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));
    }

    public function test_saving_is_refused_when_the_treasury_documents_changed(): void
    {
        $con = $this->payroll();
        $fingerprint = FilaExogena::fingerprint($this->generate(FormatoExogena::F2276));
        $con->query('UPDATE tesoegresosnomina SET retenciones = 1');

        try {
            $this->recorder()->create(FormatoExogena::F2276, $this->form(), $fingerprint, ['101', '102'], $this->audit());
            $this->fail('The lines had changed.');
        } catch (InvalidExogenaTesoreria) {
            $this->assertSame([], $this->rows($con, 'SELECT * FROM exogena_cab_2276'));
        }
    }

    public function test_a_closed_year_is_refused(): void
    {
        $this->treasuryDatabase();

        $this->expectException(InvalidExogenaTesoreria::class);
        $this->recorder()->create(FormatoExogena::F1001, DocumentoForm::fromInput(['fecha' => '2026-01-15', 'vigencia' => '2024', 'descripcion' => 'x']), FilaExogena::fingerprint([]), [], $this->audit());
    }

    public function test_ver_changes_the_codes_only_and_keeps_the_status(): void
    {
        $con = $this->treasuryDatabase();
        $con->query("INSERT INTO exogena_cab VALUES (4, '2026-01-15', '2025', 'Doc', 'N')");
        $con->query("INSERT INTO exogena_det VALUES (4, '101', 1, 1, '2025-01-01', '100', 'd', 10, 1, 0, 'EG'), (4, '', 2, 2, '2025-01-01', '900', 'e', 20, 0, 0, 'EG')");
        $repository = new DocumentoRepository($this->throwawayConnection());
        $rows = $repository->rows(FormatoExogena::F1001, 4);

        $count = $this->recorder()->updateConcepts(FormatoExogena::F1001, 4, FilaExogena::fingerprint($rows), ['101', '105'], $this->audit());

        $this->assertSame(1, $count);
        $this->assertSame([['101', '1', '10'], ['105', '2', '20']], $this->rows($con, 'SELECT concepto, id_egre, valor FROM exogena_det ORDER BY id_egre'));
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM exogena_cab'));
        $this->assertSame([['editar']], $this->rows($con, 'SELECT accion FROM auditoria'));
    }

    public function test_the_csv_has_each_value_under_its_heading(): void
    {
        $con = $this->treasuryDatabase();
        $con->query("INSERT INTO tesoordenpago (id_orden, fecha, vigencia, cc, tercero, conceptorden, valorrp, valorpagar, estado) VALUES (1, '2025-02-01', '2025', '01', '100', 'Obra', 1500, 1000, 'S')");

        $csv = ListadoEgresos::csv($this->generate(FormatoExogena::F1001), ['100' => 'PEÑA ANA']);

        $this->assertSame("\u{FEFF}CONCEPTO;EGRESO;TIPO;ORDEN;\"DOC TERCERO\";TERCERO;FECHA;VALOR;\"RETENCION EN LA FUENTE\";\"RETE IVA\";DESCRIPCION;ESTADO\n;0;;1;100;\"PEÑA ANA\";2025-02-01;1000.00;0.00;0.00;\"CXP OBRA\";S\n", $csv);
    }

    public function test_the_pdf_numbers_the_lines_and_prints_their_amount(): void
    {
        $this->payroll();

        $lines = ListadoEgresos::pdfRows($this->byType($this->generate(FormatoExogena::F2276)), []);

        $this->assertSame([['1', '2.000,00'], ['2', '30,00']], array_map(static fn (array $line): array => [$line[0], $line[5]], $lines));
    }

    public function test_the_1001_workbook_sums_by_concept_and_party_and_leaves_internal_codes_out(): void
    {
        $con = $this->treasuryDatabase();
        $con->query("INSERT INTO contcodigosinternos VALUES (1, '101', 'Sueldo', 'S')");
        $con->query("INSERT INTO exogena_cab VALUES (4, '2026-01-15', '2025', 'Doc', 'S')");
        $con->query("INSERT INTO exogena_det VALUES (4, '5002', 1, 1, '2025-01-01', '100', 'd', 10.4, 2, 1, 'EG'), (4, '5002', 2, 2, '2025-01-01', '100', 'e', 10.4, 0, 0, 'EG'), (4, '101', 3, 3, '2025-01-01', '100', 'e', 99, 0, 0, 'EG')");
        $db = $this->throwawayConnection();
        $document = (new DocumentoRepository($db))->find(FormatoExogena::F1001, 4);

        $sheet = (new ExcelDian($db))->build(FormatoExogena::F1001, $document, dirname(__DIR__, 5).'/formatos/Formato 1001.xlsx')->getActiveSheet();

        $this->assertSame('5002', $sheet->getCell('A4')->getValue());
        $this->assertSame('PEÑA', $sheet->getCell('D4')->getValue());
        $this->assertEquals([21, 2, 1], [$sheet->getCell('N4')->getValue(), $sheet->getCell('Q4')->getValue(), $sheet->getCell('S4')->getValue()]);
        $this->assertNull($sheet->getCell('A5')->getValue());
    }

    /** One egress with a salary of two lines and two parafiscal ones. */
    private function payroll(): mysqli
    {
        $con = $this->treasuryDatabase();
        $con->query("INSERT INTO tesoegresosnomina (id_egreso, id_orden, fecha, vigencia, valortotal, retenciones, valorpago, concepto, tercero, estado) VALUES (5, 9, '2025-01-31', '2025', 3000, 80, 2920, 'Enero', '100', 'S'), (6, 9, '2025-01-31', '2025', 1, 0, 1, 'Anulado', '100', 'N')");
        $con->query("INSERT INTO tesoegresosnomina_det (id_egreso, tipo, tercero, valor, ndes, valordevengado) VALUES (5, '01', '100', 1500, '', 2000), (5, '02', '100', 30, '', 30), (5, 'F', '1', 40, '7', 0), (5, 'SR', '950', 12, '', 0), (6, '01', '100', 1, '', 1)");
        $con->query("INSERT INTO humparametrosliquida VALUES ('7', '8', '9', '', '', '')");
        $con->query("INSERT INTO admfiscales VALUES ('2025', '900', '', '', '', '', '')");
        $con->query("INSERT INTO contcodigosinternos VALUES (1, '101', 'Sueldo', 'S')");
        $con->query("INSERT INTO contcodigosinternos_det VALUES (1, 1, '01', 'SUELDO', '01', 'S')");

        return $con;
    }

    /**
     * @param  list<FilaExogena>  $rows
     * @return list<FilaExogena>
     */
    private function byType(array $rows): array
    {
        usort($rows, static fn (FilaExogena $a, FilaExogena $b): int => strcmp($a->tipo, $b->tipo));

        return $rows;
    }

    /**
     * @return list<FilaExogena>
     */
    private function generate(FormatoExogena $format): array
    {
        return (new GeneradorExogena($this->throwawayConnection()))->rows($format, '2025');
    }

    private function recorder(): DocumentoRecorder
    {
        $db = $this->throwawayConnection();

        return new DocumentoRecorder($db, new DocumentoRepository($db), new GeneradorExogena($db));
    }

    private function form(): DocumentoForm
    {
        return DocumentoForm::fromInput(['fecha' => '2026-01-15', 'vigencia' => '2025', 'descripcion' => 'Exógena']);
    }
}
