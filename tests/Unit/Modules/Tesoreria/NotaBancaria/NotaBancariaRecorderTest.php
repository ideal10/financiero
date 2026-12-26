<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\NotaBancaria\InvalidNotaBancaria;
use Modules\Tesoreria\NotaBancaria\NotaBancariaRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

final class NotaBancariaRecorderTest extends TestCase
{
    use BankNoteTables;

    public function test_it_saves_the_header_lines_budget_voucher_and_audit(): void
    {
        $con = $this->bankNoteDatabase();
        $con->query("INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov) VALUES (6, '2025-01-01', '2025', 'S', 'VIEJA', '201')");

        $number = $this->create($con);

        $this->assertSame(7, $number);
        $this->assertSame([['7', '2026-03-10', '2026', 'S', 'GMF E INTERESES MARZO', '101', 'jdoe']], $this->rows($con, 'SELECT id_comp, fecha, vigencia, estado, concepto, tipo_mov, user FROM tesonotasbancarias_cab WHERE id_comp = 7'));
        $this->assertSame([
            ['7', 'EXT-1', '01', '123-45', '800', '01', '1000', 'S', '101'],
            ['7', 'EXT-2', '01', '678', '801', '04', '250.5', 'S', '101'],
        ], $this->rows($con, 'SELECT id_notabancab, docban, cc, ncuentaban, tercero, gastoban, valor, estado, tipo_mov FROM tesonotasbancarias_det ORDER BY id_notabandet'));
        // Only the interest has a budget line: its latest row, whatever the note's year.
        $this->assertSame(
            [['1.2.05.03', '7', '250.5', '2026', '1.3.2.2.03', '04', '16', 'CSF', '1', 'CL2']],
            $this->rows($con, 'SELECT cuenta, idrecibo, valor, vigencia, fuente, condigo, seccion_presupuestal, medio_pago, vigencia_gasto, cuenta_clasificadora FROM pptonotasbanppto'),
        );
        $this->assertSame([['7', '9', '2026-03-10', 'GMF E INTERESES MARZO', '1250.5', '1250.5', '1']], $this->rows($con, 'SELECT numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado FROM comprobante_cab'));
        $this->assertSame([
            ['9 7', '111005', '800', '01', 'Nota bancaria G - 01', '0', '1000'],
            ['9 7', '5105', '800', '01', 'Nota bancaria G - 01', '1000', '0'],
            ['9 7', '111006', '801', '01', 'Nota bancaria I - 04', '250.5', '0'],
            ['9 7', '4805', '801', '01', 'Nota bancaria I - 04', '0', '250.5'],
        ], $this->rows($con, 'SELECT id_comp, cuenta, tercero, centrocosto, detalle, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['4', '77', '3', 'crear', 'Nota bancaria', '7']], $this->rows($con, 'SELECT modulo_id, opcion_id, usuario_id, accion, nombre_funcion, consecutivo FROM auditoria'));
    }

    public function test_el_servidor_lee_las_cuentas_y_rechaza_lo_que_no_encuentra_o_esta_inactivo(): void
    {
        $con = $this->bankNoteDatabase();
        $line = ['centro_costo' => '01', 'documento' => 'EXT-1', 'cuenta_bancaria' => '123-45', 'gasto' => '01', 'valor' => '10'];

        foreach ([
            [['cuenta_bancaria' => '5'], sprintf(NotaBancariaRecorder::BANK_NOT_FOUND, '5')],
            [['cuenta_bancaria' => '999'], sprintf(NotaBancariaRecorder::BANK_NOT_FOUND, '999')],
            [['cuenta' => '111006'], sprintf(NotaBancariaRecorder::BANK_NOT_FOUND, '123-45')],
            [['gasto' => '99'], sprintf(NotaBancariaRecorder::CHARGE_NOT_FOUND, '99')],
            [['gasto' => '03'], sprintf(NotaBancariaRecorder::CHARGE_NOT_FOUND, '03')],
            [['centro_costo' => '05'], sprintf(NotaBancariaRecorder::COST_CENTER_NOT_FOUND, '05')],
            [['centro_costo' => '02'], sprintf(NotaBancariaRecorder::NO_ACCOUNT, '01 GRAVAMEN', '02')],
        ] as [$change, $message]) {
            $this->assertRefused($con, ['lineas' => json_encode([[...$line, ...$change]])], $message);
        }
    }

    public function test_una_nota_vieja_conserva_al_editarla_lo_que_ya_no_esta_activo(): void
    {
        $con = $this->bankNoteDatabase();
        $number = $this->create($con);
        $con->query("UPDATE tesobancosctas SET estado = 'N' WHERE cuenta = '111005'");
        $con->query("UPDATE tesogastosbancarios SET estado = 'N' WHERE codigo = '01'");
        $con->query("UPDATE centrocosto SET estado = 'N' WHERE id_cc = '01'");

        $this->recorder($con)->update($number, $this->newNote(['concepto' => 'CORREGIDA']), $this->guard($con), $this->audit());

        $this->assertSame([['CORREGIDA']], $this->rows($con, 'SELECT concepto FROM tesonotasbancarias_cab'));
        $this->assertRefused($con, [], sprintf(NotaBancariaRecorder::BANK_NOT_FOUND, '123-45'), saved: 1);
    }

    public function test_la_vista_previa_arma_lo_mismo_que_guarda_y_avisa_sin_escribir(): void
    {
        $con = $this->bankNoteDatabase();
        $con->query("INSERT INTO tesogastosbancarios VALUES ('05', 'REINTEGROS', 'I', 'S')");
        $con->query("INSERT INTO tesogastosbancarios_det (codigo, concepto, modulo, tipoconce, cuentapres, estado, vigencia, fuente, cuenta_clasificadora) VALUES ('05', '04', '4', 'GB', '', 'S', '2022', '', '')");
        $first = $this->create($con);
        $lines = json_decode((string) json_encode([
            ['centro_costo' => '01', 'documento' => 'EXT-1', 'cuenta_bancaria' => '123-45', 'gasto' => '01', 'valor' => '1000'],
            ['centro_costo' => '01', 'documento' => 'EXT-3', 'cuenta_bancaria' => '678', 'gasto' => '05', 'valor' => '7'],
            ['centro_costo' => '01', 'documento' => 'EXT-4', 'cuenta_bancaria' => '678', 'gasto' => '04', 'valor' => '8'],
        ]), true);
        $note = $this->newNote(['lineas' => json_encode($lines)]);

        $preview = $this->recorder($con)->preview($note);

        $this->assertSame(['111005', '5105', '111006', '4805', '111006', '4805'], array_column($preview['entries'], 'account'));
        $this->assertSame([['account' => '1.2.05.03', 'source' => '1.3.2.2.03', 'section' => '16', 'medium' => 'CSF', 'expenseValidity' => '1', 'value' => 8.0]], $preview['budget']);
        $this->assertSame(['05 REINTEGROS'], $preview['without_budget'], 'un gasto sin rubro no se avisa');
        $this->assertSame([$first], $preview['repeated']);
        $this->assertSame([['1'], ['1']], $this->rows($con, 'SELECT COUNT(*) FROM tesonotasbancarias_cab UNION ALL SELECT COUNT(*) FROM auditoria'));

        // Se puede guardar igual, y la auditoría dice que se parecía a otra.
        $this->recorder($con)->create($note, $this->guard($con), $this->audit(), 'jdoe');
        $this->assertStringContainsString('Nota '.$first, $this->rows($con, 'SELECT detalle FROM auditoria ORDER BY id DESC LIMIT 1')[0][0]);
    }

    public function test_dice_por_que_una_nota_no_se_puede_cambiar(): void
    {
        $con = $this->bankNoteDatabase();
        $number = $this->create($con);
        $reason = fn (): string => $this->recorder($con)->lockReason($this->repository($con)->find($number), $this->guard($con));
        $this->assertSame('', $reason());

        $con->query('UPDATE comprobante_det SET conciliacion_cierre = 5 LIMIT 1');
        $this->assertSame('está en una conciliación bancaria cerrada', $reason());
        foreach ([
            fn () => $this->recorder($con)->update($number, $this->newNote(['concepto' => 'OTRO']), $this->guard($con), $this->audit()),
            fn () => $this->recorder($con)->annul($number, 'RAZON SUFICIENTE', '2026-03-11', $this->guard($con), $this->audit(), 'jdoe'),
        ] as $change) {
            try {
                $change();
                $this->fail('Se cambió una nota conciliada.');
            } catch (InvalidComprobanteWrite) {
            }
        }
        $this->assertSame([['S', 'GMF E INTERESES MARZO']], $this->rows($con, 'SELECT estado, concepto FROM tesonotasbancarias_cab'));

        $con->query("UPDATE tesonotasbancarias_cab SET fecha = '2025-01-01'");
        $this->assertSame('su fecha está en un periodo cerrado', $reason());
        $con->query("UPDATE tesonotasbancarias_cab SET estado = 'N'");
        $this->assertSame('está anulada', $reason());
    }

    public function test_no_se_edita_hacia_ni_desde_un_periodo_cerrado(): void
    {
        $con = $this->bankNoteDatabase();
        $number = $this->create($con);
        $update = function (string $date) use ($con, $number): void {
            $this->recorder($con)->update($number, $this->newNote(['fecha' => $date]), $this->guard($con), $this->audit());
        };

        foreach (['2025-12-31', '2026-05-01'] as $date) {
            try {
                $update($date);
                $this->fail('Se cambió en un periodo cerrado.');
            } catch (InvalidNotaBancaria $e) {
                $this->assertSame(NotaBancariaRecorder::NOT_ALLOWED, $e->getMessage());
            }
            // La segunda vez, la guardada queda en el periodo cerrado y sin comprobante.
            $con->query("UPDATE tesonotasbancarias_cab SET fecha = '2025-06-01'");
            $con->query('DELETE FROM comprobante_cab');
        }
        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM tesonotasbancarias_det'));
    }

    public function test_a_locked_date_leaves_nothing_written(): void
    {
        $con = $this->bankNoteDatabase();

        try {
            $this->create($con, ['fecha' => '2025-12-31']);
            $this->fail('A locked date was saved.');
        } catch (InvalidNotaBancaria $e) {
            $this->assertSame(NotaBancariaRecorder::NOT_ALLOWED, $e->getMessage());
        }

        $this->assertSame([['0'], ['0'], ['0'], ['0'], ['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesonotasbancarias_cab UNION ALL SELECT COUNT(*) FROM tesonotasbancarias_det UNION ALL SELECT COUNT(*) FROM pptonotasbanppto UNION ALL SELECT COUNT(*) FROM comprobante_cab UNION ALL SELECT COUNT(*) FROM auditoria'));
    }

    public function test_the_number_is_taken_when_saving_so_two_notes_never_share_it(): void
    {
        $con = $this->bankNoteDatabase();

        $this->assertSame([1, 2], [$this->create($con), $this->create($con)]);
        $this->assertSame([['1', '2'], ['2', '2']], $this->rows($con, 'SELECT id_notabancab, COUNT(*) FROM tesonotasbancarias_det GROUP BY id_notabancab'));
        $this->assertSame([['2']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
    }

    public function test_editing_replaces_the_lines_budget_and_voucher_and_keeps_the_type_and_user(): void
    {
        $con = $this->bankNoteDatabase();
        $number = $this->create($con);
        $con->query("UPDATE tesonotasbancarias_cab SET tipo_mov = '201'");

        $this->recorder($con)->update($number, $this->newNote([
            'fecha' => '2026-04-02',
            'concepto' => 'SOLO INTERESES',
            'lineas' => json_encode([['centro_costo' => '02', 'documento' => 'EXT-9', 'cuenta_bancaria' => '678', 'gasto' => '04', 'valor' => '300']]),
        ]), $this->guard($con), $this->audit());

        $this->assertSame([['2026-04-02', '2026', 'S', 'SOLO INTERESES', '201', 'jdoe']], $this->rows($con, 'SELECT fecha, vigencia, estado, concepto, tipo_mov, user FROM tesonotasbancarias_cab'));
        $this->assertSame([['EXT-9', '02', '678', '04', '300', '201']], $this->rows($con, 'SELECT docban, cc, ncuentaban, gastoban, valor, tipo_mov FROM tesonotasbancarias_det'));
        $this->assertSame([['1.2.05.03', '300']], $this->rows($con, 'SELECT cuenta, valor FROM pptonotasbanppto'));
        $this->assertSame([['2026-04-02', 'SOLO INTERESES', '300', '1']], $this->rows($con, 'SELECT fecha, concepto, total_debito, estado FROM comprobante_cab'));
        $this->assertSame([['111006', '300', '0'], ['4806', '0', '300']], $this->rows($con, 'SELECT cuenta, valdebito, valcredito FROM comprobante_det ORDER BY id_det'));
        $this->assertSame([['crear'], ['editar']], $this->rows($con, 'SELECT accion FROM auditoria ORDER BY id'));
        $detail = $this->rows($con, "SELECT detalle FROM auditoria WHERE accion = 'editar'")[0][0];
        foreach (['2026-03-10 → 2026-04-02', 'GMF E INTERESES MARZO → SOLO INTERESES', 'Eliminada', 'Agregada', 'EXT-1', 'EXT-9', 'Presupuesto'] as $part) {
            $this->assertStringContainsString($part, $detail);
        }
    }

    public function test_annulling_annuls_the_header_and_voucher_records_the_reason_and_keeps_the_lines(): void
    {
        $con = $this->bankNoteDatabase();
        $number = $this->create($con);

        $this->recorder($con)->annul($number, ' NOTA DUPLICADA EN EL EXTRACTO ', '2026-03-11', $this->guard($con), $this->audit(), 'jdoe');

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesonotasbancarias_cab'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab'));
        $this->assertSame([['1', '2026-03-11', 'NOTA DUPLICADA EN EL EXTRACTO', 'jdoe', 'S']], $this->rows($con, 'SELECT id_comp, fecha, detalle, usuario, estado FROM tesonotasbancarias_anu'));
        $this->assertSame([['2'], ['1']], $this->rows($con, 'SELECT COUNT(*) FROM tesonotasbancarias_det UNION ALL SELECT COUNT(*) FROM pptonotasbanppto'));
        $this->assertSame([['crear'], ['anular']], $this->rows($con, 'SELECT accion FROM auditoria ORDER BY id'));
    }

    public function test_an_annulled_note_is_neither_annulled_again_nor_edited(): void
    {
        $con = $this->bankNoteDatabase();
        $number = $this->create($con);
        $this->recorder($con)->annul($number, 'NOTA DUPLICADA EN EL EXTRACTO', '2026-03-11', $this->guard($con), $this->audit(), 'jdoe');

        foreach ([
            fn () => $this->recorder($con)->annul($number, 'OTRA VEZ LA MISMA NOTA', '2026-03-12', $this->guard($con), $this->audit(), 'jdoe'),
            fn () => $this->recorder($con)->update($number, $this->newNote(), $this->guard($con), $this->audit()),
        ] as $change) {
            try {
                $change();
                $this->fail('An annulled note was changed.');
            } catch (InvalidNotaBancaria $e) {
                $this->assertSame(NotaBancariaRecorder::NOT_ACTIVE, $e->getMessage());
            }
        }
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesonotasbancarias_cab'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT COUNT(*) FROM tesonotasbancarias_anu'));
    }

    public function test_annulling_needs_a_reason_of_more_than_10_characters_and_an_open_date_even_without_voucher(): void
    {
        $con = $this->bankNoteDatabase();
        $con->query("INSERT INTO tesonotasbancarias_cab (id_comp, fecha, vigencia, estado, concepto, tipo_mov) VALUES (3, '2025-06-01', '2025', 'S', 'SIN COMPROBANTE', '201')");

        foreach ([['DIEZ LETRA', NotaBancariaRecorder::SHORT_REASON], ['RAZON SUFICIENTE', NotaBancariaRecorder::NOT_ALLOWED_TO_ANNUL]] as [$reason, $message]) {
            try {
                $this->recorder($con)->annul(3, $reason, '2026-03-11', $this->guard($con), $this->audit(), 'jdoe');
                $this->fail('The note was annulled.');
            } catch (InvalidNotaBancaria $e) {
                $this->assertSame($message, $e->getMessage());
            }
        }

        $con->query("UPDATE dominios SET valor_final = '2025-01-01'");
        $this->recorder($con)->annul(3, 'RAZON SUFICIENTE', '2026-03-11', $this->guard($con), $this->audit(), 'jdoe');
        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesonotasbancarias_cab'));

        $this->expectExceptionMessage('La nota bancaria 8 no existe.');
        $this->recorder($con)->annul(8, 'RAZON SUFICIENTE', '2026-03-11', $this->guard($con), $this->audit(), 'jdoe');
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function assertRefused(mysqli $con, array $input, string $message, int $saved = 0): void
    {
        try {
            $this->create($con, $input);
            $this->fail('The note was saved.');
        } catch (InvalidNotaBancaria $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame([[(string) $saved]], $this->rows($con, 'SELECT COUNT(*) FROM tesonotasbancarias_cab'));
    }
}
