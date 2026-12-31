<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ReciboCaja;

use Modules\Contabilidad\LegacyNames;
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\ReciboCaja\LiquidacionesPendientes;
use Modules\Tesoreria\ReciboCaja\ReciboCajaCatalog;
use mysqli;
use PHPUnit\Framework\TestCase;

/**
 * The settlements the Crear screen offers by collection type.
 */
final class LiquidacionesPendientesTest extends TestCase
{
    use CashReceiptTables;

    public function test_only_the_pending_property_tax_settlements_are_listed_newest_first_with_the_owner(): void
    {
        $result = $this->pending()->search(TipoRecibo::PropertyTax);

        $this->assertSame(
            [
                ['number' => '32', 'date' => '2026-05-02', 'third_party' => '800', 'third_party_name' => 'BANCO UNO', 'detail' => 'Años Liquidados: 2026 Cod Catastral No 0999', 'value' => 700.0, 'is_authorized' => true, 'synced_at' => '2026-05-03 08:00:00'],
                ['number' => '31', 'date' => '2026-05-01', 'third_party' => '900', 'third_party_name' => 'LUIS DUEÑO', 'detail' => 'Años Liquidados: 2025 Cod Catastral No 0102', 'value' => 1500.0, 'is_authorized' => false, 'synced_at' => ''],
            ],
            $result['rows'],
        );
        $this->assertSame(2, $result['pagination']->toArray()['total_records']);
    }

    public function test_industry_and_commerce_shows_the_year_and_the_next_installment(): void
    {
        $rows = $this->pending()->search(TipoRecibo::IndustryAndCommerce)['rows'];

        $this->assertSame(['50'], array_column($rows, 'number'));
        $this->assertSame(['Año gravable 2025 - cuota 2 de 3', 'ANA PEREZ', 300.0], [$rows[0]['detail'], $rows[0]['third_party_name'], $rows[0]['value']]);
    }

    public function test_other_collections_show_their_concept(): void
    {
        $rows = $this->pending()->search(TipoRecibo::Other)['rows'];

        $this->assertSame([['40', 'Arriendo local']], array_map(fn (array $row): array => [$row['number'], $row['detail']], $rows));
    }

    public function test_the_term_matches_number_document_name_concept_and_owner(): void
    {
        $pending = $this->pending();
        $numbers = fn (TipoRecibo $type, string $term): array => array_column($pending->search($type, $term)['rows'], 'number');

        $this->assertSame(['31'], $numbers(TipoRecibo::PropertyTax, '0102'));
        $this->assertSame(['31'], $numbers(TipoRecibo::PropertyTax, 'dueño'));
        $this->assertSame(['32'], $numbers(TipoRecibo::PropertyTax, 'banco'));
        $this->assertSame(['32'], $numbers(TipoRecibo::PropertyTax, '32'));
        $this->assertSame(['40'], $numbers(TipoRecibo::Other, 'perez'));
        $this->assertSame(['40'], $numbers(TipoRecibo::Other, 'local'));
        $this->assertSame([], $numbers(TipoRecibo::Other, 'nada'));
    }

    public function test_the_list_is_paginated(): void
    {
        $result = $this->pending()->search(TipoRecibo::PropertyTax, '', 2, 1);

        $this->assertSame(['31'], array_column($result['rows'], 'number'));
        $this->assertSame(2, $result['pagination']->toArray()['total_pages']);
    }

    private function pending(): LiquidacionesPendientes
    {
        $con = $this->database();

        return new LiquidacionesPendientes($this->throwawayConnection(), new LegacyNames($con), new ReciboCajaCatalog($con));
    }

    private function database(): mysqli
    {
        $con = $this->cashReceiptDatabase();
        $this->insert($con, 'terceros', ['cedulanit' => '900', 'nombre1' => 'ANA', 'apellido1' => 'PEREZ']);
        $this->insert($con, 'terceros', ['cedulanit' => '800', 'razonsocial' => 'BANCO UNO']);
        $this->insert($con, 'predios', ['id' => 7, 'codigo_catastro' => '0102']);
        $this->insert($con, 'predio_propietarios', ['predio_id' => 7, 'nombre_propietario' => 'LUIS DUEÑO']);

        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 30, 'fecha' => '2026-04-01', 'codigocatastral' => '0102', 'tercero' => '900', 'totaliquida' => 900, 'concepto' => 'Años Liquidados: 2024', 'estado' => 'P']);
        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 31, 'fecha' => '2026-05-01', 'codigocatastral' => '0102', 'tercero' => '900', 'totaliquida' => 1500, 'concepto' => 'Años Liquidados: 2025', 'estado' => 'S']);
        $this->insert($con, 'tesoliquidapredial', ['idpredial' => 32, 'fecha' => '2026-05-02', 'codigocatastral' => '0999', 'tercero' => '800', 'totaliquida' => 700, 'concepto' => 'Años Liquidados: 2026', 'estado' => 'S', 'ams_document_type' => 'authorized_invoice', 'ams_synced_at' => '2026-05-03 08:00:00']);
        $this->insert($con, 'tesoindustria', ['id_industria' => 50, 'fecha' => '2026-05-03', 'ageliquidado' => '2025', 'tercero' => '900', 'valortotal' => 300, 'ncuotas' => 3, 'pagos' => 1, 'estado' => 'S']);
        $this->insert($con, 'tesoindustria', ['id_industria' => 51, 'fecha' => '2026-05-03', 'ageliquidado' => '2025', 'tercero' => '900', 'valortotal' => 300, 'ncuotas' => 1, 'pagos' => 1, 'estado' => 'P']);
        $this->insert($con, 'tesorecaudos', ['id_recaudo' => 40, 'fecha' => '2026-05-04', 'tercero' => '900', 'valortotal' => 1000, 'concepto' => 'Arriendo local', 'estado' => 'S']);
        $this->insert($con, 'tesorecaudos', ['id_recaudo' => 41, 'fecha' => '2026-05-04', 'tercero' => '900', 'valortotal' => 1000, 'concepto' => 'Arriendo pagado', 'estado' => 'P']);

        return $con;
    }
}
