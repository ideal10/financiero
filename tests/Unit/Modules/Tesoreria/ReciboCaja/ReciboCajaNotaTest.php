<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditContext;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\ReciboCajaNota;
use mysqli;
use PHPUnit\Framework\TestCase;

final class ReciboCajaNotaTest extends TestCase
{
    use CashReceiptTables;

    public function test_the_note_is_replaced_with_the_receipt_value_and_an_empty_date(): void
    {
        $con = $this->database();

        (new ReciboCajaNota($con))->save(12, 'Nota nueva', 'x', '9:5', $this->audit());

        $this->assertSame([['9:5', '0000-00-00', 'x', 'teso', '5', '12', '1000', 'Nota nueva']], $this->rows($con, 'SELECT hora, fecha, usuario, modulo, tipo_documento, numero_documento, valor_total_transaccion, nota FROM teso_notasrevelaciones'));
    }

    public function test_the_change_is_audited_before_and_after(): void
    {
        $con = $this->database();

        (new ReciboCajaNota($con))->save(12, '', 'x', '9:5', $this->audit());

        [$entry] = $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria');
        $this->assertSame(['editar', 'Recibo de caja', '12'], array_slice($entry, 0, 3));
        $this->assertSame(['Recibo|12', 'Nota para revelaciones|Nota vieja → (vacío)'], json_decode($entry[3], true)['cabecera']);
    }

    public function test_an_unknown_receipt_or_a_note_too_long_saves_nothing(): void
    {
        $con = $this->database();
        foreach ([[99, 'x'], [12, str_repeat('x', ReciboCajaNota::LENGTH + 1)]] as [$number, $note]) {
            try {
                (new ReciboCajaNota($con))->save($number, $note, 'x', '9:5', $this->audit());
                $this->fail('The note was saved.');
            } catch (InvalidReciboCaja) {
                $this->assertSame([['Nota vieja']], $this->rows($con, 'SELECT nota FROM teso_notasrevelaciones'));
            }
        }
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 63, 1, '127.0.0.1', '2026-12-25 10:00:00');
    }

    private function database(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        $this->insert($con, 'tesoreciboscaja', ['id_recibos' => 12, 'valor' => 1000, 'estado' => 'S', 'tipo' => '3']);
        $this->insert($con, 'teso_notasrevelaciones', ['modulo' => 'teso', 'tipo_documento' => '5', 'numero_documento' => '12', 'nota' => 'Nota vieja']);

        return $con;
    }
}
