<?php

namespace AMS;

class Payroll
{
    private readonly Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client();
    }

    public function getRawPayrollSheet(int $fiscalYear, int $month): array
    {
        return $this->client->get('/payroll/raw-sheets', ['fiscal_year' => $fiscalYear, 'month' => $month]);
    }

    public function getPayrollOperatorSetting(): array
    {
        return $this->client->get('/payroll/operator-setting');
    }

    public function updatePayrollOperatorSetting(string $payrollOperator): array
    {
        return $this->client->put('/payroll/operator-setting', ['payroll_operator' => $payrollOperator]);
    }
}
