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
            'no procurement entry' => [['procurement_id' => ''], 'Por favor selecciona un código de plan anual de adquisiciones'],
            'no area' => [['area' => ''], 'El área solicitante es obligatoria'],
            'no lines' => [['lines' => '[]'], 'Debes agregar minimo un detalle para guardar'],
            'value differs from the lines' => [['requested_value' => '999'], 'El valor total de la solicitud debe ser igual al valor de los detalles'],
            'plan not applicable for a contract' => [['procurement_id' => '0'], 'Si el plan de compras no es aplicable para esta solicitud, selecciona el acto administrativo correspondiente.'],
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

    public function test_an_administrative_act_may_go_without_the_procurement_plan(): void
    {
        $request = NuevaSolicitudCdp::fromInput($this->input(['procurement_id' => '0', 'document_type' => '2', 'act_number' => '45', 'act_date' => '2026-12-01']));

        $this->assertSame([0, '45', '2026-12-01'], [$request->procurementId, $request->actNumber, $request->actDate]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function input(array $overrides = []): array
    {
        return [
            'request_date' => '2026-12-18', 'area' => '4', 'procurement_id' => '7', 'budget_type' => '1', 'expense_type' => '2.1.2',
            'sector' => '', 'document_type' => '1', 'contract_type' => '4', 'act_number' => '', 'act_date' => '',
            'purpose' => 'Papelería', 'requested_value' => '1,000',
            'lines' => json_encode([['budget_section' => '16', 'payment_method' => 'CSF', 'expense_validity' => '1', 'account' => '2.1.2.02', 'source' => 'F', 'value' => '1000']]),
            ...$overrides,
        ];
    }
}
