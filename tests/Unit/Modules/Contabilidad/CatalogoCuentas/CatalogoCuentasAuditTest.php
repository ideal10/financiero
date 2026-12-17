<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CatalogoCuentas;

use Modules\Contabilidad\CatalogoCuentas\CatalogoCuentasAudit;
use App\Audit\AuditAction;
use App\Audit\AuditContext;
use PHPUnit\Framework\TestCase;

final class CatalogoCuentasAuditTest extends TestCase
{
    private const array ACCOUNT = [
        'code' => '111005001', 'name' => 'BANCO UNO', 'nature' => 'DEBITO', 'type' => 'Auxiliar',
        'status' => 'S', 'cost_center' => 'S', 'third_party' => 'S',
    ];

    public function test_a_creation_logs_the_whole_account(): void
    {
        $entry = CatalogoCuentasAudit::created($this->context(), self::ACCOUNT);

        $this->assertSame(AuditAction::Create, $entry->action);
        $this->assertSame('Catálogo de cuentas NICSP', $entry->functionName);
        $this->assertSame('111005001', $entry->reference);
        $this->assertSame([
            'Cuenta' => '111005001',
            'Descripción' => 'BANCO UNO',
            'Naturaleza' => 'DEBITO',
            'Tipo' => 'Auxiliar',
            'Centro de costo' => 'Sí',
            'Tercero' => 'Sí',
            'Estado' => 'Activo',
        ], $entry->detail?->header);
    }

    public function test_an_edit_logs_what_changed(): void
    {
        $entry = CatalogoCuentasAudit::edited($this->context(), self::ACCOUNT, 'BANCO UNO S.A.', 'DEBITO');

        $this->assertSame(AuditAction::Edit, $entry->action);
        $this->assertSame('BANCO UNO → BANCO UNO S.A.', $entry->detail?->header['Descripción']);
        $this->assertSame('DEBITO', $entry->detail->header['Naturaleza']);
    }

    public function test_a_deactivation_and_a_deletion_log_the_account_before(): void
    {
        $deactivated = CatalogoCuentasAudit::deactivated($this->context(), self::ACCOUNT);
        $deleted = CatalogoCuentasAudit::deleted($this->context(), [...self::ACCOUNT, 'type' => 'Mayor', 'cost_center' => 'N', 'third_party' => 'N']);

        $this->assertSame(AuditAction::Annul, $deactivated->action);
        $this->assertSame('Activo → Inactivo', $deactivated->detail?->header['Estado']);
        $this->assertSame(AuditAction::Delete, $deleted->action);
        $this->assertSame(['Mayor', 'No', 'No'], [$deleted->detail?->header['Tipo'], $deleted->detail->header['Centro de costo'], $deleted->detail->header['Tercero']]);
    }

    private function context(): AuditContext
    {
        return new AuditContext(3, 34, 42, '10.0.0.1', '2026-12-12 10:30:00');
    }
}
