<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Tesoreria\RecaudoPorClasificar\IdentificacionReportRow;
use PHPUnit\Framework\TestCase;

final class IdentificacionReportRowTest extends TestCase
{
    public function test_only_status_s_is_pending(): void
    {
        $this->assertTrue($this->row('S')->isPending());
        foreach (['I', 'N', 'R', 'P', 's', ''] as $status) {
            $this->assertFalse($this->row($status)->isPending(), "status '{$status}'");
        }
    }

    public function test_a_pending_collection_reads_por_identificar_whatever_its_identification(): void
    {
        $this->assertSame('POR IDENTIFICAR', $this->row('S')->statusText());
        $this->assertSame('POR IDENTIFICAR', $this->row('S', '14')->statusText());
    }

    public function test_any_other_status_reads_identificado_with_the_identification_or_a_blank(): void
    {
        $this->assertSame('IDENTIFICADO: 14', $this->row('I', '14')->statusText());
        $this->assertSame('IDENTIFICADO: 14', $this->row('N', '14')->statusText());
        $this->assertSame('IDENTIFICADO: ', $this->row('I')->statusText());
    }

    public function test_the_third_party_label_keeps_the_dash_without_a_name(): void
    {
        $this->assertSame('900 - ANA PEREZ', $this->row('S')->thirdPartyLabel());
        $this->assertSame('999 - ', (new IdentificacionReportRow('1', 'C', '999', '', '1', '2026-01-01', 1.0, 'S', null))->thirdPartyLabel());
    }

    private function row(string $status, ?string $identification = null): IdentificacionReportRow
    {
        return new IdentificacionReportRow('6', 'APORTES', '900', 'ANA PEREZ', '123-45', '2026-03-20', 10.5, $status, $identification);
    }
}
