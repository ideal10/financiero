<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\NotaBancaria;

use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Tesoreria\NotaBancaria\InvalidNotaBancaria;
use Modules\Tesoreria\NotaBancaria\NotaBancariaRecorder;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The recorder writes what the guardar and anulaN actions of
 * vue/tesoreria/teso-notasbancarias_new.php wrote; each fixed bug has its
 * own test.
 */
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

    public function test_the_movement_type_is_one_of_the_offered(): void
    {
        $con = $this->bankNoteDatabase();

        $this->create($con, ['tipo_mov' => '201']);
        $this->assertSame([['201'], ['201'], ['201']], $this->rows($con, 'SELECT tipo_mov FROM tesonotasbancarias_cab UNION ALL SELECT tipo_mov FROM tesonotasbancarias_det'));

        $this->assertRefused($con, ['tipo_mov' => '302'], NotaBancariaRecorder::UNKNOWN_MOVEMENT, saved: 1);
    }

    public function test_the_server_reads_the_accounts_and_refuses_what_it_cannot_find(): void
    {
        $con = $this->bankNoteDatabase();
        $line = ['centro_costo' => '01', 'documento' => 'EXT-1', 'cuenta_bancaria' => '123-45', 'gasto' => '01', 'valor' => '10'];

        $this->assertRefused($con, ['lineas' => json_encode([[...$line, 'cuenta_bancaria' => '5']])], sprintf(NotaBancariaRecorder::BANK_NOT_FOUND, '5'));
        $this->assertRefused($con, ['lineas' => json_encode([[...$line, 'gasto' => '99']])], sprintf(NotaBancariaRecorder::CHARGE_NOT_FOUND, '99'));
        $this->assertRefused($con, ['lineas' => json_encode([[...$line, 'centro_costo' => '02']])], sprintf(NotaBancariaRecorder::NO_ACCOUNT, '01 GRAVAMEN', '02'));
    }

    public function test_a_locked_date_leaves_nothing_written(): void
    {
        $con = $this->bankNoteDatabase();

        try {
            $this->create($con, ['fecha' => '2025-12-31']);
            $this->fail('A locked date was saved.');
        } catch (InvalidComprobanteWrite) {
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
        $number = $this->create($con, ['tipo_mov' => '201']);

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

        foreach ([['DIEZ LETRA', NotaBancariaRecorder::SHORT_REASON], ['RAZON SUFICIENTE', NotaBancariaRecorder::LOCKED]] as [$reason, $message]) {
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
        $this->assertFalse($this->recorder($con)->canChange('N', '2025-06-01', 'jdoe'));
        $this->assertTrue($this->recorder($con)->canChange('S', '2025-06-01', 'jdoe'));
        $this->assertFalse($this->recorder($con)->canChange('S', '2024-06-01', 'jdoe'));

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
