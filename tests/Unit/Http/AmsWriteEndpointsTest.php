<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use mysqli;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Tesoreria\PagoElectronico\ElectronicPaymentTables;

/**
 * The writes AMS makes on api/*.php that no module test serves: the keys AMS
 * reads in each answer, through a booking, its repeat and its reversal.
 */
final class AmsWriteEndpointsTest extends TestCase
{
    use ElectronicPaymentTables;
    use ServesApiScripts;

    public function test_an_agreement_payment_is_booked_once_and_reversed_once(): void
    {
        $con = $this->serve();
        $payment = $this->agreementPayment();

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => false, 'already_processed' => false, 'id_recibos' => [1]], $this->call('agreement-payment-voucher', $payment));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => true, 'already_processed' => true, 'id_recibos' => [1]], $this->call('agreement-payment-voucher', $payment));
        $this->assertSame([['34', '1'], ['5', '1']], $this->rows($con, "SELECT tipo_comp, estado FROM comprobante_cab ORDER BY tipo_comp DESC"));

        $reversal = ['payment_consecutive' => 12, 'user_document' => '1010'];
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => false, 'reversed' => true, 'already_reversed' => false, 'id_recibos' => [1]], $this->call('agreement-payment-voucher-reversal', $reversal));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => true, 'already_reversed' => true], $this->call('agreement-payment-voucher-reversal', $reversal));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'nothing_to_reverse', 'replayed' => false, 'nothing_to_reverse' => true], $this->call('agreement-payment-voucher-reversal', ['payment_consecutive' => 99, 'user_document' => '1010']));
        $this->assertSame([['34', '0'], ['5', '0']], $this->rows($con, "SELECT tipo_comp, estado FROM comprobante_cab ORDER BY tipo_comp DESC"));
    }

    public function test_an_agreement_payment_that_cannot_be_booked_is_refused(): void
    {
        $con = $this->serve();

        $pay = fn (array $overrides = []): array => $this->call('agreement-payment-voucher', $this->agreementPayment($overrides));

        $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $pay(['paid_on' => 'yesterday']));
        $this->assertAnswer(422, ['code' => 'data.user_missing', 'message' => 'Falta el campo user_document.'], $pay(['user_document' => '']));
        $this->assertAnswer(422, ['code' => 'data.user_missing', 'message' => 'El funcionario no existe en Financiero.'], $pay(['user_document' => '999']));
        $this->assertAnswer(422, ['code' => 'data.payload_invalid'], $pay(['amount' => 0]));
        $con->query("UPDATE dominios SET valor_final = '2999-01-01' WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC'");
        $this->assertAnswer(422, ['code' => 'data.period_closed', 'message' => 'Fecha de comprobante se encuentra bloqueada!'], $pay());
        $con->query("UPDATE tesoparametros SET cuentapuente = ''");
        $this->assertAnswer(422, ['code' => 'config.accounts_missing', 'missing' => ['cuenta puente (tesoparametros)']], $pay());
        $con->query("UPDATE tesoparametros SET cuentacaja = ''");
        $this->assertAnswer(
            422,
            ['code' => 'config.accounts_missing', 'missing' => ['cuenta puente (tesoparametros)', 'cuenta de caja (tesoparametros)']],
            $pay(['payment_method' => 'cash']),
        );
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM comprobante_cab'));
    }

    public function test_an_ica_installment_that_cannot_be_booked_is_refused_with_its_code(): void
    {
        $con = $this->serve();
        $pay = fn (array $overrides = []): array => $this->call('ica-electronic-payment-voucher', [
            'electronic_payment_id' => 'P1', 'id_industria' => 50, 'installment' => 1, 'amount' => 300, 'debit_account' => '111005', ...$overrides,
        ]);

        $this->assertAnswer(409, ['code' => 'data.installment_not_open', 'message' => 'La liquidación de ICA 50 va en la cuota 1, no en la 2.'], $pay(['installment' => 2]));
        $this->assertAnswer(409, ['code' => 'data.installment_not_open'], $pay(['id_industria' => 51]));
        $this->assertAnswer(422, ['code' => 'data.amount_mismatch'], $pay(['amount' => 200]));

        $con->query("UPDATE conceptoscontables_det SET estado = 'N' WHERE codigo = '04' AND tipo = 'C'");
        $this->assertAnswer(422, ['code' => 'config.accounts_missing', 'missing' => ['concepto 04']], $pay());
        $con->query("UPDATE conceptoscontables_det SET estado = 'S' WHERE codigo = '04' AND tipo = 'C'");

        $con->query('ALTER TABLE tesoindustria_det ADD COLUMN retenciones DOUBLE NOT NULL DEFAULT 1000');
        $this->assertAnswer(
            422,
            ['code' => 'data.payload_invalid', 'message' => 'La liquidación 50 deja un saldo negativo en ica; debe registrarse el recibo en caja.'],
            $pay(),
        );
        $this->assertSame([['0']], $this->rows($con, 'SELECT COUNT(*) FROM tesoreciboscaja'));
    }

    public function test_a_forgiveness_is_booked_once_and_reversed_once(): void
    {
        $this->serve();
        $forgiveness = ['forgiveness_consecutive' => 4, ...$this->settlement()];

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => false, 'already_processed' => false, 'numerotipo' => 1], $this->call('forgiveness-vouchers', $forgiveness));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => true, 'already_processed' => true, 'numerotipo' => 1], $this->call('forgiveness-vouchers', $forgiveness));

        $reversal = ['forgiveness_consecutive' => 4, 'user_document' => '1010'];
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => false, 'reversed' => true, 'already_reversed' => false, 'numerotipo' => 1], $this->call('forgiveness-voucher-reversal', $reversal));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => true, 'already_reversed' => true], $this->call('forgiveness-voucher-reversal', $reversal));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'nothing_to_reverse', 'replayed' => false, 'nothing_to_reverse' => true], $this->call('forgiveness-voucher-reversal', ['forgiveness_consecutive' => 99, 'user_document' => '1010']));
        $this->assertSame(422, $this->call('forgiveness-voucher-reversal', ['forgiveness_consecutive' => 4])[0]);
        $this->assertSame(422, $this->call('forgiveness-vouchers', ['user_document' => '1010'])[0]);
    }

    public function test_an_exemption_and_an_exoneration_are_booked_and_reversed(): void
    {
        $this->serve();

        foreach (['exemption', 'exoneration'] as $kind) {
            $document = ['exemption_consecutive' => 6, 'kind' => $kind, ...$this->settlement()];
            $reversal = ['exemption_consecutive' => 6, 'kind' => $kind, 'user_document' => '1010'];

            $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => false, 'already_processed' => false, 'numerotipo' => 1], $this->call('exemption-vouchers', $document));
            $this->assertAnswer(200, ['ok' => true, 'outcome' => 'booked', 'replayed' => true, 'already_processed' => true, 'numerotipo' => 1], $this->call('exemption-vouchers', $document));
            $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => false, 'reversed' => true, 'already_reversed' => false, 'numerotipo' => 1], $this->call('exemption-voucher-reversal', $reversal));
            $this->assertAnswer(200, ['ok' => true, 'outcome' => 'reversed', 'replayed' => true, 'already_reversed' => true], $this->call('exemption-voucher-reversal', $reversal));
        }
        $this->assertSame(422, $this->call('exemption-vouchers', ['kind' => 'other'])[0]);
        $this->assertSame(422, $this->call('exemption-voucher-reversal', ['kind' => 'exemption'])[0]);
    }

    public function test_an_invoice_is_copied_and_its_state_followed(): void
    {
        $con = $this->serve();
        $invoice = $this->invoice();

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'synced', 'consecutive' => 31, 'skipped' => false, 'state' => 'S'], $this->call('property-tax-liquidations', $invoice));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'synced', 'consecutive' => 31, 'skipped' => false, 'state' => 'S'], $this->call('property-tax-liquidations', $invoice));
        $this->assertSame([['31', '900', '138000', 'S']], $this->rows($con, 'SELECT idpredial, tercero, totaliquida, estado FROM tesoliquidapredial'));

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'synced', 'consecutive' => 31, 'estado' => 'P'], $this->call('property-tax-liquidation-state', ['consecutive' => 31, 'state' => 'P']));
        $this->assertSame([['S']], $this->rows($con, 'SELECT pago FROM tesoprediosavaluos'));
        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'synced', 'consecutive' => 31, 'skipped' => true, 'state' => 'P'], $this->call('property-tax-liquidations', $invoice));

        $this->assertAnswer(404, ['code' => 'data.document_missing'], $this->call('property-tax-liquidation-state', ['consecutive' => 99, 'state' => 'N']));
        $this->assertSame(422, $this->call('property-tax-liquidation-state', ['consecutive' => 31, 'state' => 'X'])[0]);
        $this->assertAnswer(422, ['code' => 'data.amount_mismatch'], $this->call('property-tax-liquidations', [...$invoice, 'total' => '1']));
        $this->assertSame(422, $this->call('property-tax-liquidations', array_diff_key($invoice, ['payer_identification' => null]))[0]);
    }

    public function test_a_payroll_sheet_audit_is_recorded(): void
    {
        $con = $this->serve();
        $audit = ['accion' => 'crear', 'payroll_sheet_id' => '01JSHEET', 'username' => 'ana', 'ip' => '127.0.0.1'];

        $this->assertAnswer(200, ['ok' => true, 'outcome' => 'recorded', 'replayed' => false, 'id' => 1], $this->call('payroll-sheet-audit', $audit));
        $this->assertSame(
            [['1', 'Payroll sheet upload', 'Crear', '1010', 'ana', '01JSHEET']],
            $this->rows($con, 'SELECT a.id, f.nombre, a.accion, a.cedula, a.usuario, a.consecutivo FROM hum_auditoria a JOIN hum_funciones f ON f.id = a.hum_funciones_id'),
        );
        $this->assertSame(422, $this->call('payroll-sheet-audit', ['accion' => 'crear'])[0]);
    }

    /**
     * The electronic payment chart plus what these writes add: the agreement
     * accounts, the write-off concepts, the invoice copy and the payroll
     * audit.
     */
    private function serve(): mysqli
    {
        $con = $this->electronicPaymentDatabase();

        foreach ([
            "ALTER TABLE tesoparametros ADD COLUMN cuentapuente VARCHAR(20) NOT NULL DEFAULT '', ADD COLUMN cuentacaja VARCHAR(20) NOT NULL DEFAULT ''",
            "INSERT INTO tesoparametros (desindustria, desavisos, desbomberil, cuentapuente, cuentacaja) VALUES ('N', 'N', 'N', '290503', '110501')",
            'CREATE TABLE configbasica (nit VARCHAR(20), estado VARCHAR(1))',
            "INSERT INTO configbasica VALUES ('800000000', 'S')",
            'CREATE TABLE tesoliquidapredial (idpredial INT, codigocatastral VARCHAR(30), fecha DATE, vigencia VARCHAR(4), tercero VARCHAR(30), tasamora DOUBLE, descuento DOUBLE, tasapredial DOUBLE, totaliquida DOUBLE, totalpredial DOUBLE, totalbomb DOUBLE, totalmedio DOUBLE, totalinteres DOUBLE, intpredial DOUBLE, intbomb DOUBLE, intmedio DOUBLE, totaldescuentos DOUBLE, concepto VARCHAR(200), estado VARCHAR(1), ord VARCHAR(3), tot VARCHAR(3))',
            'CREATE TABLE tesoliquidapredial_det (idpredial INT, vigliquidada VARCHAR(4), avaluo DOUBLE, tasav DOUBLE, predial DOUBLE, intpredial DOUBLE, bomberil DOUBLE, intbomb DOUBLE, medioambiente DOUBLE, intmedioambiente DOUBLE, descuentos DOUBLE, totaliquidavig DOUBLE, estado VARCHAR(1))',
            'CREATE TABLE tesoliquidapredial_desc (id_predial INT, cod_catastral VARCHAR(30), vigencia VARCHAR(4), descuentointpredial DOUBLE, descuentointbomberil DOUBLE, descuentointambiental DOUBLE, val_alumbrado DOUBLE, cobro_papeleria DOUBLE, estado VARCHAR(1), user VARCHAR(50))',
            'CREATE TABLE tesoprediosavaluos (codigocatastral VARCHAR(30), vigencia VARCHAR(4), pago VARCHAR(1))',
            "INSERT INTO tesoprediosavaluos VALUES ('010200030000', '2026', 'N')",
            'CREATE TABLE hum_funciones (id INT NOT NULL PRIMARY KEY, nombre VARCHAR(100))',
            'CREATE TABLE hum_auditoria (id INT NOT NULL PRIMARY KEY, hum_funciones_id INT, accion VARCHAR(50), cedula VARCHAR(20), usuario VARCHAR(50), ip VARCHAR(50), fecha_hora VARCHAR(30), consecutivo VARCHAR(50))',
            "ALTER TABLE usuarios ADD COLUMN id_usu INT NOT NULL DEFAULT 1, ADD COLUMN nom_usu VARCHAR(100) NOT NULL DEFAULT 'ANA', ADD COLUMN usu_usu VARCHAR(50) NOT NULL DEFAULT 'ana', ADD COLUMN id_rol INT NOT NULL DEFAULT 1, ADD COLUMN foto_usu VARCHAR(100) NULL, ADD COLUMN correo VARCHAR(100) NULL",
            'CREATE TABLE roles (id_rol INT, nom_rol VARCHAR(50))',
        ] as $sql) {
            $con->query($sql);
        }

        foreach (['01', '04', '07'] as $concept) {
            $this->seedConceptAccount($con, $concept === '04' ? '04' : $concept, "5{$concept}", true);
            $this->seedConceptAccount($con, $concept, "1{$concept}", false);
        }

        $this->serveScripts();

        return $con;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function agreementPayment(array $overrides = []): array
    {
        $detail = ['type' => 'property', 'net_value' => 1000, 'interest' => 0, 'interest_discount' => 0, 'incentive_discount' => 0, 'total' => 1000];

        return [
            'payment_consecutive' => 12, 'agreement_consecutive' => 3, 'cadastral_code' => '010200030000', 'payer_identification' => '900',
            'amount' => 1000, 'paid_on' => date('Y-m-d'), 'concept' => 'Abono acuerdo 3', 'payment_method' => 'bank', 'debit_account' => '111005',
            'settled_assessments' => [['fiscal_year' => (int) date('Y'), 'details' => [$detail]]], 'user_document' => '1010',
            ...$overrides,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function settlement(): array
    {
        $detail = ['type' => 'property', 'net_value' => 1000, 'interest' => 0, 'interest_discount' => 0, 'incentive_discount' => 0, 'total' => 1000];

        return [
            'date' => date('Y-m-d'), 'cadastral_code' => '010200030000', 'owner_identification' => '900',
            'assessments' => [['fiscal_year' => 2024, 'details' => [$detail]]], 'user_document' => '1010',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function invoice(): array
    {
        $year = array_fill_keys([
            'appraisal', 'rate_per_mille', 'property', 'property_interest', 'property_interest_discount', 'incentive_discount',
            'fire_department', 'fire_department_interest', 'fire_department_interest_discount',
            'environmental', 'environmental_interest', 'environmental_interest_discount',
            'street_lighting', 'administrative_charge', 'total',
        ], '0');

        return [
            'consecutive' => 31, 'cadastral_code' => '010200030000', 'payer_identification' => '900', 'issued_at' => '2026-01-10',
            'concept' => 'Años Liquidados: 2026', 'total' => '138000',
            'years' => [[...$year, 'fiscal_year' => 2026, 'property' => '138000', 'total' => '138000']],
        ];
    }
}
