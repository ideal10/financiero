<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use mysqli;
use Tests\Unit\Modules\Tesoreria\PuenteAms\CubarralChart;

/**
 * The cash receipt tables with the accounts and incomes of property tax of
 * CubarralChart, and a charge per receipt.
 */
trait PredialChart
{
    use CashReceiptTables;

    private const string FEE_INCOME = '90';

    private const string FEE_ACCOUNT = '481090';

    private function chart(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        foreach (['01', '02', '03', '04'] as $income) {
            foreach (CubarralChart::incomeConcepts($income) as $concept) {
                $this->insert($con, 'tesoingresos_predial_det', ['codigo' => $income, 'concepto' => $concept['concept'], 'porcentaje' => '100', 'cuentapres' => $concept['budget_account'], 'estado' => 'S', 'vigencia' => '2020', 'fuente' => $concept['source']]);
            }
        }
        foreach (CubarralChart::ACCOUNTS as $concept => $accounts) {
            foreach ($accounts as [$account, $isDebit, $isCredit]) {
                $this->account($con, (string) $concept, 'PR', $account, $isDebit, $isCredit);
            }
        }
        $this->insert($con, 'tesoingresos_predial_det', ['codigo' => self::FEE_INCOME, 'concepto' => 'F1', 'porcentaje' => '100', 'cuentapres' => '1.1.09', 'estado' => 'S', 'vigencia' => '2020']);
        $this->account($con, 'F1', 'C', self::FEE_ACCOUNT, false, true);

        return $con;
    }

    private function account(mysqli $con, string $concept, string $type, string $account, bool $isDebit, bool $isCredit): void
    {
        $this->insert($con, 'conceptoscontables_det', [
            'codigo' => $concept, 'tipo' => $type, 'tipocuenta' => 'N', 'cuenta' => $account, 'cc' => '01',
            'debito' => $isDebit ? 'S' : 'N', 'credito' => $isCredit ? 'S' : 'N', 'estado' => 'S', 'modulo' => '4', 'fechainicial' => '2020-01-01',
        ]);
    }
}
