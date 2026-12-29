<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\PeriodoPago;

use Modules\GestionHumana\Catalogo\InvalidParametroNomina;
use Modules\GestionHumana\PeriodoPago\PeriodoPago;
use Modules\GestionHumana\PeriodoPago\PeriodoPagoRecorder;
use Modules\GestionHumana\PeriodoPago\PeriodoPagoRepository;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\GestionHumana\Catalogo\CatalogoNominaTables;

final class PeriodoPagoTest extends TestCase
{
    use CatalogoNominaTables;

    public function test_crea_y_edita_con_su_auditoria(): void
    {
        $con = $this->periodosDatabase();

        $this->assertSame(3, $this->guardar(0, ['nombre' => 'DECADAL', 'dias' => '10']));
        $this->assertTrue($this->guardar(3, ['nombre' => 'SEMANAL', 'dias' => '7']));
        $this->assertFalse($this->guardar(3, ['nombre' => 'SEMANAL', 'dias' => '7']));

        $this->assertSame([['3', 'SEMANAL', '7', '', 'S']], $con->query('SELECT * FROM humperiodos WHERE id_periodo = 3')->fetch_all());
        $this->assertSame(
            ['crear 3', 'Código|3', 'Nombre|DECADAL', 'Días|10', 'editar 3', 'Periodos de pago|3 - DECADAL', 'Nombre|DECADAL → SEMANAL', 'Días|10 → 7'],
            $this->auditado($con),
        );
    }

    public function test_no_se_inactiva_el_de_un_contrato_vigente(): void
    {
        $con = $this->periodosDatabase();
        $recorder = new PeriodoPagoRecorder($this->throwawayConnection());

        $recorder->cambiarEstado(2, false, $this->auditoria());
        $this->assertSame([['2']], $con->query("SELECT id_periodo FROM humperiodos WHERE estado = 'N'")->fetch_all());

        $this->expectExceptionMessage('No se puede inactivar: está en uso en 1 contrato vigente.');
        $recorder->cambiarEstado(1, false, $this->auditoria());
    }

    public function test_busca_por_dias_o_nombre_y_da_los_vecinos(): void
    {
        $this->periodosDatabase();
        $periodos = new PeriodoPagoRepository($this->throwawayConnection());

        $this->assertSame([['id' => 2, 'nombre' => 'QUINCENAL', 'dias' => '15', 'estado' => 'S']], $periodos->buscar('quin', 'S'));
        $this->assertSame([1], array_column($periodos->buscar('30'), 'id'));
        $this->assertSame(['anterior' => 1, 'siguiente' => 0], $periodos->vecinos(2));
    }

    /**
     * @param  array<string, string>  $entrada
     */
    #[DataProvider('rechazados')]
    public function test_lo_que_no_se_puede_guardar(array $entrada, string $campo): void
    {
        $con = $this->periodosDatabase();

        try {
            $this->guardar(0, $entrada);
            $this->fail('Se guardó.');
        } catch (InvalidParametroNomina $error) {
            $this->assertSame($campo, $error->campo);
        }
        $this->assertSame([], $this->auditado($con));
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function rechazados(): array
    {
        return [
            'sin nombre' => [['dias' => '10'], 'nombre'],
            'repetido' => [['nombre' => 'mensual', 'dias' => '10'], 'nombre'],
            'cero días' => [['nombre' => 'DIARIO', 'dias' => '0'], 'dias'],
            'días con decimales' => [['nombre' => 'DIARIO', 'dias' => '1.5'], 'dias'],
            'más de 30 días' => [['nombre' => 'BIMESTRAL', 'dias' => '60'], 'dias'],
        ];
    }

    private function periodosDatabase(): mysqli
    {
        $con = $this->catalogoDatabase();
        $con->query('CREATE TABLE humperiodos (id_periodo INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(30) NOT NULL, dias TINYINT NOT NULL, vigencia VARCHAR(4) NOT NULL, estado VARCHAR(1) NOT NULL) ENGINE=InnoDB');
        $con->query("INSERT INTO humperiodos VALUES (1, 'MENSUAL', 30, '', 'S'), (2, 'QUINCENAL', 15, '', 'S')");
        $con->query('CREATE TABLE hum_contratos (id INT NOT NULL PRIMARY KEY, periodo INT NOT NULL, estado VARCHAR(20) NOT NULL)');
        $con->query("INSERT INTO hum_contratos VALUES (1, 1, 'APROBADO'), (2, 1, 'TERMINADO'), (3, 2, 'TERMINADO')");

        return $con;
    }

    /**
     * @param  array<string, string>  $entrada
     */
    private function guardar(int $id, array $entrada): int|bool
    {
        $recorder = new PeriodoPagoRecorder($this->throwawayConnection());
        $periodo = PeriodoPago::fromInput($entrada);

        return $id === 0 ? $recorder->crear($periodo, $this->auditoria()) : $recorder->editar($id, $periodo, $this->auditoria());
    }
}
