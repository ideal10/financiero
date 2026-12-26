<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditContext;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\ReciboCajaDatos;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Cambiar desde Ver el contribuyente y el concepto cambia el recibo y su
 * comprobante, y no toca la liquidación, los valores ni los rubros.
 */
final class ReciboCajaDatosTest extends TestCase
{
    use AnnulmentTables;

    /** Puede cambiar documentos desde el 2026-02-01. */
    private const string USER = '1010';

    private const array TABLES = ['tesoreciboscaja', 'comprobante_cab', 'comprobante_det', 'tesorecaudos', 'auditoria'];

    public function test_it_changes_the_receipt_and_its_voucher_and_nothing_else(): void
    {
        $con = $this->database();

        $this->data($con)->change(12, '700', ' Arriendo de abril ', self::USER, $this->audit());

        $this->assertSame([['700', 'Arriendo de abril', '1000', '2026-03-10', 'S']], $this->rows($con, 'SELECT contribuyente, descripcion, valor, fecha, estado FROM tesoreciboscaja WHERE id_recibos = 12'));
        $this->assertSame([['Arriendo de abril', '2026-03-10', '1']], $this->rows($con, 'SELECT concepto, fecha, estado FROM comprobante_cab WHERE numerotipo = 12'));
        $this->assertSame([['110505', '700', '1000', '0'], ['410505', '700', '0', '1000']], $this->rows($con, 'SELECT cuenta, tercero, valdebito, valcredito FROM comprobante_det WHERE numerotipo = 12 ORDER BY id_det'));
        $this->assertSame([['900', 'Arriendo local', 'P']], $this->rows($con, 'SELECT tercero, concepto, estado FROM tesorecaudos'));
        $this->assertSame([['', 'Arriendo']], $this->rows($con, 'SELECT DISTINCT contribuyente, descripcion FROM tesoreciboscaja WHERE id_recibos <> 12'));
        $this->assertSame([['900']], $this->rows($con, 'SELECT tercero FROM comprobante_det WHERE numerotipo = 11'));
    }

    public function test_one_can_change_without_the_other(): void
    {
        $con = $this->database();

        $this->data($con)->change(12, null, 'Otro concepto', self::USER, $this->audit());
        $this->assertSame([['', 'Otro concepto']], $this->rows($con, 'SELECT contribuyente, descripcion FROM tesoreciboscaja WHERE id_recibos = 12'));
        $this->assertSame([['900']], $this->rows($con, 'SELECT DISTINCT tercero FROM comprobante_det WHERE numerotipo = 12'));

        $this->data($con)->change(12, '700', null, self::USER, $this->audit());
        $this->assertSame([['700', 'Otro concepto']], $this->rows($con, 'SELECT contribuyente, descripcion FROM tesoreciboscaja WHERE id_recibos = 12'));
        $this->assertSame([['Otro concepto']], $this->rows($con, 'SELECT concepto FROM comprobante_cab WHERE numerotipo = 12'));
    }

    public function test_a_receipt_without_an_active_voucher_changes_on_its_own(): void
    {
        $con = $this->database();

        $this->data($con)->change(10, '700', null, self::USER, $this->audit());

        $this->assertSame([['700']], $this->rows($con, 'SELECT contribuyente FROM tesoreciboscaja WHERE id_recibos = 10'));
        $this->assertStringNotContainsString('comprobante', $this->rows($con, 'SELECT detalle FROM auditoria')[0][0]);
    }

    public function test_what_cannot_be_changed_leaves_everything_as_it_was(): void
    {
        $con = $this->database();
        $this->insert($con, 'terceros', ['cedulanit' => '600', 'razonsocial' => 'INACTIVO', 'estado' => 'N']);

        $this->assertRefused($con, 12, '600', null, 'El contribuyente 600 no existe o está inactivo');
        $this->assertRefused($con, 12, '601', 'Otro', 'El contribuyente 601 no existe o está inactivo');
        $this->assertRefused($con, 12, '', null, 'no existe o está inactivo');
        $this->assertRefused($con, 12, null, '  ', 'Escriba el concepto del recibo.');
        $this->assertRefused($con, 12, null, str_repeat('ñ', 501), 'más de 500 caracteres');
        $this->assertRefused($con, 12, null, null, 'No cambió');
        $this->assertRefused($con, 12, '900', 'Arriendo', 'No cambió');
        $this->assertRefused($con, 99, null, 'Otro', 'El recibo 99 no existe.');

        $con->query('UPDATE comprobante_det SET conciliacion_cierre = 3 WHERE numerotipo = 12');
        $this->assertRefused($con, 12, '700', 'Otro', 'conciliación bancaria cerrada');
        $con->query("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = 12");
        $this->assertRefused($con, 12, '700', null, 'El recibo 12 ya está anulado.');
        $con->query("UPDATE dominios SET valor_final = '2026-03-11'");
        $this->assertRefused($con, 11, '700', null, 'está en un periodo cerrado');
        $this->assertStringContainsString('periodo cerrado', $this->data($con)->refusal(11, self::USER));
    }

    public function test_the_change_is_audited_as_before_and_after(): void
    {
        $con = $this->database();

        $this->data($con)->change(12, '700', 'Arriendo de abril', self::USER, $this->audit());
        $this->data($con)->change(12, '900', null, self::USER, $this->audit());

        $entries = $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria ORDER BY id');
        $this->assertSame(['editar', 'Recibo de caja', '12'], array_slice($entries[0], 0, 3));
        $this->assertSame([
            'Recibo|12', 'Fecha|10/03/2026', 'Recaudo|Otros Recaudos', 'Liquidación|40', 'Valor|$1,000.00',
            'Contribuyente|900 - ANA PEREZ → 700 - LUIS GIL',
            'Concepto|Arriendo → Arriendo de abril',
            'Concepto del comprobante contable|Arriendo de marzo → Arriendo de abril',
            'Tercero del comprobante contable|900 - ANA PEREZ → 700 - LUIS GIL',
        ], json_decode($entries[0][3], true)['cabecera']);
        $this->assertContains('Contribuyente|700 - LUIS GIL → 900 - ANA PEREZ', json_decode($entries[1][3], true)['cabecera']);
    }

    /**
     * El id_recaudo de un recibo de acuerdo es el número del acuerdo: su
     * contribuyente anterior no se busca entre las liquidaciones.
     */
    public function test_the_previous_taxpayer_of_an_agreement_receipt_is_the_agreements(): void
    {
        $con = $this->database();
        $this->insert($con, 'tesoacuerdopredial', ['idacuerdo' => 31, 'tercero' => '800', 'recibo' => '9,10']);

        $this->data($con)->change(10, '700', null, self::USER, $this->audit());

        $this->assertContains('Contribuyente|800 - BANCO UNO → 700 - LUIS GIL', json_decode($this->rows($con, 'SELECT detalle FROM auditoria')[0][0], true)['cabecera']);
    }

    private function assertRefused(mysqli $con, int $number, ?string $thirdParty, ?string $concept, string $message): void
    {
        $snapshot = fn (): array => array_map(fn (string $table): array => $this->rows($con, "SELECT * FROM {$table}"), self::TABLES);
        $before = $snapshot();
        try {
            $this->data($con)->change($number, $thirdParty, $concept, self::USER, $this->audit());
            $this->fail("It was changed: {$message}");
        } catch (InvalidReciboCaja $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame($before, $snapshot());
    }

    private function data(mysqli $con): ReciboCajaDatos
    {
        return new ReciboCajaDatos($con, new PeriodoCerrado($con));
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 63, 1, '127.0.0.1', '2026-12-25 10:00:00');
    }

    private function database(): mysqli
    {
        $con = $this->annulmentDatabase();
        $con->query("UPDATE terceros SET estado = 'S'");
        $this->insert($con, 'terceros', ['cedulanit' => '700', 'razonsocial' => 'LUIS GIL', 'estado' => 'S']);
        $this->insert($con, 'dominios', ['nombre_dominio' => 'PERMISO_MODIFICA_DOC', 'valor_inicial' => self::USER, 'valor_final' => '2026-02-01']);
        $this->insert($con, 'comprobante_cab', ['numerotipo' => 12, 'tipo_comp' => 5, 'fecha' => '2026-03-10', 'concepto' => 'Arriendo de marzo', 'estado' => '1']);
        foreach ([[12, '110505', 1000, 0], [12, '410505', 0, 1000], [11, '110505', 1000, 0]] as [$number, $account, $debit, $credit]) {
            $this->insert($con, 'comprobante_det', ['id_comp' => "5 {$number}", 'tipo_comp' => 5, 'numerotipo' => $number, 'cuenta' => $account, 'tercero' => '900', 'valdebito' => $debit, 'valcredito' => $credit, 'vigencia' => '2026', 'estado' => '1']);
        }

        return $con;
    }
}
