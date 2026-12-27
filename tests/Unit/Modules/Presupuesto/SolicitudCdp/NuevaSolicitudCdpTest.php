<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\SolicitudCdp;

use Modules\Presupuesto\SolicitudCdp\InvalidSolicitudCdp;
use Modules\Presupuesto\SolicitudCdp\NuevaSolicitudCdp;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NuevaSolicitudCdpTest extends TestCase
{
    public function test_it_reads_the_request_with_its_expiry_and_its_purpose_tidied(): void
    {
        $request = NuevaSolicitudCdp::fromInput($this->input([
            'purpose' => "  Compra de   papelería\n para la alcaldía ",
            'future_years' => json_encode(['agreement_number' => '12', 'agreement_purpose' => 'Acuerdo', 'lines' => [
                ['year' => '2027', 'sector' => '33', 'project' => 'P', 'source' => 'F', 'value' => '1,000'],
            ]]),
        ]));

        $this->assertSame('2026-12-31', $request->expiryDate());
        $this->assertSame('Compra de papelería para la alcaldía', $request->purpose);
        $this->assertSame(1000.0, $request->total());
        $this->assertSame([1000.0, '12'], [$request->futureYears->total(), $request->futureYears->agreementNumber]);
        $this->assertSame([4, '', null], [$request->contractType, $request->actNumber, $request->actDate]);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function expiries(): array
    {
        return [
            '120 days within the year' => ['2026-03-01', '2026-06-29'],
            'the last day that fits' => ['2026-09-02', '2026-12-31'],
            'cut at the year end' => ['2026-09-03', '2026-12-31'],
            'december request' => ['2026-12-18', '2026-12-31'],
            'leap year' => ['2028-01-01', '2028-04-30'],
        ];
    }

    #[DataProvider('expiries')]
    public function test_the_expiry_is_120_days_later_but_never_past_the_end_of_the_request_year(string $requestDate, string $expiry): void
    {
        $this->assertSame($expiry, NuevaSolicitudCdp::expiryFor($requestDate));
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function refusals(): array
    {
        return [
            'no purpose' => [['purpose' => ' '], 'Todos los campos con (*) son obligatorios'],
            'no expense type' => [['expense_type' => ''], 'Todos los campos con (*) son obligatorios'],
            'investment without sector' => [['budget_type' => '2', 'sector' => ''], 'Todos los campos con (*) son obligatorios'],
            'act without date' => [['document_type' => '2', 'act_number' => '45', 'act_date' => ''], 'Todos los campos con (*) son obligatorios'],
            'contract without a procurement certificate' => [['procurement_certificate' => ''], 'Un contrato necesita el certificado del plan anual de adquisiciones.'],
            'no area' => [['area' => ''], 'El área solicitante es obligatoria'],
            'no lines' => [['lines' => '[]'], 'Debes agregar minimo un detalle para guardar'],
            'value differs from the lines' => [['requested_value' => '999'], 'El valor total de la solicitud debe ser igual al valor de los detalles'],
            'incomplete future year' => [['future_years' => '{"lines":[{"year":"2027","value":"5"}]}'], 'Cada vigencia futura necesita vigencia, sector, proyecto, fuente y valor.'],
        ];
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('refusals')]
    public function test_it_refuses_what_the_legacy_screen_refused(array $overrides, string $message): void
    {
        $this->expectException(InvalidSolicitudCdp::class);
        $this->expectExceptionMessage($message);

        NuevaSolicitudCdp::fromInput($this->input($overrides));
    }

    public function test_an_administrative_act_does_not_take_a_procurement_certificate(): void
    {
        $request = NuevaSolicitudCdp::fromInput($this->input(['procurement_certificate' => '7', 'document_type' => '2', 'act_number' => '45', 'act_date' => '2026-12-01']));

        $this->assertSame([0, '45', '2026-12-01'], [$request->procurementCertificateId, $request->actNumber, $request->actDate]);
    }

    public function test_solo_los_rubros_de_inversion_de_la_vigencia_actual_de_un_contrato_deben_salir_de_un_certificado(): void
    {
        $inversion = ['budget_section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'account' => '2.3.2', 'source' => 'F', 'value' => '100', 'program' => '3301', 'project' => '2025', 'project_id' => '9'];
        $lineas = ['budget_type' => '2', 'sector' => '33', 'requested_value' => '400', 'accepted_uncertified' => '1', 'lines' => json_encode([
            $inversion, ['certificate' => '5', ...$inversion], ['expense_validity' => '2'] + $inversion, ['program' => '', 'project' => ''] + $inversion,
        ])];
        $contrato = NuevaSolicitudCdp::fromInput($this->input($lineas));
        $acto = NuevaSolicitudCdp::fromInput($this->input([...$lineas, 'document_type' => '2', 'act_number' => '45', 'act_date' => '2026-12-01']));

        $this->assertSame([$contrato->lines[0]], $contrato->uncertifiedLines());
        $this->assertTrue($contrato->acceptedUncertified);
        $this->assertSame([[], false], [$acto->uncertifiedLines(), $acto->acceptedUncertified]);
        $this->assertFalse(NuevaSolicitudCdp::fromInput($this->input())->acceptedUncertified);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function input(array $overrides = []): array
    {
        return [
            'request_date' => '2026-12-18', 'area' => '4', 'procurement_certificate' => '7', 'budget_type' => '1', 'expense_type' => '2.1.2',
            'sector' => '', 'document_type' => '1', 'contract_type' => '4', 'act_number' => '', 'act_date' => '',
            'purpose' => 'Papelería', 'requested_value' => '1,000',
            'lines' => json_encode([['budget_section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'account' => '2.1.2.02', 'source' => 'F', 'value' => '1000']]),
            ...$overrides,
        ];
    }
}
