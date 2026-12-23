<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use App\Audit\AuditContext;
use Modules\Tesoreria\RecaudoPorClasificar\InvalidRecaudo;
use Modules\Tesoreria\RecaudoPorClasificar\IdentificacionManual;
use PHPUnit\Framework\TestCase;

/**
 * The manual identification writes what the "Guardar identificacion manual"
 * button of teso-editasinidentificar.php wrote, quirks included.
 */
final class IdentificacionManualTest extends TestCase
{
    use CollectionTables;

    public function test_a_first_identification_marks_every_row_and_adds_the_voucher_number(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 5, '2026-03-10', 'R', values: ['5'], movement: '401');

        $message = (new IdentificacionManual($con))->identify('5', '12');

        $this->assertSame(IdentificacionManual::SAVED, $message);
        $this->assertSame([['I', '201'], ['I', '401']], $this->rows($con, 'SELECT estado, tipo_mov FROM tesosinidentificar WHERE id_recaudo = 5 ORDER BY tipo_mov'));
        $this->assertSame([['5', '12']], $this->rows($con, 'SELECT id_identificado, comprobante FROM tesoidentidicadoscont'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar_det WHERE id_recaudo = 5 AND tipo_mov = \'201\''));
    }

    public function test_a_second_one_updates_the_voucher_number(): void
    {
        $con = $this->database();
        $identification = new IdentificacionManual($con);
        $identification->identify('5', '12');

        $message = $identification->identify('5', '13');

        $this->assertSame(IdentificacionManual::UPDATED, $message);
        $this->assertSame([['5', '13']], $this->rows($con, 'SELECT id_identificado, comprobante FROM tesoidentidicadoscont'));
    }

    public function test_the_voucher_number_is_saved_in_an_integer_column_as_the_database_cuts_it(): void
    {
        $con = $this->database();
        $identification = new IdentificacionManual($con);
        $saved = function (string $voucher) use ($con, $identification): string {
            $con->query('DELETE FROM tesoidentidicadoscont');
            $con->query("UPDATE tesosinidentificar SET estado = 'S' WHERE id_recaudo = 5");
            $identification->identify('5', $voucher);

            return $this->rows($con, 'SELECT comprobante FROM tesoidentidicadoscont')[0][0];
        };

        $this->assertSame('12', $saved(' 12 '));
        $this->assertSame('12', $saved('12abc'));
        $this->assertSame('0', $saved('CD-12'));
        $this->assertSame('0', $saved("  cd 12 ' x "));
    }

    public function test_a_row_with_a_null_voucher_is_updated_and_counts_as_none(): void
    {
        $con = $this->database();
        $con->query('INSERT INTO tesoidentidicadoscont (id_identificado, comprobante) VALUES (5, NULL)');

        $message = (new IdentificacionManual($con))->identify('5', '12');

        $this->assertSame(IdentificacionManual::UPDATED, $message);
        $this->assertSame([['5', '12']], $this->rows($con, 'SELECT id_identificado, comprobante FROM tesoidentidicadoscont'));
    }

    public function test_a_voucher_that_is_not_a_number_is_saved_as_zero_and_locks_the_collection(): void
    {
        $con = $this->database();
        $identification = new IdentificacionManual($con);

        $identification->identify('5', 'CD-12');

        // The screen reads 0 as no voucher: identified without one, it is shown as "Con comprobante", read only.
        $this->assertSame([['5', '0']], $this->rows($con, 'SELECT id_identificado, comprobante FROM tesoidentidicadoscont'));
        $this->expectException(InvalidRecaudo::class);
        $this->expectExceptionMessage(IdentificacionManual::LOCKED);
        $identification->identify('5', '13');
    }

    public function test_it_leaves_an_audit_record_with_what_was_stored(): void
    {
        $con = $this->database();

        (new IdentificacionManual($con))->identify('5', '12abc', new AuditContext(4, 120, 5, '10.0.0.1', '2026-12-23 10:00:00'));

        $this->assertSame([['editar', IdentificacionManual::AUDIT_FUNCTION, '5']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $this->assertSame(
            ['Recaudo|5', 'Estado|Pendiente de identificar → Identificado', 'Comprobante manual|(vacío) → 12'],
            json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true)['cabecera'],
        );
    }

    public function test_it_changes_no_voucher_and_writes_nothing_else(): void
    {
        $con = $this->database();
        $before = $this->rows($con, 'SELECT * FROM comprobante_cab');

        (new IdentificacionManual($con))->identify('5', '12');

        $this->assertSame($before, $this->rows($con, 'SELECT * FROM comprobante_cab'));
        $this->assertSame([['1000']], $this->rows($con, 'SELECT valortotal FROM tesosinidentificar WHERE id_recaudo = 5'));
    }

    public function test_an_annulled_collection_can_be_identified_all_the_same(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesosinidentificar SET estado = 'N' WHERE id_recaudo = 5");

        (new IdentificacionManual($con))->identify('5', '12');

        $this->assertSame([['I']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 5'));
    }

    public function test_the_period_lock_is_not_checked(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2099-01-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        (new IdentificacionManual($con))->identify('5', '12');

        $this->assertSame([['I']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 5'));
    }

    public function test_a_blank_voucher_number_is_saved_and_locks_the_collection(): void
    {
        $con = $this->database();
        $identification = new IdentificacionManual($con);

        $identification->identify('5', '');

        $this->assertSame([['5', '0']], $this->rows($con, 'SELECT id_identificado, comprobante FROM tesoidentidicadoscont'));
        $this->expectException(InvalidRecaudo::class);
        $this->expectExceptionMessage(IdentificacionManual::LOCKED);
        $identification->identify('5', '12');
    }

    public function test_an_identified_collection_without_a_voucher_is_read_only(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesosinidentificar SET estado = 'I' WHERE id_recaudo = 5");

        try {
            (new IdentificacionManual($con))->identify('5', '12');
            $this->fail('It identified a locked collection.');
        } catch (InvalidRecaudo $e) {
            $this->assertSame(IdentificacionManual::LOCKED, $e->getMessage());
        }

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoidentidicadoscont'));
    }

    public function test_a_collection_that_does_not_exist_is_refused(): void
    {
        $con = $this->database();

        $this->expectException(InvalidRecaudo::class);
        $this->expectExceptionMessage('El recaudo 99 no existe.');
        (new IdentificacionManual($con))->identify('99', '12');
    }

    private function database(): \mysqli
    {
        $con = $this->collectionDatabase();
        $this->savedCollection($con, 5);
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (5, 27, '2026-03-10', 'APORTES', 0, 1000, 1000, 0, '1')");

        return $con;
    }
}
