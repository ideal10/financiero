<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\EjecucionIngresos;

use Illuminate\Database\Connection;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con lo que lee la ejecución de ingresos, vigencia 2025,
 * dependencia 16. ICLD es la fuente 1.2.1 y SGP la 1.3.2. Las tablas de
 * recaudo que no se crean (ingresos sin recibo, tránsito, servicios
 * públicos…) se saltan, como en una base que no las tiene.
 *
 * Predial (1.1.01.01) ICLD CSF vigencia 1: inicial 1.000 + 200 (y 999 de
 * 2024 y una fila en cero), adición 300 (y 50 anulada y 70 de gastos),
 * reducción 100; recibos 400 (y 99 anulado, 77 de tipo R y 88 de 2026), nota
 * bancaria 25, retención de un egreso 30 (y 40 de un egreso reversado) y de
 * una orden 15: recaudo 470. Reserva ICLD CSF vigencia 2: 35 (y 999 anulada).
 * Predial SGP SSF: solo una reducción de 20, que no se muestra.
 *
 * Servicios (1.1.02.05.001) ICLD CSF: inicial 500; recibos con CPC 72252 por
 * 120 y 73270 por 80, y 10 sin CPC: recaudo 210. SGP CSF: un recibo con CPC
 * 82130 por 5, sin presupuesto.
 *
 * Superávit (1.2.10.02) SGP CSF: adición 600 y superávit 600 con el
 * clasificador S1 ("Superávit fiscal"), y 50 de superávit sin clasificador.
 *
 * Un recibo sin cuenta (13) y otro sin fuente (11) no cuentan.
 */
trait EjecucionIngresosDatabase
{
    use ThrowawayDatabase;

    private Connection $db;

    private function ejecucionDatabase(): void
    {
        $this->throwawayDatabase();
        $this->db = $this->throwawayConnection();
        $this->crearTablas($this->db);
        $db = $this->db;

        $db->table('admbloqueoanio')->insert([['anio' => '2024', 'bloqueado' => 'S'], ['anio' => '2025', 'bloqueado' => 'N']]);
        $db->table('pptoseccion_presupuestal')->insert([
            ['id_seccion_presupuestal' => '16', 'nombre' => 'ADMINISTRACION CENTRAL', 'estado' => 'S'],
            ['id_seccion_presupuestal' => '9', 'nombre' => 'CONCEJO', 'estado' => 'S'],
        ]);
        $cuenta = fn (string $codigo, string $nombre, string $tipo, int $version = 2): array => ['codigo' => $codigo, 'nombre' => $nombre, 'tipo' => $tipo, 'version' => $version];
        $db->table('cuentasingresosccpet')->insert([
            $cuenta('1', 'Ingresos', 'A'),
            $cuenta('1.1', 'Ingresos corrientes', 'A'),
            $cuenta('1.1.01', 'Tributarios', 'A'),
            $cuenta('1.1.01.01', 'Predial', 'C'),
            $cuenta('1.1.02', 'No tributarios', 'A'),
            $cuenta('1.1.02.05', 'Venta de bienes y servicios', 'A'),
            $cuenta('1.1.02.05.001', 'Servicios', 'C'),
            $cuenta('1.2', 'Recursos de capital', 'A'),
            $cuenta('1.2.10', 'Recursos del balance', 'A'),
            $cuenta('1.2.10.02', 'Superávit', 'C'),
            $cuenta('1.1.01.01', 'Versión vieja', 'C', 1),
        ]);
        $db->table('ccpet_fuentes_cuipo')->insert([
            ['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD', 'version' => 1],
            ['codigo_fuente' => '1.3.2', 'nombre' => 'SGP', 'version' => 1],
            ['codigo_fuente' => '1.2.1', 'nombre' => 'ICLD nuevo', 'version' => 2],
        ]);
        $db->table('ccpet_vigenciadelgasto')->insert([['codigo' => '1', 'nombre' => 'Vigencia actual', 'version' => 1], ['codigo' => '2', 'nombre' => 'Reservas', 'version' => 1]]);
        $db->table('ccpet_clasificadoringresos_cab')->insert([['id' => 7, 'nombre' => 'Predial ICLD']]);
        $db->table('ccpet_clasificadoringresos_det')->insert([
            ['id_clasificador' => 7, 'rubros' => '1.1.01.01-1.2.1', 'tipo' => 'C'],
            ['id_clasificador' => 7, 'rubros' => '1.1.02.05.001-1.2.1', 'tipo' => 'A'],
        ]);
        $db->table('ccpetservicios')->insert([
            ['grupo' => '72252', 'titulo' => 'Arrendamiento de inmuebles', 'version' => 1],
            ['grupo' => '73270', 'titulo' => 'Alquiler de maquinaria', 'version' => 1],
            ['grupo' => '82130', 'titulo' => 'Documentación', 'version' => 1],
        ]);
        $db->table('ccpetprogramarclasificadores')->insert([['cuenta' => '1.2.10.02', 'clasificadores' => '5']]);
        $db->table('ccpet_catalogo_superavit')->insert([['codigo' => 'S1', 'nombre' => 'Superávit fiscal']]);

        $linea = fn (string $cuenta, float $valor, array $mas = []): array => $mas + ['cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => $valor, 'vigencia' => '2025'];
        $db->table('ccpetinicialing')->insert([
            $linea('1.1.01.01', 1000),
            $linea('1.1.01.01', 200),
            $linea('1.1.01.01', 999, ['vigencia' => '2024']),
            $linea('1.1.01.01', 0),
            $linea('1.1.02.05.001', 500),
        ]);
        $modificacion = fn (string $cuenta, float $valor, array $mas = []): array => $mas + ['cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF',
            'codigo_vigenciag' => '1', 'valor' => $valor, 'vigencia' => '2025', 'fecha' => '2025-03-01', 'tipo_cuenta' => 'I', 'estado' => 'S', 'clasificador' => ''];
        $db->table('ccpet_adiciones')->insert([
            $modificacion('1.1.01.01', 300),
            $modificacion('1.1.01.01', 50, ['estado' => 'N']),
            $modificacion('1.1.01.01', 70, ['tipo_cuenta' => 'G']),
            $modificacion('1.2.10.02', 600, ['fuente' => '1.3.2', 'clasificador' => 'S1']),
        ]);
        $db->table('ccpet_reducciones')->insert([
            $modificacion('1.1.01.01', 100),
            $modificacion('1.1.01.01', 20, ['fuente' => '1.3.2', 'medio_pago' => 'SSF']),
        ]);

        $db->table('tesoreciboscaja')->insert([
            ['id_recibos' => 1, 'fecha' => '2025-02-10', 'estado' => 'S'],
            ['id_recibos' => 2, 'fecha' => '2025-02-11', 'estado' => 'N'],
            ['id_recibos' => 3, 'fecha' => '2025-08-20', 'estado' => 'S'],
            ['id_recibos' => 4, 'fecha' => '2026-01-05', 'estado' => 'S'],
        ]);
        $recibo = fn (int $recibo, string $cuenta, float $valor, array $mas = []): array => $mas + ['idrecibo' => $recibo, 'cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16',
            'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => $valor, 'vigencia' => '2025', 'productoservicio' => '', 'tipo' => ''];
        $db->table('pptorecibocajappto')->insert([
            $recibo(1, '1.1.01.01', 400),
            $recibo(2, '1.1.01.01', 99),
            $recibo(1, '1.1.01.01', 77, ['tipo' => 'R']),
            $recibo(4, '1.1.01.01', 88, ['vigencia' => '2026']),
            $recibo(3, '1.1.02.05.001', 120, ['productoservicio' => '72252']),
            $recibo(3, '1.1.02.05.001', 80, ['productoservicio' => '73270']),
            $recibo(3, '1.1.02.05.001', 10),
            $recibo(3, '1.1.02.05.001', 5, ['fuente' => '1.3.2', 'productoservicio' => '82130']),
            $recibo(1, '', 13),
            $recibo(1, '1.1.01.01', 11, ['fuente' => null]),
        ]);
        $db->table('tesonotasbancarias_cab')->insert([['id_comp' => 1, 'fecha' => '2025-04-01', 'estado' => 'S', 'vigencia' => '2025']]);
        $db->table('pptonotasbanppto')->insert([$recibo(1, '1.1.01.01', 25) + ['cuenta_clasificadora' => '']]);
        $db->table('tesoegresos')->insert([
            ['id_egreso' => 1, 'fecha' => '2025-05-01', 'estado' => 'S', 'tipo_mov' => '201'],
            ['id_egreso' => 2, 'fecha' => '2025-05-02', 'estado' => 'S', 'tipo_mov' => '201'],
            ['id_egreso' => 2, 'fecha' => '2025-05-03', 'estado' => 'S', 'tipo_mov' => '401'],
        ]);
        $db->table('tesoordenpago')->insert([['id_orden' => 1, 'fecha' => '2025-05-01', 'estado' => 'S', 'tipo_mov' => '201']]);
        $db->table('pptoretencionpago')->insert([
            $recibo(1, '1.1.01.01', 30, ['tipo' => 'egreso']),
            $recibo(2, '1.1.01.01', 40, ['tipo' => 'egreso']),
            $recibo(1, '1.1.01.01', 15, ['tipo' => 'orden']),
        ]);
        $db->table('tesosuperavit')->insert([['id' => 1, 'fecha' => '2025-03-02', 'estado' => 'S', 'vigencia' => '2025']]);
        $db->table('tesosuperavit_det')->insert([
            ['id_tesosuperavit' => 1, 'rubro' => '1.2.10.02', 'fuente' => '1.3.2', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => 600, 'clasificador_superavit' => 'S1'],
            ['id_tesosuperavit' => 1, 'rubro' => '1.2.10.02', 'fuente' => '1.3.2', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => 50, 'clasificador_superavit' => ''],
        ]);
        $db->table('tesoreservas')->insert([
            ['id' => 1, 'fecha' => '2025-03-14', 'estado' => 'S', 'vigencia' => '2025'],
            ['id' => 2, 'fecha' => '2025-03-14', 'estado' => 'N', 'vigencia' => '2025'],
        ]);
        $db->table('tesoreservas_det')->insert([
            ['id_reserva' => 1, 'rubro' => '1.1.01.01', 'fuente' => '1.2.1', 'vigencia_gasto' => '2', 'clasificacion' => 16, 'clasificador' => 'CSF', 'valor' => 35],
            ['id_reserva' => 2, 'rubro' => '1.1.01.01', 'fuente' => '1.2.1', 'vigencia_gasto' => '2', 'clasificacion' => 16, 'clasificador' => 'CSF', 'valor' => 999],
        ]);
    }

    private function crearTablas(Connection $db): void
    {
        $modificacion = fn (string $tabla): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL,
            seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL,
            fecha DATE NOT NULL, tipo_cuenta VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, clasificador VARCHAR(20) NOT NULL DEFAULT '')";
        $recaudo = fn (string $tabla, string $mas = ''): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, idrecibo INT, cuenta VARCHAR(45), fuente VARCHAR(45) NULL,
            seccion_presupuestal VARCHAR(45), medio_pago VARCHAR(3), vigencia_gasto VARCHAR(5), valor DOUBLE, vigencia VARCHAR(4), tipo VARCHAR(10){$mas})";
        foreach ([
            'CREATE TABLE admbloqueoanio (anio VARCHAR(4), bloqueado VARCHAR(1))',
            'CREATE TABLE pptoseccion_presupuestal (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_seccion_presupuestal VARCHAR(5), nombre VARCHAR(200), estado VARCHAR(1), vigencia INT NOT NULL DEFAULT 2026)',
            "CREATE TABLE cuentasingresosccpet (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(100) NOT NULL, nombre VARCHAR(600) NOT NULL, tipo VARCHAR(1) NOT NULL,
                version INT NOT NULL, codigo_auxiliar VARCHAR(100) NULL, nombre_auxiliar VARCHAR(1000) NULL)",
            'CREATE TABLE ccpet_fuentes_cuipo (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo_fuente VARCHAR(50), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE ccpet_vigenciadelgasto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(5), nombre VARCHAR(200), version VARCHAR(5))',
            'CREATE TABLE ccpet_clasificadoringresos_cab (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, nombre VARCHAR(200))',
            'CREATE TABLE ccpet_clasificadoringresos_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_clasificador INT, rubros VARCHAR(200), tipo VARCHAR(1))',
            'CREATE TABLE ccpetbienestransportables (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30), titulo VARCHAR(200), version INT)',
            'CREATE TABLE ccpetservicios (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, grupo VARCHAR(30), titulo VARCHAR(200), version INT)',
            'CREATE TABLE ccpetprogramarclasificadores (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(100), clasificadores VARCHAR(5))',
            'CREATE TABLE ccpet_catalogo_superavit (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(20), nombre VARCHAR(200))',
            "CREATE TABLE ccpetinicialing (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL,
                vigencia_gasto VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL)",
            $modificacion('ccpet_adiciones'),
            $modificacion('ccpet_reducciones'),
            'CREATE TABLE tesoreciboscaja (id_recibos INT PRIMARY KEY, fecha DATE, estado VARCHAR(1))',
            $recaudo('pptorecibocajappto', ', productoservicio VARCHAR(20)'),
            'CREATE TABLE tesonotasbancarias_cab (id_comp INT PRIMARY KEY, fecha DATE, estado VARCHAR(1), vigencia VARCHAR(4))',
            $recaudo('pptonotasbanppto', ', productoservicio VARCHAR(20), cuenta_clasificadora VARCHAR(20)'),
            'CREATE TABLE tesoegresos (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT, fecha DATE, estado VARCHAR(1), tipo_mov VARCHAR(3))',
            'CREATE TABLE tesoordenpago (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT, fecha DATE, estado VARCHAR(1), tipo_mov VARCHAR(3))',
            $recaudo('pptoretencionpago', ', productoservicio VARCHAR(20)'),
            'CREATE TABLE tesosuperavit (id INT PRIMARY KEY, fecha DATE, estado VARCHAR(1), vigencia VARCHAR(4))',
            "CREATE TABLE tesosuperavit_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_tesosuperavit INT, rubro VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                medio_pago VARCHAR(3), vigencia_gasto VARCHAR(5), valor DOUBLE, clasificador_superavit VARCHAR(20))",
            'CREATE TABLE tesoreservas (id INT PRIMARY KEY, fecha DATE, estado VARCHAR(1), vigencia VARCHAR(4))',
            "CREATE TABLE tesoreservas_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_reserva INT, rubro VARCHAR(45), fuente VARCHAR(45), vigencia_gasto VARCHAR(5),
                clasificacion INT, clasificador VARCHAR(3), valor DOUBLE)",
        ] as $sql) {
            $db->statement($sql);
        }
    }
}
