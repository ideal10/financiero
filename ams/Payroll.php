<?php

namespace AMS;

class Payroll
{
    private Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client;
    }

    public function getRawPayrollSheet(int $vigencia, int $mes): array
    {
        return $this->client->get('/payroll/raw-sheets', ['vigencia' => $vigencia, 'mes' => $mes]);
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
