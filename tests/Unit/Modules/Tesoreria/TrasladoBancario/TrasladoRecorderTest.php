<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\TrasladoBancario;

use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Reflejo\TrasladoBancario\ContabilizacionTrasladoBancario;
use Modules\Contabilidad\Reflejo\TrasladoBancario\TrasladoBancarioRepository;
use Modules\Tesoreria\TrasladoBancario\ContabilizacionTraslado;
use Modules\Tesoreria\TrasladoBancario\InvalidTraslado;
use Modules\Tesoreria\TrasladoBancario\Traslado;
use Modules\Tesoreria\TrasladoBancario\TrasladoCatalog;
use Modules\Tesoreria\TrasladoBancario\TrasladoRecorder;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TrasladoRecorderTest extends TestCase
{
    use TransferTables;

    private const string VOUCHER_LINES = 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det WHERE tipo_comp <> 102 ORDER BY id_det';

    public function test_an_internal_one_moves_the_money_between_the_two_banks(): void
    {
        $con = $this->transferDatabase();
        $con->query("INSERT INTO tesotraslados_cab VALUES (7, 90, '2025-01-01', '2025', 'S', 'X', '', '201', 0, '', '')");

        $number = $this->create($con, $this->transfer($con, [self::line(['valor' => '1000.50']), self::line(['transaccion' => 'T-2', 'cuenta_origen' => '111006', 'cuenta_destino' => '111005', 'valor' => 500])]));

        $this->assertSame(8, $number);
        $this->assertSame([['8', '91', '2026-03-10', '2026', 'S', 'Para la nomina', '16', '201', '0', '', 'JDOE']], $this->rows($con, 'SELECT * FROM tesotraslados_cab WHERE id_consignacion = 8'));
        $this->assertSame([
            ['8', '2026-03-10', 'T-1', '01', '123-45', '800', '01', '678-90', '801', '1000.5', 'S', 'INT', '', '201', 'CSF', 'N', '0'],
            ['8', '2026-03-10', 'T-2', '01', '678-90', '801', '01', '123-45', '800', '500', 'S', 'INT', '', '201', 'CSF', 'N', '0'],
        ], $this->rows($con, 'SELECT id_trasladocab, fecha, ntransaccion, cco, ncuentaban1, tercero1, ccd, ncuentaban2, tercero2, valor, estado, tipo_traslado, destino_ext, tipo_mov, tipo_pago, trasladoSSF, idSSF FROM tesotraslados'));
        $this->assertSame([['10', '8', '2026-03-10', 'Para la nomina', '1500.5', '1500.5', '1']], $this->rows($con, 'SELECT tipo_comp, numerotipo, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab WHERE tipo_comp <> 102'));
        $this->assertSame([
            ['111005', '800', '01', 'Traslado T-1 BANCO AGRARIO', '0', '1000.5'],
            ['111006', '801', '01', 'Traslado T-1 BANCOLOMBIA', '1000.5', '0'],
            ['111006', '801', '01', 'Traslado T-2 BANCOLOMBIA', '0', '500'],
            ['111005', '800', '01', 'Traslado T-2 BANCO AGRARIO', '500', '0'],
        ], $this->rows($con, self::VOUCHER_LINES));
    }

    public function test_between_cost_centers_it_moves_their_equity_too(): void
    {
        $con = $this->transferDatabase();

        $this->create($con, $this->transfer($con, [self::line(['cc_destino' => '02'])]));

        $this->assertSame([
            ['111005', '800', '01', 'Traslado T-1 BANCO AGRARIO', '0', '1000'],
            ['111006', '801', '02', 'Traslado T-1 BANCOLOMBIA', '1000', '0'],
            ['310501', '800', '01', 'Traslado T-1 BANCO AGRARIO', '1000', '0'],
            ['310502', '801', '02', 'Traslado T-1 BANCOLOMBIA', '0', '1000'],
        ], $this->rows($con, self::VOUCHER_LINES));
    }

    public function test_a_cost_center_without_equity_account_only_moves_within_itself(): void
    {
        $con = $this->transferDatabase();

        $this->assertRefused('Falta la cuenta de patrimonio del centro de costo 04: hace falta para trasladar entre centros de costo distintos.', fn () => $this->create($con, $this->transfer($con, [self::line(['cc_destino' => '04'])])));
        $this->assertSame(1, $this->create($con, $this->transfer($con, [self::line(['cc_origen' => '04', 'cc_destino' => '04'])])));
    }

    /** Lo que Contabilidad vuelve a escribir al reflejar es lo mismo que se guardó. */
    public function test_reflecting_it_gives_the_same_voucher(): void
    {
        $con = $this->transferDatabase();
        $number = $this->create($con, $this->transfer($con, [self::line(['cc_destino' => '02'])]));
        $members = static fn (array $filters = []): array => $filters === ['code' => ''] ? [] : [['codigo' => '16', 'base' => '', 'usuario' => '', 'nombre' => 'ALCALDIA', 'tipo' => 'IN']];

        $reflected = ContabilizacionTrasladoBancario::lines((new TrasladoBancarioRepository($con, $members))->find($number));

        $this->assertSame(
            $this->rows($con, self::VOUCHER_LINES),
            array_map(static fn ($line): array => [$line->account, $line->thirdParty, $line->costCenter, $line->detail, (string) (float) $line->debit, (string) (float) $line->credit], $reflected),
        );
    }

    /** El de la otra entidad lleva el tercero, el centro de costo y el detalle del origen, como antes. */
    public function test_one_to_another_entity_is_saved_in_both(): void
    {
        $con = $this->transferDatabase();
        $other = $this->otherEntity();
        $other->query("INSERT INTO tesotraslados_cab VALUES (40, 60, '2025-01-01', '2025', 'S', 'X', '', '201', 0, '', '')");

        $number = $this->create($con, $this->transfer($con, [self::line(['cc_destino' => '02', 'fondos' => 'SSF'])], destination: '18'));

        $this->assertSame(1, $number);
        $this->assertSame([['1', '1', '16', '18', '41', 'S']], $this->rows($con, 'SELECT id_consignacion, id_comp, origen, id_destino, descripcion_rev, estado FROM tesotraslados_cab'));
        $this->assertSame([['41', '61', '16', '18', '1', 'S']], $this->rows($other, 'SELECT id_consignacion, id_comp, origen, id_destino, descripcion_rev, estado FROM tesotraslados_cab WHERE id_consignacion = 41'));
        foreach ([[$con, '1'], [$other, '41']] as [$connection, $header]) {
            $this->assertSame([[$header, '123-45', '678-90', '02', 'EXT', '18', 'CSF', 'N']], $this->rows($connection, 'SELECT id_trasladocab, ncuentaban1, ncuentaban2, ccd, tipo_traslado, destino_ext, tipo_pago, trasladoSSF FROM tesotraslados'));
        }
        $this->assertSame([
            ['111005', '800', '01', 'Traslado T-1 BANCO AGRARIO', '0', '1000'],
            ['570508', '800', '01', 'Traslado T-1 BANCO AGRARIO', '1000', '0'],
        ], $this->rows($con, self::VOUCHER_LINES));
        $this->assertSame([
            ['111006', '800', '01', 'Traslado T-1 BANCO AGRARIO', '1000', '0'],
            ['580101', '800', '01', 'Traslado T-1 BANCO AGRARIO', '0', '1000'],
        ], $this->rows($other, self::VOUCHER_LINES));
        $audit = $this->lastAudit($con);
        $this->assertContains('Entidad de destino|18 - ACUEDUCTO', $audit['cabecera']);
        $this->assertContains('Número en la otra entidad|41', $audit['cabecera']);
    }

    public function test_if_one_of_the_two_entities_fails_nothing_is_saved_in_either(): void
    {
        $con = $this->transferDatabase();
        $other = $this->otherEntity();
        $transfer = $this->transfer($con, destination: '18');
        // La otra entidad ya tiene un comprobante con el número que tocaba.
        $other->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (1, 10, '2026-01-01', 'X', 0, 0, 0, 0, '1')");

        try {
            $this->create($con, $transfer);
            $this->fail('Se guardó.');
        } catch (InvalidComprobanteWrite) {
        }

        foreach ([$con, $other] as $connection) {
            $this->assertSame([['0', '0']], $this->rows($connection, 'SELECT (SELECT COUNT(*) FROM tesotraslados_cab), (SELECT COUNT(*) FROM tesotraslados)'));
        }
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab WHERE tipo_comp <> 102'));
    }

    public function test_both_entities_need_their_transfer_account(): void
    {
        $con = $this->transferDatabase();
        $transfer = $this->transfer($con, destination: '18');

        $this->otherEntity()->query("UPDATE tesoparametros SET cuentatraslado = ''");
        $this->assertRefused(ContabilizacionTraslado::NO_DESTINATION_TRANSFER_ACCOUNT, fn () => $this->create($con, $transfer));
        $this->assertRefused(ContabilizacionTraslado::NO_DESTINATION_TRANSFER_ACCOUNT, fn () => $this->recorder($con)->voucherLines($transfer));

        $con->query("UPDATE tesoparametros SET cuentatraslado = ''");
        $this->assertRefused(ContabilizacionTraslado::NO_TRANSFER_ACCOUNT, fn () => $this->recorder($con)->voucherLines($transfer));
    }

    public function test_an_ssf_is_pending_until_another_returns_it(): void
    {
        $con = $this->transferDatabase();
        $catalog = new TrasladoCatalog($con);
        $ssf = $this->create($con, $this->transfer($con, [self::line(['fondos' => 'SSF'])]));
        $this->assertSame([['SSF', 'N', '0']], $this->rows($con, 'SELECT tipo_pago, trasladoSSF, idSSF FROM tesotraslados'));
        $this->assertSame([$ssf], array_column($catalog->pendingReturns(), 'number'));

        $back = self::line(['cuenta_origen' => '111006', 'cuenta_destino' => '111005', 'fondos' => 'DEV', 'devuelve' => $ssf]);
        $return = $this->create($con, $this->transfer($con, [$back]));

        $this->assertSame([['CSF', 'S', (string) $ssf]], $this->rows($con, "SELECT tipo_pago, trasladoSSF, idSSF FROM tesotraslados WHERE id_trasladocab = {$return}"));
        $this->assertSame([], $catalog->pendingReturns());
        $this->assertSame([$ssf], array_column($catalog->pendingReturns($return), 'number'));
        $this->assertRefused("El traslado {$ssf} no es un SSF pendiente de devolver.", fn () => $this->create($con, $this->transfer($con, [$back])));

        // Al editar el que devuelve, se puede dejar el mismo.
        $this->recorder($con)->update($return, $this->transfer($con, [$back], concept: 'Otro'), $this->guard($con), $this->context());

        $refusal = "El traslado {$return} devuelve este: anule primero ese traslado.";
        $this->assertRefused($refusal, fn () => $this->annul($con, $ssf));
        $this->assertRefused($refusal, fn () => $this->reverse($con, $ssf));
        $this->assertRefused($refusal, fn () => $this->recorder($con)->update($ssf, $this->transfer($con), $this->guard($con), $this->context()));

        $this->annul($con, $return);
        $this->assertSame([$ssf], array_column($catalog->pendingReturns(), 'number'));
        $this->annul($con, $ssf);
        $this->assertSame([], $catalog->pendingReturns());
    }

    public function test_creating_audits_what_was_saved(): void
    {
        $con = $this->transferDatabase();

        $this->create($con);

        $this->assertSame([['crear', 'Traslados bancarios', '1']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = $this->lastAudit($con);
        $this->assertSame(['Traslado|1', 'Fecha|2026-03-10', 'Concepto|Para la nomina', 'Valor|1,000.00'], $detail['cabecera']);
        $this->assertStringContainsString('123-45 (CC 01)', (string) json_encode($detail));
        $this->assertStringContainsString('111006', (string) json_encode($detail));
    }

    public function test_the_date_may_be_earlier_than_the_last_one_but_not_closed(): void
    {
        $con = $this->transferDatabase();
        $this->create($con);

        $this->assertSame(2, $this->create($con, $this->transfer($con, date: '2025-01-05')));
        $this->assertSame([['2025']], $this->rows($con, 'SELECT vigencia FROM tesotraslados_cab WHERE id_consignacion = 2'));
        $this->assertRefused(TrasladoRecorder::NOT_ALLOWED, fn () => $this->create($con, $this->transfer($con, date: '2019-12-31')));
    }

    public function test_updating_writes_the_lines_and_the_voucher_again(): void
    {
        $con = $this->transferDatabase();
        $this->create($con);

        $this->recorder($con)->update(1, $this->transfer($con, [self::line(['transaccion' => 'T-9', 'cuenta_origen' => '111006', 'cuenta_destino' => '111005', 'valor' => 70])], '2025-12-30', 'Corregido'), $this->guard($con), $this->context());

        $this->assertSame([['1', '2025-12-30', '2025', 'S', 'Corregido', 'JDOE']], $this->rows($con, 'SELECT id_consignacion, fecha, vigencia, estado, concepto, user FROM tesotraslados_cab'));
        $this->assertSame([['T-9', '678-90', '70', '2025-12-30']], $this->rows($con, 'SELECT ntransaccion, ncuentaban1, valor, fecha FROM tesotraslados'));
        $this->assertSame([['1', '2025-12-30', 'Corregido', '70', '1']], $this->rows($con, 'SELECT numerotipo, fecha, concepto, total_debito, estado FROM comprobante_cab WHERE tipo_comp <> 102'));
        $this->assertSame([['111006', '0', '70'], ['111005', '70', '0']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp <> 102 ORDER BY id_det'));
        $audit = (string) json_encode($this->lastAudit($con), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Para la nomina → Corregido', $audit);
        $this->assertStringContainsString('T-9', $audit);
        $this->assertStringContainsString('T-1', $audit);
    }

    public function test_only_an_internal_one_is_updated(): void
    {
        $con = $this->transferDatabase();
        $external = $this->create($con, $this->transfer($con, destination: '18'));
        $internal = $this->create($con);

        foreach ([[$external, ''], [$internal, '18']] as [$number, $destination]) {
            $this->assertRefused(TrasladoRecorder::NOT_EDITABLE, fn () => $this->recorder($con)->update($number, $this->transfer($con, destination: $destination), $this->guard($con), $this->context()));
        }
    }

    public function test_annulling_keeps_the_amounts_and_annuls_the_voucher(): void
    {
        $con = $this->transferDatabase();
        $this->create($con);

        $this->annul($con, 1);

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesotraslados_cab'));
        $this->assertSame([['N', '1000']], $this->rows($con, 'SELECT estado, valor FROM tesotraslados'));
        $this->assertSame([['0', '1000']], $this->rows($con, 'SELECT estado, total_debito FROM comprobante_cab WHERE tipo_comp <> 102'));
        $this->assertSame(
            ['Traslado|1', 'Fecha|2026-03-10', 'Concepto|Para la nomina', 'Valor|1,000.00', 'Estado|Activo → Anulado', 'Comprobante contable|Activo → Anulado'],
            $this->lastAudit($con)['cabecera'],
        );
    }

    /** Como antes: el de la otra entidad se anula allá. */
    public function test_annulling_one_to_another_entity_changes_only_the_own_one(): void
    {
        $con = $this->transferDatabase();
        $this->create($con, $this->transfer($con, destination: '18'));

        $this->annul($con, 1);

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesotraslados_cab'));
        $this->assertSame([['S', '1']], $this->rows($this->otherEntity(), 'SELECT c.estado, k.estado AS comprobante FROM tesotraslados_cab c, comprobante_cab k WHERE k.tipo_comp <> 102'));
    }

    public function test_reversing_adds_the_reversal_movement_and_voucher(): void
    {
        $con = $this->transferDatabase();
        $this->create($con);

        $this->reverse($con, 1);

        $this->assertSame([
            ['1', '1', '2026-03-10', '2026', 'R', 'Para la nomina', '16', '201', 'JDOE'],
            ['1', '1', '2026-04-01', '2026', 'R', 'Se hizo a otra cuenta', '16', '401', 'ANA'],
        ], $this->rows($con, 'SELECT id_consignacion, id_comp, fecha, vigencia, estado, concepto, origen, medio_pago, user FROM tesotraslados_cab ORDER BY medio_pago'));
        $this->assertSame([['R']], $this->rows($con, 'SELECT estado FROM tesotraslados'));
        // El original sigue activo: los informes suman los dos.
        $this->assertSame([['10', '2026-03-10', '1'], ['2010', '2026-04-01', '1']], $this->rows($con, 'SELECT tipo_comp, fecha, estado FROM comprobante_cab WHERE tipo_comp <> 102 ORDER BY tipo_comp'));
        $this->assertSame([['111005', '1000', '0'], ['111006', '0', '1000']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = 2010 ORDER BY id_det'));
        $audit = $this->lastAudit($con)['cabecera'];
        $this->assertContains('Estado|Activo → Reversado', $audit);
        $this->assertContains('Fecha de la reversión|2026-04-01', $audit);
        $this->assertSame([['reversar']], $this->rows($con, 'SELECT accion FROM auditoria ORDER BY id DESC LIMIT 1'));
        $this->assertRefused(TrasladoRecorder::NOT_ACTIVE, fn () => $this->reverse($con, 1));
    }

    public function test_what_a_reversal_needs(): void
    {
        $con = $this->transferDatabase();
        $this->create($con);

        $this->assertRefused(TrasladoRecorder::REVERSAL_BEFORE, fn () => $this->reverse($con, 1, '2026-03-09'));
        $this->assertRefused(TrasladoRecorder::SHORT_REVERSAL_CONCEPT, fn () => $this->reverse($con, 1, concept: 'Doce letras.'));
        $this->assertRefused(Traslado::INVALID_DATE, fn () => $this->reverse($con, 1, ''));
        $this->assertRefused(TrasladoRecorder::NOT_ALLOWED_TO_REVERSE, fn () => $this->reverse($con, 1, '2019-01-01'));
        $con->query("UPDATE comprobante_cab SET estado = '0'");
        try {
            $this->reverse($con, 1);
            $this->fail('Reversó uno sin comprobante activo.');
        } catch (InvalidComprobanteWrite) {
        }
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesotraslados_cab'));
    }

    public function test_an_annulled_or_missing_one_is_not_changed(): void
    {
        $con = $this->transferDatabase();
        $this->create($con);
        $this->annul($con, 1);

        $this->assertRefused(TrasladoRecorder::NOT_ACTIVE, fn () => $this->annul($con, 1));
        $this->assertRefused(TrasladoRecorder::NOT_ACTIVE, fn () => $this->recorder($con)->update(1, $this->transfer($con), $this->guard($con), $this->context()));
        $this->assertRefused('El traslado 99 no existe.', fn () => $this->annul($con, 99));
    }

    public function test_a_closed_date_is_not_changed(): void
    {
        $con = $this->transferDatabase();
        $this->create($con);
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        $this->assertRefused(TrasladoRecorder::NOT_ALLOWED_TO_ANNUL, fn () => $this->annul($con, 1));
        $this->assertRefused(TrasladoRecorder::NOT_ALLOWED, fn () => $this->recorder($con)->update(1, $this->transfer($con, date: '2026-05-01'), $this->guard($con), $this->context()));
        // La reversión lleva su propia fecha.
        $this->reverse($con, 1, '2026-05-01');
        $this->assertSame([['R']], $this->rows($con, "SELECT estado FROM tesotraslados_cab WHERE medio_pago = '201'"));
    }

    public function test_a_voucher_in_a_closed_reconciliation_leaves_everything_as_it_was(): void
    {
        $con = $this->transferDatabase();
        $this->create($con);
        $con->query('UPDATE comprobante_det SET conciliacion_cierre = 1');

        foreach ([fn () => $this->annul($con, 1), fn () => $this->recorder($con)->update(1, $this->transfer($con, concept: 'Otro'), $this->guard($con), $this->context())] as $change) {
            try {
                $change();
                $this->fail('Cambió un comprobante de una conciliación cerrada.');
            } catch (InvalidComprobanteWrite $e) {
                $this->assertSame(ComprobanteStore::IN_CLOSED_RECONCILIATION, $e->getMessage());
            }
        }

        $this->assertSame([['S', 'Para la nomina']], $this->rows($con, 'SELECT estado, concepto FROM tesotraslados_cab'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    /**
     * @param  array<string, mixed>  $line
     * @param  array<string, string>  $header
     */
    #[DataProvider('invalidInputs')]
    public function test_what_the_form_sends_is_checked(string $message, array $line = [], array $header = []): void
    {
        $con = $this->transferDatabase();

        $this->assertRefused($message, fn () => $this->transfer($con, ...($header + ['lines' => [self::line($line)]])));
    }

    /**
     * @return iterable<string, array<int, mixed>>
     */
    public static function invalidInputs(): iterable
    {
        yield 'fecha' => [Traslado::INVALID_DATE, [], ['date' => '2026-02-30']];
        yield 'sin concepto' => [Traslado::NO_CONCEPT, [], ['concept' => ' ']];
        yield 'concepto largo' => ['El concepto no puede pasar de 200 caracteres.', [], ['concept' => str_repeat('a', 201)]];
        yield 'sin líneas' => [Traslado::NO_LINES, [], ['lines' => []]];
        yield 'otra entidad fuera de la red' => ['Elija la entidad a la que se traslada.', [], ['destination' => '99']];
        yield 'sin transacción' => [Traslado::NO_TRANSACTION, ['transaccion' => '']];
        yield 'transacción larga' => ['El número de la transacción no puede pasar de 50 caracteres.', ['transaccion' => str_repeat('1', 51)]];
        yield 'origen cerrado' => ['Elija una cuenta de origen activa para el traslado T-1.', ['cuenta_origen' => '111007']];
        yield 'destino cerrado' => ['Elija una cuenta de destino activa para el traslado T-1.', ['cuenta_destino' => '111007']];
        yield 'centro de origen' => ['Elija un centro de costo de origen activo para el traslado T-1.', ['cc_origen' => '03']];
        yield 'centro de destino' => ['Elija un centro de costo de destino activo para el traslado T-1.', ['cc_destino' => '']];
        yield 'la misma cuenta' => [Traslado::SAME_ACCOUNT, ['cuenta_destino' => '111005']];
        yield 'no dice cuál devuelve' => [Traslado::NO_RETURNED, ['fondos' => 'DEV']];
        yield 'valor' => [Traslado::INVALID_VALUE, ['valor' => '0']];
    }

    public function test_the_same_account_may_change_of_cost_center(): void
    {
        $con = $this->transferDatabase();

        $this->assertCount(1, $this->transfer($con, [self::line(['cuenta_destino' => '111005', 'cc_destino' => '02'])])->lines);
    }

    /**
     * @return array<string, mixed>
     */
    private function lastAudit(mysqli $con): array
    {
        return json_decode($this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0][0], true);
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
        } catch (InvalidTraslado $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }
        $this->fail("No se rechazó: {$message}");
    }

    public function test_an_origin_account_without_book_balance_transfers_nothing(): void
    {
        $con = $this->transferDatabase();
        $this->create($con);
        $con->query('UPDATE comprobante_det SET valdebito = 0 WHERE tipo_comp = 102');

        // El guardado se puede corregir sin sacar más.
        $this->recorder($con)->update(1, $this->transfer($con, concept: 'Corregido'), $this->guard($con), $this->context());
        foreach (['', '18'] as $destination) {
            try {
                $this->create($con, $this->transfer($con, destination: $destination));
                $this->fail('Se trasladó sin saldo.');
            } catch (InvalidTraslado $e) {
                $this->assertStringContainsString('no tiene saldo contable', $e->getMessage());
            }
        }
        $this->assertSame([['1', 'Corregido']], $this->rows($con, 'SELECT id_consignacion, concepto FROM tesotraslados_cab'));
        $this->assertSame([['0']], $this->rows($this->otherEntity(), 'SELECT COUNT(*) FROM tesotraslados_cab'));
    }
}
