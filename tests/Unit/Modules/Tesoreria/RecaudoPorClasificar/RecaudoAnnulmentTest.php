<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use App\Audit\AuditContext;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\RecaudoPorClasificar\Recaudo;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoAnnulment;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoCatalog;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoLine;
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoRecorder;
use Modules\Tesoreria\RecaudoPorClasificar\InvalidRecaudo;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The annulment does what the Anular button of teso-buscasinidentificar.php
 * did: the voucher and every row of the collection, its lines untouched.
 */
final class RecaudoAnnulmentTest extends TestCase
{
    use CollectionTables;

    public function test_it_annuls_the_voucher_and_every_row_of_the_collection_leaving_its_lines(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 7, '2026-03-10', 'R', values: ['5'], movement: '401');

        $this->annul($con, 7);

        $this->assertSame([['N', '201'], ['N', '401']], $this->rows($con, 'SELECT estado, tipo_mov FROM tesosinidentificar WHERE id_recaudo = 7 ORDER BY tipo_mov'));
        // The collection's lines keep their status, as the legacy screen left them.
        $this->assertSame([['S', '201'], ['R', '401']], $this->rows($con, 'SELECT estado, tipo_mov FROM tesosinidentificar_det WHERE id_recaudo = 7 ORDER BY tipo_mov'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 7 AND tipo_comp = 27'));
        $this->assertSame([['0'], ['0']], $this->rows($con, 'SELECT estado FROM comprobante_det WHERE numerotipo = 7 AND tipo_comp = 27'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 6'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
    }

    public function test_it_leaves_an_audit_record_with_the_change(): void
    {
        $con = $this->database();
        $con->query('DELETE FROM auditoria');

        $this->annul($con, 7);

        $this->assertSame([['anular', RecaudoRecorder::AUDIT_FUNCTION, '7']], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo FROM auditoria'));
        $this->assertSame(
            ['Recaudo|7', 'Fecha|2026-03-10', 'Cuenta bancaria|123-45', 'Concepto|APORTES', 'Contribuyente|900 - ANA PEREZ', 'Valor|1,000.00', 'Estado|Pendiente de identificar → Anulado', 'Comprobante contable|Activo → Anulado'],
            json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true)['cabecera'],
        );
    }

    public function test_a_collection_already_identified_is_not_annulled_though_it_is_still_active(): void
    {
        $con = $this->database();
        $this->savedIdentification($con, 3, 7);

        $this->assertRefused($con, 7, 'El recaudo 7 ya se identificó con el ingreso 3: anule primero ese ingreso.');

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 7'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 7'));
    }

    public function test_a_collection_without_an_active_voucher_is_annulled_all_the_same(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 8);

        $this->annul($con, 8);

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 8'));
    }

    public function test_a_user_without_permission_for_the_date_annuls_nothing(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-04-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        $this->assertRefused($con, 7, RecaudoAnnulment::NOT_ALLOWED);

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 7'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 7'));
    }

    public function test_only_an_active_collection_is_annulled(): void
    {
        $con = $this->database();
        foreach (['N', 'I', 'R'] as $status) {
            $con->query("UPDATE tesosinidentificar SET estado = '{$status}' WHERE id_recaudo = 7");

            $this->assertRefused($con, 7, RecaudoAnnulment::NOT_ACTIVE);
        }
        $this->assertRefused($con, 99, 'El recaudo 99 no existe.');
    }

    public function test_a_voucher_the_store_will_not_annul_leaves_the_collection_active(): void
    {
        $con = $this->database();
        $con->query("UPDATE comprobante_det SET conciliacion_cierre = 1 WHERE numerotipo = 7 AND tipo_comp = 27");

        try {
            $this->annul($con, 7);
            $this->fail('It annulled a voucher in a closed reconciliation.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(ComprobanteStore::IN_CLOSED_RECONCILIATION, $e->getMessage());
        }

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 7'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 7'));
    }

    private function database(): mysqli
    {
        $con = $this->collectionDatabase();
        $this->savedCollection($con, 6, '2026-02-01');
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (6, 27, '2026-02-01', 'X', 0, 0, 0, 0, '1')");
        (new RecaudoRecorder($con, new RecaudoCatalog($con)))->create(
            new Recaudo('2026-03-10', '111005', '123-45', '800', 'APORTES', '900', '01', [new RecaudoLine('99', 'Aportes', '1000')]),
            $this->guard($con),
            $this->context(),
            'jdoe',
        );

        return $con;
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function annul(mysqli $con, int $number): void
    {
        (new RecaudoAnnulment($con))->annul($number, $this->guard($con), $this->context());
    }

    private function context(): AuditContext
    {
        return new AuditContext(4, 120, 5, '10.0.0.1', '2026-12-23 10:00:00');
    }

    private function assertRefused(mysqli $con, int $number, string $message): void
    {
        try {
            $this->annul($con, $number);
            $this->fail('It annulled what it should have refused.');
        } catch (InvalidRecaudo $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
