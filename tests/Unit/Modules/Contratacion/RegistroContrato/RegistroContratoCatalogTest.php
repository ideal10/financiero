<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contratacion\RegistroContrato;

use Modules\Contratacion\RegistroContrato\RegistroContratoCatalog;
use PHPUnit\Framework\TestCase;

final class RegistroContratoCatalogTest extends TestCase
{
    use RegistroContratoDatabase;

    public function test_the_cdp_picker_lists_the_ranges_creations_without_a_live_registration_of_their_year(): void
    {
        $this->registroDatabase();
        $this->db->table('planacareas')->insert(['codarea' => 2, 'nombrearea' => 'Salud', 'estado' => 'S']);
        $this->cdp(10, ['valor' => 700], ['bpim' => '2025001', 'area' => '2']);
        $this->cdp(11);
        $this->cdp(12, ['estado' => 'N']);
        $this->cdp(13, ['fecha' => '2026-05-01']);
        $this->cdp(14, ['tipo_mov' => '401']);
        $this->cdp(10, ['vigencia' => 2025, 'fecha' => '2026-03-02', 'objeto' => 'Del año pasado']);
        $this->registration(1, ['cdp' => 11]);
        $this->registration(2, ['cdp' => 12, 'estado' => 'N']);

        $result = $this->catalog()->cdps('2026-01-01', '2026-03-31');

        $this->assertSame(3, $result['total']);
        $this->assertSame(['2026-12', '2026-10', '2025-10'], array_map(fn (array $cdp): string => $cdp['fiscalYear'].'-'.$cdp['number'], $result['rows']));
        $this->assertSame(
            ['fiscalYear' => '2026', 'number' => 10, 'date' => '2026-03-01', 'purpose' => 'CDP 10', 'value' => 700.0, 'bpin' => '2025001', 'area' => '2', 'areaName' => 'Salud'],
            $result['rows'][1],
        );
    }

    public function test_the_articles_are_those_of_the_perpetual_inventory_once_the_entity_uses_it(): void
    {
        $this->registroDatabase();
        $this->db->table('almarticulos')->insert(['codigo' => '00001', 'grupoinven' => '1001', 'nombre' => 'Vieja', 'estado' => 'S']);
        $this->db->statement('CREATE TABLE inventario_corte (id INT, fecha DATE)');
        $this->db->statement('CREATE TABLE inventario_articulos (codigo VARCHAR(9), nombre VARCHAR(300), unspsc VARCHAR(10), unidad VARCHAR(50), activo TINYINT)');
        $this->db->table('inventario_articulos')->insert([['codigo' => '100100001', 'nombre' => 'Resma', 'unspsc' => '14111507', 'unidad' => 'Caja', 'activo' => 1], ['codigo' => '100100002', 'nombre' => 'Retirada', 'unspsc' => '', 'unidad' => 'Caja', 'activo' => 0]]);
        $names = fn (): array => array_column($this->catalog()->articles()['rows'], 'name');

        $before = $names();
        $this->db->table('inventario_corte')->insert(['id' => 1, 'fecha' => '2026-01-01']);

        $this->assertSame([['Vieja'], ['Resma']], [$before, $names()]);
        $this->assertContains('Caja', $this->catalog()->article('100100001') ?? []);
        $this->assertNull($this->catalog()->article('100100009'));
    }

    public function test_the_cdp_picker_filters_by_text_area_and_number(): void
    {
        $this->registroDatabase();
        $this->cdp(10, ['objeto' => 'Papelería'], ['bpim' => '2025001', 'area' => '2']);
        $this->cdp(11, ['objeto' => 'Vacunas'], ['area' => '3']);

        $numbers = fn (array $result): array => array_column($result['rows'], 'number');

        $this->assertSame([10], $numbers($this->catalog()->cdps('2026-01-01', '2026-12-31', text: 'papel')));
        $this->assertSame([10], $numbers($this->catalog()->cdps('2026-01-01', '2026-12-31', text: '20250')));
        $this->assertSame([11], $numbers($this->catalog()->cdps('2026-01-01', '2026-12-31', area: 3)));
        $this->assertSame([11], $numbers($this->catalog()->cdps('2026-01-01', '2026-12-31', number: 11)));
        $this->assertSame([10], $numbers($this->catalog()->cdps('2026-01-01', '2026-12-31', perPage: 1, page: 2)));
    }

    public function test_a_cdp_without_a_request_or_plan_reads_no_aplica(): void
    {
        $this->registroDatabase();
        $requestId = (int) $this->db->table('plan_solicitud_cdp')->insertGetId(['tipo_contrato_o_acto' => 2, 'tipo_contrato' => 0, 'numero_acto' => 45, 'fecha_acto' => '2026-02-01']);
        $this->db->table('ccpet_solicitud_cdp')->insert(['id_solicitud_cdp' => $requestId, 'vigencia' => '2026', 'consecutivo' => 20]);

        $this->assertSame(
            ['requestId' => 0, 'documentType' => 0, 'contractType' => 0, 'actNumber' => '', 'actDate' => '', 'procurementPlan' => '0', 'procurementMethod' => 'NO APLICA', 'months' => '0'],
            $this->catalog()->request(19, '2026'),
        );
        $this->assertSame(
            ['requestId' => $requestId, 'documentType' => 2, 'contractType' => 0, 'actNumber' => '45', 'actDate' => '2026-02-01', 'procurementPlan' => '0', 'procurementMethod' => 'NO APLICA', 'months' => '0'],
            $this->catalog()->request(20, '2026'),
        );
    }

    public function test_a_cdp_with_a_plan_brings_its_code_method_and_term(): void
    {
        $this->registroDatabase();
        $this->db->table('plan_modalidad_seleccion')->insert(['codigo' => 3, 'nombre' => 'Mínima cuantía']);
        $planId = (int) $this->db->table('contraplancompras')->insertGetId(['codplan' => 'P-9', 'duracionest' => '6', 'modalidad' => '3']);
        $requestId = (int) $this->db->table('plan_solicitud_cdp')->insertGetId(['id_paa' => $planId, 'tipo_contrato_o_acto' => 1, 'tipo_contrato' => 4]);
        $this->db->table('ccpet_solicitud_cdp')->insert(['id_solicitud_cdp' => $requestId, 'vigencia' => '2026', 'consecutivo' => 20]);

        $request = $this->catalog()->request(20, '2026');

        $this->assertSame(['P-9', 'Mínima cuantía', '6', 1, 4], [$request['procurementPlan'], $request['procurementMethod'], $request['months'], $request['documentType'], $request['contractType']]);
    }

    public function test_the_addition_picker_lists_the_years_live_principals_and_finds_them_by_name(): void
    {
        $this->registroDatabase();
        $this->thirdParty('900123', 'PAPELERIA SAS');
        $this->thirdParty('1006', '', ['nombre1' => 'LUIS', 'apellido1' => 'GOMEZ']);
        $this->registration(1, ['supervisor' => 1006]);
        $this->registration(2, ['estado' => 'N']);
        $this->registration(3, ['es_adicion' => 1]);
        $this->registration(4, ['vigencia' => '2025']);
        $this->registration(5, ['tercero' => '777']);

        $all = $this->catalog()->principals('2026');
        $byName = $this->catalog()->principals('2026', 'luis gomez');

        $this->assertSame([5, 1], array_column($all['rows'], 'number'));
        $this->assertSame([1], array_column($byName['rows'], 'number'));
        $this->assertSame(['PAPELERIA SAS', '1006', 'LUIS GOMEZ', 'C-1', 'S-1'], [$byName['rows'][0]['thirdPartyName'], $byName['rows'][0]['supervisor'], $byName['rows'][0]['supervisorName'], $byName['rows'][0]['contractNumber'], $byName['rows'][0]['secopCode']]);
        $this->assertSame(['', ''], [$all['rows'][0]['thirdPartyName'], $all['rows'][0]['supervisor']]);
    }

    /**
     * Cada entidad tiene `terceros` con la collation que traía: compararla con un CAST
     * fallaba ("Illegal mix of collations") y no salía ningún contrato principal.
     */
    public function test_the_addition_picker_works_whatever_the_collation_of_the_third_parties(): void
    {
        $this->registroDatabase();
        $this->thirdParty('900123', 'PAPELERIA SAS');
        $this->thirdParty('1006', '', ['nombre1' => 'LUIS', 'apellido1' => 'GOMEZ']);
        $this->thirdParty('AB12', 'GOMEZ EXTRANJERO');
        $this->registration(1, ['supervisor' => 1006]);
        $this->registration(2, ['tercero' => 'AB12']);
        $this->registration(3);
        $this->db->statement('ALTER TABLE terceros CONVERT TO CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci');

        $all = $this->catalog()->principals('2026');
        $this->assertSame([3, 2, 1], array_column($all['rows'], 'number'));
        $this->assertSame(['PAPELERIA SAS', 'LUIS GOMEZ'], [$all['rows'][2]['thirdPartyName'], $all['rows'][2]['supervisorName']]);
        $byName = $this->catalog()->principals('2026', 'gomez');
        $this->assertSame([[2, 1], 2], [array_column($byName['rows'], 'number'), $byName['total']], 'Un documento con letras no trae los que no tienen supervisor.');
    }

    public function test_the_article_search_keeps_inactive_articles_out_and_matches_the_start_of_the_unspsc(): void
    {
        $this->registroDatabase();
        $this->db->table('almarticulos')->insert([
            ['codigo' => '00001', 'grupoinven' => '01', 'nombre' => 'RESMA DE PAPEL', 'codunspsc' => '14111507', 'estado' => 'S'],
            ['codigo' => '00002', 'grupoinven' => '01', 'nombre' => 'PAPEL VIEJO', 'codunspsc' => '14111508', 'estado' => 'N'],
            ['codigo' => '00003', 'grupoinven' => '02', 'nombre' => 'TÓNER', 'codunspsc' => '44103103', 'estado' => 'S'],
        ]);
        $this->db->table('almarticulos_det')->insert([
            ['articulo' => '0100001', 'unidad' => 'PAQUETE', 'principal' => 0],
            ['articulo' => '0100001', 'unidad' => 'UND', 'principal' => 1],
        ]);

        $byName = $this->catalog()->articles('papel');

        $this->assertSame([['code' => '0100001', 'name' => 'Resma de papel', 'unspsc' => '14111507', 'unit' => 'UND']], $byName['rows']);
        $this->assertSame(['0200003'], array_column($this->catalog()->articles('', '4410')['rows'], 'code'));
        $this->assertSame(['0100001'], array_column($this->catalog()->articles('01')['rows'], 'code'));
        $this->assertSame(['0100001', '0200003'], array_column($this->catalog()->allArticles(), 'code'));
        $this->assertSame(['code' => '0200003', 'name' => 'Tóner', 'unit' => ''], $this->catalog()->article('0200003'));
        $this->assertNull($this->catalog()->article('9'));
    }

    public function test_a_third_party_is_found_by_its_exact_document(): void
    {
        $this->registroDatabase();
        $this->thirdParty('10060', 'OTRA SAS');
        $id = $this->thirdParty('1006', '', ['nombre1' => 'ANA', 'nombre2' => ' ', 'apellido1' => 'PEREZ']);
        $this->db->table('hum_bancosfun')->insert(['codigo' => '07', 'nombre' => 'Bogotá']);
        $this->db->table('teso_cuentas_terceros')->insert(['id_tercero' => $id, 'tipo_cuenta' => 'Ahorros', 'codigo_banco' => '07', 'numero_cuenta' => '123']);

        $this->assertSame('ANA PEREZ', $this->catalog()->thirdPartyName('1006'));
        $this->assertSame([$id, null, null], [$this->catalog()->thirdPartyId('1006'), $this->catalog()->thirdPartyId('100'), $this->catalog()->thirdPartyId('')]);
        $this->assertNull($this->catalog()->thirdPartyName('100'));
        $this->assertSame([['type' => 'Ahorros', 'bankName' => 'Bogotá', 'number' => '123']], $this->catalog()->bankAccounts('1006'));
    }

    public function test_the_supervisor_post_is_the_active_one(): void
    {
        $this->registroDatabase();
        $this->db->table('planaccargos')->insert([['codcargo' => 1, 'nombrecargo' => 'Antiguo'], ['codcargo' => 2, 'nombrecargo' => 'Jefe jurídico']]);
        $this->db->table('planestructura_terceros')->insert([['codcargo' => '1', 'cedulanit' => '1006', 'estado' => 'N'], ['codcargo' => '2', 'cedulanit' => '1006', 'estado' => 'S']]);

        $this->assertSame(['Jefe jurídico', ''], [$this->catalog()->supervisorPost('1006'), $this->catalog()->supervisorPost('')]);
    }

    private function catalog(): RegistroContratoCatalog
    {
        return new RegistroContratoCatalog($this->db);
    }
}
