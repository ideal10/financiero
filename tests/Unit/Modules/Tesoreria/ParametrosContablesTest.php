<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria;

use Modules\Tesoreria\ParametrosContables;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ParametrosContablesTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_payments_go_through_payables_when_conta_pago_is_1(): void
    {
        $this->assertTrue(ParametrosContables::paysThroughPayables($this->parameters('1')));
    }

    public function test_any_other_conta_pago_means_they_do_not(): void
    {
        foreach (['0', '2', '', 'S'] as $value) {
            $this->tearDown();
            $this->assertFalse(ParametrosContables::paysThroughPayables($this->parameters($value)), "conta_pago = '{$value}'");
        }
    }

    public function test_an_empty_table_means_they_do_not(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE tesoparametros (conta_pago VARCHAR(2))');

        $this->assertFalse(ParametrosContables::paysThroughPayables($con));
    }

    private function parameters(string $value): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE tesoparametros (conta_pago VARCHAR(2))');
        $statement = $con->prepare('INSERT INTO tesoparametros VALUES (?)');
        $statement->bind_param('s', $value);
        $statement->execute();

        return $con;
    }
}
