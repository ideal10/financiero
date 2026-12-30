<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Certificado;

use Modules\GestionHumana\Certificado\CertificadoRepository;
use Modules\GestionHumana\Certificado\InvalidCertificado;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

final class CertificadoRepositoryTest extends TestCase
{
    use RunsMigration;
    use ThrowawayDatabase;

    private const string HOY = '2026-12-30';

    private mysqli $base;

    private CertificadoRepository $certificados;

    protected function setUp(): void
    {
        $con = $this->base = $this->throwawayDatabase();
        $con->query('CREATE TABLE hum_contratos (id INT PRIMARY KEY, tercero VARCHAR(50), tipo INT, tipo_vinculacion VARCHAR(20), fecha_inicial DATETIME, cargo_id INT, estado VARCHAR(20))');
        $con->query("INSERT INTO hum_contratos VALUES
            (1, '123', 1, 'empleado_publico', '2024-01-02', 9, 'ACTIVO'), (2, '123', 1, '', '2024-01-02', 9, 'ACTIVO'), (3, '123', 1, 'pensionado', '2024-01-02', 9, 'ACTIVO'),
            (4, '123', 1, 'empleado_publico', '2024-01-02', 9, 'TERMINADO'), (5, '123', 1, 'empleado_publico', '2024-01-02', 9, 'TERMINADO'), (6, '123', 1, 'empleado_publico', '2027-01-02', 9, 'ACTIVO'),
            (7, '123', 1, 'trabajador_oficial', '2024-01-02', 9, 'RENOVADO'), (8, '999', 1, 'empleado_publico', '2024-01-02', 9, 'ACTIVO'), (9, '123', 1, 'empleado_publico', '2024-01-02', 9, 'TERMINADO')");
        $con->query('CREATE TABLE hum_contratos_novedades (id INT PRIMARY KEY, contrato_id INT, tipo INT, motivo_id INT, fecha_retiro DATE NULL)');
        $con->query("INSERT INTO hum_contratos_novedades VALUES (1, 4, 2, 1, '2025-06-30'), (2, 5, 2, 1, NULL), (3, 7, 1, 0, NULL), (4, 9, 2, 1, '2027-01-31')");
        $con->query('CREATE TABLE hum_contratos_renovacion (id INT PRIMARY KEY, novedad_id INT, tipo INT, cargo_id INT, fecha_inicial DATETIME)');
        $con->query("INSERT INTO hum_contratos_renovacion VALUES (1, 3, 2, 10, '2025-01-02')");
        $con->query('CREATE TABLE planaccargos (codcargo INT PRIMARY KEY, nombrecargo VARCHAR(100), dependencia INT, clasificacion INT)');
        $con->query("INSERT INTO planaccargos VALUES (9, 'Secretaria', 1, 3), (10, 'Operario', 1, 3)");
        $con->query('CREATE TABLE planacareas (codarea INT PRIMARY KEY, nombrearea VARCHAR(100))');
        $con->query("INSERT INTO planacareas VALUES (1, 'DESPACHO')");
        $con->query('CREATE TABLE hum_nivel_salarial_valores (nivel_id INT, vigencia INT, valor DECIMAL(18,2))');
        $con->query('INSERT INTO hum_nivel_salarial_valores VALUES (3, 2025, 2000000), (3, 2026, 2200000)');
        $con->query('CREATE TABLE terceros (cedulanit VARCHAR(50), tipodoc INT, persona INT, nombre1 VARCHAR(50), nombre2 VARCHAR(50), apellido1 VARCHAR(50), apellido2 VARCHAR(50), razonsocial VARCHAR(50))');
        $con->query("INSERT INTO terceros VALUES ('123', 13, 2, 'ANA', '', 'PEREZ', '', '')");
        $con->query('CREATE TABLE adm_firma (id INT AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(200), modulo_id INT, estado INT, fecha DATE, llave VARCHAR(80))');
        $con->query('CREATE TABLE hum_normas (id INT AUTO_INCREMENT PRIMARY KEY, concepto VARCHAR(40), vigencia INT, norma VARCHAR(200), articulo VARCHAR(200), enlace VARCHAR(500), dice TEXT)');

        $this->certificados = new CertificadoRepository($this->throwawayConnection());
        $this->assertFalse($this->certificados->actualizada());
        $this->migrate($con, '2026_12_30_000174_create_hum_certificados_laborales');
        $this->assertTrue($this->certificados->actualizada());
    }

    public function test_toma_los_datos_del_contrato_y_el_salario_de_este_anio(): void
    {
        $certificado = $this->certificados->preparar(1, self::HOY);

        $this->assertSame(['ANA PEREZ', 'cédula de ciudadanía 123', 'Secretaria', 'DESPACHO', '2024-01-02', null, 2_200_000.0], [
            $certificado->nombre, $certificado->identificacion, $certificado->cargo, $certificado->dependencia, $certificado->ingreso, $certificado->retiro, $certificado->salario,
        ]);
    }

    public function test_el_salario_de_un_retirado_es_el_del_anio_en_que_se_fue(): void
    {
        $certificado = $this->certificados->preparar(4, self::HOY);

        $this->assertSame(['2025-06-30', 2_000_000.0], [$certificado->retiro, $certificado->salario]);
    }

    public function test_quien_se_retira_despues_sigue_vinculado(): void
    {
        $this->assertNull($this->certificados->preparar(9, self::HOY)->retiro);
    }

    public function test_un_renovado_lleva_el_cargo_y_el_contrato_de_la_renovacion(): void
    {
        $parrafos = $this->certificados->preparar(7, self::HOY)->parrafos();

        $this->assertStringContainsString('desde el 2 de enero de 2024, como trabajador oficial, con contrato de trabajo a término fijo', $parrafos[0]);
        $this->assertStringContainsString('Operario', $parrafos[1]);
    }

    #[DataProvider('incompletos')]
    public function test_dice_que_falta(int $contrato, string $mensaje): void
    {
        $this->expectException(InvalidCertificado::class);
        $this->expectExceptionMessage($mensaje);
        $this->certificados->preparar($contrato, self::HOY);
    }

    /** @return iterable<string, array{int, string}> */
    public static function incompletos(): iterable
    {
        yield 'por definir' => [2, 'tipo de vinculación'];
        yield 'pensionado' => [3, 'pensionado'];
        yield 'retiro sin fecha' => [5, 'fecha de retiro'];
        yield 'no ha ingresado' => [6, 'todavía no ha llegado'];
        yield 'sin tercero' => [8, 'tercero'];
        yield 'no existe' => [99, 'no existe'];
    }

    public function test_lo_expedido_no_cambia_con_el_contrato(): void
    {
        $expedido = $this->certificados->expedir($this->certificados->preparar(1, self::HOY)->con(true, 'Banco Agrario', "Atender\nArchivar"));
        $this->base->query("UPDATE planaccargos SET nombrecargo = 'Otro'");

        $this->assertSame(1, $expedido->numero);
        $this->assertEquals($expedido, $this->certificados->encontrar(1));
        $this->assertNull($this->certificados->encontrar(2));
        $this->assertSame([['numero' => 1, 'fecha' => '30/12/2026', 'cargo' => 'Secretaria', 'dirigido_a' => 'Banco Agrario', 'con_salario' => true, 'con_funciones' => true]], $this->certificados->delContrato(1));
        $this->assertSame([], $this->certificados->delContrato(4));
    }

    public function test_recuerda_las_funciones_del_cargo(): void
    {
        $this->assertSame('', $this->certificados->funcionesDelCargo(9));
        $this->certificados->expedir($this->certificados->preparar(1, self::HOY)->con(false, '', "Atender\nArchivar"));
        $sin = $this->certificados->expedir($this->certificados->preparar(4, self::HOY)->con(false, '', ''));

        $this->assertSame("Atender\nArchivar", $this->certificados->funcionesDelCargo(9));
        $this->assertSame('', $this->certificados->funcionesDelCargo(10));
        $this->assertEquals($sin, $this->certificados->encontrar(2));
    }

    public function test_la_auditoria_dice_que_se_certifico(): void
    {
        $detalle = $this->certificados->auditar($this->certificados->preparar(4, self::HOY)->con(false, 'Banco', 'Atender'))->toJson();

        foreach (['ANA PEREZ', 'Secretaria', '2025-06-30', 'No se certific', 'Banco', 'Atender'] as $dato) {
            $this->assertStringContainsString($dato, $detalle);
        }
    }
}
