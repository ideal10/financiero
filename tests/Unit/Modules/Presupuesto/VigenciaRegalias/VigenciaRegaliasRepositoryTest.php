<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\VigenciaRegalias;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\Presupuesto\VigenciaRegalias\InvalidVigenciaRegalias;
use Modules\Presupuesto\VigenciaRegalias\VigenciaRegalias;
use Modules\Presupuesto\VigenciaRegalias\VigenciaRegaliasRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

/**
 * Datos: 2017 - 2018 inactiva y 2019 - 2020 activa, y la vigencia del plan de
 * desarrollo 2020 - 2023, de otro dominio, que nunca debe cambiar.
 */
final class VigenciaRegaliasRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    private Connection $db;

    protected function setUp(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $this->db->statement('CREATE TABLE dominios (valor_inicial VARCHAR(20), valor_final VARCHAR(20), descripcion_valor VARCHAR(100), nombre_dominio VARCHAR(100) NOT NULL, tipo VARCHAR(10), descripcion_dominio VARCHAR(200))');
        $this->db->statement("CREATE TABLE auditoria (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY, modulo_id INT NOT NULL, opcion_id INT NOT NULL, usuario_id INT NOT NULL,
            accion ENUM('crear','editar') DEFAULT NULL, ip VARCHAR(100) NOT NULL, nombre_funcion VARCHAR(300) DEFAULT NULL, fecha DATETIME NOT NULL, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL)");
        $this->guardar('2019', '2020', 'S');
        $this->guardar('2017', '2018', 'N');
        $this->guardar('2020', '2023', 'S', 'VIGENCIA_PD');
    }

    protected function assertPostConditions(): void
    {
        $this->assertSame('S', $this->db->table('dominios')->where('nombre_dominio', 'VIGENCIA_PD')->value('tipo'));
    }

    private function guardar(string $inicial, string $final, string $tipo, string $dominio = 'VIGENCIA_RG'): void
    {
        $this->db->table('dominios')->insert(['valor_inicial' => $inicial, 'valor_final' => $final, 'tipo' => $tipo, 'nombre_dominio' => $dominio]);
    }

    private function repositorio(): VigenciaRegaliasRepository
    {
        return new VigenciaRegaliasRepository($this->db);
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(13, 905, 7, '10.0.0.1', '2026-12-22 10:00:00');
    }

    private function crear(string $inicial): void
    {
        $this->repositorio()->crear(VigenciaRegalias::bienio($inicial), self::auditoria(), 'Vigencia de regalías: crear');
    }

    private function activar(string $inicial, string $final): bool
    {
        return $this->repositorio()->activar($inicial, $final, self::auditoria(), 'Vigencia de regalías: activar');
    }

    /**
     * @return array<string, bool>
     */
    private function estados(): array
    {
        $estados = [];
        foreach ($this->repositorio()->todas() as $vigencia) {
            $estados[$vigencia->nombre()] = $vigencia->activa;
        }

        return $estados;
    }

    public function test_crear_deja_activa_solo_la_nueva_y_deja_auditoria(): void
    {
        $this->crear('2021');

        $this->assertSame(['2017 - 2018' => false, '2019 - 2020' => false, '2021 - 2022' => true], $this->estados());
        $fila = $this->db->table('dominios')->where('valor_inicial', '2021')->sole();
        $this->assertSame(['VIGENCIAS', 'VIGENCIAS REGALIAS'], [$fila->descripcion_valor, $fila->descripcion_dominio]);
        $auditoria = $this->db->table('auditoria')->sole();
        $this->assertSame(['crear', '2021 - 2022', 7], [$auditoria->accion, $auditoria->consecutivo, (int) $auditoria->usuario_id]);
        $this->assertStringContainsString('2019 - 2020', $auditoria->detalle);
    }

    /** También si una encierra a la otra o comparten un solo año. */
    public function test_no_crea_una_que_se_cruza(): void
    {
        $this->guardar('2024', '2025', 'N');
        $this->guardar('2030', '2036', 'N');
        foreach (['2019', '2025', '2023', '2033'] as $inicial) {
            try {
                $this->crear($inicial);
                $this->fail("Se esperaba un error con {$inicial}.");
            } catch (InvalidVigenciaRegalias $error) {
                $this->assertStringContainsString('se cruza', $error->getMessage());
            }
        }
        $this->assertTrue($this->estados()['2019 - 2020']);
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    /** La legacy dejaba sin estado a la que compartía un solo año con la elegida. */
    public function test_activar_deja_inactivas_todas_las_demas(): void
    {
        $this->guardar('2018', '2021', 'S');

        $this->assertTrue($this->activar('2017', '2018'));

        $this->assertSame(['2017 - 2018' => true, '2018 - 2021' => false, '2019 - 2020' => false], $this->estados());
        $this->assertSame(0, $this->db->table('dominios')->whereNull('tipo')->count());
        $auditoria = $this->db->table('auditoria')->sole();
        $this->assertSame(['editar', '2017 - 2018'], [$auditoria->accion, $auditoria->consecutivo]);
        $this->assertStringContainsString('2018 - 2021, 2019 - 2020', $auditoria->detalle);
    }

    public function test_activar_la_activa_no_escribe(): void
    {
        $this->assertFalse($this->activar('2019', '2020'));
        $this->assertSame(0, $this->db->table('auditoria')->count());
    }

    public function test_no_activa_una_que_no_existe_ni_la_de_otro_dominio(): void
    {
        foreach ([['2021', '2022'], ['2020', '2023'], ['', '']] as [$inicial, $final]) {
            try {
                $this->activar($inicial, $final);
                $this->fail('Se esperaba un error.');
            } catch (InvalidVigenciaRegalias) {
                $this->assertTrue($this->estados()['2019 - 2020']);
            }
        }
    }
}
