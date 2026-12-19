<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\PlantillaContrato;
use Modules\Contratacion\RegistroContrato\PlantillaContratoFields;
use PHPUnit\Framework\TestCase;

final class PlantillaContratoFieldsTest extends TestCase
{
    public function test_the_minuta_is_filled_from_the_saved_registration(): void
    {
        $fields = PlantillaContratoFields::for(PlantillaContrato::ServicesContract, $this->registration(), $this->printData(), 'un millón quinientos mil pesos');

        $this->assertSame([
            'CONTRATO_NUMERO' => 'CPS-165',
            'CONTRATISTA' => 'ANA PEREZ',
            'CEDULA' => '1006',
            'OBJETO' => 'Apoyo jurídico',
            'VALOR_LETRAS' => 'UN MILLÓN QUINIENTOS MIL PESOS',
            'PLAZO' => '3 meses y 0 días',
            'FECHA' => '15/03/2026',
            'EXPEDIDA' => ' Expedida en Neiva, Huila',
            'IDENTIFICADO' => 'Cédula No. 1006 expedida en Neiva, Huila',
            'INFO_RUBRO' => '2.1-1.2, ',
            'COD_CDP' => '371',
            'FECHA_CDP' => ' del 01 de Marzo del 2026',
            'SE_FIRMA' => 'a los 10 días del mes de Marzo de 2026.',
            'TIPO_CONTRATO' => 'Prestacion de servicios profesionales',
            'COD_AREA' => 'Jefe jurídico ',
            'DIRECCION' => 'Calle 1',
            'TELEFONO' => '300',
            'EMAIL' => 'ana@x.co',
            'VALOR' => '$1,500,000.5',
            'FORMA_PAGO' => 'Mensual',
            'INFO_BANCO' => 'Ahorros No. 123 del banco Bogotá',
            'PRO' => 'X',
            'GES' => '',
            'ACTIVIDADES' => '1. Conceptos, 2. Revisión, ',
        ], $fields);
    }

    public function test_the_start_record_takes_the_rp_and_the_supervisor(): void
    {
        $fields = PlantillaContratoFields::for(PlantillaContrato::StartRecord, [...$this->registration(), 'contractType' => 6], $this->printData(), 'mil');

        $this->assertSame('1,500,000.5', $fields['VALOR']);
        $this->assertSame(['', '45', ' del 05 de Marzo del 2026', ' del 10 de Marzo del 2026', 'Luis Gomez', '14/06/2026'], [
            $fields['FORMA_PAGO'], $fields['COD_RP'], $fields['FECHA_RP'], $fields['FECHA_REGISTRO'], $fields['SUPERVISOR'], $fields['FECHA_TERMINA'],
        ]);
        $this->assertArrayNotHasKey('PRO', $fields);
    }

    public function test_without_an_rp_the_start_record_leaves_it_empty_and_a_support_contract_marks_ges(): void
    {
        $start = PlantillaContratoFields::for(PlantillaContrato::StartRecord, $this->registration(), [...$this->printData(), 'rp' => null], 'mil');
        $minuta = PlantillaContratoFields::for(PlantillaContrato::ServicesContract, [...$this->registration(), 'contractType' => 6], $this->printData(), 'mil');

        $this->assertSame(['', ''], [$start['COD_RP'], $start['FECHA_RP']]);
        $this->assertSame(['', 'X'], [$minuta['PRO'], $minuta['GES']]);
    }

    public function test_the_amount_keeps_the_decimals_it_has(): void
    {
        $this->assertSame(['1,500,000', '999', '1,234.56', '12.3'], [
            PlantillaContratoFields::amount(1500000.0), PlantillaContratoFields::amount(999.0), PlantillaContratoFields::amount(1234.5678), PlantillaContratoFields::amount(12.3),
        ]);
    }

    public function test_the_file_is_named_after_the_contractor(): void
    {
        $this->assertSame('Contrato_CPS_ANA_PEREZ.docx', PlantillaContratoFields::fileName(PlantillaContrato::ServicesContract, 'ANA  PEREZ'));
        $this->assertSame('ACTA_INICIO_ANA_PEREZ.docx', PlantillaContratoFields::fileName(PlantillaContrato::StartRecord, 'ANA PEREZ'));
    }

    /**
     * @return array<string, mixed>
     */
    private function registration(): array
    {
        return [
            'contractNumber' => 'CPS-165', 'thirdParty' => '1006', 'thirdPartyName' => 'ANA PEREZ', 'purpose' => 'Apoyo jurídico', 'value' => 1500000.5,
            'months' => '3', 'days' => 0, 'startDate' => '2026-03-15', 'endDate' => '2026-06-14', 'cdp' => 371, 'cdpDate' => '2026-03-01',
            'date' => '2026-03-10', 'contractType' => 4, 'supervisorName' => 'Luis Gomez', 'supervisorPost' => 'Jefe jurídico', 'paymentTerms' => 'Mensual',
            'items' => [['description' => 'Conceptos'], ['description' => 'Revisión']],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function printData(): array
    {
        return [
            'contractor' => ['documentType' => 'Cédula', 'address' => 'Calle 1', 'phone' => '300', 'email' => 'ana@x.co', 'issuedIn' => 'Neiva, Huila', 'accountType' => 'Ahorros', 'accountNumber' => '123', 'bank' => 'Bogotá'],
            'budgetText' => '2.1-1.2, ',
            'rp' => ['number' => '45', 'date' => '2026-03-05'],
        ];
    }
}
