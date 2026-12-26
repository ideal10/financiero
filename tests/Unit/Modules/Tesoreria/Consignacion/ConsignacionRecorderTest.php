<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Consignacion;

use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\Consignacion\Consignacion;
use Modules\Tesoreria\Consignacion\ConsignacionRecorder;
use Modules\Tesoreria\Consignacion\InvalidConsignacion;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ConsignacionRecorderTest extends TestCase
{
    use ConsignmentTables;

    private const array TWO_LINES = [
        ['transaccion' => 'T-1', 'cuenta' => '111005', 'cc' => '01', 'valor' => '1000.50'],
        ['transaccion' => 'T-2', 'cuenta' => '111006', 'cc' => '02', 'valor' => 500],
    ];

    public function test_it_saves_the_document_and_moves_the_cash_to_each_bank(): void
    {
        $con = $this->consignmentDatabase();

        $number = $this->create($con, $this->consignment($con, self::TWO_LINES));

        $this->assertSame(1, $number);
        // La vigencia es el año en que se registra.
        $this->assertSame([['0', '2026-03-10', '2026', 'S', 'Recaudo de la semana']], $this->rows($con, 'SELECT id_comp, fecha, vigencia, estado, concepto FROM tesoconsignaciones_cab'));
        $this->assertSame([
            ['1', '2026-03-10', 'T-1', '01', '123-45', '800', 'E', '', '1000.5', 'S'],
            ['1', '2026-03-10', 'T-2', '02', '678-90', '801', 'E', '', '500', 'S'],
        ], $this->rows($con, 'SELECT id_consignacioncab, fecha, ntransaccion, cc, ncuentaban, tercero, tpago, cheque, valor, estado FROM tesoconsignaciones'));
        $this->assertSame([['8', '1', '2026-03-10', 'Recaudo de la semana', '0', '1500.5', '1500.5', '1']], $this->rows($con, 'SELECT tipo_comp, numerotipo, fecha, concepto, total, total_debito, total_credito, estado FROM comprobante_cab'));
        $this->assertSame([
            ['111005', '800', '01', 'Recaudo de la semana', '1000.5', '0'],
            ['110505', '800', '01', 'Recaudo de la semana', '0', '1000.5'],
            ['111006', '801', '02', 'Recaudo de la semana', '500', '0'],
            ['110505', '801', '02', 'Recaudo de la semana', '0', '500'],
        ], $this->rows($con, 'SELECT cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
    }

    public function test_creating_audits_what_was_saved(): void
    {
        $con = $this->consignmentDatabase();

        $this->create($con, $this->consignment($con));

        $this->assertSame([['crear', 'Consignaciones', '1']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $detail = $this->lastAudit($con);
        $this->assertSame(['Consignación|1', 'Fecha|2026-03-10', 'Concepto|Recaudo de la semana', 'Valor|1,000.00'], $detail['cabecera']);
        $this->assertStringContainsString('T-1', (string) json_encode($detail));
        $this->assertStringContainsString('110505', (string) json_encode($detail));
    }

    public function test_the_date_may_be_earlier_than_the_last_one(): void
    {
        $con = $this->consignmentDatabase();
        $this->create($con, $this->consignment($con));

        $this->assertSame(2, $this->create($con, $this->consignment($con, date: '2026-01-05')));
    }

    public function test_without_a_cash_account_nothing_is_saved(): void
    {
        $con = $this->consignmentDatabase();
        $con->query("UPDATE tesoparametros SET cuentacaja = ''");

        $this->assertRefused(ConsignacionRecorder::NO_CASH_ACCOUNT, fn () => $this->create($con, $this->consignment($con)));

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoconsignaciones_cab'));
    }

    public function test_a_closed_date_is_refused(): void
    {
        $con = $this->consignmentDatabase();

        $this->assertRefused(ConsignacionRecorder::NOT_ALLOWED, fn () => $this->create($con, $this->consignment($con, date: '2019-12-31')));
    }

    public function test_updating_writes_the_lines_and_the_voucher_again(): void
    {
        $con = $this->consignmentDatabase();
        $this->create($con, $this->consignment($con, self::TWO_LINES));
        $con->query("UPDATE tesoconsignaciones_cab SET vigencia = '2025'");

        $this->recorder($con)->update(1, $this->consignment($con, [['transaccion' => 'T-9', 'cuenta' => '111006', 'cc' => '01', 'valor' => 70]], '2026-04-01', 'Corregida'), $this->guard($con), $this->context());

        $this->assertSame([['1', '2026-04-01', '2025', 'S', 'Corregida']], $this->rows($con, 'SELECT id_consignacion, fecha, vigencia, estado, concepto FROM tesoconsignaciones_cab'));
        $this->assertSame([['T-9', '678-90', '70', '2026-04-01']], $this->rows($con, 'SELECT ntransaccion, ncuentaban, valor, fecha FROM tesoconsignaciones'));
        $this->assertSame([['1', '2026-04-01', 'Corregida', '70', '70', '1']], $this->rows($con, 'SELECT numerotipo, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab'));
        $this->assertSame([['111006', '70', '0'], ['110505', '0', '70']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $audit = (string) json_encode($this->lastAudit($con), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Recaudo de la semana → Corregida', $audit);
        $this->assertStringContainsString('T-9', $audit);
        $this->assertStringContainsString('T-2', $audit);
    }

    public function test_updating_checks_the_stored_date_too(): void
    {
        $con = $this->consignmentDatabase();
        $this->create($con, $this->consignment($con));
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        $this->assertRefused(ConsignacionRecorder::NOT_ALLOWED, fn () => $this->recorder($con)->update(1, $this->consignment($con, date: '2026-05-01'), $this->guard($con), $this->context()));

        $this->assertSame([['2026-03-10']], $this->rows($con, 'SELECT fecha FROM tesoconsignaciones_cab'));
    }

    public function test_annulling_keeps_the_amounts_and_annuls_the_voucher(): void
    {
        $con = $this->consignmentDatabase();
        $this->create($con, $this->consignment($con));

        $this->annul($con, 1);

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoconsignaciones_cab'));
        $this->assertSame([['N', '1000']], $this->rows($con, 'SELECT estado, valor FROM tesoconsignaciones'));
        $this->assertSame([['0', '1000']], $this->rows($con, 'SELECT estado, total_debito FROM comprobante_cab'));
        $this->assertSame([['0'], ['0']], $this->rows($con, 'SELECT estado FROM comprobante_det'));
        $this->assertSame(
            ['Consignación|1', 'Fecha|2026-03-10', 'Concepto|Recaudo de la semana', 'Valor|1,000.00', 'Estado|Activa → Anulada', 'Comprobante contable|Activo → Anulado'],
            $this->lastAudit($con)['cabecera'],
        );
    }

    public function test_one_without_an_active_voucher_is_annulled_all_the_same(): void
    {
        $con = $this->consignmentDatabase();
        $this->create($con, $this->consignment($con));
        $con->query("UPDATE comprobante_cab SET estado = '0'");

        $this->annul($con, 1);

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoconsignaciones_cab'));
    }

    public function test_an_annulled_or_missing_one_is_not_changed(): void
    {
        $con = $this->consignmentDatabase();
        $this->create($con, $this->consignment($con));
        $this->annul($con, 1);

        $this->assertRefused(ConsignacionRecorder::NOT_ACTIVE, fn () => $this->annul($con, 1));
        $this->assertRefused(ConsignacionRecorder::NOT_ACTIVE, fn () => $this->recorder($con)->update(1, $this->consignment($con), $this->guard($con), $this->context()));
        $this->assertRefused('La consignación 99 no existe.', fn () => $this->annul($con, 99));
    }

    public function test_a_closed_date_is_not_annulled(): void
    {
        $con = $this->consignmentDatabase();
        $this->create($con, $this->consignment($con));
        $con->query("UPDATE dominios SET valor_final = '2026-04-01'");

        $this->assertRefused(ConsignacionRecorder::NOT_ALLOWED_TO_ANNUL, fn () => $this->annul($con, 1));
    }

    public function test_a_voucher_in_a_closed_reconciliation_leaves_everything_as_it_was(): void
    {
        $con = $this->consignmentDatabase();
        $this->create($con, $this->consignment($con));
        $con->query('UPDATE comprobante_det SET conciliacion_cierre = 1');

        foreach ([fn () => $this->annul($con, 1), fn () => $this->recorder($con)->update(1, $this->consignment($con, concept: 'Otro'), $this->guard($con), $this->context())] as $change) {
            try {
                $change();
                $this->fail('Cambió un comprobante de una conciliación cerrada.');
            } catch (InvalidComprobanteWrite $e) {
                $this->assertSame(ComprobanteStore::IN_CLOSED_RECONCILIATION, $e->getMessage());
            }
        }

        $this->assertSame([['S', 'Recaudo de la semana']], $this->rows($con, 'SELECT estado, concepto FROM tesoconsignaciones_cab'));
        $this->assertSame([['T-1', 'S']], $this->rows($con, 'SELECT ntransaccion, estado FROM tesoconsignaciones'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('invalidInputs')]
    public function test_what_the_form_sends_is_checked(array $change, string $message): void
    {
        $con = $this->consignmentDatabase();
        $line = ['transaccion' => 'T-1', 'cuenta' => '111005', 'cc' => '01', 'valor' => 10];

        $this->assertRefused($message, fn () => $this->consignment(
            $con,
            $change['lines'] ?? [[...$line, ...($change['line'] ?? [])]],
            $change['date'] ?? '2026-03-10',
            $change['concept'] ?? 'X',
        ));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'fecha' => [['date' => '2026-02-30'], Consignacion::INVALID_DATE];
        yield 'sin concepto' => [['concept' => '  '], Consignacion::NO_CONCEPT];
        yield 'concepto largo' => [['concept' => str_repeat('ñ', 201)], 'El concepto no puede pasar de 200 caracteres.'];
        yield 'sin líneas' => [['lines' => []], Consignacion::NO_LINES];
        yield 'sin número' => [['line' => ['transaccion' => '']], Consignacion::NO_TRANSACTION];
        yield 'número largo' => [['line' => ['transaccion' => str_repeat('1', 51)]], 'El número de la consignación no puede pasar de 50 caracteres.'];
        yield 'cuenta cerrada' => [['line' => ['cuenta' => '111007']], 'Elija una cuenta bancaria activa para la consignación T-1.'];
        yield 'centro cerrado' => [['line' => ['cc' => '03']], 'Elija un centro de costo activo para la consignación T-1.'];
        yield 'valor cero' => [['line' => ['valor' => '0.004']], Consignacion::INVALID_VALUE];
        yield 'valor que no es número' => [['line' => ['valor' => '1,000']], Consignacion::INVALID_VALUE];
    }

    public function test_the_line_breaks_of_the_concept_become_spaces(): void
    {
        $con = $this->consignmentDatabase();

        $this->assertSame('Uno dos', $this->consignment($con, concept: "Uno \r\n dos")->concept);
    }

    private function create(mysqli $con, Consignacion $consignment): int
    {
        return $this->recorder($con)->create($consignment, $this->guard($con), $this->context());
    }

    private function annul(mysqli $con, int $number): void
    {
        $this->recorder($con)->annul($number, $this->guard($con), $this->context());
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
            $this->fail('No lo rechazó.');
        } catch (InvalidConsignacion $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
