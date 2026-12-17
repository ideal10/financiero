<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\CatalogoCuentas;

use Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsFilters;
use Modules\Contabilidad\CatalogoCuentas\ChartOfAccountsRepository;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ChartOfAccountsRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    /**
     * @return iterable<string, array{ChartOfAccountsFilters}>
     */
    public static function searches(): iterable
    {
        foreach ([true, false] as $withAuxiliariesOnly) {
            $catalog = $withAuxiliariesOnly ? 'con auxiliares' : 'todas';
            yield "{$catalog}, sin filtros" => [new ChartOfAccountsFilters(withAuxiliariesOnly: $withAuxiliariesOnly)];
            yield "{$catalog}, número" => [new ChartOfAccountsFilters(code: '05', withAuxiliariesOnly: $withAuxiliariesOnly)];
            yield "{$catalog}, nombre sin tildes" => [new ChartOfAccountsFilters(name: 'deposito', withAuxiliariesOnly: $withAuxiliariesOnly)];
            yield "{$catalog}, naturaleza" => [new ChartOfAccountsFilters(nature: 'CREDITO', withAuxiliariesOnly: $withAuxiliariesOnly)];
            yield "{$catalog}, inactivas" => [new ChartOfAccountsFilters(status: 'N', withAuxiliariesOnly: $withAuxiliariesOnly)];
            yield "{$catalog}, activas débito" => [new ChartOfAccountsFilters(nature: 'DEBITO', status: 'S', withAuxiliariesOnly: $withAuxiliariesOnly)];
        }
    }

    #[DataProvider('searches')]
    public function test_it_finds_what_the_legacy_query_found(ChartOfAccountsFilters $filters): void
    {
        $con = $this->chart();

        $found = (new ChartOfAccountsRepository($con))->search($filters);

        $this->assertSame($this->legacySearch($con, $filters), array_map(fn (array $account): array => array_values($account), $found));
    }

    public function test_the_auxiliary_catalog_brings_the_mayor_accounts_above_an_auxiliary_one(): void
    {
        $found = (new ChartOfAccountsRepository($this->chart()))->search(new ChartOfAccountsFilters());

        $this->assertSame(['1', '11', '1110', '111005', '111005001', '111005002', '2', '24', '240101'], array_column($found, 'code'));
        $this->assertSame(['code' => '1110', 'name' => 'DEPÓSITOS', 'nature' => 'DEBITO', 'type' => 'Mayor', 'status' => 'S'], $found[2]);
    }

    public function test_the_filter_options_are_the_values_the_chart_uses(): void
    {
        $repository = new ChartOfAccountsRepository($this->chart());

        $natures = $repository->natures();
        sort($natures);
        $this->assertSame(['CREDITO', 'DEBITO'], $natures);
        $statuses = $repository->statuses();
        usort($statuses, fn (array $a, array $b): int => $a['value'] <=> $b['value']);
        $this->assertSame([['value' => 'N', 'label' => 'Inactivo'], ['value' => 'S', 'label' => 'Activo']], $statuses);
    }

    public function test_it_deactivates_an_account(): void
    {
        $con = $this->chart();

        (new ChartOfAccountsRepository($con))->deactivate('111005001');

        $this->assertSame([['estado' => 'N']], $con->query("SELECT estado FROM cuentasnicsp WHERE cuenta = '111005001'")->fetch_all(MYSQLI_ASSOC));
        $this->assertSame('S', $con->query("SELECT estado FROM cuentasnicsp WHERE cuenta = '111005002'")->fetch_row()[0]);
    }

    public function test_it_deletes_only_an_account_no_voucher_or_concept_uses(): void
    {
        $con = $this->chart();
        $con->query("INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo, numacti, cantarticulo, cedula_catastral)
            VALUES ('5 1', '111005001', '', '01', '', '', 1, 0, '1', '2024', 5, 1, 0, 0, '')");
        $this->seedConceptAccount($con, '01', '240101', true);
        $repository = new ChartOfAccountsRepository($con);

        $this->assertFalse($repository->delete('111005001'));
        $this->assertFalse($repository->delete('240101'));
        $this->assertTrue($repository->delete('111005002'));
        $this->assertSame(['111005001', '240101'], array_column($con->query("SELECT cuenta FROM cuentasnicsp WHERE cuenta IN ('111005001', '111005002', '240101') ORDER BY cuenta")->fetch_all(MYSQLI_ASSOC), 'cuenta'));
    }

    private function chart(): mysqli
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL, nombre VARCHAR(400) NOT NULL, naturaleza VARCHAR(10) NOT NULL, centrocosto VARCHAR(1) NOT NULL, tercero VARCHAR(1) NOT NULL, tipo VARCHAR(10) NOT NULL, estado VARCHAR(1) NOT NULL) DEFAULT CHARSET=utf8 COLLATE=utf8_general_ci');
        $con->query("INSERT INTO cuentasnicsp VALUES
            ('1', 'ACTIVO', 'DEBITO', 'S', 'S', 'Mayor', 'S'),
            ('11', 'EFECTIVO', 'DEBITO', 'S', 'S', 'Mayor', 'S'),
            ('11', 'EFECTIVO', 'DEBITO', 'S', 'S', 'Mayor', 'S'),
            ('1105', 'CAJA SIN AUXILIARES', 'DEBITO', 'S', 'S', 'Mayor', 'S'),
            ('1110', 'DEPÓSITOS', 'DEBITO', 'S', 'S', 'Mayor', 'S'),
            ('111005', 'CUENTA CORRIENTE', 'DEBITO', 'S', 'S', 'MAYOR', 'N'),
            ('111005001', 'BANCO UNO DEPOSITO', 'DEBITO', 'S', 'S', 'Auxiliar', 'S'),
            ('111005002', 'BANCO VIEJO', 'DEBITO', 'S', 'S', 'AUXILIAR', 'S'),
            ('2', 'PASIVO', 'CREDITO', 'S', 'S', 'Mayor', 'S'),
            ('24', 'CUENTAS POR PAGAR', 'CREDITO', 'S', 'S', 'Mayor', 'S'),
            ('240101', 'PROVEEDORES', 'CREDITO', 'S', 'S', 'Auxiliar', 'N'),
            ('3', 'PATRIMONIO', 'CREDITO', 'S', 'S', 'Mayor', 'S'),
            ('', 'SIN CÓDIGO', 'DEBITO', 'S', 'S', 'Auxiliar', 'S'),
            ('9', 'OTRA', 'DEBITO', 'S', 'S', 'Otro', 'S')");
        $this->createVoucherTables($con);
        $this->createConceptAccountsTable($con);

        return $con;
    }

    /**
     * The query of the legacy CatalogoCuentasModel::getAllCuentas().
     *
     * @return list<list<string>>
     */
    private function legacySearch(mysqli $con, ChartOfAccountsFilters $filters): array
    {
        $where = "tabla.cuenta != ''";
        $where .= $filters->code !== '' ? " AND tabla.cuenta LIKE '%{$filters->code}%'" : '';
        $where .= $filters->name !== '' ? " AND tabla.nombre LIKE '%{$filters->name}%'" : '';
        $where .= $filters->nature !== '' ? " AND tabla.naturaleza = '{$filters->nature}'" : '';
        $where .= $filters->status !== '' ? " AND tabla.estado = '{$filters->status}'" : '';
        $sql = $filters->withAuxiliariesOnly
            ? "SELECT cuenta, nombre, naturaleza, tipo, estado FROM (
                    SELECT DISTINCT cn1.cuenta, cn1.nombre, cn1.naturaleza, cn1.tipo, cn1.estado
                    FROM cuentasnicsp AS cn1
                    JOIN cuentasnicsp AS cn2 ON cn2.tipo = 'Auxiliar' AND cn2.cuenta LIKE CONCAT(cn1.cuenta, '%')
                    WHERE cn1.tipo = 'Mayor'
                    UNION ALL
                    SELECT cuenta, nombre, naturaleza, tipo, estado FROM cuentasnicsp WHERE tipo = 'Auxiliar'
                ) AS tabla WHERE {$where} ORDER BY cuenta, tipo"
            : "SELECT tabla.cuenta, tabla.nombre, tabla.naturaleza, tabla.tipo, tabla.estado FROM cuentasnicsp AS tabla WHERE {$where} ORDER BY tabla.cuenta ASC";

        return $con->query($sql)->fetch_all(MYSQLI_NUM);
    }
}
