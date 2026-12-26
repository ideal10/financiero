<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\PagoTerceros;

use Modules\Tesoreria\PagoTerceros\PagoTercerosSearch;
use mysqli;
use PHPUnit\Framework\TestCase;

final class PagoTercerosRepositoryTest extends TestCase
{
    use ThirdPartyPaymentTables;

    public function test_it_filters_by_each_field(): void
    {
        $con = $this->twoPayments();
        $this->payments($con)->annul(2, $this->guard($con), $this->context());

        foreach ([
            'todos, el último primero' => [[2, 1], []],
            'número' => [[1], ['numero' => '1', 'texto' => 'nada', 'estado' => 'N']],
            'texto del concepto' => [[2], ['texto' => 'turis', 'fecha_inicial' => '2030-01-01']],
            'texto del tercero' => [[2, 1], ['texto' => 'dian']],
            'transferencia' => [[1], ['texto' => 'TR-9']],
            'comodín escapado' => [[], ['texto' => '%']],
            'valor' => [[1], ['valor' => '3,000']],
            'documento pagado, sin fechas' => [[2], ['documento' => '70', 'fecha_inicial' => '2030-01-01']],
            'cuenta' => [[2], ['cuenta' => '110505']],
            'retención' => [[1], ['pagado' => 'R-13']],
            'ingreso' => [[2], ['pagado' => 'I-90']],
            'estado' => [[2], ['estado' => 'N']],
            'fechas' => [[1], ['fecha_final' => '2026-04-10']],
        ] as $case => [$expected, $input]) {
            $this->assertSame($expected, array_column($this->savedPayments($con)->search(PagoTercerosSearch::fromInput($input))['rows'], 'number'), $case);
        }

        $this->assertSame(['S' => ['count' => 1, 'amount' => 3000.0], 'N' => ['count' => 1, 'amount' => 300.0]], $this->savedPayments($con)->statusTotals(new PagoTercerosSearch(status: 'S')));
        $this->assertSame([['code' => 'I-90', 'name' => 'I - 90 - TURISMO'], ['code' => 'R-13', 'name' => 'R - 01 - RETEFUENTE']], $this->savedPayments($con)->paidConcepts());
        $this->assertSame([['code' => '110505', 'name' => 'CAJA'], ['code' => '111006', 'name' => '678-90 BANCOLOMBIA']], $this->savedPayments($con)->accounts());
        $this->assertSame([['previous' => 1, 'next' => null], 2], [$this->savedPayments($con)->neighbors(2), $this->savedPayments($con)->latest()]);
    }

    public function test_it_reads_a_payment_with_its_documents(): void
    {
        $con = $this->twoPayments();
        $payment = $this->savedPayments($con)->find(1);

        $this->assertNotNull($payment);
        $data = $payment->toArray();
        $this->assertSame([3000.0, 3000.5, -0.5, true, 'transferencia', '678-90', 'BANCOLOMBIA'], [$data['value'], $data['lines_total'], $data['difference'], $data['is_complete'], $data['payment_type'], $data['account_number'], $data['payer']]);
        $this->assertCount(1, $data['concepts']);
        $this->assertSame(['source' => 'Orden de pago 50', 'date' => '', 'cost_center' => '01', 'account' => '243601', 'value' => 600.0], $data['concepts'][0]['lines'][0]);
        $this->assertSame($data['debit_total'], $data['credit_total']);
        $this->assertNull($this->savedPayments($con)->find(99));
    }

    public function test_the_old_ones_stored_the_settled_value_and_only_the_month(): void
    {
        $con = $this->twoPayments();
        $con->query("UPDATE tesopagoterceros SET valor = 3000.5, diferencia = 0, transferencia = '', banco = '11100514', desde = '0000-00-00', hasta = '0000-00-00', mes = '2', anos = 2024 WHERE id_pago = 1");
        $payment = $this->savedPayments($con)->find(1);

        $this->assertNotNull($payment);
        $this->assertSame([3000.0, -0.5, '', '111005014', 'Banco, sin número'], [$payment->value, $payment->difference(), $payment->paymentType, $payment->account, $payment->paymentLabel()]);
        $this->assertSame(['2024-02-01', '2024-02-29'], [$payment->period->from, $payment->period->to]);
    }

    private function twoPayments(): mysqli
    {
        $con = $this->paymentDatabase();
        $this->pay($con, ['ajuste' => '1']);
        $this->pay($con, ['fecha' => '2026-04-11', 'concepto' => 'Turismo', 'forma' => 'caja', 'documento' => '', 'conceptos' => [['I', '90']]]);

        return $con;
    }
}
