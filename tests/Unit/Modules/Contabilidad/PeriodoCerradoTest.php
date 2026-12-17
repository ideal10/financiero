<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad;

use Modules\Contabilidad\PeriodoCerrado;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class PeriodoCerradoTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_the_period_opens_on_the_users_lock_date(): void
    {
        $period = $this->period();

        $this->assertFalse($period->isOpenFor('5555', '2026-06-29'));
        $this->assertTrue($period->isOpenFor('5555', '2026-06-30'));
        $this->assertTrue($period->isOpenFor('5555', '2026-07-01'));
    }

    public function test_a_user_without_a_lock_date_may_change_nothing(): void
    {
        $this->assertFalse($this->period()->isOpenFor('nobody', '2026-07-01'));
    }

    public function test_only_the_document_permission_domain_counts(): void
    {
        $this->assertFalse($this->period()->isOpenFor('7777', '2026-07-01'));
    }

    private function period(): PeriodoCerrado
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50), tipo VARCHAR(10))');
        $con->query("INSERT INTO dominios VALUES
            ('PERMISO_MODIFICA_DOC', '5555', '2026-06-30', '2026'),
            ('OTRO_DOMINIO', '7777', '2020-01-01', '2026')");

        return new PeriodoCerrado($con);
    }
}
