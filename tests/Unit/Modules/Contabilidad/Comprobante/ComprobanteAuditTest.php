<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteAudit;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use App\Audit\AuditAction;
use App\Audit\AuditContext;
use PHPUnit\Framework\TestCase;

final class ComprobanteAuditTest extends TestCase
{
    public function test_an_edit_logs_what_changed_and_the_lines_before_and_after(): void
    {
        $entry = ComprobanteAudit::edited($this->context(), VoucherExportFixture::export(), '2024-03-15', 'Pago corregido', [
            new ComprobanteLine('110505001', '1001', '01', 'Pago', '2000', '0'),
            new ComprobanteLine('240501001', '1001', '01', 'Pago', '0', '2000'),
        ]);

        $this->assertSame(AuditAction::Edit, $entry->action);
        $this->assertSame('Comprobante contable', $entry->functionName);
        $this->assertSame('16-9', $entry->reference);
        $this->assertSame([
            'Comprobante' => '16 - NOTA CONTABLE',
            'Número' => '9',
            'Fecha' => '10/03/2024 → 15/03/2024',
            'Concepto' => 'Pago de servicios → Pago corregido',
            'Total débito' => '$1,500.75 → $2,000.00',
            'Total crédito' => '$1,500.75 → $2,000.00',
            'Líneas' => '2',
        ], $entry->detail?->header);
        $this->assertSame(['Anterior', 'Anterior', 'Nueva', 'Nueva'], array_column($entry->detail->rows, 0));
        $this->assertSame(['Nueva', '240501001', '1001', '01', 'Pago', '$0.00', '$2,000.00'], $entry->detail->rows[3]);
    }

    public function test_a_creation_logs_the_voucher_and_its_lines(): void
    {
        $entry = ComprobanteAudit::created($this->context(), VoucherExportFixture::export());

        $this->assertSame(AuditAction::Create, $entry->action);
        $this->assertSame('16-9', $entry->reference);
        $this->assertSame('16 - NOTA CONTABLE', $entry->detail?->header['Comprobante']);
        $this->assertSame('$1,500.75', $entry->detail->header['Total crédito']);
        $this->assertSame(['Cuenta', 'Tercero', 'Centro de costo', 'Detalle', 'Débito', 'Crédito'], $entry->detail->columns);
        $this->assertCount(count(VoucherExportFixture::export()->lines), $entry->detail->rows);
        $this->assertCount(6, $entry->detail->rows[0]);
    }

    public function test_an_annulment_logs_the_voucher_it_annulled(): void
    {
        $entry = ComprobanteAudit::annulled($this->context(), VoucherExportFixture::export());

        $this->assertSame(AuditAction::Annul, $entry->action);
        $this->assertSame('16-9', $entry->reference);
        $this->assertSame('Activo → Anulado', $entry->detail?->header['Estado']);
        $this->assertSame('$1,500.75', $entry->detail->header['Total débito']);
        $this->assertSame([], $entry->detail->rows);
    }

    public function test_a_deletion_logs_the_voucher_it_was_and_only_counts_its_lines(): void
    {
        $entry = ComprobanteAudit::deleted($this->context(), VoucherExportFixture::export());

        $this->assertSame(AuditAction::Delete, $entry->action);
        $this->assertSame('16-9', $entry->reference);
        $this->assertSame('$1,500.75', $entry->detail?->header['Total débito']);
        $this->assertSame((string) count(VoucherExportFixture::export()->lines), $entry->detail->header['Líneas']);
        $this->assertSame('Eliminado', $entry->detail->header['Estado']);
        $this->assertSame([], $entry->detail->rows);
    }

    private function context(): AuditContext
    {
        return new AuditContext(1, 6, 42, '10.0.0.1', '2026-12-11 10:30:00');
    }
}
