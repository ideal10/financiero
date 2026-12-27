<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionGastos;

use Illuminate\Database\Connection;
use Tests\Unit\Modules\Tesoreria\Egreso\PagoTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con lo que lee la ejecución de gastos, vigencia 2025,
 * dependencia 16. ICLD es la fuente 1.2.1 y SGP la 1.3.2.
 *
 * Funcionamiento, 2.1.1.01 ICLD: inicial 1.500 (dos filas), adición 100 (y
 * 50 de 2026, fuera del rango), crédito 30, CDP 800 menos una reversión de
 * 100, RP 600, orden de pago 500 (y una anulada), pagada con un egreso (y
 * uno anulado). 2.1.1.02 ICLD: inicial 300, reducción 20, contracrédito 30,
 * CDP 200 del rango menos 10 de la reversión de un CDP de 2024 (la legacy
 * resta por rubro), RP de nómina 150 (aprobada dos veces) y 99 (nómina
 * anulada), egreso de nómina 120 (y 999 de un tipo que no cuenta).
 *
 * Inversión, BPIN B1, programático 459903100 (proyecto "Archivo central"):
 * ICLD CSF inicial 1.000, crédito 60, contracrédito 10, CDP 900 menos 50
 * (y uno de 2024 con su reversión de 2025, que no cuenta: la legacy resta
 * por documento), RP 700 y 40 de nómina, orden 600 pagada; SGP CSF adición
 * 400; SGP SSF inicial 200. Un egreso de nómina de 40 sin BPIN.
 */
trait EjecucionGastosDatabase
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

        $db->table('admbloqueoanio')->insert([['anio' => '2024', 'bloqueado' => 'S'], ['anio' => '2025', 'bloqueado' => 'N'], ['anio' => '2026', 'bloqueado' => 'N']]);
        $db->table('pptoseccion_presupuestal')->insert([
            ['id_seccion_presupuestal' => '16', 'nombre' => 'ADMINISTRACION CENTRAL', 'estado' => 'S'],
            ['id_seccion_presupuestal' => '9', 'nombre' => 'CONCEJO', 'estado' => 'S'],
            ['id_seccion_presupuestal' => '21', 'nombre' => 'INACTIVA', 'estado' => 'N'],
        ]);
        $db->table('cuentasccpet')->insert([
            ['codigo' => '2', 'nombre' => 'Gastos', 'tipo' => 'A', 'version' => 2],
            ['codigo' => '2.1', 'nombre' => 'Funcionamiento', 'tipo' => 'A', 'version' => 2],
            ['codigo' => '2.1.1', 'nombre' => 'Gastos de personal', 'tipo' => 'A', 'version' => 2],
            ['codigo' => '2.1.1.01', 'nombre' => 'Sueldo básico', 'tipo' => 'C', 'version' => 2],
            ['codigo' => '2.1.1.02', 'nombre' => 'Primas', 'tipo' => 'C', 'version' => 2],
            ['codigo' => '2.1.1.01', 'nombre' => 'Versión vieja', 'tipo' => 'C', 'version' => 1],
        ]);
        $db->table('ccpetsectores')->insert([['codigo' => '45', 'nombre' => 'GOBIERNO TERRITORIAL', 'version' => 1]]);
        $db->table('ccpetprogramas')->insert([['codigo' => '4599', 'nombre' => 'FORTALECIMIENTO', 'codigo_subprograma' => '1000', 'nombre_subprograma' => 'INTERSUBSECTORIAL', 'version' => 1]]);
        $db->table('ccpetproductos')->insert([['cod_producto' => '4599031', 'producto' => 'SERVICIO DE ARCHIVO', 'codigo_indicador' => '459903100', 'indicador_producto' => 'ARCHIVOS ORGANIZADOS', 'version' => 1]]);
        $db->table('ccpet_fuentes_cuipo')->insert([
            ['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD', 'version' => 2],
            ['codigo_fuente' => '1.3.2', 'nombre' => 'SGP', 'version' => 2],
            ['codigo_fuente' => '1.2.1', 'nombre' => 'Nombre viejo', 'version' => 1],
        ]);
        $db->table('ccpet_vigenciadelgasto')->insert([['codigo' => '1', 'nombre' => 'Vigencia actual', 'version' => 1], ['codigo' => '2', 'nombre' => 'Reservas', 'version' => 1]]);
        $db->table('ccpettipo_gasto')->insert([
            ['nombre' => 'Funcionamiento', 'inicio_cuenta' => '2.1', 'estado' => 'S'],
            ['nombre' => 'Inversion', 'inicio_cuenta' => '2.3', 'estado' => 'S'],
            ['nombre' => 'Inactivo', 'inicio_cuenta' => '2.9', 'estado' => 'N'],
        ]);
        $db->table('ccpet_clasificadorgastos_cab')->insert([['id' => 4, 'nombre' => 'Nómina', 'estado' => '1'], ['id' => 5, 'nombre' => 'Anulado', 'estado' => '2']]);
        $db->table('ccpet_clasificadorgastos_det')->insert([
            ['id_clasificador' => 4, 'rubros' => '2.1.1.01-1.2.1-16-1-CSF', 'tipo' => 'C'],
            ['id_clasificador' => 4, 'rubros' => '2.1.1.02-1.2.1-16-1-CSF', 'tipo' => 'A'],
        ]);

        $fun = fn (string $cuenta, float $valor, array $mas = []): array => $mas + ['cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'valor' => $valor, 'vigencia' => '2025'];
        $db->table('ccpetinicialgastosfun')->insert([
            $fun('2.1.1.01', 1000, ['vigencia_gasto' => '1']),
            $fun('2.1.1.01', 500, ['vigencia_gasto' => '1']),
            $fun('2.1.1.02', 300, ['vigencia_gasto' => '1']),
            $fun('2.1.1.02', 999, ['vigencia_gasto' => '1', 'vigencia' => '2024']),
        ]);
        $mod = fn (string $cuenta, float $valor, string $fecha, array $mas = []): array => $fun($cuenta, $valor, $mas + ['codigo_vigenciag' => '1', 'fecha' => $fecha, 'bpim' => '', 'programatico' => '']);
        $inv = fn (string $fuente, float $valor, string $fecha, array $mas = []): array => $mod('', $valor, $fecha, $mas + ['fuente' => $fuente, 'bpim' => 'B1', 'programatico' => '459903100']);
        $db->table('ccpet_adiciones')->insert([
            $mod('2.1.1.01', 100, '2025-03-01', ['tipo_cuenta' => 'G']),
            $mod('2.1.1.01', 50, '2026-01-05', ['tipo_cuenta' => 'G', 'vigencia' => '2026']),
            $mod('1.1.01', 7000, '2025-03-01', ['tipo_cuenta' => 'I']),
            $inv('1.3.2', 400, '2025-04-01', ['tipo_cuenta' => 'G']),
        ]);
        $db->table('ccpet_reducciones')->insert([$mod('2.1.1.02', 20, '2025-03-02')]);
        $db->table('ccpet_traslados')->insert([
            $mod('2.1.1.01', 30, '2025-03-03', ['tipo' => 'C']),
            $mod('2.1.1.02', 30, '2025-03-03', ['tipo' => 'R']),
            $inv('1.2.1', 60, '2025-03-04', ['tipo' => 'C']),
            $inv('1.2.1', 10, '2025-03-04', ['tipo' => 'R']),
        ]);

        $cab = fn (int $consecutivo, string $fecha, string $tipo = '201'): array => ['consvigencia' => $consecutivo, 'vigencia' => '2025', 'fecha' => $fecha, 'tipo_mov' => $tipo];
        $det = fn (int $consecutivo, string $cuenta, float $valor, string $tipo = '201', string $bpim = '', string $programatico = ''): array => [
            'consvigencia' => $consecutivo, 'vigencia' => '2025', 'cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16',
            'codigo_vigenciag' => '1', 'medio_pago' => 'CSF', 'valor' => $valor, 'tipo_mov' => $tipo, 'bpim' => $bpim, 'indicador_producto' => $programatico,
        ];
        $db->table('ccpetcdp')->insert([
            $cab(1, '2025-02-01'), $cab(1, '2025-05-01', '401'),
            $cab(2, '2025-02-02'), $cab(2, '2025-06-01', '401'),
            $cab(3, '2024-12-30'), $cab(3, '2025-03-01', '401'),
            $cab(4, '2025-02-05'),
            $cab(5, '2024-12-30'), $cab(5, '2025-03-01', '401'),
        ]);
        $db->table('ccpetcdp_detalle')->insert([
            $det(1, '2.1.1.01', 800), $det(1, '2.1.1.01', 100, '401'),
            $det(2, '2.3.2.02', 900, '201', 'B1', '459903100'), $det(2, '2.3.2.02', 50, '401', 'B1', '459903100'),
            $det(3, '2.1.1.02', 70), $det(3, '2.1.1.02', 10, '401'),
            $det(4, '2.1.1.02', 200),
            $det(5, '2.3.2.02', 300, '201', 'B1', '459903100'), $det(5, '2.3.2.02', 30, '401', 'B1', '459903100'),
        ]);
        $db->table('ccpetrp')->insert([$cab(1, '2025-03-01'), $cab(2, '2025-03-02'), $cab(3, '2025-03-03'), $cab(4, '2025-03-04'), $cab(5, '2025-03-05')]);
        $db->table('ccpetrp_detalle')->insert([
            $det(1, '2.1.1.01', 600),
            $det(2, '2.3.2.02', 700, '201', 'B1', '459903100'),
            $det(3, '2.1.1.02', 150),
            $det(4, '2.3.2.02', 40, '201', 'B1', '459903100'),
            $det(5, '2.1.1.02', 99),
        ]);
        $db->table('humnomina_aprobado')->insert([
            ['id_rp' => 3, 'vigencia' => '2025', 'estado' => 'S'],
            ['id_rp' => 3, 'vigencia' => '2025', 'estado' => 'S'],
            ['id_rp' => 4, 'vigencia' => '2025', 'estado' => 'S'],
            ['id_rp' => 5, 'vigencia' => '2025', 'estado' => 'N'],
        ]);

        $db->table('tesoordenpago')->insert([
            ['id_orden' => 1, 'fecha' => '2025-04-01', 'estado' => 'S'],
            ['id_orden' => 2, 'fecha' => '2025-04-02', 'estado' => 'N'],
            ['id_orden' => 3, 'fecha' => '2025-04-03', 'estado' => 'S'],
        ]);
        $orden = fn (int $orden, string $cuenta, float $valor, string $bpim = '', string $programatico = ''): array => [
            'id_orden' => $orden, 'cuentap' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1',
            'medio_pago' => 'CSF', 'valor' => $valor, 'vigencia' => '2025', 'bpim' => $bpim, 'indicador_producto' => $programatico,
        ];
        $db->table('tesoordenpago_det')->insert([$orden(1, '2.1.1.01', 500), $orden(2, '2.1.1.01', 999), $orden(3, '2.3.2.02', 600, 'B1', '459903100')]);
        $db->table('tesoegresos')->insert([
            ['id_egreso' => 1, 'id_orden' => 1, 'fecha' => '2025-05-01', 'estado' => 'S'],
            ['id_egreso' => 2, 'id_orden' => 3, 'fecha' => '2025-05-02', 'estado' => 'S'],
            ['id_egreso' => 3, 'id_orden' => 1, 'fecha' => '2025-05-03', 'estado' => 'N'],
        ]);
        $db->table('tesoegresosnomina')->insert([['id_egreso' => 1, 'vigencia' => '2025', 'fecha' => '2025-06-01', 'estado' => 'S']]);
        $nomina = fn (string $cuenta, float $valor, string $tipo, string $programatico = ''): array => [
            'id_egreso' => 1, 'cuentap' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1',
            'medio_pago' => 'CSF', 'valordevengado' => $valor, 'tipo' => $tipo, 'bpin' => '', 'indicador_producto' => $programatico,
        ];
        $db->table('tesoegresosnomina_det')->insert([$nomina('2.1.1.02', 120, 'SR'), $nomina('2.1.1.02', 999, 'SE'), $nomina('2.3.2.02', 40, 'SR', '459903100')]);

        $db->table('ccpproyectospresupuesto')->insert([['id' => 1, 'idunidadej' => '16', 'codigo' => 'B1', 'vigencia' => 2025, 'nombre' => 'Archivo central']]);
        $db->table('ccpproyectospresupuesto_productos')->insert([['codproyecto' => 1, 'subprograma' => '1000', 'indicador' => '459903100']]);
        $db->table('ccpproyectospresupuesto_presupuesto')->insert([
            ['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'indicador_producto' => '459903100', 'vigencia_gasto' => '1', 'valorcsf' => 1000, 'valorssf' => 0],
            ['codproyecto' => 1, 'id_fuente' => '1.3.2', 'medio_pago' => 'SSF', 'indicador_producto' => '459903100', 'vigencia_gasto' => '1', 'valorcsf' => 0, 'valorssf' => 200],
        ]);
    }

    private function crearTablas(Connection $db): void
    {
        $modificacion = fn (string $tabla, string $mas = ''): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL,
            seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL,
            fecha DATE NOT NULL, bpim VARCHAR(50) NOT NULL DEFAULT '', programatico VARCHAR(20) NOT NULL DEFAULT ''{$mas})";
        $documento = fn (string $tabla): array => [
            "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL, fecha DATE NOT NULL, tipo_mov VARCHAR(3) NOT NULL)",
            "CREATE TABLE {$tabla}_detalle (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL, cuenta VARCHAR(45) NOT NULL,
                fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL,
                tipo_mov VARCHAR(3) NOT NULL, bpim VARCHAR(50) NOT NULL DEFAULT '', indicador_producto VARCHAR(20) NOT NULL DEFAULT '')",
        ];
        foreach ([
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT NOT NULL DEFAULT 2026)',
            "CREATE TABLE cuentasccpet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL,
                version INT NOT NULL, codigo_auxiliar VARCHAR(100) NULL, nombre_auxiliar VARCHAR(1000) NULL)",
            'CREATE TABLE ccpetsectores (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10), nombre VARCHAR(200), version INT)',
            'CREATE TABLE ccpetprogramas (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(10), nombre VARCHAR(200), codigo_subprograma VARCHAR(10), nombre_subprograma VARCHAR(200), version INT)',
            'CREATE TABLE ccpetproductos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cod_producto VARCHAR(10), producto VARCHAR(200), codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200), version INT)',
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE ccpet_vigenciadelgasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE ccpettipo_gasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(100), inicio_cuenta VARCHAR(10), estado VARCHAR(1))',
            "CREATE TABLE ccpet_clasificadorgastos_cab (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(200), estado VARCHAR(1) NOT NULL DEFAULT '1')",
            'CREATE TABLE ccpet_clasificadorgastos_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_clasificador INT, rubros VARCHAR(200), tipo VARCHAR(1))',
            "CREATE TABLE ccpetinicialgastosfun (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL,
                vigencia_gasto VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL)",
            $modificacion('ccpet_adiciones', ", tipo_cuenta VARCHAR(1) NOT NULL DEFAULT 'G'"),
            $modificacion('ccpet_reducciones'),
            $modificacion('ccpet_traslados', ", tipo VARCHAR(1) NOT NULL DEFAULT 'C'"),
            ...$documento('ccpetcdp'),
            ...$documento('ccpetrp'),
            'CREATE TABLE humnomina_aprobado (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_rp INT, vigencia VARCHAR(4), estado VARCHAR(1))',
            'CREATE TABLE tesoordenpago (id_orden INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            "CREATE TABLE tesoordenpago_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                codigo_vigenciag VARCHAR(5), medio_pago VARCHAR(3), valor DOUBLE, vigencia VARCHAR(4), bpim VARCHAR(50), indicador_producto VARCHAR(20))",
            'CREATE TABLE tesoegresos (id_egreso INT PRIMARY KEY, id_orden INT, fecha DATE, estado VARCHAR(1))',
            'CREATE TABLE tesoegresosnomina (id_egreso INT PRIMARY KEY, vigencia VARCHAR(4), fecha DATE, estado VARCHAR(1))',
            "CREATE TABLE tesoegresosnomina_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                vigencia_gasto VARCHAR(5), medio_pago VARCHAR(3), valordevengado DOUBLE, tipo VARCHAR(3), bpin VARCHAR(50), indicador_producto VARCHAR(20))",
            'CREATE TABLE ccpproyectospresupuesto (id INT PRIMARY KEY, idunidadej VARCHAR(2), codigo VARCHAR(50), vigencia INT, nombre VARCHAR(200))',
            'CREATE TABLE ccpproyectospresupuesto_productos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT, subprograma VARCHAR(5), indicador VARCHAR(11))',
            "CREATE TABLE ccpproyectospresupuesto_presupuesto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT, id_fuente VARCHAR(20), medio_pago VARCHAR(3),
                indicador_producto VARCHAR(11), vigencia_gasto VARCHAR(5), valorcsf DOUBLE, valorssf DOUBLE)",
        ] as $sql) {
            $db->statement($sql);
        }
    }
}
