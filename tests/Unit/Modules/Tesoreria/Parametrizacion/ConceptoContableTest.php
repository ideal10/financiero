<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Parametrizacion;

use Modules\Contabilidad\ProgramacionContable\TipoConcepto;
use Modules\Tesoreria\Parametrizacion\ConceptoContable;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ConceptoContableTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_en_un_ingreso_rigen_juntas_las_cuentas_de_la_ultima_fecha(): void
    {
        $concept = $this->concepts([
            ['C', '09', '1305', '01', 'S', 'S', '2018-01-01'],
            ['C', '09', '4105', '01', 'N', 'S', '2024-01-01'],
            ['C', '09', '1306', '01', 'S', 'S', '2024-01-01'],
            ['C', '09', '4106', '01', 'N', 'S', '2027-01-01'],
            ['C', '09', '9999', '01', 'N', 'N', '2025-01-01'],
            ['C', '09', '', '01', 'N', 'S', '2025-01-01'],
        ])->find('C', '09');

        $this->assertSame(['1306', '4105'], array_column($concept['current'] ?? [], 'account'));
        $this->assertSame(['debit', 'credit'], array_column($concept['current'] ?? [], 'side'));
        $this->assertSame(['4106' => true, '1305' => false], array_column($concept['others'] ?? [], 'upcoming', 'account'));
    }

    public function test_en_una_retencion_rige_la_ultima_de_cada_centro_de_costo_y_lado(): void
    {
        $concept = $this->concepts([
            ['RI', '09', '2401', '01', 'N', 'S', '2020-01-01'],
            ['RI', '09', '2402', '02', 'N', 'S', '2021-01-01'],
            ['RI', '09', '2403', '01', 'N', 'S', '2022-01-01'],
            ['RI', '09', '2404', '01', 'S', 'S', '2019-01-01'],
            ['RI', '09', '2405', '01', 'N', 'S', '2022-01-01'],
        ])->find('RI', '09');

        $this->assertSame(['2405', '2402', '2404'], array_column($concept['current'] ?? [], 'account'));
        $this->assertSame(['2403', '2401'], array_column($concept['others'] ?? [], 'account'));
    }

    public function test_dice_los_nombres_y_si_la_cuenta_esta_en_el_plan(): void
    {
        $concept = $this->concepts([['C', '09', '1305', '01', 'S', 'S', '2020-01-01'], ['C', '09', '8888', '77', 'N', 'S', '2020-01-01']])->find('C', '09');

        $this->assertSame('INDUSTRIA', $concept['name'] ?? null);
        $this->assertSame([['', false, ''], ['CUENTAS POR COBRAR', true, 'ADMINISTRACION']], array_map(
            static fn (array $account): array => [$account['name'], $account['exists'], $account['cost_center_name']],
            $concept['current'] ?? [],
        ));
    }

    public function test_un_concepto_que_no_existe_o_de_otro_tipo_no_se_encuentra(): void
    {
        $concepts = $this->concepts([]);

        $this->assertSame([], $concepts->find('C', '09')['current'] ?? null);
        $this->assertNull($concepts->find('C', '10'));
        $this->assertNull($concepts->find('RE', '09'));
        $this->assertNull($concepts->find('IV', '09'));
        $this->assertNull($concepts->find('C', ''));
    }

    public function test_las_paginas_donde_se_crean_y_modifican_existen(): void
    {
        foreach (ConceptoContable::types(['C', 'RI', 'RE', 'SR', 'GB']) as $tipo => $type) {
            $this->assertMatchesRegularExpression('#^parametrizacion/contabilidad/programacion-contable/conceptos/([a-z-]+)/crear$#', $type['create']);
            $ruta = explode('/', $type['create'])[4];
            $this->assertSame(['modulo' => '4', 'tipo' => $tipo], TipoConcepto::fromRuta($ruta)?->llave());
            $this->assertSame("parametrizacion/contabilidad/programacion-contable/conceptos/{$ruta}/ver/", $type['edit']);
        }
    }

    /**
     * @param  list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string, 6: string}>  $accounts  tipo, código, cuenta, centro de costo, débito, estado, desde
     */
    private function concepts(array $accounts): ConceptoContable
    {
        $con = $this->throwawayDatabase();
        $con->query("SET SESSION sql_mode=''");
        $this->createConceptAccountsTable($con);
        $con->query('CREATE TABLE conceptoscontables (codigo VARCHAR(5) NOT NULL, nombre VARCHAR(200) NOT NULL, modulo VARCHAR(2) NOT NULL, tipo VARCHAR(2) NOT NULL)');
        $con->query('CREATE TABLE cuentasnicsp (cuenta VARCHAR(20) NOT NULL PRIMARY KEY, nombre VARCHAR(400) NOT NULL)');
        $con->query('CREATE TABLE centrocosto (id_cc VARCHAR(2) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL)');
        $con->query("INSERT INTO conceptoscontables VALUES ('09', 'INDUSTRIA', '4', 'C'), ('09', 'RETENCION', '4', 'RI'), ('10', 'OTRO MODULO', '3', 'C')");
        $con->query("INSERT INTO cuentasnicsp VALUES ('1305', 'CUENTAS POR COBRAR')");
        $con->query("INSERT INTO centrocosto VALUES ('01', 'ADMINISTRACION')");
        foreach ($accounts as [$type, $code, $account, $costCenter, $debit, $status, $from]) {
            $con->query("INSERT INTO conceptoscontables_det (tipo, codigo, cuenta, cc, debito, credito, estado, modulo, fechainicial) VALUES ('{$type}', '{$code}', '{$account}', '{$costCenter}', '{$debit}', '', '{$status}', '4', '{$from}')");
        }

        return new ConceptoContable($this->throwawayConnection(), '2026-12-23');
    }
}
