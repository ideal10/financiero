<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Comprobante;

use Modules\Contabilidad\Comprobante\ComprobanteExport;
use Modules\Contabilidad\Comprobante\CabeceraComprobante;
use Modules\Contabilidad\Comprobante\ComprobanteLine;
use Modules\Contabilidad\Comprobante\ComprobanteNames;
use Modules\Contabilidad\Comprobante\ComprobanteReader;
use Modules\Contabilidad\Comprobante\ComprobanteRepository;
use PHPUnit\Framework\TestCase;

final class ComprobanteExportTest extends TestCase
{
    use VoucherDatabase;

    public function test_it_reads_the_stored_voucher_with_its_type_name_and_lines(): void
    {
        $con = $this->voucherDatabase();
        $con->query("INSERT INTO tipo_comprobante (nombre, estado, codigo, fijo, id_cat, tipo_movimiento) VALUES ('NOTA CONTABLE', 'S', '16', 'N', '5', 1)");
        $this->seedVoucher($con, 16, 9, '2024-03-10', 'PAGO');
        $this->seedLine($con, 16, 9, '1105', '1001', '01', '10', '0');

        $export = ComprobanteExport::load(new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con)), new ComprobanteNames($this->throwawayConnection()), '16', '9');

        $this->assertNotNull($export);
        $this->assertSame('NOTA CONTABLE', $export->typeName);
        $this->assertSame('PAGO', $export->header->concept);
        $this->assertSame(['1105'], array_map(fn (ComprobanteLine $line): string => $line->account, $export->lines));
        $this->assertNull(ComprobanteExport::load(new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con)), new ComprobanteNames($this->throwawayConnection()), '16', '10'));
        $this->assertNull(ComprobanteExport::load(new ComprobanteRepository($this->throwawayConnection(), new ComprobanteReader($con)), new ComprobanteNames($this->throwawayConnection()), '16', ''));
    }

    public function test_it_formats_the_date_status_totals_and_file_name(): void
    {
        $export = VoucherExportFixture::export(annulled: true);

        $this->assertSame('10/03/2024', $export->displayDate());
        $this->assertSame('Anulado', $export->statusLabel());
        $this->assertSame(1500.75, $export->totalDebit());
        $this->assertSame(1500.75, $export->totalCredit());
        $this->assertSame('comprobante_contable_16_9', $export->fileName());
        $this->assertSame('Activo', (new ComprobanteExport(new CabeceraComprobante('9', '16', '2024-03-10', '', '1'), '', []))->statusLabel());
    }
}
