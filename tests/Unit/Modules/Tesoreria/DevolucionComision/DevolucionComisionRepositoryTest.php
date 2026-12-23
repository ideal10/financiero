<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\DevolucionComision;

use Modules\Tesoreria\DevolucionComision\DevolucionComisionRepository;
use Modules\Tesoreria\DevolucionComision\DevolucionComisionSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Lo que leen Buscar, Ver, el PDF y el Excel.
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
        // El valor suma solo las activas.
        $this->assertSame(200.0, $result['amount']);
        $this->assertSame([
            ['number' => 2, 'date' => '2026-03-05', 'obligation' => '12', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'bank_account_number' => '123-45', 'obligation_value' => 900.0, 'value' => 50.5, 'detail' => 'REINTEGRO', 'status' => 'N'],
            ['number' => 1, 'date' => '2026-03-01', 'obligation' => '10', 'third_party' => '900', 'third_party_name' => 'ANA PEREZ', 'bank_account_number' => '123-45', 'obligation_value' => 900.0, 'value' => 200.0, 'detail' => 'REINTEGRO', 'status' => 'S'],
        ], $result['rows']);
    }

    public function test_each_date_and_the_status_filter_on_their_own(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con, date: '2026-03-01');
        $this->savedRefund($con, obligation: 12, date: '2026-04-01', status: 'N');

        $this->assertSame([1], $this->numbers(new DevolucionComisionSearch(dateFrom: '2026-03-01', dateTo: '2026-03-31')));
        $this->assertSame([2], $this->numbers(new DevolucionComisionSearch(dateFrom: '2026-03-02')));
        $this->assertSame([1], $this->numbers(new DevolucionComisionSearch(dateTo: '2026-03-31')));
        $this->assertSame([2], $this->numbers(new DevolucionComisionSearch(status: 'N')));
        $this->assertSame([1], $this->numbers(new DevolucionComisionSearch(status: 'S')));
    }

    public function test_the_text_finds_the_numbers_the_beneficiary_and_the_detail_of_any_date(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con, date: '2026-03-01', detail: 'REINTEGRO AL 100%');
        $this->savedRefund($con, obligation: 12, date: '2026-04-01');
        $march = fn (string $text): DevolucionComisionSearch => new DevolucionComisionSearch($text, '2026-03-01', '2026-03-31');

        $this->assertSame([1], $this->numbers($march('1')));
        $this->assertSame([1], $this->numbers($march('10')));
        $this->assertSame([2], $this->numbers($march('12')));
        $this->assertSame([2, 1], $this->numbers($march('900')));
        $this->assertSame([2, 1], $this->numbers(new DevolucionComisionSearch('ana pe')));
        $this->assertSame([1], $this->numbers(new DevolucionComisionSearch('100%')));
        $this->assertSame([], $this->numbers(new DevolucionComisionSearch("x' OR '1'='1")));
    }

    public function test_the_exact_filters_the_account_and_the_totals_by_status(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con, date: '2026-03-01');
        $this->savedRefund($con, obligation: 12, date: '2026-04-01', status: 'N', value: '1050.5');
        $con->query("UPDATE teso_devolucion_comision SET cuenta_bancaria = '777' WHERE id = 2");
        $find = fn (array $input): array => $this->numbers(DevolucionComisionSearch::fromInput($input));

        // El número busca solo esa devolución; la obligación, de cualquier fecha.
        $this->assertSame([1], $find(['numero' => '1', 'estado' => 'N', 'texto' => 'nada', 'fecha_inicial' => '2030-01-01']));
        $this->assertSame([2], $find(['obligacion' => '12', 'fecha_final' => '2026-01-01']));
        $this->assertSame([], $find(['obligacion' => '1']));
        $this->assertSame([2], $find(['valor' => '1,050.50']));
        $this->assertSame([], $find(['valor' => '1,050.50', 'fecha_final' => '2026-03-31']));
        $this->assertSame([2], $find(['cuenta' => '777']));
        $this->assertSame([['code' => '123-45', 'name' => 'BANCO AGRARIO'], ['code' => '777', 'name' => '']], $this->repository()->accounts());
        $this->assertSame(['S' => ['count' => 1, 'amount' => 200.0], 'N' => ['count' => 1, 'amount' => 1050.5]], $this->repository()->statusTotals(new DevolucionComisionSearch(status: 'S')));
    }

    public function test_an_obligation_with_a_reversal_row_lists_its_refund_once(): void
    {
        $con = $this->refundDatabase();
        $this->savedRefund($con);
        $con->query("INSERT INTO tesoordenpago VALUES (10, '2026-02-02', '2026', 3, '900', 'REVERSION', 1000, 100, 'R', '401')");

        $result = $this->repository()->search(new DevolucionComisionSearch());

        $this->assertSame([1, 200.0, [1]], [$result['total'], $result['amount'], array_column($result['rows'], 'number')]);
        $this->assertSame('VIATICOS COMISION BOGOTA', $this->repository()->find(1)?->purpose);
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

    public function test_a_document_that_only_starts_like_the_beneficiarys_does_not_lend_its_name(): void
    {
        $con = $this->refundDatabase();
        $con->query("DELETE FROM terceros WHERE cedulanit = '900'");
        $con->query("INSERT INTO terceros (cedulanit, razonsocial) VALUES ('9001', 'EMPRESA NUEVE MIL')");
        $this->savedRefund($con);

        $this->assertSame(['900', ''], [$this->repository()->find(1)?->thirdParty, $this->repository()->find(1)?->thirdPartyName]);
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
