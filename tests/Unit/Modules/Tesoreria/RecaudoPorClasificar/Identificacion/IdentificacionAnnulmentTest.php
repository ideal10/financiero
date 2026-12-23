<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\Identificacion;

use App\Audit\AuditContext;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\Identificacion;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionAnnulment;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRecorder;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRepository;
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\InvalidIdentificacion;
use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar\CollectionTables;

/**
 * The annulment does what the Anular button of teso-buscaidentificar.php
 * did: the voucher and every row of the identification, and the collection
 * back to waiting when it has no other, its lines untouched.
 */
final class IdentificacionAnnulmentTest extends TestCase
{
    use CollectionTables;

    public function test_it_annuls_the_voucher_and_the_identification_and_returns_the_collection_to_waiting(): void
    {
        $con = $this->database();

        $this->annul($con, '1');

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoidentificar WHERE id = 1'));
        // The identification's lines keep their status, as the legacy screen left them.
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoidentificar_det WHERE id_identificar = 1'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 1 AND tipo_comp = 35'));
        $this->assertSame([['0'], ['0']], $this->rows($con, 'SELECT estado FROM comprobante_det WHERE numerotipo = 1 AND tipo_comp = 35'));
        $this->assertSame([['I']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 7'));
    }

    public function test_only_the_identified_row_of_the_collection_goes_back_to_waiting(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 6, '2026-02-01', 'N', values: ['5'], movement: '401');

        $this->annul($con, '1');

        // Antes también "revivía" la fila anulada o reversada.
        $this->assertSame([['S', '201'], ['N', '401']], $this->rows($con, 'SELECT estado, tipo_mov FROM tesosinidentificar WHERE id_recaudo = 6 ORDER BY tipo_mov'));
    }

    public function test_a_collection_with_another_active_identification_stays_identified(): void
    {
        $con = $this->database();
        $this->savedIdentification($con, 5, 6, '2026-04-02');

        $this->annul($con, '1');
        $this->assertSame([['I']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));

        $this->annul($con, '5');
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
    }

    public function test_the_audit_tells_what_was_annulled(): void
    {
        $con = $this->database();

        (new IdentificacionAnnulment($con))->annul('1', WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe'), new AuditContext(4, 77, 3, '10.0.0.1', '2026-04-02 08:00:00'));

        [$row] = $this->rows($con, 'SELECT accion, consecutivo, detalle FROM auditoria');
        $this->assertSame(['anular', '1'], [$row[0], $row[1]]);
        $this->assertStringContainsString('Activo → Anulado', $row[2]);
        $this->assertStringContainsString('Identificado → Por clasificar', $row[2]);
    }

    public function test_an_identification_without_an_active_voucher_is_annulled_all_the_same(): void
    {
        $con = $this->database();
        $this->savedIdentification($con, 5, 7, '2026-04-02');

        $this->annul($con, '5');

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesoidentificar WHERE id = 5'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 7'));
    }

    public function test_a_user_without_permission_for_the_date_annuls_nothing(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-05-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        $this->assertRefused($con, '1', IdentificacionAnnulment::NOT_ALLOWED);

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoidentificar WHERE id = 1'));
        $this->assertSame([['I']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 1 AND tipo_comp = 35'));
    }

    public function test_only_an_active_identification_is_annulled(): void
    {
        $con = $this->database();
        foreach (['N', 'R'] as $status) {
            $con->query("UPDATE tesoidentificar SET estado = '{$status}' WHERE id = 1");

            $this->assertRefused($con, '1', IdentificacionAnnulment::NOT_ACTIVE);
        }
        $this->assertSame([['I']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
    }

    public function test_an_identification_that_does_not_exist_is_refused(): void
    {
        $this->assertRefused($this->database(), '99', 'El ingreso identificado 99 no existe.');
    }

    public function test_a_voucher_the_store_will_not_annul_leaves_the_identification_active(): void
    {
        $con = $this->database();
        $con->query('UPDATE comprobante_det SET conciliacion_cierre = 1 WHERE numerotipo = 1 AND tipo_comp = 35');

        try {
            $this->annul($con, '1');
            $this->fail('It annulled a voucher in a closed reconciliation.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(ComprobanteStore::IN_CLOSED_RECONCILIATION, $e->getMessage());
        }

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesoidentificar WHERE id = 1'));
        $this->assertSame([['I']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
    }

    public function test_the_button_is_offered_for_active_identifications_on_dates_the_user_may_change(): void
    {
        $con = $this->database();
        $annulment = new IdentificacionAnnulment($con);

        $this->assertTrue($annulment->canAnnul('S', '2026-04-01', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('N', '2026-04-01', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('R', '2026-04-01', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('S', '2026-04-01', 'other'));
        $con->query("UPDATE dominios SET valor_final = '2026-05-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        $this->assertTrue($annulment->canAnnul('S', '2026-04-01', 'jdoe'), 'a checked date is remembered');
        $this->assertFalse((new IdentificacionAnnulment($con))->canAnnul('S', '2026-04-01', 'jdoe'));
    }

    /**
     * Collection 6 identified (identification 1, with its voucher), and collection 7 identified without a voucher.
     */
    private function database(): mysqli
    {
        $con = $this->collectionDatabase();
        $this->numericConcept($con);
        $this->savedCollection($con, 6, '2026-02-01');
        $this->savedCollection($con, 7, '2026-02-02', 'I');
        (new IdentificacionRecorder($con, new IdentificacionRepository($con)))->record(new Identificacion(6, '2026-04-01', 'IDENTIFICADO'), WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe'));

        return $con;
    }

    private function annul(mysqli $con, string $number): void
    {
        (new IdentificacionAnnulment($con))->annul($number, WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe'));
    }

    private function assertRefused(mysqli $con, string $number, string $message): void
    {
        try {
            $this->annul($con, $number);
            $this->fail('It annulled what it should have refused.');
        } catch (InvalidIdentificacion $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
