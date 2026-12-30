<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\RegistroContratoCatalog;
use Modules\Contratacion\RegistroContrato\RegistroContratoPrintRequest;
use Modules\Contratacion\RegistroContrato\RegistroContratoQuery;
use PHPUnit\Framework\TestCase;

final class RegistroContratoQueryTest extends TestCase
{
    use RegistroContratoDatabase;

    public function test_it_reads_a_registration_with_the_types_and_act_of_its_cdp_request(): void
    {
        $this->registroDatabase();
        $this->thirdParty('900123', 'PAPELERIA SAS');
        $this->thirdParty('1006', '', ['nombre1' => 'LUIS', 'apellido1' => 'GOMEZ']);
        $this->cdp(371);
        $requestId = (int) $this->db->table('plan_solicitud_cdp')->insertGetId(['tipo_contrato_o_acto' => 2, 'tipo_contrato' => 0, 'numero_acto' => 45, 'fecha_acto' => '2026-02-01']);
        $this->db->table('ccpet_solicitud_cdp')->insert(['id_solicitud_cdp' => $requestId, 'vigencia' => '2026', 'consecutivo' => 371]);
        $id = $this->registration(5, [
            'cdp' => 371, 'tipo_documento' => 1, 'tipo_contrato' => 4, 'supervisor' => 1006, 'cesion_contrato' => '404', 'fecha_inicio' => '2026-03-15',
            'fecha_terminacion' => '2026-06-14', 'plazo' => '3', 'plazo_dias' => 0, 'ingresa_almacen' => 'S',
        ]);
        $this->db->table('ccp_registro_contrato_det')->insert([
            ['codigo' => 5, 'vigencia' => '2026', 'cod_articulo' => 0, 'descripcion' => 'Servicio', 'unidad' => 'UND', 'cantidad' => 1, 'valor_unitario' => 10, 'valor_total' => 10],
            ['codigo' => 5, 'vigencia' => '2026', 'cod_articulo' => 100001, 'descripcion' => 'Resma', 'unidad' => 'UND', 'cantidad' => 2, 'valor_unitario' => 5, 'valor_total' => 10],
            ['codigo' => 6, 'vigencia' => '2026', 'cod_articulo' => 0, 'descripcion' => 'Otro', 'unidad' => 'UND', 'cantidad' => 1, 'valor_unitario' => 1, 'valor_total' => 1],
            ['codigo' => 5, 'vigencia' => '2027', 'cod_articulo' => 100001, 'descripcion' => 'Del 5 de 2027', 'unidad' => 'UND', 'cantidad' => 1, 'valor_unitario' => 1, 'valor_total' => 1],
        ]);

        $registration = $this->query()->find($id);

        $this->assertSame(
            [5, '2026', 'S', '2026-03-01', 2, 0, '45', '2026-02-01', $requestId, 'NO APLICA', 'NO APLICA', 'PAPELERIA SAS', '1006', 'LUIS GOMEZ', '404', '', '2026-03-15', '2026-06-14', true],
            [$registration['number'], $registration['fiscalYear'], $registration['status'], $registration['cdpDate'], $registration['documentType'], $registration['contractType'],
                $registration['actNumber'], $registration['actDate'], $registration['requestId'], $registration['procurementPlan'], $registration['procurementMethod'],
                $registration['thirdPartyName'], $registration['supervisor'], $registration['supervisorName'], $registration['assignee'], $registration['assigneeName'],
                $registration['startDate'], $registration['endDate'], $registration['goesToWarehouse']],
        );
        $this->assertSame(['Servicio'], array_column($registration['items'], 'description'));
        $this->assertSame([['description' => 'Resma', 'unit' => 'UND', 'quantity' => 2.0, 'unit_value' => 5.0, 'total' => 10.0, 'article_code' => '100001']], $registration['articles']);
        $this->assertNull($this->query()->find(999));
    }

    public function test_without_a_request_the_types_are_the_registrations(): void
    {
        $this->registroDatabase();
        $id = $this->registration(5, ['tipo_documento' => 1, 'tipo_contrato' => 3, 'supervisor' => 0]);

        $registration = $this->query()->find($id);

        $this->assertSame([1, 3, '', '', '', 0], [$registration['documentType'], $registration['contractType'], $registration['actNumber'], $registration['supervisor'], $registration['startDate'], $registration['requestId']]);
    }

    public function test_a_principal_lists_its_live_additions_in_link_order(): void
    {
        $this->registroDatabase();
        $principal = $this->registration(1);
        $first = $this->registration(2, ['es_adicion' => 1, 'valor' => 300]);
        $annulled = $this->registration(3, ['es_adicion' => 1, 'estado' => 'N']);
        $unlinked = $this->registration(4, ['es_adicion' => 1]);
        $this->db->table('ccp_registro_contrato_adiciones')->insert([
            ['registro_id' => $first, 'registro_id_principal' => $principal, 'cdp' => 20, 'estado' => 'S', 'fecha_creacion' => '2026-04-02 10:00:00'],
            ['registro_id' => $annulled, 'registro_id_principal' => $principal, 'cdp' => 21, 'estado' => 'S', 'fecha_creacion' => '2026-04-03 10:00:00'],
            ['registro_id' => $unlinked, 'registro_id_principal' => $principal, 'cdp' => 22, 'estado' => 'N', 'fecha_creacion' => '2026-04-04 10:00:00'],
        ]);

        $this->assertSame([['id' => $first, 'number' => 2, 'cdp' => 20, 'purpose' => 'Objeto 2', 'value' => 300.0, 'linkedOn' => '02/04/2026']], $this->query()->find($principal)['additions']);
        $addition = $this->query()->find($first);
        $this->assertSame([true, $principal, '1'], [$addition['isAddition'], $addition['principalId'], $addition['principalNumber']]);
    }

    public function test_the_arrows_move_by_id_across_years(): void
    {
        $this->registroDatabase();
        $a = $this->registration(1);
        $b = $this->registration(9, ['vigencia' => '2025']);
        $c = $this->registration(2);

        $this->assertSame(['previous' => $a, 'next' => $c], $this->query()->neighbors($b));
        $this->assertSame(['previous' => null, 'next' => $b], $this->query()->neighbors($a));
    }

    public function test_the_printouts_read_the_contractor_the_budget_text_and_the_first_live_rp(): void
    {
        $this->registroDatabase();
        $thirdParty = $this->thirdParty('1006', '', ['nombre1' => 'ANA', 'tipodoc' => 13, 'direccion' => 'Calle 1', 'celular' => '300', 'email' => 'a@x.co', 'depto' => '41', 'mnpio' => '001']);
        $this->db->table('docindentidad')->insert(['id_tipodocid' => 13, 'nombre' => 'Cédula']);
        $this->db->table('danedpto')->insert(['danedpto' => '41', 'nombredpto' => 'Huila']);
        $this->db->table('danemnpio')->insert(['danedpto' => '41', 'danemnpio' => '001', 'nom_mnpio' => 'Neiva']);
        $this->db->table('hum_bancosfun')->insert([['codigo' => '07', 'nombre' => 'Bogotá'], ['codigo' => '01', 'nombre' => 'Agrario']]);
        $this->db->table('teso_cuentas_terceros')->insert([
            ['id_tercero' => $thirdParty, 'tipo_cuenta' => 'Ahorros', 'codigo_banco' => '07', 'numero_cuenta' => '111'],
            ['id_tercero' => $thirdParty, 'tipo_cuenta' => 'Corriente', 'codigo_banco' => '01', 'numero_cuenta' => '222'],
        ]);
        $this->cdp(371, [], ['cuenta' => '2.3', 'fuente' => '1.2', 'bpim' => '2025001', 'indicador_producto' => '190503001']);
        $this->db->table('ccpetcdp_detalle')->insert([
            ['vigencia' => '2026', 'consvigencia' => 371, 'cuenta' => '2.1', 'fuente' => '1.1', 'tipo_mov' => '201'],
            ['vigencia' => '2026', 'consvigencia' => 371, 'cuenta' => '2.1', 'fuente' => '1.1', 'tipo_mov' => '401'],
        ]);
        $this->db->table('ccpetrp')->insert([
            ['vigencia' => '2026', 'consvigencia' => 7, 'idcdp' => 371, 'estado' => 'N', 'fecha' => '2026-03-02'],
            ['vigencia' => '2026', 'consvigencia' => 9, 'idcdp' => 371, 'estado' => 'S', 'fecha' => '2026-03-05'],
        ]);
        $id = $this->registration(5, ['cdp' => 371, 'tercero' => '1006', 'cuenta_banco' => '222']);

        $registration = $this->query()->find($id);
        $printData = $this->query()->printData($registration);

        $this->assertSame([
            'contractor' => ['documentType' => 'Cédula', 'address' => 'Calle 1', 'phone' => '300', 'email' => 'a@x.co', 'issuedIn' => 'Neiva, Huila', 'accountType' => 'Corriente', 'accountNumber' => '222', 'bank' => 'Agrario'],
            'budgetText' => '2.1-1.1, 190503001-2025001-1.2, ',
            'rp' => ['number' => '9', 'date' => '2026-03-05'],
        ], $printData);
    }

    public function test_a_contractor_without_account_or_place_still_has_the_rest(): void
    {
        $this->registroDatabase();
        $this->thirdParty('1006', '', ['nombre1' => 'ANA', 'direccion' => 'Calle 1']);
        $id = $this->registration(5, ['tercero' => '1006']);

        $printData = $this->query()->printData($this->query()->find($id));

        $this->assertSame(['', 'Calle 1', ', ', '', '', ''], [
            $printData['contractor']['documentType'], $printData['contractor']['address'], $printData['contractor']['issuedIn'],
            $printData['contractor']['accountNumber'], $printData['contractor']['bank'], $printData['budgetText'],
        ]);
        $this->assertNull($printData['rp']);
    }

    public function test_the_pdf_prints_the_saved_registration(): void
    {
        $this->registroDatabase();
        $id = $this->registration(5, ['tipo_documento' => 1, 'tipo_contrato' => 4, 'garantias' => 'S', 'valor' => 1500, 'estado' => 'N']);

        $print = RegistroContratoQuery::printRequest($this->query()->find($id));

        $this->assertEquals(new RegistroContratoPrintRequest(
            number: '5',
            date: '2026-03-10',
            cdpNumber: '5',
            amount: 1500.0,
            procurementPlan: 'NO APLICA',
            procurementMethod: 'NO APLICA',
            documentType: 1,
            contractType: 4,
            contractNumber: 'C-5',
            durationMonths: '3',
            durationDays: '0',
            hasGuarantees: true,
            contractorDocument: '900123',
            contractorName: '',
            bankAccount: '',
            purpose: 'Objeto 5',
            paymentTerms: 'Mensual',
            status: 'N',
        ), $print);
        $this->assertTrue($print->isVoided());
    }

    private function query(): RegistroContratoQuery
    {
        return new RegistroContratoQuery($this->db, new RegistroContratoCatalog($this->db));
    }
}
