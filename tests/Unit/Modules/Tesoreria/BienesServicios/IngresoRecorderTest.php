<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\BienesServicios;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\BienesServicios\IngresoCatalog;
use Modules\Tesoreria\BienesServicios\InvalidIngreso;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Guardar escribe lo mismo que teso-ingresoBienesServicios.php, con sus
 * rarezas; cada una tiene su prueba, para que corregirla sea una decisión.
 */
final class IngresoRecorderTest extends TestCase
{
    use IngresoTables;

    public function test_it_saves_the_receipt_its_lines_and_its_voucher(): void
    {
        $con = $this->collectionDatabase();

        $number = $this->create($con, ['forma' => 'caja', 'cuenta' => '']);

        $this->assertSame(5, $number);
        $this->assertSame(
            [['5', '2026-03-10', '2026', '8', '110505', '', 'Venta', '900', '1000', '0', '0', '1000', 'S', '201']],
            $this->rows($con, 'SELECT * FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'),
        );
        $this->assertSame([['13', '5', '01', 'Software', 'D', '0', '1000', '01', '1.2.1', 'S']], $this->receiptLines($con));
        // La cabecera del comprobante queda con totales en cero.
        $this->assertSame([['5', '42', '2026-03-10', 'VENTA', '0', '0', '0', '0', '1']], $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado FROM comprobante_cab'));
        $this->assertSame([
            ['42 5', '110505', '900', '01', 'Causación SOFTWARE', '', '1000', '0', '1', '2026'],
            ['42 5', '130', '900', '01', 'Causación SOFTWARE', '', '0', '1000', '1', '2026'],
        ], $this->voucherLines($con));
        // La liquidación no cambia: está recaudada porque tiene un recaudo activo.
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesobienesservicios WHERE id_recaudo = 8'));
    }

    public function test_a_bank_receipt_debits_the_bank_account(): void
    {
        $con = $this->collectionDatabase();

        $this->create($con);

        $this->assertSame([['', '111005']], $this->rows($con, 'SELECT cuentacaja, cuentabanco FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
        $this->assertSame('111005', $this->voucherLines($con)[0][1]);
    }

    public function test_the_causation_takes_the_oldest_parametrization(): void
    {
        $con = $this->collectionDatabase();
        $this->conceptAccount($con, 'C', '03', '131', true, '2025-01-01');
        $this->conceptAccount($con, 'C', '03', '129', true, '2021-01-01');
        $this->conceptAccount($con, 'C', '03', '999', true, '2026-03-10');

        $this->create($con);

        $this->assertSame('129', $this->voucherLines($con)[1][1]);
    }

    public function test_the_added_and_general_withholdings_are_shared_among_the_causation_lines(): void
    {
        $con = $this->collectionDatabase();
        $this->settlement($con, 9, [['01', 1000, 0], ['01', 500, 0]]);
        $this->withhold($con, 9, 20.0);

        $this->create($con, ['liquidacion' => '9', 'retenciones' => $this->ica('5')]);

        $causation = array_values(array_filter($this->voucherLines($con), fn (array $line): bool => str_starts_with($line[4], 'Causación')));
        $this->assertSame(['983', '983', '492', '492'], array_map(fn (array $line): string => $line[6] !== '0' ? $line[6] : $line[7], $causation));
        $this->assertSame([['1500', '25', '1475']], $this->rows($con, 'SELECT valor, retencion, neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
    }

    public function test_the_vat_is_credited_to_the_causation_account_less_what_was_withheld(): void
    {
        $con = $this->collectionDatabase();
        $this->settlement($con, 9, [['01', 1000, 190]]);
        $this->withhold($con, 9, 10.0, onVat: true);

        $this->create($con, ['liquidacion' => '9']);

        $this->assertSame([['01', 'Iva generado', 'I', '19', '190', '01', '1.2.1']], $this->rows($con, "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE tipo = 'I'"));
        $this->assertSame([
            ['111005', 'Iva IVA GENERADO', '180', '0'],
            ['130', 'IG SOFTWARE', '0', '180'],
        ], $this->vatLines($con));
        $this->assertSame([['1000', '10', '190', '1180']], $this->rows($con, 'SELECT valor, retencion, iva, neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
    }

    public function test_the_vat_is_paired_with_the_lines_by_position(): void
    {
        $con = $this->collectionDatabase();
        $this->settlement($con, 9, [['02', 500, 0], ['01', 1000, 190]]);
        $this->withhold($con, 9, 10.0, onVat: true);

        $this->create($con, ['liquidacion' => '9']);

        // La fila de IVA de la segunda línea queda con el IVA (0) y el nombre de la primera.
        $this->assertSame([['01', '0']], $this->rows($con, "SELECT codigo, valor FROM teso_ingreso_bienes_servicios_det WHERE tipo = 'I'"));
        $this->assertSame([
            ['111005', 'Iva IVA GENERADO', '0', '0'],
            ['130', 'IG ASESORIA', '0', '0'],
        ], $this->vatLines($con));
        $this->assertSame([['190', '1680']], $this->rows($con, 'SELECT iva, neto_pagar FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
    }

    public function test_an_added_withholding_is_booked_against_the_causation_account(): void
    {
        $con = $this->collectionDatabase();
        $this->withhold($con, 8, 20.0);

        $this->create($con, ['retenciones' => $this->ica('5')]);

        $this->assertSame([
            ['06', 'ESTAMPILLAS', 'RL', '2.00', '20', '01', '1.2.1'],
            ['07', '07 - ICA', 'RN', '1', '5', '01', '1.2.1'],
        ], $this->rows($con, "SELECT codigo, nombre, tipo, porcentaje, valor, cc, fuente FROM teso_ingreso_bienes_servicios_det WHERE tipo IN ('RL', 'RN') ORDER BY id_det"));
        // Solo la agregada llega al comprobante.
        $withheld = array_values(array_filter($this->voucherLines($con), fn (array $line): bool => str_starts_with($line[4], 'Retención')));
        $this->assertSame([
            ['42 5', '130', '900', '01', 'Retención 07 - ICA', '', '0', '5', '1', '2026'],
            ['42 5', '290', '900', '01', 'Retención SOFTWARE', '', '5', '0', '1', '2026'],
        ], $withheld);
    }

    public function test_its_own_concept_goes_to_the_voucher_and_the_settlement_keeps_hers(): void
    {
        $con = $this->collectionDatabase();

        $this->create($con, ['concepto' => 'Pago de marzo']);

        $this->assertSame([['Pago de marzo', 'PAGO DE MARZO', 'Venta']], $this->rows($con, 'SELECT r.concepto, c.concepto AS comprobante, l.concepto AS liquidacion FROM teso_ingreso_bienes_servicios r JOIN tesobienesservicios l ON l.id_recaudo = r.id_recaudo JOIN comprobante_cab c ON c.tipo_comp = 42 AND c.numerotipo = r.id_recibos WHERE r.id_recibos = 5'));
    }

    public function test_only_a_pending_settlement_can_be_collected(): void
    {
        $con = $this->collectionDatabase();
        $this->settlement($con, 9, [['01', 10, 0]]);
        $this->settlement($con, 10, []);
        $con->query("UPDATE tesobienesservicios SET estado = 'N' WHERE id_recaudo = 9");
        $this->create($con);

        $this->assertRefused(fn () => $this->create($con), 'La liquidación 8 ya la cobró el recaudo 5.');
        $this->assertRefused(fn () => $this->create($con, ['liquidacion' => '9']), 'La liquidación 9 está anulada.');
        $this->assertRefused(fn () => $this->create($con, ['liquidacion' => '10']), 'La liquidación 10 no tiene ingresos.');
        $this->assertRefused(fn () => $this->create($con, ['liquidacion' => '99']), 'La liquidación 99 no existe.');
        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM teso_ingreso_bienes_servicios'));
    }

    public function test_it_refuses_an_account_or_a_withholding_that_cannot_be_used(): void
    {
        $con = $this->collectionDatabase();
        $con->query("UPDATE tesoparametros SET cuentacaja = ''");

        $this->assertRefused(fn () => $this->create($con, ['cuenta' => '111007']), 'La cuenta bancaria 111007 no existe o no está activa.');
        $this->assertRefused(fn () => $this->create($con, ['forma' => 'caja']), 'No hay una cuenta de caja');
        $this->assertRefused(fn () => $this->create($con, ['retenciones' => $this->ica('1000.01')]), 'Las retenciones no pueden sumar más que el valor');
        $con->query("UPDATE tesoretenciones SET estado = 'N'");
        $this->assertRefused(fn () => $this->create($con, ['retenciones' => $this->ica('5')]), 'no existe o está inactiva');
        $this->assertNothingWritten($con);
    }

    public function test_it_refuses_an_income_without_a_debit_account(): void
    {
        $con = $this->collectionDatabase();
        $con->query("DELETE FROM conceptoscontables_det WHERE cuenta = '130'");

        $this->assertRefused(fn () => $this->create($con), 'El concepto contable del ingreso 01 - Software no tiene cuenta débito para el centro de costo 01');
        $this->assertNothingWritten($con);
    }

    public function test_the_day_of_the_settlement_is_the_first_one_to_collect_it(): void
    {
        $con = $this->collectionDatabase();

        $this->assertRefused(fn () => $this->create($con, ['fecha' => '2026-02-28']), 'La fecha del recaudo no puede ser anterior a la de la liquidación 8 (01/03/2026).');
        $this->assertSame(5, $this->create($con, ['fecha' => '2026-03-01']));
    }

    public function test_with_the_setting_on_the_dates_follow_the_order_of_the_receipts(): void
    {
        $con = $this->collectionDatabase();
        $con->query("UPDATE configbasica SET restriccion_fechas = 'S'");

        $this->assertRefused(fn () => $this->create($con, ['fecha' => '2026-03-01']), 'La fecha no puede ser anterior a la del recaudo 4 (02/03/2026).');
        $this->create($con);
        $this->assertRefused(fn () => $this->update($con, 5, ['fecha' => '2026-03-01']), 'La fecha no puede ser anterior a la del recaudo 4 (02/03/2026).');
        $this->update($con, 5, ['fecha' => '2026-03-02']);
        $this->assertSame([['2026-03-02']], $this->rows($con, 'SELECT fecha FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
    }

    public function test_a_closed_period_saves_nothing(): void
    {
        $con = $this->collectionDatabase();
        $this->create($con);
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");
        $con->query('DELETE FROM auditoria');

        foreach ([
            fn () => $this->create($con),
            fn () => $this->update($con, 5, ['fecha' => '2026-04-10']),
            fn () => $this->recorder($con)->annul(5, $this->guard($con), $this->audit()),
        ] as $action) {
            try {
                $action();
                $this->fail('Escribió en un periodo cerrado.');
            } catch (InvalidComprobanteWrite $e) {
                $this->assertSame(WriteGuard::CLOSED_PERIOD, $e->getMessage());
            }
        }
        $this->assertSame([['5', '2026-03-10', 'S']], $this->rows($con, 'SELECT id_recibos, fecha, estado FROM teso_ingreso_bienes_servicios WHERE id_recibos >= 5'));
        $this->assertSame([], $this->rows($con, 'SELECT id FROM auditoria'));
    }

    public function test_saving_writes_the_audit_log(): void
    {
        $con = $this->collectionDatabase();

        $this->create($con);

        $this->assertSame([['4', '1930', '1', 'crear', '10.0.0.1', 'Ingreso bienes y servicios', '2026-03-10 09:30:00', '5']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, ip, nombre_funcion, fecha, consecutivo FROM auditoria'));
        $this->assertStringContainsString('Cuenta|111005', $this->detail($con));
    }

    public function test_editing_writes_again_the_voucher_and_audits_only_what_changed(): void
    {
        $con = $this->collectionDatabase();
        $this->withhold($con, 8, 20.0);
        $this->create($con, ['retenciones' => $this->ica('5')]);
        $con->query('DELETE FROM auditoria');

        // Ni la liquidación ni las retenciones que mande el navegador cambian las del recaudo.
        $this->update($con, 5, ['fecha' => '2026-04-01', 'cuenta' => '111006', 'concepto' => 'Pago de abril', 'liquidacion' => '99', 'retenciones' => $this->ica('300')]);

        $this->assertSame([['2026-04-01', '2026', '8', '111006', 'Pago de abril', '1000', '25', '975', 'S']], $this->rows($con, 'SELECT fecha, vigencia, id_recaudo, cuentabanco, concepto, valor, retencion, neto_pagar, estado FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
        $this->assertSame(['D', 'RL', 'RN'], array_column($this->receiptLines($con), 4));
        $this->assertSame([['5', '2026-04-01', 'PAGO DE ABRIL', '0', '1']], $this->rows($con, 'SELECT numerotipo, fecha, concepto, total, estado FROM comprobante_cab'));
        $this->assertSame([['111006', '975', '0'], ['130', '0', '975'], ['130', '0', '5'], ['290', '5', '0']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['editar', '5']], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));
        $detail = $this->detail($con);
        foreach (['2026-03-10 → 2026-04-01', '111005 → 111006', 'Venta → Pago de abril', 'Eliminada|Débito|111005', 'Agregada|Débito|111006'] as $shown) {
            $this->assertStringContainsString($shown, $detail);
        }
        $this->assertStringNotContainsString('Retención', $detail);
        $this->assertStringNotContainsString('Neto', $detail);
    }

    public function test_an_old_receipt_dated_before_its_settlement_can_be_edited_keeping_its_date(): void
    {
        $con = $this->collectionDatabase();
        $this->create($con);
        $con->query("UPDATE teso_ingreso_bienes_servicios SET fecha = '2026-02-20' WHERE id_recibos = 5");

        $this->update($con, 5, ['fecha' => '2026-02-20', 'concepto' => 'Otro']);

        $this->assertSame([['2026-02-20', 'Otro']], $this->rows($con, 'SELECT fecha, concepto FROM teso_ingreso_bienes_servicios WHERE id_recibos = 5'));
        $this->assertRefused(fn () => $this->update($con, 5, ['fecha' => '2026-02-21']), 'no puede ser anterior a la de la liquidación 8');
    }

    public function test_only_an_active_receipt_with_its_settlement_can_be_edited(): void
    {
        $con = $this->collectionDatabase();
        $this->create($con);
        $con->query("UPDATE teso_ingreso_bienes_servicios SET estado = 'R' WHERE id_recibos = 5");

        $this->assertRefused(fn () => $this->update($con, 5), 'El recaudo 5 no está activo, no se puede actualizar.');
        $this->assertRefused(fn () => $this->update($con, 4), 'El recaudo 4 no tiene una liquidación con ingresos');
        $this->assertRefused(fn () => $this->update($con, 99), 'El recaudo 99 no existe.');
    }

    public function test_annulling_annuls_the_voucher_and_frees_the_settlement(): void
    {
        $con = $this->collectionDatabase();
        $this->create($con);
        $con->query('DELETE FROM auditoria');

        $this->recorder($con)->annul(5, $this->guard($con), $this->audit());

        $this->assertSame([['N', '0']], $this->rows($con, 'SELECT r.estado, c.estado AS comprobante FROM teso_ingreso_bienes_servicios r JOIN comprobante_cab c ON c.tipo_comp = 42 AND c.numerotipo = r.id_recibos WHERE r.id_recibos = 5'));
        $this->assertSame([['anular', '5']], $this->rows($con, 'SELECT accion, consecutivo FROM auditoria'));
        foreach (['Estado|Activo → Anulado', 'Recaudada → Pendiente de recaudo', 'Comprobante contable|Activo → Anulado'] as $shown) {
            $this->assertStringContainsString($shown, $this->detail($con));
        }
        $this->assertRefused(fn () => $this->recorder($con)->annul(5, $this->guard($con), $this->audit()), 'El recaudo 5 no está activo, no se puede anular.');

        // Se puede recaudar otra vez, con otro número.
        $this->assertSame(6, $this->create($con));
    }

    public function test_a_receipt_without_settlement_or_voucher_can_be_annulled(): void
    {
        $con = $this->collectionDatabase();
        $con->query('UPDATE teso_ingreso_bienes_servicios SET id_recaudo = 0 WHERE id_recibos = 4');

        $this->recorder($con)->annul(4, $this->guard($con), $this->audit());

        $this->assertStringContainsString('No tiene liquidación', $this->detail($con));
        $this->assertStringContainsString('Comprobante contable|No tiene', $this->detail($con));
    }

    /**
     * @param  array<string, string>  $input
     */
    private function create(mysqli $con, array $input = []): int
    {
        return $this->recorder($con)->create($this->input($input), $this->guard($con), $this->audit());
    }

    /**
     * @param  array<string, string>  $input
     */
    private function update(mysqli $con, int $number, array $input = []): void
    {
        $this->recorder($con)->update($number, $this->input($input), $this->guard($con), $this->audit());
    }

    /**
     * Una retención de la liquidación: la 06 ESTAMPILLAS o, sobre el IVA, la 08 RETEIVA.
     */
    private function withhold(mysqli $con, int $settlement, float $value, bool $onVat = false): void
    {
        $con->query("INSERT IGNORE INTO tesoretenciones (id, codigo, nombre, estado, retencion, iva) VALUES (6, '06', 'ESTAMPILLAS', 'S', '2', '0'), (18, '08', 'RETEIVA', 'S', '15', '1')");
        $con->query('INSERT INTO tesobienesservicios_retenciones VALUES ('.($onVat ? "'18'" : "'6'").", {$settlement}, 2, {$value}, 'S', '', '')");
    }

    private function assertRefused(callable $action, string $message): void
    {
        try {
            $action();
            $this->fail('Debía rechazarse: '.$message);
        } catch (InvalidIngreso $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    private function assertNothingWritten(mysqli $con): void
    {
        $this->assertSame(5, (new IngresoCatalog($con))->nextNumber());
        $this->assertSame([['0', '0']], $this->rows($con, 'SELECT (SELECT COUNT(*) FROM comprobante_cab), (SELECT COUNT(*) FROM auditoria) AS auditoria'));
    }

    private function detail(mysqli $con): string
    {
        $detail = json_decode($this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0][0], true);

        return implode("\n", [...$detail['cabecera'], ...($detail['detalle']['contenido'] ?? [])]);
    }

    /**
     * @return list<list<string>>
     */
    private function receiptLines(mysqli $con): array
    {
        return $this->rows($con, 'SELECT * FROM teso_ingreso_bienes_servicios_det WHERE id_recibos = 5 ORDER BY id_det');
    }

    /**
     * @return list<list<string>>
     */
    private function voucherLines(mysqli $con): array
    {
        return $this->rows($con, 'SELECT id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia FROM comprobante_det ORDER BY id_det');
    }

    /**
     * @return list<list<string>>
     */
    private function vatLines(mysqli $con): array
    {
        return $this->rows($con, "SELECT cuenta, detalle, valdebito, valcredito FROM comprobante_det WHERE detalle LIKE 'I%' ORDER BY id_det");
    }
}
