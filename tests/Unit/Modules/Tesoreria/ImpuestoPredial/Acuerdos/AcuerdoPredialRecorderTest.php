<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Acuerdos;

use App\Audit\AuditContext;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AcuerdoPredial;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\AcuerdoPredialRecorder;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\EstadosCuentaAms;
use Modules\Tesoreria\ImpuestoPredial\Acuerdos\InvalidAcuerdo;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\FakesAmsAnswers;
use Tests\Unit\Modules\Tesoreria\ReciboCaja\CashReceiptTables;

/**
 * An agreement made from an AMS account statement whose assessments have
 * cents: what is saved are the whole pesos AMS splits it in.
 */
final class AcuerdoPredialRecorderTest extends TestCase
{
    use CashReceiptTables;
    use FakesAmsAnswers;

    public function test_it_saves_the_whole_pesos_of_ams(): void
    {
        $con = $this->database();
        $this->amsWillAnswer(200, $this->statement());

        $number = $this->record($con, [2026, 2025], [['fecha' => '2026-12-31', 'valor' => 129000], ['fecha' => '2027-01-31', 'valor' => '129000']]);

        $this->assertSame(1, $number);
        $this->assertSame(['GET /account-statements/300'], $this->amsPaths());
        $this->assertSame(
            [['1', '010000010001000', '2025', 'C', '2', '2026-12-30', '258000', 'S', '900000001', '300', '1010']],
            $this->rows($con, 'SELECT idacuerdo, codcatastral, vigencia, tipinteres, cuotas, fecha_acuerdo, valor_pago, estado, tercero, recibo, usuario FROM tesoacuerdopredial'),
        );
        $this->assertSame([
            ['2025', '100000', '25000', '5000', '0', '0', '15000', '3000', '0', '0', '138000', '5.5', '400', 'S'],
            ['2026', '110000', '0', '0', '0', '0', '16500', '0', '11000', '4500', '120000', '5.5', '0', 'S'],
        ], $this->rows($con, 'SELECT vigencia, predial, intpredial, descuenint, bomberil, intbomberil, ambiente, intambiente, descuento, alumbrado, valtotal, tasa, diasmora, estado FROM tesoacuerdopredial_det ORDER BY vigencia'));
        $this->assertSame([['1', '2026-12-31', '129000', 'S'], ['2', '2027-01-31', '129000', 'S']], $this->rows($con, 'SELECT cuota, fecha_pago, valor_pago, estado FROM tesoacuerdopredial_pagos ORDER BY cuota'));
        $this->assertSame([2025, 2026], AcuerdoPredial::read($con, 1)->settledBy(25800000), 'Paying it all settles every year.');
    }

    /** The administrative charge of the statement is in its latest year. */
    public function test_the_administrative_charge_is_not_part_of_it(): void
    {
        $con = $this->database();
        $statement = $this->statement();
        $statement['year_amounts'][1] = ['administrative_charge' => '7000', 'total' => '127000'] + $statement['year_amounts'][1];
        $this->amsWillAnswer(200, $statement);

        $this->record($con, [2026], [['fecha' => '2026-12-31', 'valor' => 120000]]);

        $this->assertSame([['2026', '120000']], $this->rows($con, 'SELECT vigencia, valtotal FROM tesoacuerdopredial_det'));
        $this->assertSame([['2026', '120000']], $this->rows($con, 'SELECT vigencia, valor_pago FROM tesoacuerdopredial'));
    }

    public function test_it_leaves_its_audit_detail(): void
    {
        $con = $this->database();
        $this->amsWillAnswer(200, $this->statement());
        $this->record($con, [2025], [['fecha' => '2026-12-31', 'valor' => 138000]]);

        $entry = $this->rows($con, 'SELECT accion, consecutivo, usuario_id, detalle FROM auditoria')[0];
        $this->assertSame(['crear', '1', '7'], array_slice($entry, 0, 3));
        foreach (['010000010001000', '900000001', '300', '$138,000', '2026-12-31', '2025'] as $value) {
            $this->assertStringContainsString($value, $entry[3]);
        }
    }

    public function test_a_property_has_one_active_agreement_from_a_year(): void
    {
        $con = $this->database();
        $installments = [['fecha' => '2026-12-31', 'valor' => 138000]];
        $this->amsWillAnswer(200, $this->statement());
        $this->record($con, [2025], $installments);
        $this->amsWillAnswer(200, $this->statement());
        $this->assertRefused('Este predio ya tiene un acuerdo de pago. Anular el anterior si debe generar uno nuevo.', fn () => $this->record($con, [2025], $installments));

        $con->query("UPDATE tesoacuerdopredial SET estado = 'N'");
        $this->amsWillAnswer(200, $this->statement());
        $this->assertSame(2, $this->record($con, [2025], $installments));
    }

    /**
     * @param  list<int>  $years
     * @param  list<array<string, int|string>>  $installments
     */
    #[DataProvider('invalid')]
    public function test_it_refuses_what_does_not_add_up(array $years, array $installments, string $message): void
    {
        $con = $this->database();
        $this->amsWillAnswer(200, $this->statement());

        $this->assertRefused($message, fn () => $this->record($con, $years, $installments));
        $this->assertNothingSaved($con);
    }

    /**
     * @return array<string, array{list<int>, list<array<string, int|string>>, string}>
     */
    public static function invalid(): array
    {
        $whole = 'Las cuotas van en pesos enteros y mayores que cero.';

        return [
            'no year' => [[], [], 'Debe seleccionar al menos una vigencia.'],
            'a year of another statement' => [[2025, 2024], [], 'El estado de cuenta no liquida todas las vigencias elegidas. Recargue la pantalla.'],
            'no installments' => [[2025], [], 'Debe generar las cuotas del acuerdo.'],
            'cents' => [[2025], [['fecha' => '2026-12-31', 'valor' => '137999.50'], ['fecha' => '2027-01-31', 'valor' => '0.50']], $whole],
            'an empty installment' => [[2025], [['fecha' => '2026-12-31', 'valor' => 138000], ['fecha' => '2027-01-31', 'valor' => 0]], $whole],
            'a negative one' => [[2025], [['fecha' => '2026-12-31', 'valor' => 138001], ['fecha' => '2027-01-31', 'valor' => -1]], $whole],
            'a date that is not one' => [[2025], [['fecha' => '', 'valor' => 138000]], 'Una de las cuotas no tiene una fecha válida.'],
            'another total' => [[2025], [['fecha' => '2026-12-31', 'valor' => 137999]], 'Las cuotas no suman el total del acuerdo ($138,000). Genérelas otra vez.'],
        ];
    }

    public function test_it_says_why_the_statement_cannot_be_used(): void
    {
        $con = $this->database();
        $record = fn () => $this->record($con, [2025], [['fecha' => '2026-12-31', 'valor' => 138000]]);

        $this->amsWillNotAnswer();
        $this->assertRefused('AMS no responde. Intente de nuevo en unos minutos.', $record);
        $this->amsWillRefuse('data.document_missing', 404);
        $this->assertRefused('El estado de cuenta 300 no existe en AMS.', $record);
        $this->amsWillAnswer(200, array_diff_key($this->statement(), ['year_amounts' => 1]));
        $this->assertRefused('El AMS de esta entidad todavía no está actualizado para los acuerdos de pago.', $record);
        $this->amsWillAnswer(200, ['property' => ['cadastral_code' => '010000010001000', 'owners' => []]] + $this->statement());
        $this->assertRefused('El predio no tiene propietario en AMS: asígnelo allá para poder hacer el acuerdo.', $record);
        $statement = $this->statement();
        $statement['year_amounts'][0]['property'] = '100000.40';
        $this->amsWillAnswer(200, $statement);
        $this->assertRefused('AMS no envió los valores de las vigencias en pesos enteros.', $record);

        $this->assertNothingSaved($con);
    }

    public function test_nothing_is_saved_by_halves(): void
    {
        $con = $this->database();
        $con->query('DROP TABLE tesoacuerdopredial_det');
        $this->amsWillAnswer(200, $this->statement());
        $log = ini_set('error_log', '/dev/null');

        $this->assertRefused('No se guardó el acuerdo: ocurrió un error inesperado. Intente de nuevo.', fn () => $this->record($con, [2025], [['fecha' => '2026-12-31', 'valor' => 138000]]));

        ini_set('error_log', (string) $log);
        $this->assertSame([], $this->rows($con, 'SELECT idacuerdo FROM tesoacuerdopredial'));
        $this->assertSame([], $this->rows($con, 'SELECT cuota FROM tesoacuerdopredial_pagos'));
    }

    public function test_the_screen_chooses_among_whole_pesos(): void
    {
        $this->amsWillAnswer(200, [$this->statement()]);

        $statement = json_decode((string) json_encode((new EstadosCuentaAms($this->amsPropertyTax()))->available()), true)[0];

        $this->assertSame(300, $statement['consecutive']);
        $this->assertSame([[2025, true, 138000], [2026, true, 120000]], array_map(static fn (array $assessment): array => [$assessment['fiscal_year'], $assessment['is_checked'], $assessment['amounts']['total']], $statement['assessments']));
        $this->assertSame(
            ['fiscalYear' => 2026, 'rate' => '5.5', 'daysOfDelay' => 0, 'property' => 110000, 'incentiveDiscount' => 11000, 'propertyInterest' => 0, 'propertyInterestDiscount' => 0, 'fireDepartment' => 0, 'fireDepartmentInterest' => 0, 'environmental' => 16500, 'environmentalInterest' => 0, 'streetLighting' => 4500, 'total' => 120000],
            $statement['assessments'][1]['amounts'],
        );
    }

    /** An empty list is only what AMS says is empty. */
    public function test_the_list_says_when_ams_does_not_answer(): void
    {
        $this->amsWillAnswer(200, []);
        $this->amsWillNotAnswer();
        $statements = new EstadosCuentaAms($this->amsPropertyTax());

        $this->assertSame([], $statements->available());
        $this->assertRefused('AMS no responde. Intente de nuevo en unos minutos.', static fn () => $statements->available());
    }

    /**
     * @param  list<int>  $years
     * @param  list<array<string, int|string>>  $installments
     */
    private function record(mysqli $con, array $years, array $installments): int
    {
        return (new AcuerdoPredialRecorder($con, new EstadosCuentaAms($this->amsPropertyTax())))->record(300, $years, $installments, '1010', new AuditContext(4, 63, 7, '192.0.2.20', '2026-12-30 09:00:00'));
    }

    /**
     * @return array<string, mixed>
     */
    private function statement(): array
    {
        return [
            'consecutive' => 300,
            'property' => ['cadastral_code' => '010000010001000', 'owners' => [['identification_number' => '900000001'], ['identification_number' => '2']]],
            'assessments' => [
                ['id' => '01JGF0000000000000000000A1', 'fiscal_year' => 2025, 'days_of_delay' => 400, 'total' => '137999.6'],
                ['id' => '01JGF0000000000000000000A2', 'fiscal_year' => 2026, 'days_of_delay' => 0, 'total' => '119999.9'],
            ],
            'year_amounts' => self::contractExample('authorized_invoice')['answers'][0]['body']['years'],
        ];
    }

    private function assertRefused(string $message, callable $action): void
    {
        try {
            $action();
        } catch (InvalidAcuerdo $e) {
            $this->assertSame($message, $e->getMessage());

            return;
        }
        $this->fail('It went on.');
    }

    private function assertNothingSaved(mysqli $con): void
    {
        foreach (['tesoacuerdopredial', 'tesoacuerdopredial_det', 'tesoacuerdopredial_pagos', 'auditoria'] as $table) {
            $this->assertSame([['0']], $this->rows($con, "SELECT COUNT(*) FROM {$table}"), $table);
        }
    }

    private function database(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        $con->query('CREATE TABLE tesoacuerdopredial_pagos (cuota INT NOT NULL, idacuerdo INT NOT NULL, fecha_pago DATE NOT NULL, valor_pago DOUBLE NOT NULL, porcentaje_valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL)');

        return $con;
    }
}
