<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\TenantNetwork;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class TenantNetworkTest extends TestCase
{
    public function test_a_central_member_maps_to_the_legacy_redglobal_shape(): void
    {
        $row = TenantNetwork::toLegacyRow([
            'id' => 9,
            'position' => 3,
            'code' => '02',
            'name' => 'REGALIAS',
            'type' => 'external',
            'in_consolidated_report' => 1,
            'in_cuipo_report' => 0,
            'in_accounting_consolidation' => 1,
            'db_database' => 'cubarral_regalias',
            'db_username' => 'regalias',
            'db_password' => 'secret',
        ]);

        $this->assertSame([
            'id' => 3,
            'codigo' => '02',
            'base' => 'cubarral_regalias',
            'usuario' => 'regalias',
            'nombre' => 'REGALIAS',
            'tipo' => 'EX',
            'unirreporte' => 'S',
            'cuipo' => 'N',
            'contabilidad' => 'S',
        ], $row);
    }

    public function test_a_legacy_row_keeps_its_values_and_fills_missing_columns(): void
    {
        $row = TenantNetwork::normalizeLegacyRow([
            'id' => '7',
            'codigo' => '01',
            'base' => 'cubarral_alcaldia',
            'usuario' => 'alcaldia',
            'nombre' => 'ADMINISTRACIÓN CENTRAL',
            'tipo' => 'IN',
            'cuipo' => 'S',
        ]);

        $this->assertSame([
            'id' => 7,
            'codigo' => '01',
            'base' => 'cubarral_alcaldia',
            'usuario' => 'alcaldia',
            'nombre' => 'ADMINISTRACIÓN CENTRAL',
            'tipo' => 'IN',
            'unirreporte' => '',
            'cuipo' => 'S',
            'contabilidad' => '',
        ], $row);
    }

    public function test_a_legacy_row_imports_as_a_central_member(): void
    {
        $member = TenantNetwork::fromLegacyRow([
            'id' => '4',
            'codigo' => '02',
            'base' => 'cubarral_regalias',
            'usuario' => 'regalias',
            'nombre' => 'REGALIAS',
            'tipo' => 'EX',
            'unirreporte' => 'S',
            'cuipo' => 'N',
        ], '01JBCD0000000000000000000A', '01JBCD0000000000000000000B');

        $this->assertSame([
            'tenant_id' => '01JBCD0000000000000000000A',
            'member_tenant_id' => '01JBCD0000000000000000000B',
            'code' => '02',
            'name' => 'REGALIAS',
            'type' => 'external',
            'in_consolidated_report' => 1,
            'in_cuipo_report' => 0,
            'in_accounting_consolidation' => 0,
            'position' => 4,
        ], $member);
    }

    public function test_no_filters_build_no_conditions(): void
    {
        $this->assertSame(['', []], TenantNetwork::centralWhere([]));
        $this->assertSame(['', []], TenantNetwork::legacyWhere([]));
    }

    public function test_central_filters_bind_every_value(): void
    {
        [$where, $params] = TenantNetwork::centralWhere([
            'type' => 'internal',
            'in_cuipo_report' => true,
            'in_consolidated_report' => false,
            'database' => 'cubarral_alcaldia',
        ]);

        $this->assertSame(' AND m.type = ? AND m.in_cuipo_report = ? AND m.in_consolidated_report = ? AND t.db_database = ?', $where);
        $this->assertSame(['internal', 1, 0, 'cubarral_alcaldia'], $params);
    }

    public function test_legacy_filters_use_the_redglobal_columns_and_values(): void
    {
        [$where, $params] = TenantNetwork::legacyWhere([
            'type' => 'external',
            'in_accounting_consolidation' => true,
            'in_consolidated_report' => false,
            'code' => '03',
        ]);

        $this->assertSame(" WHERE tipo = ? AND contabilidad = 'S' AND (unirreporte IS NULL OR unirreporte <> 'S') AND codigo = ?", $where);
        $this->assertSame(['EX', '03'], $params);
    }

    public function test_an_unknown_filter_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown network filter: cuipo');

        TenantNetwork::legacyWhere(['cuipo' => true]);
    }

    public function test_an_unknown_type_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TenantNetwork::centralWhere(['type' => 'IN']);
    }
}
