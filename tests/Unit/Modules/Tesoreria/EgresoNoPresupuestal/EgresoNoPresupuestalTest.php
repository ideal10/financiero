<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\EgresoNoPresupuestal;

use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestal;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalCatalog;
use Modules\Tesoreria\EgresoNoPresupuestal\InvalidEgresoNoPresupuestal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EgresoNoPresupuestalTest extends TestCase
{
    use DisbursementTables;

    public function test_the_catalog_offers_only_what_belongs_to_third_parties(): void
    {
        $catalog = new EgresoNoPresupuestalCatalog($this->disbursementDatabase());

        $this->assertEqualsCanonicalizing(['R-01', 'R-13', 'R-07', 'I-80', 'I-82'], array_map(static fn (array $concept): string => $concept['kind'].'-'.$concept['code'], $catalog->concepts()));
        // Al pagar se puede practicar cualquier retención activa, sea o no de terceros.
        $this->assertEqualsCanonicalizing(['01', '13', '07', '08', '05'], array_column($catalog->withholdings(), 'code'));
        $this->assertSame(['01', '02'], array_column($catalog->costCenters(), 'code'));
        $this->assertSame(['1'], array_column($catalog->paymentMediums(), 'id'));
    }

    public function test_the_account_is_the_credit_one_of_the_last_line_of_the_newest_year(): void
    {
        $con = $this->disbursementDatabase();
        $catalog = new EgresoNoPresupuestalCatalog($con);

        // SINC no tiene cuenta: manda C2, la última que sí.
        $this->assertSame('290580', $catalog->conceptAccount('I', '80', '01', '2026-03-10'));
        $this->assertSame('', $catalog->conceptAccount('I', '80', '01', '2021-12-31'));
        $this->assertSame('', $catalog->conceptAccount('I', '82', '01', '2026-03-10'));
        $con->query("UPDATE conceptoscontables_det SET cuenta = '9900' WHERE codigo = 'R1'");
        $this->assertSame('', (new EgresoNoPresupuestalCatalog($con))->conceptAccount('R', '01', '01', '2026-03-10'));
    }

    public function test_the_debit_account_serves_when_there_is_no_credit_one(): void
    {
        $con = $this->disbursementDatabase();
        $con->query("DELETE FROM conceptoscontables_det WHERE cuenta = '290580'");

        $this->assertSame('130580', (new EgresoNoPresupuestalCatalog($con))->conceptAccount('I', '80', '01', '2026-03-10'));
    }

    public function test_it_reads_the_totals(): void
    {
        $egreso = $this->disbursement($this->disbursementDatabase(), ['concepto' => " Pago\r\n de marzo ", 'retenciones' => [['id' => '7', 'valor' => 100.55]]]);

        $this->assertSame(['Pago de marzo', 1000.0, 100.55, 899.45], [$egreso->concept, $egreso->total(), $egreso->withheld(), $egreso->net()]);
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalid')]
    public function test_it_refuses(array $changes, string $message): void
    {
        $con = $this->disbursementDatabase();
        if ($changes === ['forma' => 'caja']) {
            $con->query("UPDATE tesoparametros SET cuentacaja = ''");
        }

        $this->expectException(InvalidEgresoNoPresupuestal::class);
        $this->expectExceptionMessage($message);
        $this->disbursement($con, $changes);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalid(): iterable
    {
        $line = ['tipo' => 'R', 'codigo' => '01', 'cc' => '01', 'valor' => 1000];
        yield 'fecha' => [['fecha' => '2026-02-30'], EgresoNoPresupuestal::INVALID_DATE];
        yield 'fecha de la resolución' => [['fecha_resolucion' => 'x'], EgresoNoPresupuestal::INVALID_RESOLUTION_DATE];
        yield 'sin tercero' => [['tercero' => ''], EgresoNoPresupuestal::NO_THIRD_PARTY];
        yield 'tercero que no existe' => [['tercero' => "900' OR 1"], 'no existe'];
        yield 'sin concepto' => [['concepto' => ' '], EgresoNoPresupuestal::NO_CONCEPT];
        yield 'concepto largo' => [['concepto' => str_repeat('a', 251)], 'no puede pasar de 250'];
        yield 'sin forma de pago' => [['forma' => ''], EgresoNoPresupuestal::NO_PAYMENT];
        yield 'sin cuenta' => [['cuenta' => ''], 'Elija la cuenta bancaria'];
        yield 'cuenta cerrada' => [['cuenta' => '111007'], 'cuenta bancaria activa'];
        yield 'cheque de una de ahorros' => [['forma' => 'cheque'], 'cuenta corriente'];
        yield 'cheque sin número' => [['forma' => 'cheque', 'cuenta' => '111005014', 'documento' => ''], 'número del cheque'];
        yield 'transferencia sin número' => [['documento' => ''], 'número de la transferencia'];
        yield 'efectivo sin cuenta de caja' => [['forma' => 'caja'], EgresoNoPresupuestal::NO_CASH_ACCOUNT];
        yield 'medio de pago inactivo' => [['modo' => 'SSF', 'medio' => '2'], EgresoNoPresupuestal::NO_MEDIUM];
        yield 'sin líneas' => [['lineas' => []], EgresoNoPresupuestal::NO_LINES];
        yield 'valor en cero' => [['lineas' => [[...$line, 'valor' => 0]]], EgresoNoPresupuestal::INVALID_VALUE];
        yield 'valor negativo' => [['lineas' => [[...$line, 'valor' => -5]]], EgresoNoPresupuestal::INVALID_VALUE];
        yield 'retención propia' => [['lineas' => [[...$line, 'codigo' => '08']]], 'R-08 no es'];
        yield 'ingreso inactivo' => [['lineas' => [[...$line, 'tipo' => 'I', 'codigo' => '83']]], 'I-83 no es'];
        yield 'centro de costo cerrado' => [['lineas' => [[...$line, 'cc' => '03']]], 'centro de costo activo'];
        yield 'retención inactiva' => [['retenciones' => [['id' => '9', 'valor' => 1]]], 'ya no está activa'];
        yield 'retención repetida' => [['retenciones' => [['id' => '7', 'valor' => 1], ['id' => '7', 'valor' => 2]]], 'ESTAMPILLA está repetida'];
        yield 'retención en cero' => [['retenciones' => [['id' => '7', 'valor' => 0]]], EgresoNoPresupuestal::INVALID_WITHHOLDING_VALUE];
        yield 'retenciones que superan el pago' => [['retenciones' => [['id' => '7', 'valor' => 1000.01]]], EgresoNoPresupuestal::WITHHOLDINGS_ABOVE];
    }

    public function test_the_preview_accepts_what_is_missing(): void
    {
        $draft = EgresoNoPresupuestal::draft($this->input(['tercero' => '', 'concepto' => '', 'forma' => '', 'lineas' => []]), new EgresoNoPresupuestalCatalog($this->disbursementDatabase()));

        $this->assertNull($draft->payment);
        $this->assertSame([], $draft->lines);
    }
}
