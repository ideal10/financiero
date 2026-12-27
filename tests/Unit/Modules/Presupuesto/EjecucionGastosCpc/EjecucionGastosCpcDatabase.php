<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastosCpc;

use Illuminate\Database\Connection;
use Tests\Unit\Modules\Tesoreria\Egreso\PagoTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con lo que lee la ejecución de gastos por CPC,
 * vigencia 2025, dependencia 16. ICLD es la fuente 1.2.1 y SGP la 1.3.2.
 *
 * Sueldo (2.1.1.01) ICLD CSF: inicial 1.000 (y 999 de 2024), adición 100 (y
 * 50 sin aprobar y 70 de ingresos), crédito 30, contracrédito 10; CDP 900
 * menos una reversión de 100; RP de nómina 700, aprobada dos veces en el
 * rango (y otra nómina de 2024 con otro RP de 80); egreso de nómina 650 (y 99
 * de tipo SE).
 *
 * Comercio (2.1.2.02.02.006) ICLD CSF: inicial 500; CDP 300 con CPC 62151,
 * 100 con 69112 y 5 con 69112 de un CDP de 2024 fechado en 2025; RP 300 con
 * 62151 (y 50 de un RP de 2024); orden 250 con 62151 (y 40 anulada), pagada
 * con un egreso (y uno anulado). SGP CSF: solo un CDP de 20 con 62151.
 *
 * Otra (2.1.3.01) ICLD: reducción 40. SGP: reducción 40 y un CDP de 10 con
 * una reversión de 30. Inversión (2.3.1): inicial 777, que no cuenta.
 */
trait EjecucionGastosCpcDatabase
{
    use ThrowawayDatabase;
    use PagoTables;

    private Connection $db;

    private function ejecucionDatabase(): void
    {
        $this->createPagoTables($this->throwawayDatabase());
        $this->db = $this->throwawayConnection();
        $this->crearTablas($this->db);
        $db = $this->db;

        $db->table('admbloqueoanio')->insert([['anio' => '2024', 'bloqueado' => 'S'], ['anio' => '2025', 'bloqueado' => 'N']]);
        $db->table('pptoseccion_presupuestal')->insert([['id_seccion_presupuestal' => '16', 'nombre' => 'ADMINISTRACION CENTRAL', 'estado' => 'S']]);
        $cuenta = fn (string $codigo, string $nombre, string $tipo, int $version = 2): array => ['codigo' => $codigo, 'nombre' => $nombre, 'tipo' => $tipo, 'version' => $version];
        $db->table('cuentasccpet')->insert([
            $cuenta('2', 'Gastos', 'A'),
            $cuenta('2.1', 'Funcionamiento', 'A'),
            $cuenta('2.1.1', 'Gastos de personal', 'A'),
            $cuenta('2.1.1.01', 'Sueldo', 'C'),
            $cuenta('2.1.2', 'Adquisición de bienes y servicios', 'A'),
            $cuenta('2.1.2.02', 'Adquisiciones diferentes de activos', 'A'),
            $cuenta('2.1.2.02.02.006', 'Comercio', 'C'),
            $cuenta('2.1.3', 'Transferencias', 'A'),
            $cuenta('2.1.3.01', 'Otra', 'C'),
            $cuenta('2.1.1.01', 'Versión vieja', 'C', 1),
        ]);
        $db->table('ccpet_fuentes_cuipo')->insert([
            ['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD', 'version' => 1],
            ['codigo_fuente' => '1.3.2', 'nombre' => 'SGP', 'version' => 1],
        ]);
        $db->table('ccpet_vigenciadelgasto')->insert([['codigo' => '1', 'nombre' => 'Vigencia actual', 'version' => 1]]);
        $db->table('ccpetservicios')->insert([
            ['grupo' => '62151', 'titulo' => 'Comercio al por menor', 'version' => 1],
            ['grupo' => '69112', 'titulo' => 'Servicios jurídicos', 'version' => 1],
        ]);

        $linea = fn (string $cuenta, float $valor, array $mas = []): array => $mas + ['cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => $valor, 'vigencia' => '2025'];
        $db->table('ccpetinicialgastosfun')->insert([
            $linea('2.1.1.01', 1000),
            $linea('2.1.1.01', 999, ['vigencia' => '2024']),
            $linea('2.1.2.02.02.006', 500),
            $linea('2.3.1', 777),
        ]);
        $modificacion = fn (string $cuenta, float $valor, array $mas = []): array => $mas + ['cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF',
            'codigo_vigenciag' => '1', 'valor' => $valor, 'vigencia' => '2025', 'fecha' => '2025-03-01', 'tipo_cuenta' => 'G', 'estado' => 'S', 'tipo' => ''];
        $db->table('ccpet_adiciones')->insert([
            $modificacion('2.1.1.01', 100),
            $modificacion('2.1.1.01', 50, ['estado' => 'N']),
            $modificacion('2.1.1.01', 70, ['tipo_cuenta' => 'I']),
        ]);
        $db->table('ccpet_reducciones')->insert([
            $modificacion('2.1.3.01', 40),
            $modificacion('2.1.3.01', 40, ['fuente' => '1.3.2']),
        ]);
        $db->table('ccpet_traslados')->insert([
            $modificacion('2.1.1.01', 30, ['tipo' => 'C']),
            $modificacion('2.1.1.01', 10, ['tipo' => 'R']),
        ]);

        $cabecera = fn (int $consecutivo, string $fecha, string $tipo = '201', array $mas = []): array => $mas + ['consvigencia' => $consecutivo, 'vigencia' => '2025', 'fecha' => $fecha, 'tipo_mov' => $tipo, 'estado' => 'S'];
        $detalle = fn (int $consecutivo, string $cuenta, float $valor, array $mas = []): array => $mas + ['consvigencia' => $consecutivo, 'vigencia' => '2025', 'cuenta' => $cuenta, 'fuente' => '1.2.1',
            'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF', 'valor' => $valor, 'tipo_mov' => '201', 'productoservicio' => ''];
        $db->table('ccpetcdp')->insert([
            $cabecera(1, '2025-02-01'),
            $cabecera(1, '2025-06-01', '401'),
            $cabecera(2, '2025-03-01'),
            $cabecera(7, '2025-02-01', '201', ['vigencia' => '2024']),
            $cabecera(3, '2025-04-01'),
            $cabecera(3, '2025-05-01', '401'),
        ]);
        $db->table('ccpetcdp_detalle')->insert([
            $detalle(1, '2.1.1.01', 900),
            $detalle(1, '2.1.1.01', 100, ['tipo_mov' => '401']),
            $detalle(2, '2.1.2.02.02.006', 300, ['productoservicio' => '62151']),
            $detalle(2, '2.1.2.02.02.006', 100, ['productoservicio' => '69112']),
            $detalle(2, '2.1.2.02.02.006', 20, ['productoservicio' => '62151', 'fuente' => '1.3.2']),
            $detalle(7, '2.1.2.02.02.006', 5, ['productoservicio' => '69112', 'vigencia' => '2024']),
            $detalle(3, '2.1.3.01', 10, ['fuente' => '1.3.2']),
            $detalle(3, '2.1.3.01', 30, ['fuente' => '1.3.2', 'tipo_mov' => '401']),
        ]);
        $db->table('ccpetrp')->insert([
            $cabecera(1, '2025-02-05'),
            $cabecera(2, '2025-03-05'),
            $cabecera(8, '2025-03-05', '201', ['vigencia' => '2024']),
            $cabecera(9, '2024-11-05', '201', ['vigencia' => '2024']),
        ]);
        $db->table('ccpetrp_detalle')->insert([
            $detalle(1, '2.1.1.01', 700),
            $detalle(2, '2.1.2.02.02.006', 300, ['productoservicio' => '62151']),
            $detalle(8, '2.1.2.02.02.006', 50, ['productoservicio' => '62151', 'vigencia' => '2024']),
            $detalle(9, '2.1.1.01', 80, ['vigencia' => '2024']),
        ]);
        $db->table('humnomina_aprobado')->insert([
            ['id_rp' => 1, 'vigencia' => '2025', 'estado' => 'S', 'fecha' => '2025-02-10'],
            ['id_rp' => 1, 'vigencia' => '2025', 'estado' => 'S', 'fecha' => '2025-02-11'],
            ['id_rp' => 9, 'vigencia' => '2024', 'estado' => 'S', 'fecha' => '2024-11-10'],
        ]);
        $db->table('tesoordenpago')->insert([
            ['id_orden' => 1, 'fecha' => '2025-04-01', 'estado' => 'S'],
            ['id_orden' => 2, 'fecha' => '2025-04-02', 'estado' => 'N'],
        ]);
        $orden = fn (int $orden, float $valor): array => ['id_orden' => $orden, 'cuentap' => '2.1.2.02.02.006', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1',
            'medio_pago' => 'CSF', 'valor' => $valor, 'vigencia' => '2025', 'productoservicio' => '62151'];
        $db->table('tesoordenpago_det')->insert([$orden(1, 250), $orden(2, 40)]);
        $db->table('tesoegresos')->insert([
            ['id_egreso' => 1, 'id_orden' => 1, 'fecha' => '2025-04-10', 'estado' => 'S'],
            ['id_egreso' => 2, 'id_orden' => 1, 'fecha' => '2025-04-11', 'estado' => 'N'],
        ]);
        $db->table('tesoegresosnomina')->insert([['id_egreso' => 1, 'vigencia' => '2025', 'fecha' => '2025-02-20', 'estado' => 'S']]);
        $nomina = fn (float $valor, string $tipo): array => ['id_egreso' => 1, 'cuentap' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1',
            'medio_pago' => 'CSF', 'valordevengado' => $valor, 'tipo' => $tipo, 'productoservicio' => ''];
        $db->table('tesoegresosnomina_det')->insert([$nomina(650, 'SR'), $nomina(99, 'SE')]);
    }

    private function crearTablas(Connection $db): void
    {
        $modificacion = fn (string $tabla): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL,
            seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL,
            fecha DATE NOT NULL, tipo_cuenta VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, tipo VARCHAR(1) NOT NULL DEFAULT '', bpim VARCHAR(50) NOT NULL DEFAULT '', programatico VARCHAR(20) NOT NULL DEFAULT '')";
        $documento = fn (string $tabla): array => [
            "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL, fecha DATE NOT NULL, tipo_mov VARCHAR(3) NOT NULL, estado VARCHAR(1) NOT NULL)",
            "CREATE TABLE {$tabla}_detalle (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL, cuenta VARCHAR(45) NOT NULL,
                fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL,
                tipo_mov VARCHAR(3) NOT NULL, productoservicio VARCHAR(50) NOT NULL DEFAULT '')",
        ];
        foreach ([
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT NOT NULL DEFAULT 2026)',
            "CREATE TABLE cuentasccpet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL,
                version INT NOT NULL, codigo_auxiliar VARCHAR(100) NULL, nombre_auxiliar VARCHAR(1000) NULL)",
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE ccpet_vigenciadelgasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE ccpettipo_gasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100), inicio_cuenta VARCHAR(10), estado VARCHAR(1))',
            "CREATE TABLE ccpet_clasificadorgastos_cab (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(200), estado VARCHAR(1) NOT NULL DEFAULT '1')",
            'CREATE TABLE ccpetbienestransportables (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30), titulo VARCHAR(200), version INT)',
            'CREATE TABLE ccpetservicios (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30), titulo VARCHAR(200), version INT)',
            "CREATE TABLE ccpetinicialgastosfun (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL,
                vigencia_gasto VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL)",
            $modificacion('ccpet_adiciones'),
            $modificacion('ccpet_reducciones'),
            $modificacion('ccpet_traslados'),
            ...$documento('ccpetcdp'),
            ...$documento('ccpetrp'),
            'CREATE TABLE humnomina_aprobado (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_rp INT, vigencia VARCHAR(4), estado VARCHAR(1), fecha DATE)',
            'CREATE TABLE tesoordenpago (id_orden INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            "CREATE TABLE tesoordenpago_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                codigo_vigenciag VARCHAR(5), medio_pago VARCHAR(3), valor DOUBLE, vigencia VARCHAR(4), productoservicio VARCHAR(50))",
            'CREATE TABLE tesoegresos (id_egreso INT PRIMARY KEY, id_orden INT, fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE tesoegresosnomina (id_egreso INT PRIMARY KEY, vigencia VARCHAR(4), fecha DATE, estado VARCHAR(1))',
            "CREATE TABLE tesoegresosnomina_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                vigencia_gasto VARCHAR(5), medio_pago VARCHAR(3), valordevengado DOUBLE, tipo VARCHAR(3), productoservicio VARCHAR(50))",
            'CREATE TABLE ccpproyectospresupuesto (id INT PRIMARY KEY, idunidadej VARCHAR(2), codigo VARCHAR(50), vigencia INT, nombre VARCHAR(200))',
            "CREATE TABLE ccpproyectospresupuesto_presupuesto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT, id_fuente VARCHAR(20), medio_pago VARCHAR(3),
                indicador_producto VARCHAR(11), vigencia_gasto VARCHAR(5), valorcsf DOUBLE, valorssf DOUBLE)",
        ] as $sql) {
            $db->statement($sql);
        }
    }
}
