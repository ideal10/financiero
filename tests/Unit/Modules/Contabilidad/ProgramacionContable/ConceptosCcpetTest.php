<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\ProgramacionContable;

use Modules\Contabilidad\ProgramacionContable\ConceptosCcpet;
use mysqli;
use PHPUnit\Framework\TestCase;

final class ConceptosCcpetTest extends TestCase
{
    use ProgramacionDatabase;

    private const string GUARDADOS = 'SELECT cuenta_p, concepto_cont, concepto_nom, tipo, estado FROM ccpetcuentas_concepto_contable ORDER BY id';

    /** 2.1.3.01 no toma el concepto de 2.1.3.01.01, como hacía la página anterior. */
    public function test_lista_la_ultima_version_con_sus_conceptos(): void
    {
        $this->catalogo();

        $this->assertSame([
            ['2.1', false, '', '', '', ''],
            ['2.1.1.01', true, 'F', 'F', '01', '02'],
            ['2.1.1.02', true, '', 'FT', '', ''],
            ['2.1.3.01', true, 'F3', 'F', '', ''],
            ['2.1.3.01.01-7', true, 'F3', 'F', '05', ''],
            ['2.1.20', true, '', '', '', ''],
        ], array_map(array_values(...), array_map(static fn (array $fila): array => array_diff_key($fila, ['nombre' => '']), $this->ccpet()->cuentas())));
        $this->assertSame('SALUD-RURAL', $this->ccpet()->cuentas()[4]['nombre']);
    }

    /** CT es también activos en tránsito (módulo 5): aquí solo van los de gasto. */
    public function test_ofrece_solo_los_conceptos_de_gasto(): void
    {
        $this->catalogo();
        $conceptos = $this->ccpet()->conceptos();

        $this->assertSame([['codigo' => '01', 'nombre' => 'SUELDOS'], ['codigo' => '02', 'nombre' => 'PRIMAS']], $conceptos['F']);
        $this->assertSame(['05'], array_column($conceptos['F3'], 'codigo'));
        $this->assertSame([], $conceptos['CT']);
        $this->assertCount(23, $conceptos);
    }

    public function test_conserva_la_fila_anterior_en_estado_n(): void
    {
        $con = $this->catalogo();

        $this->assertTrue($this->guardar(['cuenta' => '2.1.1.01', 'general' => '01', 'nomina' => '01'], ['cuenta' => '2.1.3.01.01-7', 'general' => '05', 'nomina' => '']));

        $this->assertSame([
            ['2.1.1.01', '01', '02', 'F', 'N'], ['2.1.3.01.01-7', '05', 'null', 'F3', 'S'], ['2.1.1.01', '01', '01', 'F', 'S'],
        ], $this->filas($con, self::GUARDADOS));
        $this->assertSame(['editar', 'Conceptos de las cuentas CCPET', '', ['Cuentas que cambiaron' => '1'], ['2.1.1.01|01|01|02|01']], $this->auditado($con));
        $this->assertFalse($this->guardar(['cuenta' => '2.1.1.01', 'general' => '01', 'nomina' => '01']));
    }

    public function test_con_los_dos_conceptos_el_tipo_es_el_de_nomina(): void
    {
        $con = $this->catalogo();

        $this->guardar(['cuenta' => '2.1.3.01', 'general' => '05', 'nomina' => ''], ['cuenta' => '2.1.3.01.01-7', 'general' => '05', 'nomina' => '02']);

        $this->assertSame([['2.1.3.01', 'F3'], ['2.1.3.01.01-7', 'F']], $this->filas($con, "SELECT cuenta_p, tipo FROM ccpetcuentas_concepto_contable WHERE id > 2 AND estado = 'S' ORDER BY id"));
    }

    public function test_quitar_los_dos_no_deja_una_fila_vacia(): void
    {
        $con = $this->catalogo();

        $this->assertTrue($this->guardar(['cuenta' => '2.1.1.01', 'general' => '', 'nomina' => '']));
        $this->assertSame([['2.1.1.01', 'N'], ['2.1.3.01.01-7', 'S']], $this->filas($con, 'SELECT cuenta_p, estado FROM ccpetcuentas_concepto_contable ORDER BY id'));
    }

    public function test_no_acepta_conceptos_de_otro_tipo(): void
    {
        $this->catalogo();

        $this->assertRechaza('La cuenta 2.1 no lleva conceptos contables.', 'filas', fn () => $this->guardar(['cuenta' => '2.1', 'general' => '01', 'nomina' => '']));
        $this->assertRechaza('Cuenta 2.1.3.01: el concepto 01 no existe entre los suyos.', 'filas', fn () => $this->guardar(['cuenta' => '2.1.3.01', 'general' => '01', 'nomina' => '']));
        $this->assertRechaza('Cuenta 2.1.1.02: el concepto 01 no existe entre los suyos.', 'filas', fn () => $this->guardar(['cuenta' => '2.1.1.02', 'general' => '01', 'nomina' => '']));
    }

    private function catalogo(): mysqli
    {
        return $this->programacionDatabase(
            "INSERT INTO cuentasccpet (codigo, nombre, version, tipo, codigo_auxiliar, nombre_auxiliar) VALUES ('2.1', 'VIEJA', 1, 'A', NULL, NULL), ('2.1', 'FUNCIONAMIENTO', 2, 'A', NULL, NULL), ('2.1.1.01', 'PERMANENTE', 2, 'C', '', ''), ('2.1.1.02', 'TEMPORAL', 2, 'C', NULL, NULL), ('2.1.3.01', 'TRANSFERENCIAS', 2, 'C', NULL, NULL), ('2.1.3.01.01', 'SALUD', 2, 'C', '7', 'RURAL'), ('2.1.20', 'OTRA', 2, 'C', NULL, NULL)",
            "INSERT INTO conceptoscontables VALUES ('01', 'SUELDOS', '2', 'F', 'N', 0), ('02', 'PRIMAS', '2', 'F', 'N', 0), ('05', 'SALUD', '3', 'F3', 'N', 0), ('09', 'EN TRANSITO', '5', 'CT', 'N', 0)",
            "INSERT INTO ccpetcuentas_concepto_contable VALUES (1, '2.1.1.01', '01', '02', 'F', '2026-01-01', 'S'), (2, '2.1.3.01.01-7', '05', 'null', 'F3', '2026-01-01', 'S')",
        );
    }

    /**
     * @param  array<string, string>  ...$filas
     */
    private function guardar(array ...$filas): bool
    {
        return $this->ccpet()->guardar(['filas' => json_encode($filas)], $this->auditoria());
    }

    private function ccpet(): ConceptosCcpet
    {
        return new ConceptosCcpet($this->throwawayConnection());
    }
}
