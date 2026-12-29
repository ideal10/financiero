<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\NivelSalarial;

use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\NivelSalarial\NivelSalarial;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRecorder;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Catalogo\CatalogoNominaTables;
use Tests\Unit\RunsMigration;

final class NivelSalarialTest extends TestCase
{
    use CatalogoNominaTables;
    use RunsMigration;

    public function test_la_migracion_deja_el_salario_de_hoy_en_2026_y_no_pisa_lo_registrado(): void
    {
        $con = $this->nivelesDatabase();
        $con->query('UPDATE hum_nivel_salarial_valores SET valor = 9 WHERE nivel_id = 1');

        $this->migrate($con, '2026_12_29_000148_create_hum_nivel_salarial_valores');

        $this->assertSame([['1', '2026', '9'], ['2', '2026', '2040795.5']], $con->query('SELECT * FROM hum_nivel_salarial_valores ORDER BY nivel_id')->fetch_all());
    }

    public function test_registrar_el_salario_de_2027_no_cambia_el_de_2026(): void
    {
        $con = $this->nivelesDatabase();

        $this->assertTrue($this->recorder()->editar(2, $this->nivel('SECRETARIO', ['2026' => '2040795.5', '2027' => '2200000']), $this->auditoria()));

        $this->assertSame(['2040795.5', '2200000'], [$this->salario($con, 2026), $this->salario($con, 2027)]);
        $this->assertSame(['editar 2', 'Nivel|2 - SECRETARIO', 'Salario 2027|(vacío) → 2,200,000.00'], $this->auditado($con));
    }

    /** El año sin salario usa el último anterior; antes del primero, el primero. */
    public function test_un_salario_rige_hasta_el_anio_en_que_hay_otro(): void
    {
        $con = $this->nivelesDatabase();
        $this->recorder()->editar(2, $this->nivel('SECRETARIO', ['2024' => '100', '2026' => '300', '2030' => '700']), $this->auditoria());

        $this->assertSame(
            ['100', '100', '100', '300', '300', '300', '700', '700'],
            array_map(fn (int $vigencia): string => $this->salario($con, $vigencia), [2020, 2024, 2025, 2026, 2027, 2029, 2030, 2031]),
        );
        $fila = $this->repository()->buscar(2029, 'secret')[0];
        $this->assertSame([2, 300.0, 2026], [$fila['id'], $fila['valor'], $fila['desde']]);
    }

    public function test_crear_guarda_los_anios_en_orden_y_audita_todo(): void
    {
        $con = $this->nivelesDatabase();

        $this->assertSame(3, $this->recorder()->crear($this->nivel(' TECNICO   II ', ['2027' => '500', '2026' => '400']), $this->auditoria()));

        $this->assertSame([2026 => 400.0, 2027 => 500.0], $this->repository()->encontrar(3)?->valores);
        $this->assertSame(['crear 3', 'Código|3', 'Nombre|TECNICO II', 'Salario 2026|400.00', 'Salario 2027|500.00'], $this->auditado($con));
    }

    public function test_guardar_sin_cambios_no_escribe_ni_audita(): void
    {
        $con = $this->nivelesDatabase();

        $this->assertFalse($this->recorder()->editar(2, $this->nivel('SECRETARIO', ['2026' => '2040795.5']), $this->auditoria()));
        $this->assertSame([], $this->auditado($con));
    }

    public function test_no_se_inactiva_el_que_tiene_cargos_activos(): void
    {
        $con = $this->nivelesDatabase();
        $this->recorder()->cambiarEstado(1, false, $this->auditoria());
        $this->assertSame([['1']], $con->query("SELECT id_nivel FROM humnivelsalarial WHERE estado = 'N'")->fetch_all());

        $this->expectExceptionObject(new InvalidParametroNomina('No se puede inactivar: lo tienen estos cargos activos: AUXILIAR.'));
        $this->recorder()->cambiarEstado(2, false, $this->auditoria());
    }

    /**
     * @param  array<string, string>  $valores
     */
    #[DataProvider('rechazados')]
    public function test_lo_que_no_se_puede_guardar(string $nombre, array $valores, string $campo): void
    {
        $con = $this->nivelesDatabase();

        try {
            $this->recorder()->crear($this->nivel($nombre, $valores), $this->auditoria());
            $this->fail('Se guardó.');
        } catch (InvalidParametroNomina $error) {
            $this->assertSame($campo, $error->campo);
        }
        $this->assertSame([['2']], $con->query('SELECT COUNT(*) FROM humnivelsalarial')->fetch_all());
        $this->assertSame([], $this->auditado($con));
    }

    /**
     * @return array<string, array{string, array<string, string>, string}>
     */
    public static function rechazados(): array
    {
        return [
            'sin nombre' => [' ', ['2026' => '1'], 'nombre'],
            'nombre largo' => [str_repeat('A', 101), ['2026' => '1'], 'nombre'],
            'nombre repetido' => ['SECRETARIO', ['2026' => '1'], 'nombre'],
            'sin años' => ['NUEVO', [], 'valores'],
            'año corto' => ['NUEVO', ['26' => '1'], 'valores'],
            'salario en cero' => ['NUEVO', ['2026' => '0'], 'valores'],
            'salario con letras' => ['NUEVO', ['2026' => '1e9'], 'valores'],
        ];
    }

    public function test_un_anio_repetido_no_se_puede_guardar(): void
    {
        $this->expectExceptionObject(new InvalidParametroNomina('El año 2026 está repetido.', 'valores'));

        NivelSalarial::fromInput(['nombre' => 'NUEVO', 'valores' => json_encode([['vigencia' => '2026', 'valor' => 1], ['vigencia' => '2026', 'valor' => 2]])]);
    }

    private function nivelesDatabase(): mysqli
    {
        $con = $this->catalogoDatabase();
        $con->query('CREATE TABLE humnivelsalarial (id_nivel MEDIUMINT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100) NOT NULL, valor DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB CHARSET=latin1');
        $con->query("INSERT INTO humnivelsalarial VALUES (1, 'ALCALDE', 5000000, 'S'), (2, 'SECRETARIO', 2040795.5, 'S')");
        $con->query('CREATE TABLE planaccargos (codcargo INT NOT NULL PRIMARY KEY, nombrecargo VARCHAR(200) NOT NULL, clasificacion INT NOT NULL, estado VARCHAR(1) NOT NULL)');
        $con->query("INSERT INTO planaccargos VALUES (10, 'AUXILIAR', 2, 'S'), (11, 'ALCALDE', 1, 'N')");
        $this->migrate($con, '2026_12_29_000148_create_hum_nivel_salarial_valores');

        return $con;
    }

    /**
     * @param  array<int|string, string>  $valores  vigencia => salario
     */
    private function nivel(string $nombre, array $valores): NivelSalarial
    {
        $lineas = array_map(static fn (int|string $vigencia, string $valor): array => ['vigencia' => (string) $vigencia, 'valor' => $valor], array_keys($valores), $valores);

        return NivelSalarial::fromInput(['nombre' => $nombre, 'valores' => json_encode($lineas)]);
    }

    /** Como lo leen las consultas de los contratos. */
    private function salario(mysqli $con, int $vigencia): string
    {
        return $con->query('SELECT '.NivelSalarialRepository::valorSql($vigencia).' FROM humnivelsalarial s WHERE s.id_nivel = 2')->fetch_row()[0];
    }

    private function repository(): NivelSalarialRepository
    {
        return new NivelSalarialRepository($this->throwawayConnection());
    }

    private function recorder(): NivelSalarialRecorder
    {
        return new NivelSalarialRecorder($this->throwawayConnection());
    }
}
