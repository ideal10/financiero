<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\RecaudoPorClasificar;

use Modules\Contabilidad\PeriodoCerrado;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\ComprobanteStore;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Tesoreria\RecaudoPorClasificar\Collection;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionAnnulment;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionCatalog;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionLine;
use Modules\Tesoreria\RecaudoPorClasificar\CollectionRecorder;
use Modules\Tesoreria\RecaudoPorClasificar\InvalidCollection;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The annulment does what the Anular button of teso-buscasinidentificar.php
 * did: the voucher and every row of the collection, its lines untouched.
 */
final class CollectionAnnulmentTest extends TestCase
{
    use CollectionTables;

    public function test_it_annuls_the_voucher_and_every_row_of_the_collection_leaving_its_lines(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 7, '2026-03-10', 'R', values: ['5'], movement: '401');

        $this->annul($con, '7');

        $this->assertSame([['N', '201'], ['N', '401']], $this->rows($con, 'SELECT estado, tipo_mov FROM tesosinidentificar WHERE id_recaudo = 7 ORDER BY tipo_mov'));
        // The collection's lines keep their status, as the legacy screen left them.
        $this->assertSame([['S', '201'], ['R', '401']], $this->rows($con, 'SELECT estado, tipo_mov FROM tesosinidentificar_det WHERE id_recaudo = 7 ORDER BY tipo_mov'));
        $this->assertSame([['0']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 7 AND tipo_comp = 27'));
        $this->assertSame([['0'], ['0']], $this->rows($con, 'SELECT estado FROM comprobante_det WHERE numerotipo = 7 AND tipo_comp = 27'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 6'));
        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 6'));
    }

    public function test_it_leaves_no_audit_record(): void
    {
        $con = $this->database();
        $con->query('CREATE TABLE auditoria (id BIGINT AUTO_INCREMENT PRIMARY KEY)');

        $this->annul($con, '7');

        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM auditoria'));
    }

    public function test_a_collection_without_an_active_voucher_is_annulled_all_the_same(): void
    {
        $con = $this->database();
        $this->savedCollection($con, 8);

        $this->annul($con, '8');

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 8'));
    }

    public function test_a_user_without_permission_for_the_date_annuls_nothing(): void
    {
        $con = $this->database();
        $con->query("UPDATE dominios SET valor_final = '2026-04-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");

        $this->assertRefused($con, '7', CollectionAnnulment::NOT_ALLOWED);

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 7'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 7'));
    }

    public function test_only_an_active_collection_is_annulled(): void
    {
        $con = $this->database();
        foreach (['N', 'I', 'R'] as $status) {
            $con->query("UPDATE tesosinidentificar SET estado = '{$status}' WHERE id_recaudo = 7");

            $this->assertRefused($con, '7', CollectionAnnulment::NOT_ACTIVE);
        }
        $this->assertRefused($con, '99', 'El recaudo 99 no existe.');
    }

    public function test_a_voucher_the_store_will_not_annul_leaves_the_collection_active(): void
    {
        $con = $this->database();
        $con->query("UPDATE comprobante_det SET conciliacion_cierre = 1 WHERE numerotipo = 7 AND tipo_comp = 27");

        try {
            $this->annul($con, '7');
            $this->fail('It annulled a voucher in a closed reconciliation.');
        } catch (InvalidComprobanteWrite $e) {
            $this->assertSame(ComprobanteStore::IN_CLOSED_RECONCILIATION, $e->getMessage());
        }

        $this->assertSame([['S']], $this->rows($con, 'SELECT estado FROM tesosinidentificar WHERE id_recaudo = 7'));
        $this->assertSame([['1']], $this->rows($con, 'SELECT estado FROM comprobante_cab WHERE numerotipo = 7'));
    }

    public function test_the_button_is_offered_for_active_collections_the_user_may_change(): void
    {
        $con = $this->database();
        $annulment = new CollectionAnnulment($con);

        $this->assertTrue($annulment->canAnnul('S', '2026-03-10', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('P', '2026-03-10', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('N', '2026-03-10', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('I', '2026-03-10', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('R', '2026-03-10', 'jdoe'));
        $this->assertFalse($annulment->canAnnul('S', '2026-03-10', 'other'));

        $con->query("UPDATE dominios SET valor_final = '2026-04-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        $this->assertFalse((new CollectionAnnulment($con))->canAnnul('S', '2026-03-10', 'jdoe'));
        $this->assertTrue((new CollectionAnnulment($con))->canAnnul('S', '2026-04-01', 'jdoe'));
    }

    private function database(): mysqli
    {
        $con = $this->collectionDatabase();
        $this->savedCollection($con, 6, '2026-02-01');
        $con->query("INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (6, 27, '2026-02-01', 'X', 0, 0, 0, 0, '1')");
        (new CollectionRecorder($con, new CollectionCatalog($con)))->record(
            new Collection(7, '2026-03-10', '111005', '123-45', '800', 'APORTES', '900', '01', [new CollectionLine('99', 'Aportes', '1000')]),
            $this->guard($con),
            'jdoe',
        );

        return $con;
    }

    private function guard(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), 'jdoe');
    }

    private function annul(mysqli $con, string $number): void
    {
        (new CollectionAnnulment($con))->annul($number, $this->guard($con));
    }

    private function assertRefused(mysqli $con, string $number, string $message): void
    {
        try {
            $this->annul($con, $number);
            $this->fail('It annulled what it should have refused.');
        } catch (InvalidCollection $e) {
            $this->assertSame($message, $e->getMessage());
        }
    }
}
