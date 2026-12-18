<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use Modules\Tesoreria\DevolucionComision\DevolucionComisionRepository;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The repository reads what DevolucionComisionModel read; each kept quirk
 * has its own test.
 */
final class DevolucionComisionRepositoryTest extends TestCase
{
    use RefundTables;

    public function test_it_lists_the_refunds_newest_first_with_the_beneficiary(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con, date: '2026-03-01');
        $this->savedRefund($con, obligation: 12, date: '2026-03-05', status: 'N', value: '50.5');

        $result = $this->repository()->search(new DevolucionComisionSearch());

        $this->assertSame(2, $result['total']);
        $this->assertSame([
            ['number' => 2, 'date' => '2026-03-05', 'obligation' => '12', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'obligation_value' => 900.0, 'value' => 50.5, 'detail' => 'REINTEGRO', 'status' => 'N'],
            ['number' => 1, 'date' => '2026-03-01', 'obligation' => '10', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'obligation_value' => 900.0, 'value' => 200.0, 'detail' => 'REINTEGRO', 'status' => 'S'],
        ], $result['rows']);
    }

    public function test_the_dates_filter_only_when_both_are_given(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con, date: '2026-03-01');
        $this->savedRefund($con, obligation: 12, date: '2026-04-01');

        $this->assertSame([1], $this->numbers(new DevolucionComisionSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31')));
        $this->assertSame([2, 1], $this->numbers(new DevolucionComisionSearch(dateFrom: '2026-03-01')));
    }

    public function test_the_text_finds_the_number_but_the_obligation_and_beneficiary_escape_the_dates(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con, date: '2026-03-01');
        $this->savedRefund($con, obligation: 12, date: '2026-04-01');
        $march = fn (string $text): DevolucionComisionSearch => new DevolucionComisionSearch($text, '2026-03-01', '2026-03-31');

        $this->assertSame([1], $this->numbers($march('1')));
        // The legacy "AND id = x OR cod_obligacion = x OR tercero = 'x'" had no parentheses.
        $this->assertSame([2], $this->numbers($march('12')));
        $this->assertSame([2, 1], $this->numbers($march('900')));
        $this->assertSame([], $this->numbers($march('abc')));
    }

    public function test_an_obligation_with_a_reversal_row_lists_its_refund_twice(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con);
        $con->query("INSERT INTO tesoordenpago VALUES (10, '2026-02-02', '2026', 3, '900', 'REVERSION', 1000, 100, 'R', '401')");

        $result = $this->repository()->search(new DevolucionComisionSearch());

        $this->assertSame(2, $result['total']);
        $this->assertSame([1, 1], array_column($result['rows'], 'number'));
    }

    public function test_it_pages_the_results(): void
    {
        $con = $this->refundDatabase();
        for ($i = 0; $i < 27; $i++) {
            $this->savedRefund($con, status: 'N');
        }

        $page = $this->repository()->search(new DevolucionComisionSearch(page: 2));

        $this->assertSame(27, $page['total']);
        $this->assertSame([2, 1], array_column($page['rows'], 'number'));
        $this->assertCount(27, $this->repository()->search(new DevolucionComisionSearch(perPage: null))['rows']);
    }

    public function test_it_finds_a_refund_with_its_names_and_voucher_lines(): void
    {
        $con = $this->refundDatabase();
        $number = $this->savedRefund($con, value: '250');
        $this->voucherLine($con, $number, '111005', 250, 0);
        $this->voucherLine($con, $number, '5101', 0, 250);
        $this->voucherLine($con, $number, '9999', 10, 40);

        $refund = $this->repository()->find($number);

        $this->assertNotNull($refund);
        $this->assertSame('VIATICOS COMISION BOGOTA', $refund->purpose);
        $this->assertSame('ANA PEREZ', $refund->thirdPartyName);
        $this->assertSame('BANCO AGRARIO', $refund->bankName);
        $this->assertSame('Activo', $refund->statusLabel());
        // Each line prints on the side of its balance; an account outside the chart reads "Cuenta no creada".
        $this->assertSame([
            ['account' => '111005', 'name' => 'CUENTA CORRIENTE AGRARIO', 'detail' => 'Devolucion de comision', 'debit' => 250.0, 'credit' => 0.0],
            ['account' => '5101', 'name' => 'VIATICOS', 'detail' => 'Devolucion de comision', 'debit' => 0.0, 'credit' => 250.0],
            ['account' => '9999', 'name' => 'Cuenta no creada', 'detail' => 'Devolucion de comision', 'debit' => 0.0, 'credit' => 40.0],
        ], $refund->accountingEntries);
        $this->assertNull($this->repository()->find(99));
    }

    public function test_names_come_from_the_first_document_starting_with_the_one_stored(): void
    {
        $con = $this->refundDatabase();
        $con->query("DELETE FROM terceros WHERE cedulanit = '900'");
        $con->query("INSERT INTO terceros (cedulanit, razonsocial) VALUES ('9001', 'EMPRESA   NUEVE   MIL')");
        $this->savedRefund($con);

        $this->assertSame('EMPRESA NUEVE MIL', $this->repository()->find(1)?->thirdPartyName);
    }

    public function test_neighbors_and_who_made_it(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con);
        $this->savedRefund($con, status: 'N');
        $this->savedRefund($con, status: 'N');
        $con->query("INSERT INTO teso_auditoria (teso_funciones_id, accion, cedula, usuario, ip, consecutivo) VALUES (11, 'Crear', 'x', 'otro', '', '2'), (12, 'Crear', 'jdoe', 'jdoe', '', '2')");
        $repository = $this->repository();

        $this->assertSame(['previous' => 1, 'next' => 3], $repository->neighbors(2));
        $this->assertSame(['previous' => null, 'next' => 2], $repository->neighbors(1));
        $this->assertSame('jdoe', $repository->createdBy(2));
        $this->assertSame('', $repository->createdBy(1));
        $this->assertSame('Jane Doe', $repository->userName('jdoe'));
    }

    private function repository(): DevolucionComisionRepository
    {
        return new DevolucionComisionRepository($this->throwawayConnection());
    }

    /**
     * @return list<int>
     */
    private function numbers(DevolucionComisionSearch $search): array
    {
        return array_column($this->repository()->search($search)['rows'], 'number');
    }

    private function voucherLine(mysqli $con, int $number, string $account, float $debit, float $credit): void
    {
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
            VALUES ('49 {$number}', '{$account}', '900', '02', 'Devolucion de comision', '', {$debit}, {$credit}, '1', '2026', 49, {$number}, 0, 0, '')");
    }
}
