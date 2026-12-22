<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\Rp;

use Modules\Presupuesto\Rp\RpRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RpRepositoryTest extends TestCase
{
    use RpBasicoDatabase;

    public function test_it_reads_a_movement_with_its_people_bank_account_and_cdp(): void
    {
        $this->rpDatabase();
        $this->seedThirdParty('900123', 'PAPELERIA SAS', '123456', 1);
        $this->seedThirdParty('7001', 'OTRO DUEÑO', '555', 2);
        $this->seedThirdParty('1006', '', '', 3);
        $this->db->table('terceros')->where('cedulanit', '1006')->update(['nombre1' => 'ANA', 'apellido1' => 'RUIZ']);
        $this->seedCdpHeader(['consvigencia' => 10, 'fecha' => '2026-03-01', 'solicita' => 'Hacienda']);
        $this->seedRp(4, 10, '201', '2026-03-05', 0, ['cuenta' => '2.1.3', 'valor' => 300]);
        $this->db->table('ccpetrp')->update(['tercero' => '900123', 'contrato' => 'OC-12', 'detalle' => 'Papelería', 'user' => 'cvega', 'supervisor' => '1006']);
        $this->seed('ccpetrp_banco', ['vigencia' => '2026', 'consvigencia' => '4', 'banco' => '555', 'estado' => 'S']);
        $this->seed('ccpetrp_banco', ['vigencia' => '2026', 'consvigencia' => '4', 'banco' => '123456', 'estado' => 'S']);

        $rp = (new RpRepository($this->db))->find('2026', 4, '201');

        $this->assertSame(
            [4, '2026-03-05', 'S', 'ACTIVO', 10, '2026-03-01', 'Hacienda', 'OC-12', '900123', 'PAPELERIA SAS', '1006', 'ANA RUIZ', '555', '555 - Ahorros - BANCOLOMBIA', 'Papelería', 'cvega'],
            [$rp['number'], $rp['date'], $rp['status'], $rp['statusName'], $rp['cdp'], $rp['cdpDate'], $rp['requestedBy'], $rp['contract'], $rp['thirdParty'], $rp['thirdPartyName'], $rp['supervisor'], $rp['supervisorName'], $rp['bankAccount'], $rp['bankAccountName'], $rp['purpose'], $rp['user']],
        );
    }

    public function test_only_the_lines_with_a_value_are_shown_ordered_by_account(): void
    {
        $this->rpDatabase();
        $this->seedRp(4, 10, '201', '2026-03-05', 0, ['cuenta' => '2.3', 'valor' => 300]);
        $this->seed('ccpetrp_detalle', ['vigencia' => '2026', 'consvigencia' => 4, 'cuenta' => '2.1', 'valor' => 200, 'tipo_mov' => '201', 'medio_pago' => 'CSF', 'estado' => 'S']);
        $this->seed('ccpetrp_detalle', ['vigencia' => '2026', 'consvigencia' => 4, 'cuenta' => '2.2', 'valor' => 0, 'tipo_mov' => '201', 'medio_pago' => 'CSF', 'estado' => 'S']);

        $rp = (new RpRepository($this->db))->find('2026', 4, '201');

        $this->assertSame([['2.1', 200.0], ['2.3', 300.0]], array_map(fn (array $line): array => [$line['account'], $line['value']], $rp['lines']));
        $this->assertSame(500.0, $rp['total']);
    }

    public function test_the_names_come_from_any_catalog_version_with_the_legacy_lookups(): void
    {
        $this->rpDatabase();
        $this->seedRp(4, 10, '201', '2026-03-05', 0, [
            'cuenta' => '2.3.2.02.01.003', 'fuente' => '1.2.1', 'productoservicio' => '3110101', 'seccion_presupuestal' => '07',
            'codigo_vigenciag' => '8', 'valor' => 1,
        ]);
        $this->seed('pptoseccion_presupuestal', ['id_seccion_presupuestal' => '7', 'id_unidad_ejecutora' => '7', 'nombre' => 'CONCEJO', 'estado' => 'S', 'aesgpriet' => '', 'vigencia' => 2020]);
        $this->seed('ccpet_vigenciadelgasto', ['id' => 1, 'codigo' => '8', 'nombre' => 'Por codigo', 'version' => '1']);
        $this->seed('ccpet_fuentes_cuipo', ['codigo_fuente' => '1.2.1', 'nombre' => 'Corto', 'version' => '1', 'concuipocpc' => '']);
        $this->seed('ccpetbienestransportables', ['grupo' => '3110101', 'padre' => '31101', 'titulo' => 'Madera', 'ud' => '', 'ciiu' => '', 'sistema_armonizado' => '', 'cpc' => '', 'version' => 1, 'concuipocpc' => '']);

        $line = (new RpRepository($this->db))->find('2026', 4, '201')['lines'][0];

        $this->assertSame(['', 'Por codigo', 'Corto', 'Madera'], [$line['budgetSectionName'], $line['expenseValidityName'], $line['sourceName'], $line['cpcName']]);
    }

    public function test_a_reversal_shows_the_cdp_date_and_requester_only_when_its_cdp_has_that_movement_too(): void
    {
        $this->rpDatabase();
        $this->seedCdpHeader(['consvigencia' => 10, 'fecha' => '2026-03-01', 'solicita' => 'Hacienda']);
        $this->seedRp(4, 10, '201', '2026-03-05', 300);
        $this->seedRp(4, 10, '401', '2026-04-01', 300);
        $repository = new RpRepository($this->db);

        $this->assertSame(['', ''], [$repository->find('2026', 4, '401')['cdpDate'], $repository->find('2026', 4, '401')['requestedBy']]);

        $this->seedCdpHeader(['consvigencia' => 10, 'tipo_mov' => '401', 'fecha' => '2026-05-01', 'solicita' => 'Hacienda']);
        $this->assertSame('2026-05-01', $repository->find('2026', 4, '401')['cdpDate']);
    }

    public function test_it_lists_the_movements_and_the_last_number_of_a_type(): void
    {
        $this->rpDatabase();
        $this->seedRp(3, 1, '402', '2026-03-05', 1);
        $this->seedRp(3, 1, '201', '2026-03-05', 1);
        $this->seedRp(9, 1, '201', '2026-03-05', 1);
        $repository = new RpRepository($this->db);

        $this->assertSame(['201', '402'], $repository->movementTypes('2026', 3));
        $this->assertSame([9, 3, 0], [$repository->lastNumber('2026', '201'), $repository->lastNumber('2026', '402'), $repository->lastNumber('2025', '201')]);
        $this->assertNull($repository->find('2026', 9, '401'));
    }

    public function test_an_rp_without_a_known_bank_account_shows_none(): void
    {
        $this->rpDatabase();
        $this->seedRp(4, 10, '201', '2026-03-05', 300);
        $this->seed('ccpetrp_banco', ['vigencia' => '2026', 'consvigencia' => '4', 'banco' => '', 'estado' => 'S']);

        $rp = (new RpRepository($this->db))->find('2026', 4, '201');

        $this->assertSame(['', ''], [$rp['bankAccount'], $rp['bankAccountName']]);
    }

    /**
     * @param  list<array<string, mixed>>  $registrations
     */
    #[DataProvider('registrations')]
    public function test_the_supervisor_is_the_one_of_the_contract_registration_of_the_cdp(array $registrations, string $supervisor, ?int $code): void
    {
        $this->rpDatabase();
        $this->seedThirdParty('2002', 'INTERVENTORES SAS', '', 1);
        $this->seedRp(4, 10, '201', '2026-03-05', 300);
        $this->db->table('ccpetrp')->update(['tercero' => '900123', 'supervisor' => '1006']);
        foreach ($registrations as $registration) {
            $this->seed('ccp_registro_contrato', [
                'codigo' => 44, 'contrato' => 'OC-12', 'fecha' => '2026-03-02', 'vigencia' => '2026', 'cdp' => 10, 'tercero' => '900123',
                'valor' => 300, 'objeto' => '', 'estado' => 'A', 'cuenta_banco' => '', 'cesion_contrato' => '', 'supervisor' => 2002, ...$registration,
            ]);
        }

        $rp = (new RpRepository($this->db))->find('2026', 4, '201');

        $this->assertSame([$supervisor, $supervisor === '2002' ? 'INTERVENTORES SAS' : '', $code], [$rp['supervisor'], $rp['supervisorName'], $rp['contractRegistration']]);
    }

    /**
     * @return array<string, array{list<array<string, mixed>>, string, int|null}>
     */
    public static function registrations(): array
    {
        return [
            'the one of its CDP' => [[[]], '2002', 44],
            'made out to another third party' => [[['tercero' => '800']], '2002', 44],
            'its own third party goes first' => [[[], ['codigo' => 45, 'tercero' => '800', 'supervisor' => 3003]], '2002', 44],
            'then the latest' => [[['supervisor' => 3003], ['codigo' => 45]], '2002', 45],
            'without a supervisor keeps the stored one' => [[['supervisor' => 0]], '1006', 44],
            'an annulled one does not count' => [[['estado' => 'N']], '1006', null],
            'another year does not count' => [[['vigencia' => '2025']], '1006', null],
            'another CDP does not count' => [[['cdp' => 11]], '1006', null],
            'none keeps the stored one' => [[], '1006', null],
        ];
    }
}
