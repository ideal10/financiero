<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use DateTimeImmutable;
use Modules\GestionHumana\Contrato\ContratoEncontrado;
use Modules\GestionHumana\Contrato\ContratoFinder;
use Modules\GestionHumana\Contrato\ContratoSearch;
use Modules\GestionHumana\Contrato\ContratosSpreadsheet;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class ContratoFinderTest extends TestCase
{
    use ThrowawayDatabase;

    private ContratoFinder $contratos;

    protected function setUp(): void
    {
        $con = $this->throwawayDatabase();
        foreach ([
            "CREATE TABLE hum_contratos (id INT PRIMARY KEY, tercero VARCHAR(20), tipo TINYINT, tipo_vinculacion VARCHAR(20) NOT NULL DEFAULT '', periodo INT, fecha_inicial VARCHAR(20), fecha_final VARCHAR(20), cargo_id INT, estado VARCHAR(20))",
            'CREATE TABLE hum_contratos_novedades (id INT PRIMARY KEY, contrato_id INT, tipo INT, fecha_retiro DATE NULL)',
            'CREATE TABLE hum_contratos_renovacion (id INT PRIMARY KEY, novedad_id INT, tipo TINYINT, periodo INT, fecha_final VARCHAR(20), cargo_id INT)',
            'CREATE TABLE planaccargos (codcargo INT PRIMARY KEY, nombrecargo VARCHAR(100), clasificacion INT)',
            'CREATE TABLE '.NivelSalarialRepository::VALORES.' (nivel_id INT, vigencia INT, valor DOUBLE)',
            'CREATE TABLE humperiodos (id_periodo INT PRIMARY KEY, nombre VARCHAR(50))',
            'CREATE TABLE terceros (cedulanit VARCHAR(30) PRIMARY KEY, persona VARCHAR(1), nombre1 VARCHAR(100), nombre2 VARCHAR(100), apellido1 VARCHAR(100), apellido2 VARCHAR(100), razonsocial VARCHAR(200))',
            "INSERT INTO terceros VALUES ('10', '2', 'ANA', '', 'RUIZ', '', ''), ('20', '2', 'LUIS', '', 'PAZ', '', '')",
            "INSERT INTO planaccargos VALUES (1, 'Auxiliar', 1), (2, 'Profesional', 2)",
            'INSERT INTO '.NivelSalarialRepository::VALORES.' VALUES (1, 2025, 90), (1, 2026, 100), (2, 2026, 200)',
            "INSERT INTO humperiodos VALUES (1, 'MENSUAL'), (2, 'QUINCENAL')",
            // 1: dos renovaciones; 2: terminado con fecha; 3: indefinido con una terminación vieja escrita; 4: el tercero ya no existe.
            "INSERT INTO hum_contratos VALUES (1, '10', 2, 'trabajador_oficial', 1, '2024-01-01 00:00:00', '2025-01-01 00:00:00', 1, 'RENOVADO'), (2, '20', 1, '', 1, '2025-02-01 00:00:00', '0000-00-00 00:00:00', 1, 'TERMINADO'),
                (3, '20', 1, 'trabajador_oficial', 1, '2026-03-01 00:00:00', '2026-06-01 00:00:00', 2, 'ACTIVO'), (4, '99', 1, '', 1, '2026-04-01 00:00:00', '0000-00-00 00:00:00', 1, 'ACTIVO')",
            "INSERT INTO hum_contratos_novedades VALUES (1, 1, 1, NULL), (2, 1, 1, NULL), (3, 2, 2, '2026-01-15')",
            "INSERT INTO hum_contratos_renovacion VALUES (1, 1, 2, 1, '2026-01-01', 1), (2, 2, 2, 2, '2026-07-01', 2)",
        ] as $sql) {
            $con->query($sql);
        }
        $this->contratos = new ContratoFinder($this->throwawayConnection());
    }

    public function test_uno_renovado_sale_con_la_ultima_renovacion_y_su_primer_ingreso(): void
    {
        $contrato = $this->buscar(['numero' => '1'])['contratos'][0];

        $this->assertSame(['Profesional', 200.0, 'QUINCENAL', '2024-01-01', '2026-07-01', 'Vence en 16 días'], [$contrato->cargo, $contrato->salario, $contrato->periodo, $contrato->ingreso, $contrato->termina(), $contrato->plazo()]);
    }

    public function test_muestra_el_retiro_y_no_la_terminacion_de_un_indefinido(): void
    {
        $filas = array_map(static fn (ContratoEncontrado $contrato): array => $contrato->fila(), $this->buscar([])['contratos']);

        $this->assertSame([4, 3, 2, 1], array_column($filas, 'id'));
        $this->assertSame([null, null, '2026-01-15', '2026-07-01'], array_column($filas, 'termina'));
        $this->assertSame(['', 'LUIS PAZ', 'LUIS PAZ', 'ANA RUIZ'], array_column($filas, 'nombre'));
    }

    public function test_cuenta_los_estados_con_los_filtros_y_los_avisos_sin_ellos(): void
    {
        $busqueda = $this->buscar(['texto' => 'paz', 'estado' => 'ACTIVO']);

        $this->assertSame(1, $busqueda['total']);
        $this->assertEquals(['ACTIVO' => ['count' => 1], 'TERMINADO' => ['count' => 1]], $busqueda['estados']);
        $this->assertSame(['por_clasificar' => 1, 'sin_retiro' => 0, 'por_vencer' => 1], $busqueda['avisos']);
        $this->assertSame([['codigo' => 1, 'nombre' => 'Auxiliar'], ['codigo' => 2, 'nombre' => 'Profesional']], $busqueda['cargos']);
    }

    public function test_pagina_y_el_excel_los_trae_todos(): void
    {
        $pagina = $this->buscar(['por_pagina' => '3', 'pagina' => '2']);
        $this->assertSame([[1], 4, 2], [array_column($pagina['contratos'], 'id'), $pagina['total'], $pagina['paginas']]);

        $todos = $this->buscar(['por_pagina' => ''])['contratos'];
        $this->assertCount(4, $todos);
        $hoja = (new ContratosSpreadsheet(new \App\Pdf\Issuer('ENTIDAD', '1'), 'Sin filtros', $todos, '15/06/2026'))->build()->getActiveSheet();
        $this->assertStringContainsString('ANA RUIZ', (string) json_encode($hoja->toArray()));
    }

    /** @return array<string, mixed> */
    private function buscar(array $input): array
    {
        return $this->contratos->buscar(ContratoSearch::fromInput($input + ['por_pagina' => '25']), new DateTimeImmutable('2026-06-15 10:00'));
    }
}
