<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\ListaNomina;

use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\ListaNomina\ElementoLista;
use Modules\GestionHumana\ListaNomina\ListaNomina;
use Modules\GestionHumana\ListaNomina\ListaNominaRecorder;
use Modules\GestionHumana\ListaNomina\ListaNominaRepository;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Catalogo\CatalogoNominaTables;

final class ListaNominaTest extends TestCase
{
    use CatalogoNominaTables;

    public function test_crea_y_edita_las_horas_con_su_auditoria(): void
    {
        $con = $this->listasDatabase();

        $this->assertSame(3, $this->guardar(ListaNomina::HorasMensuales, 0, ['numero' => '180']));
        $this->assertTrue($this->guardar(ListaNomina::HorasMensuales, 3, ['numero' => '184']));
        $this->assertFalse($this->guardar(ListaNomina::HorasMensuales, 3, ['numero' => '184']));

        $this->assertSame([['3', '184', 'S']], $con->query('SELECT id, valor, estado FROM hum_horas_mesuales WHERE id = 3')->fetch_all());
        $this->assertSame(['crear 3', 'Código|3', 'Horas al mes|180', 'editar 3', 'Horas mensuales|3 - 180', 'Horas al mes|180 → 184'], $this->auditado($con));
    }

    public function test_crea_y_edita_un_periodo(): void
    {
        $con = $this->listasDatabase();

        $this->assertSame(3, $this->guardar(ListaNomina::Periodos, 0, ['nombre' => 'DECADAL', 'numero' => '10']));
        $this->assertTrue($this->guardar(ListaNomina::Periodos, 3, ['nombre' => 'SEMANAL', 'numero' => '7']));

        $this->assertSame([['3', 'SEMANAL', '7', '', 'S']], $con->query('SELECT * FROM humperiodos WHERE id_periodo = 3')->fetch_all());
        $this->assertSame(['Periodos de pago|3 - DECADAL', 'Nombre|DECADAL → SEMANAL', 'Días|10 → 7'], array_slice($this->auditado($con), -3));
    }

    public function test_no_se_inactiva_lo_que_esta_en_uso(): void
    {
        $con = $this->listasDatabase();
        foreach (ListaNomina::cases() as $lista) {
            $recorder = new ListaNominaRecorder($this->throwawayConnection(), $lista);
            $recorder->cambiarEstado(2, false, $this->auditoria());
            $this->assertSame([['2']], $con->query("SELECT {$lista->clave()} FROM {$lista->value} WHERE estado = 'N'")->fetch_all());
            try {
                $recorder->cambiarEstado(1, false, $this->auditoria());
                $this->fail('Se inactivó.');
            } catch (InvalidParametroNomina $error) {
                $this->assertStringContainsString($lista === ListaNomina::Periodos ? '1 contrato vigente' : 'Parámetros de nómina', $error->getMessage());
            }
        }
    }

    public function test_busca_por_numero_o_nombre_y_da_los_vecinos(): void
    {
        $this->listasDatabase();
        $periodos = new ListaNominaRepository($this->throwawayConnection(), ListaNomina::Periodos);

        $this->assertSame([['id' => 2, 'nombre' => 'QUINCENAL', 'numero' => '15', 'estado' => 'S']], $periodos->buscar('quin', 'S'));
        $this->assertSame([1], array_column($periodos->buscar('30'), 'id'));
        $this->assertSame(['anterior' => 1, 'siguiente' => 0], $periodos->vecinos(2));
    }

    /**
     * @param  array<string, string>  $entrada
     */
    #[DataProvider('rechazados')]
    public function test_lo_que_no_se_puede_guardar(ListaNomina $lista, array $entrada, string $campo): void
    {
        $con = $this->listasDatabase();

        try {
            $this->guardar($lista, 0, $entrada);
            $this->fail('Se guardó.');
        } catch (InvalidParametroNomina $error) {
            $this->assertSame($campo, $error->campo);
        }
        $this->assertSame([], $this->auditado($con));
    }

    /**
     * @return array<string, array{ListaNomina, array<string, string>, string}>
     */
    public static function rechazados(): array
    {
        return [
            'horas en cero' => [ListaNomina::HorasMensuales, ['numero' => '0'], 'numero'],
            'más de 240 horas' => [ListaNomina::HorasMensuales, ['numero' => '241'], 'numero'],
            'horas con decimales' => [ListaNomina::HorasMensuales, ['numero' => '19.5'], 'numero'],
            'horas repetidas' => [ListaNomina::HorasMensuales, ['numero' => '190'], 'numero'],
            'periodo sin nombre' => [ListaNomina::Periodos, ['numero' => '10'], 'nombre'],
            'periodo repetido' => [ListaNomina::Periodos, ['nombre' => 'mensual', 'numero' => '10'], 'nombre'],
            'más de 30 días' => [ListaNomina::Periodos, ['nombre' => 'BIMESTRAL', 'numero' => '60'], 'numero'],
        ];
    }

    private function listasDatabase(): mysqli
    {
        $con = $this->catalogoDatabase();
        $con->query('ALTER TABLE hum_horas_mesuales MODIFY id INT NOT NULL AUTO_INCREMENT');
        $con->query('CREATE TABLE humperiodos (id_periodo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(30) NOT NULL, dias TINYINT NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB');
        $con->query("INSERT INTO humperiodos VALUES (1, 'MENSUAL', 30, '', 'S'), (2, 'QUINCENAL', 15, '', 'S')");
        $con->query('CREATE TABLE hum_contratos (id INT NOT NULL PRIMARY KEY, periodo INT NOT NULL, estado VARCHAR(20) NOT NULL)');
        $con->query("INSERT INTO hum_contratos VALUES (1, 1, 'APROBADO'), (2, 1, 'TERMINADO'), (3, 2, 'TERMINADO')");

        return $con;
    }

    /**
     * @param  array<string, string>  $entrada
     */
    private function guardar(ListaNomina $lista, int $id, array $entrada): int|bool
    {
        $recorder = new ListaNominaRecorder($this->throwawayConnection(), $lista);
        $elemento = ElementoLista::fromInput($lista, $entrada);

        return $id === 0 ? $recorder->crear($elemento, $this->auditoria()) : $recorder->editar($id, $elemento, $this->auditoria());
    }
}
