<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RetencionPago;

use Modules\Tesoreria\Parametrizacion\FiltroListado;
use Modules\Tesoreria\RetencionPago\RetencionPagoDetail;
use PHPUnit\Framework\TestCase;

final class RetencionPagoRepositoryTest extends TestCase
{
    use WithholdingTables;

    public function test_the_list_is_in_numeric_code_order_with_the_last_budget_line(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '10', 'ICA', lines: [['10', '20', '-1', 50, '1.1.01', 'C-1', '1.2.1'], ['10', '20', '-1', 50, '1.1.02', '1234567', '1.2.1']]);
        $this->storedWithholding($con, '9', 'RETEFUENTE', 'N');

        $rows = $this->repository()->search();

        $this->assertSame(['9', '10'], array_column($rows, 'code'));
        $this->assertSame(['code' => '10', 'name' => 'ICA', 'active' => true, 'type_label' => 'Compuesto', 'value' => 2.5, 'owner' => 'Propia', 'accounts' => ['1.1.01', '1.1.02'], 'anomalies' => []], $rows[1]);
        $this->assertSame([false, []], [$rows[0]['active'], $rows[0]['accounts']]);
        $this->assertSame([['type' => 'Sin detalle', 'message' => 'No tiene detalle (conceptos y porcentaje).', 'error' => true]], $rows[0]['anomalies']);
        $this->assertTrue($this->repository()->diagnosis('9')->isBlocking());
        $this->assertNull($this->repository()->diagnosis('99'));
        $this->assertSame(['9'], array_column($this->repository()->search(FiltroListado::fromInput(['situacion' => 'inactiva', 'anomalia' => 'Sin detalle'])), 'code'));
        $this->assertSame(['10'], array_column($this->repository()->search(FiltroListado::fromInput(['situacion' => 'completa'])), 'code'));
    }

    public function test_it_finds_a_withholding_with_its_lines_named_by_the_catalogs(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '5', lines: [['10', '20', '-1', 60, '1.1.01', 'C-1', '1.2.1']]);

        $withholding = $this->repository()->find('5');

        $this->assertInstanceOf(RetencionPagoDetail::class, $withholding);
        $this->assertSame(2.5, $withholding->value);
        $this->assertTrue($withholding->isVat);
        $this->assertSame('M', $withholding->destination);
        $line = $withholding->lines[0];
        $this->assertSame(['code' => '10', 'name' => 'CAUSA RETEFUENTE', 'type' => 'RE'], $line['causation']);
        $this->assertSame(['code' => '', 'name' => '', 'type' => ''], $line['sgr']);
        $this->assertSame(['code' => '1.1.01', 'name' => 'IMPUESTO A'], $line['account']);
        $this->assertSame('1', $line['classifier']);
        $this->assertSame(['code' => 'C-1', 'name' => 'ENTIDAD'], $line['classifier_account']);
        $this->assertSame(['code' => '16', 'name' => 'ALCALDIA'], $line['section']);
        $this->assertSame('Nacional', $line['destination_label']);
        $this->assertSame(60.0, $withholding->percentageTotal());
        $this->assertNull($this->repository()->find('99'));
    }

    public function test_codes_the_catalogs_do_not_know_are_shown_empty_as_editar_did(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '5', lines: [['20', '10', '-1', 100, '1.1.02-001', '1234567', '9.9']]);

        $line = $this->repository()->find('5')->lines[0];

        $this->assertSame('', $line['causation']['code']);
        $this->assertSame('', $line['income']['code']);
        $this->assertSame('', $line['source']['code']);
        $this->assertSame('9.9', $line['stored']['source']);
        $this->assertSame('9.9', RetencionPagoDetail::label($line['source'], $line['stored']['source']));
        $this->assertSame('', RetencionPagoDetail::label($line['sgr'], $line['stored']['sgr']));
    }

    public function test_a_stored_auxiliary_account_keeps_its_code_and_classifier(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '5', lines: [['10', '20', '-1', 100, '1.1.02-001', '1234567', '1.2.1']]);

        $line = $this->repository()->find('5')->lines[0];

        $this->assertSame('1.1.02-001', $line['account']['code']);
        $this->assertSame('2', $line['classifier']);
        $this->assertSame('1234567', $line['classifier_account']['code']);
    }

    public function test_a_withholding_that_never_said_if_it_is_for_third_parties_says_so(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '5');
        $this->assertTrue($this->repository()->find('5')->isThirdPartiesDefined);
        $con->query("UPDATE tesoretenciones SET terceros = ''");

        $this->assertFalse($this->repository()->find('5')->toArray()['third_parties_defined']);
    }

    public function test_lines_stored_under_another_key_are_not_seen(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '5', lines: [['10', '20', '-1', 100, '1.1.01', '', '1.2.1']], key: '61');

        $this->assertSame([], $this->repository()->find('5')->lines);
    }

    public function test_lines_sharing_a_cod_presu_are_each_joined_to_their_own_budget_line(): void
    {
        $con = $this->withholdingDatabase();
        $this->storedWithholding($con, '5', lines: [['10', '20', '-1', 50, '1.1.01', 'C-1', '1.2.1'], ['10', '20', '-1', 50, '1.1.02', '', '1.2.1']]);
        $con->query("UPDATE tesoretenciones_det SET cod_presu = '100'");
        $con->query('UPDATE tesoretenciones_det_presu SET cod_presu = 100');

        $lines = $this->repository()->find('5')->lines;

        $this->assertSame(['1.1.01', '1.1.02'], array_column(array_column($lines, 'stored'), 'account'));
    }

    public function test_neighbors_and_who_created_it(): void
    {
        $con = $this->withholdingDatabase();
        foreach (['01', '2', '10'] as $code) {
            $this->storedWithholding($con, $code);
        }
        $con->query("INSERT INTO teso_auditoria (teso_funciones_id, accion, cedula, usuario, ip, consecutivo) VALUES (2, 'Editar', '1', 'otro', '', '2'), (2, 'Crear', '1', 'jdoe', '', '2')");

        $this->assertSame(['previous' => '01', 'next' => '10'], $this->repository()->neighbors('2'));
        $this->assertSame(['previous' => '2', 'next' => null], $this->repository()->neighbors('10'));
        $this->assertSame('jdoe', $this->repository()->createdBy('2'));
        $this->assertSame('', $this->repository()->createdBy('10'));
    }
}
