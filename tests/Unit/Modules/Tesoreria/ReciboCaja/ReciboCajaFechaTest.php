<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use App\Audit\AuditContext;
use Modules\Contabilidad\PeriodoCerrado;
use Modules\Tesoreria\ReciboCaja\InvalidReciboCaja;
use Modules\Tesoreria\ReciboCaja\ReciboCajaFecha;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * Cambiar la fecha desde Ver mueve el recibo y su comprobante, sin pasar de la
 * de la liquidación, del año ni del periodo cerrado.
 */
final class ReciboCajaFechaTest extends TestCase
{
    use AnnulmentTables;

    /** Puede cambiar documentos desde el 2026-02-01. */
    private const string USER = '1010';

    /** El recibo anterior a cada uno, que es el del aviso. */
    private const array PREVIOUS = [11 => 10, 12 => 11, 13 => 12];

    public function test_it_moves_the_receipt_its_voucher_and_its_note_and_nothing_else(): void
    {
        $con = $this->database();

        $this->receiptDate($con)->change(12, '2026-03-05', self::USER, $this->audit(), 11);

        $this->assertSame([['2026-03-05', '2026', 'S', '1000']], $this->rows($con, 'SELECT fecha, vigencia, estado, valor FROM tesoreciboscaja WHERE id_recibos = 12'));
        $this->assertSame([['2026-03-05', 'Arriendo de marzo', '1']], $this->rows($con, 'SELECT fecha, concepto, estado FROM comprobante_cab WHERE numerotipo = 12'));
        $this->assertSame([['5 12', '1000', '2026']], $this->rows($con, 'SELECT id_comp, valdebito, vigencia FROM comprobante_det'));
        $this->assertSame([['2026-03-05']], $this->rows($con, "SELECT fecha FROM teso_notasrevelaciones WHERE numero_documento = '12'"));
        $this->assertSame([['2026-03-10']], $this->rows($con, 'SELECT DISTINCT fecha FROM tesoreciboscaja WHERE id_recibos <> 12'));
    }

    public function test_the_day_of_the_settlement_is_accepted_and_the_day_before_is_not_for_each_type(): void
    {
        $con = $this->database();
        foreach ([10 => 31, 11 => 50, 12 => 40] as $number => $settlement) {
            $this->assertRefused($con, $number, '2026-03-04', "La fecha del recibo no puede ser anterior a la de la liquidación {$settlement} (05/03/2026).");
            $this->receiptDate($con)->change($number, '2026-03-05', self::USER, $this->audit(), self::PREVIOUS[$number] ?? null);
        }
        $this->assertSame('3', $this->rows($con, "SELECT COUNT(*) FROM tesoreciboscaja WHERE fecha = '2026-03-05'")[0][0]);
    }

    public function test_another_year_the_same_date_an_invalid_one_and_a_closed_period_are_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesorecaudos SET fecha = '2025-12-01'");

        $this->assertRefused($con, 12, '2025-12-31', 'La fecha tiene que ser del mismo año (2026)');
        $this->assertRefused($con, 12, '2027-01-01', 'La fecha tiene que ser del mismo año (2026)');
        $this->assertRefused($con, 12, '2026-03-10', 'El recibo ya tiene esa fecha.');
        $this->assertRefused($con, 12, '2026-02-30', 'La fecha no es válida.');
        $this->assertRefused($con, 12, '2026-01-31', 'La fecha 31/01/2026 está en un periodo cerrado.');
        $con->query("UPDATE dominios SET valor_final = '2026-03-11'");
        $this->assertRefused($con, 12, '2026-03-20', 'La fecha del recibo 12 no se puede cambiar: está en un periodo cerrado.');
    }

    public function test_an_annulled_an_unknown_and_an_agreement_receipt_are_refused(): void
    {
        $con = $this->database();
        $con->query("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = 12");
        $this->insert($con, 'tesoabono', ['id_abono' => 31, 'tipomovimiento' => '201', 'recibo' => 10]);
        $this->insert($con, 'tesoacuerdopredial', ['idacuerdo' => 5, 'recibo' => '9,13']);
        $con->query("CREATE TABLE ams_agreement_payment_vouchers (payment_consecutive INT NOT NULL PRIMARY KEY, id_recibos VARCHAR(255) NOT NULL)");
        $con->query("INSERT INTO ams_agreement_payment_vouchers VALUES (40, '[14]')");

        $this->assertRefused($con, 12, '2026-03-20', 'El recibo 12 ya está anulado.');
        $this->assertRefused($con, 99, '2026-03-20', 'El recibo 99 no existe.');
        $this->assertRefused($con, 10, '2026-03-20', 'es de un acuerdo de pago de predial.');
        $this->assertRefused($con, 13, '2026-03-20', 'es de un acuerdo de pago de predial.');
        $this->assertRefused($con, 14, '2026-03-20', 'es de un acuerdo de pago de predial.');
    }

    public function test_a_voucher_in_a_closed_reconciliation_leaves_everything_as_it_was(): void
    {
        $con = $this->database();
        $con->query('UPDATE comprobante_det SET conciliacion_cierre = 3');

        $this->assertRefused($con, 12, '2026-03-20', 'conciliación bancaria cerrada');
    }

    public function test_the_limits_go_from_the_settlement_to_the_end_of_the_year(): void
    {
        $con = $this->database();
        $date = $this->receiptDate($con);

        $this->assertSame(['refusal' => '', 'min' => '2026-03-05', 'max' => '2026-12-31', 'last' => ['number' => 10, 'date' => '2026-03-10']], $date->limits(11, self::USER));
        $con->query("UPDATE tesorecaudos SET fecha = '2025-12-01'");
        $this->assertSame('2026-01-01', $date->limits(12, self::USER)['min']);
        $this->assertSame('El recibo 99 no existe.', $date->limits(99, self::USER)['refusal']);
    }

    public function test_the_change_is_audited_as_before_and_after(): void
    {
        $con = $this->database();
        $this->receiptDate($con)->change(12, '2026-03-05', self::USER, $this->audit(), 11);
        $this->receiptDate($con)->change(11, '2026-03-20', self::USER, $this->audit());

        $entries = $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria ORDER BY id');
        $this->assertSame(['editar', 'Recibo de caja', '12'], array_slice($entries[0], 0, 3));
        $this->assertSame(
            ['Recibo|12', 'Recaudo|Otros Recaudos', 'Liquidación|40', 'Concepto|Arriendo', 'Valor|$1,000.00', 'Aviso de la fecha|Leído y aceptado por el usuario: la fecha es anterior a la del recibo 11 (10/03/2026)', 'Fecha|10/03/2026 → 05/03/2026', 'Fecha del comprobante contable|10/03/2026 → 05/03/2026'],
            json_decode($entries[0][3], true)['cabecera'],
        );
        // El 11 no tiene comprobante activo, ni quedó antes del 10.
        $this->assertStringNotContainsString('comprobante', $entries[1][3]);
        $this->assertStringNotContainsString('Aviso', $entries[1][3]);
    }

    public function test_a_date_before_the_previous_receipt_needs_its_notice_accepted(): void
    {
        $con = $this->database();

        $this->assertRefused($con, 12, '2026-03-09', 'Falta aceptar el aviso: la fecha es anterior a la del recibo 11 (10/03/2026).');
        // Un aviso aceptado de otro recibo no es el que toca leer.
        $this->assertRefused($con, 12, '2026-03-09', 'Falta aceptar el aviso', 10);

        // Sin el 11, el anterior es el 10.
        $con->query("UPDATE tesoreciboscaja SET estado = 'N' WHERE id_recibos = 11");
        $this->receiptDate($con)->change(12, '2026-03-09', self::USER, $this->audit(), 10);
        $this->assertSame([['2026-03-09']], $this->rows($con, 'SELECT fecha FROM tesoreciboscaja WHERE id_recibos = 12'));
    }

    private function assertRefused(mysqli $con, int $number, string $date, string $message, ?int $acceptedNotice = null): void
    {
        $tables = ['tesoreciboscaja', 'comprobante_cab', 'teso_notasrevelaciones', 'auditoria'];
        $before = array_map(fn (string $table): array => $this->rows($con, "SELECT * FROM {$table}"), $tables);
        try {
            $this->receiptDate($con)->change($number, $date, self::USER, $this->audit(), $acceptedNotice);
            $this->fail('The date was changed.');
        } catch (InvalidReciboCaja $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame($before, array_map(fn (string $table): array => $this->rows($con, "SELECT * FROM {$table}"), $tables));
    }

    private function receiptDate(mysqli $con): ReciboCajaFecha
    {
        return new ReciboCajaFecha($con, new PeriodoCerrado($con));
    }

    private function audit(): AuditContext
    {
        return new AuditContext(4, 63, 1, '127.0.0.1', '2026-12-25 10:00:00');
    }

    private function database(): mysqli
    {
        $con = $this->annulmentDatabase();
        $this->insert($con, 'dominios', ['nombre_dominio' => 'PERMISO_MODIFICA_DOC', 'valor_inicial' => self::USER, 'valor_final' => '2026-02-01']);
        foreach (['tesoliquidapredial', 'tesoindustria', 'tesorecaudos'] as $table) {
            $con->query("UPDATE {$table} SET fecha = '2026-03-05'");
        }
        // La reversión de la declaración es otra fila con el mismo número.
        $this->insert($con, 'tesoindustria', ['id_industria' => 50, 'fecha' => '2026-08-01', 'tipo_mov' => '401', 'estado' => 'R']);
        $this->insert($con, 'comprobante_cab', ['numerotipo' => 12, 'tipo_comp' => 5, 'fecha' => '2026-03-10', 'concepto' => 'Arriendo de marzo', 'estado' => '1']);
        $this->insert($con, 'comprobante_det', ['id_comp' => '5 12', 'tipo_comp' => 5, 'numerotipo' => 12, 'valdebito' => 1000, 'vigencia' => '2026', 'estado' => '1']);
        $this->insert($con, 'teso_notasrevelaciones', ['fecha' => '2026-03-10', 'modulo' => 'teso', 'tipo_documento' => '5', 'numero_documento' => '12', 'nota' => 'x']);

        return $con;
    }
}
