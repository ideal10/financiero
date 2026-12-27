<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Presupuesto\AuxiliarPresupuestal;

use Illuminate\Database\Connection;
use Tests\Unit\Modules\Tesoreria\Egreso\PagoTables;
use Tests\Unit\ThrowawayDatabase;

/**
 * Una base desechable con lo que leen los auxiliares, vigencia 2025,
 * dependencia 16, fuente 1.2.1, vigencia del gasto 1, CSF. El tercero 123 es
 * JUAN PEREZ; el 999 no está en `terceros`.
 *
 * Gastos, rubro 2.1.1.01: inicial 1.000 (y 999 de 2024 y 5 de otra fuente);
 * adiciones 100 (acto 1, Acuerdo A-1) y 7 de la cuenta 2.1.1.01.01, que entra
 * por el comienzo (y 50 de un acto anulado y 70 de ingresos); reducción 40
 * (acto 3, Decreto); crédito 30 y contracrédito 10 (acto 4, Resolución).
 * CDP 1 de dos líneas, 600 y 300, con una reversión de 50 y 50 en el rango;
 * CDP 2 de 200 con una reversión de 2026. RP 1 de 700 (tercero 123) y otra
 * línea de 300 en 2.1.1.02; RP 5 de 100 (tercero 999), anulado y reversado.
 * Nómina 1 aprobada con el RP 1. Orden 1 de 250 y 50 (y la 2 anulada, la 3
 * reversada), pagada con el egreso 1 (y el 2 anulado). Egreso de nómina 1:
 * 650 devengado (y 99 de tipo SE).
 *
 * Inversión, proyecto B1 indicador 1702001: inicial 500 CSF y 20 SSF con meta
 * 1, y 80 de otro indicador; RP 7 de 400 en 2.3.2.02 con una reversión de 100.
 *
 * Ingresos, rubro 1.1.01: inicial 2.000; adición 100 de un acto finalizado;
 * recibo de caja 1 de 60 y 40 (recaudo 10 del tercero 123), el 2 anulado y
 * una línea tipo R; reserva 1 de 30 (la reserva vale 9.999); retención de 15
 * en el egreso 1, que también es el número de un pago de vigencias
 * anteriores.
 */
trait AuxiliarPresupuestalDatabase
{
    use ThrowawayDatabase;
    use PagoTables;

    private Connection $db;

    private function auxiliarDatabase(): void
    {
        $this->createPagoTables($this->throwawayDatabase());
        $this->db = $this->throwawayConnection();
        $this->crearTablas($this->db);
        $db = $this->db;
        $insertar = function (string $tabla, array $filas) use ($db): void {
            foreach ($filas as $fila) {
                $db->table($tabla)->insert($fila);
            }
        };

        $db->table('terceros')->insert([
            ['cedulanit' => '123', 'razonsocial' => '', 'nombre1' => 'JUAN', 'nombre2' => '', 'apellido1' => 'PEREZ', 'apellido2' => ''],
            ['cedulanit' => '456', 'razonsocial' => 'TIENDA SAS', 'nombre1' => '', 'nombre2' => '', 'apellido1' => '', 'apellido2' => ''],
        ]);
        $db->table('ccpetacuerdos')->insert([
            ['id_acuerdo' => 1, 'consecutivo' => 'A-1', 'tipo_acto_adm' => 1, 'estado' => 'S'],
            ['id_acuerdo' => 2, 'consecutivo' => 'A-2', 'tipo_acto_adm' => 1, 'estado' => 'N'],
            ['id_acuerdo' => 3, 'consecutivo' => 'D-3', 'tipo_acto_adm' => 3, 'estado' => 'S'],
            ['id_acuerdo' => 4, 'consecutivo' => 'R-4', 'tipo_acto_adm' => 2, 'estado' => 'S'],
            ['id_acuerdo' => 5, 'consecutivo' => 'A-5', 'tipo_acto_adm' => 1, 'estado' => 'F'],
        ]);

        $linea = fn (string $cuenta, float $valor, array $mas = []): array => $mas + ['cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'valor' => $valor, 'vigencia' => '2025'];
        $db->table('ccpetinicialgastosfun')->insert([
            $linea('2.1.1.01', 1000),
            $linea('2.1.1.01', 999, ['vigencia' => '2024']),
            $linea('2.1.1.01', 5, ['fuente' => '1.3.2']),
        ]);
        $db->table('ccpetinicialing')->insert([$linea('1.1.01', 2000)]);

        $modificacion = fn (int $acto, string $cuenta, float $valor, array $mas = []): array => $mas + ['id_acuerdo' => $acto, 'cuenta' => $cuenta, 'fuente' => '1.2.1', 'seccion_presupuestal' => '16',
            'medio_pago' => 'CSF', 'codigo_vigenciag' => '1', 'valor' => $valor, 'vigencia' => '2025', 'fecha' => '2025-03-01', 'tipo_cuenta' => 'G', 'tipo' => ''];
        $db->table('ccpet_adiciones')->insert([
            $modificacion(1, '2.1.1.01', 100),
            $modificacion(1, '2.1.1.01.01', 7, ['fecha' => '2025-03-02']),
            $modificacion(2, '2.1.1.01', 50),
            $modificacion(1, '2.1.1.01', 70, ['tipo_cuenta' => 'I']),
            $modificacion(5, '1.1.01', 100, ['tipo_cuenta' => 'I']),
        ]);
        $db->table('ccpet_reducciones')->insert([$modificacion(3, '2.1.1.01', 40)]);
        $db->table('ccpet_traslados')->insert([
            $modificacion(4, '2.1.1.01', 30, ['tipo' => 'C']),
            $modificacion(4, '2.1.1.01', 10, ['tipo' => 'R']),
        ]);

        $cabecera = fn (int $consecutivo, string $fecha, string $tipo = '201', array $mas = []): array => $mas + ['consvigencia' => $consecutivo, 'vigencia' => '2025', 'fecha' => $fecha, 'tipo_mov' => $tipo, 'estado' => 'S'];
        $detalle = fn (int $consecutivo, string $cuenta, float $valor, array $mas = []): array => $mas + ['consvigencia' => $consecutivo, 'vigencia' => '2025', 'cuenta' => $cuenta, 'fuente' => '1.2.1',
            'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1', 'medio_pago' => 'CSF', 'valor' => $valor, 'tipo_mov' => '201'];
        $insertar('ccpetcdp', [
            $cabecera(1, '2025-02-01', '201', ['solicita' => 'JUAN  PEREZ ', 'objeto' => 'Sueldos']),
            $cabecera(1, '2025-06-01', '401'),
            $cabecera(2, '2025-01-10', '201', ['solicita' => 'ALGUIEN', 'objeto' => 'Otro']),
            $cabecera(2, '2026-01-05', '401'),
        ]);
        $insertar('ccpetcdp_detalle', [
            $detalle(1, '2.1.1.01', 600),
            $detalle(1, '2.1.1.01', 300),
            $detalle(1, '2.1.1.01', 50, ['tipo_mov' => '401']),
            $detalle(1, '2.1.1.01', 50, ['tipo_mov' => '401']),
            $detalle(2, '2.1.1.01', 200),
            $detalle(2, '2.1.1.01', 200, ['tipo_mov' => '401']),
        ]);
        $insertar('ccpetrp', [
            $cabecera(1, '2025-02-05', '201', ['tercero' => '123', 'detalle' => 'Nómina de febrero']),
            $cabecera(5, '2025-03-05', '201', ['tercero' => '999', 'detalle' => 'Anulado', 'estado' => 'N']),
            $cabecera(5, '2025-03-06', '401', ['estado' => 'N']),
            $cabecera(7, '2025-04-01', '201', ['tercero' => '456', 'detalle' => 'Obra']),
            $cabecera(7, '2025-05-01', '401'),
        ]);
        $inversion = ['bpim' => 'B1', 'indicador_producto' => '1702001'];
        $insertar('ccpetrp_detalle', [
            $detalle(1, '2.1.1.01', 700),
            $detalle(1, '2.1.1.02', 300),
            $detalle(5, '2.1.1.01', 100),
            $detalle(5, '2.1.1.01', 100, ['tipo_mov' => '401']),
            $detalle(7, '2.3.2.02', 400, $inversion),
            $detalle(7, '2.3.2.02', 100, ['tipo_mov' => '401'] + $inversion),
        ]);
        $db->table('humnomina')->insert([['id_nom' => 1, 'tipo' => '1']]);
        $db->table('humnomina_aprobado')->insert([['id_aprob' => 1, 'id_nom' => 1, 'id_rp' => 1, 'vigencia' => '2025', 'estado' => 'S', 'fecha' => '2025-02-10', 'tercero' => '123']]);

        $db->table('tesoordenpago')->insert([
            ['id_orden' => 1, 'fecha' => '2025-04-01', 'estado' => 'S', 'tercero' => '456', 'conceptorden' => 'Compra', 'tipo_mov' => '201'],
            ['id_orden' => 2, 'fecha' => '2025-04-02', 'estado' => 'N', 'tercero' => '456', 'conceptorden' => 'Anulada', 'tipo_mov' => '201'],
            ['id_orden' => 3, 'fecha' => '2025-04-03', 'estado' => 'R', 'tercero' => '456', 'conceptorden' => 'Reversada', 'tipo_mov' => '201'],
        ]);
        $orden = fn (int $orden, float $valor): array => ['id_orden' => $orden, 'cuentap' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'codigo_vigenciag' => '1',
            'medio_pago' => 'CSF', 'valor' => $valor, 'vigencia' => '2025'];
        $db->table('tesoordenpago_det')->insert([$orden(1, 250), $orden(1, 50), $orden(2, 40), $orden(3, 60)]);
        $db->table('tesoegresos')->insert([
            ['id_egreso' => 1, 'id_orden' => 1, 'fecha' => '2025-04-10', 'estado' => 'S', 'tercero' => '456', 'concepto' => 'Pago compra', 'tipo_mov' => '201'],
            ['id_egreso' => 2, 'id_orden' => 1, 'fecha' => '2025-04-11', 'estado' => 'N', 'tercero' => '456', 'concepto' => 'Anulado', 'tipo_mov' => '201'],
        ]);
        $db->table('tesoegresosnomina')->insert([['id_egreso' => 1, 'id_orden' => 1, 'vigencia' => '2025', 'fecha' => '2025-02-20', 'estado' => 'S', 'tercero' => '123', 'concepto' => 'Pago nómina']]);
        $nomina = fn (float $valor, string $tipo): array => ['id_egreso' => 1, 'cuentap' => '2.1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16', 'vigencia_gasto' => '1',
            'medio_pago' => 'CSF', 'valordevengado' => $valor, 'tipo' => $tipo];
        $db->table('tesoegresosnomina_det')->insert([$nomina(650, 'SR'), $nomina(99, 'SE')]);

        $db->table('ccpproyectospresupuesto')->insert([['id' => 1, 'idunidadej' => '16', 'codigo' => 'B1', 'vigencia' => 2025, 'nombre' => 'Vías']]);
        $proyecto = fn (string $indicador, float $csf, float $ssf, string $metas = '1'): array => ['codproyecto' => 1, 'id_fuente' => '1.2.1', 'medio_pago' => 'CSF', 'indicador_producto' => $indicador,
            'vigencia_gasto' => '1', 'valorcsf' => $csf, 'valorssf' => $ssf, 'metas' => $metas];
        $db->table('ccpproyectospresupuesto_presupuesto')->insert([$proyecto('1702001', 500, 20), $proyecto('1702002', 80, 0)]);

        $db->table('tesoreciboscaja')->insert([
            ['id_recibos' => 1, 'fecha' => '2025-05-01', 'estado' => 'S', 'tipo' => '3', 'id_recaudo' => 10, 'descripcion' => 'Impuesto'],
            ['id_recibos' => 2, 'fecha' => '2025-05-02', 'estado' => 'N', 'tipo' => '3', 'id_recaudo' => 10, 'descripcion' => 'Anulado'],
        ]);
        $ingreso = fn (int $recibo, float $valor, array $mas = []): array => $mas + ['idrecibo' => $recibo, 'cuenta' => '1.1.01', 'fuente' => '1.2.1', 'seccion_presupuestal' => '16',
            'medio_pago' => 'CSF', 'vigencia_gasto' => '1', 'vigencia' => '2025', 'valor' => $valor];
        $db->table('pptorecibocajappto')->insert([
            $ingreso(1, 60, ['tipo' => '']),
            $ingreso(1, 40, ['tipo' => '']),
            $ingreso(1, 11, ['tipo' => 'R']),
            $ingreso(2, 500, ['tipo' => '']),
        ]);
        $db->table('tesorecaudos')->insert([['id_recaudo' => 10, 'tercero' => '123']]);
        $db->table('tesoreservas')->insert([['id' => 1, 'fecha' => '2025-06-01', 'estado' => 'S', 'valor' => 9999]]);
        $db->table('tesoreservas_det')->insert([['id_reserva' => 1, 'rubro' => '1.1.01', 'fuente' => '1.2.1', 'vigencia_gasto' => '1', 'clasificacion' => '16', 'clasificador' => 'CSF', 'valor' => 30]]);
        $db->table('pptoretencionpago')->insert([$ingreso(1, 15, ['tipo' => 'egreso'])]);
        $db->table('tesopagotercerosvigant')->insert([['id_pago' => 1, 'fecha' => '2025-04-10', 'estado' => 'S', 'tercero' => '123', 'concepto' => 'Pago vigencia anterior']]);
    }

    private function crearTablas(Connection $db): void
    {
        $modificacion = fn (string $tabla): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_acuerdo INT NOT NULL, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL,
            seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL, vigencia VARCHAR(4) NOT NULL,
            fecha DATE NOT NULL, tipo_cuenta VARCHAR(1) NOT NULL, tipo VARCHAR(1) NOT NULL DEFAULT '', bpim VARCHAR(50) NOT NULL DEFAULT '', programatico VARCHAR(20) NOT NULL DEFAULT '',
            meta VARCHAR(20) NOT NULL DEFAULT '')";
        $documento = fn (string $tabla, string $columnas): array => [
            "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL, fecha DATE NOT NULL, tipo_mov VARCHAR(3) NOT NULL,
                estado VARCHAR(1) NOT NULL, {$columnas})",
            "CREATE TABLE {$tabla}_detalle (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, consvigencia INT NOT NULL, vigencia VARCHAR(4) NOT NULL, cuenta VARCHAR(45) NOT NULL,
                fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL, codigo_vigenciag VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, valor DOUBLE NOT NULL,
                tipo_mov VARCHAR(3) NOT NULL, bpim VARCHAR(50) NOT NULL DEFAULT '', indicador_producto VARCHAR(20) NOT NULL DEFAULT '', meta VARCHAR(20) NOT NULL DEFAULT '')",
        ];
        $ingreso = fn (string $tabla, string $mas = ''): string => "CREATE TABLE {$tabla} (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, idrecibo INT, cuenta VARCHAR(45), fuente VARCHAR(45),
            seccion_presupuestal VARCHAR(45), medio_pago VARCHAR(3), vigencia_gasto VARCHAR(5), vigencia VARCHAR(4), valor DOUBLE, tipo VARCHAR(10) NOT NULL DEFAULT ''{$mas})";
        foreach ([
            "CREATE TABLE terceros (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cedulanit VARCHAR(20), razonsocial VARCHAR(200), nombre1 VARCHAR(50), nombre2 VARCHAR(50),
                apellido1 VARCHAR(50), apellido2 VARCHAR(50), persona INT NOT NULL DEFAULT 2)",
            'CREATE TABLE ccpetacuerdos (id_acuerdo INT PRIMARY KEY, consecutivo VARCHAR(20), tipo_acto_adm INT, estado VARCHAR(1))',
            "CREATE TABLE ccpetinicialgastosfun (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, cuenta VARCHAR(45) NOT NULL, fuente VARCHAR(45) NOT NULL, seccion_presupuestal VARCHAR(45) NOT NULL,
                vigencia_gasto VARCHAR(5) NOT NULL, medio_pago VARCHAR(3) NOT NULL, vigencia VARCHAR(4) NOT NULL, valor DOUBLE NOT NULL)",
            'CREATE TABLE ccpetinicialing LIKE ccpetinicialgastosfun',
            $modificacion('ccpet_adiciones'),
            $modificacion('ccpet_reducciones'),
            $modificacion('ccpet_traslados'),
            ...$documento('ccpetcdp', "solicita VARCHAR(100) NOT NULL DEFAULT '', objeto VARCHAR(200) NOT NULL DEFAULT ''"),
            ...$documento('ccpetrp', "tercero VARCHAR(20) NOT NULL DEFAULT '', detalle VARCHAR(200) NOT NULL DEFAULT ''"),
            'CREATE TABLE humnomina (id_nom INT PRIMARY KEY, tipo VARCHAR(2))',
            'CREATE TABLE humnomina_aprobado (id_aprob INT PRIMARY KEY, id_nom INT, id_rp INT, vigencia VARCHAR(4), estado VARCHAR(1), fecha DATE, tercero VARCHAR(20))',
            'CREATE TABLE tesoordenpago (id_orden INT, fecha DATE, estado VARCHAR(1), tercero VARCHAR(20), conceptorden VARCHAR(200), tipo_mov VARCHAR(3))',
            "CREATE TABLE tesoordenpago_det (id_det INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_orden INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                codigo_vigenciag VARCHAR(5), medio_pago VARCHAR(3), valor DOUBLE, vigencia VARCHAR(4), bpim VARCHAR(50) NOT NULL DEFAULT '', indicador_producto VARCHAR(20) NOT NULL DEFAULT '',
                meta VARCHAR(20) NOT NULL DEFAULT '')",
            'CREATE TABLE tesoegresos (id_egreso INT, id_orden INT, fecha DATE, estado VARCHAR(1), tercero VARCHAR(20), concepto VARCHAR(200), tipo_mov VARCHAR(3))',
            'CREATE TABLE tesoegresosnomina (id_egreso INT PRIMARY KEY, id_orden INT, vigencia VARCHAR(4), fecha DATE, estado VARCHAR(1), tercero VARCHAR(20), concepto VARCHAR(200))',
            "CREATE TABLE tesoegresosnomina_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_egreso INT, cuentap VARCHAR(45), fuente VARCHAR(45), seccion_presupuestal VARCHAR(45),
                vigencia_gasto VARCHAR(5), medio_pago VARCHAR(3), valordevengado DOUBLE, tipo VARCHAR(3), bpin VARCHAR(50) NOT NULL DEFAULT '',
                indicador_producto VARCHAR(20) NOT NULL DEFAULT '', meta VARCHAR(20) NOT NULL DEFAULT '')",
            'CREATE TABLE ccpproyectospresupuesto (id INT PRIMARY KEY, idunidadej VARCHAR(2), codigo VARCHAR(50), vigencia INT, nombre VARCHAR(200))',
            "CREATE TABLE ccpproyectospresupuesto_presupuesto (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, codproyecto INT, id_fuente VARCHAR(20), medio_pago VARCHAR(3),
                indicador_producto VARCHAR(11), vigencia_gasto VARCHAR(5), valorcsf DOUBLE, valorssf DOUBLE, metas VARCHAR(20))",
            'CREATE TABLE tesoreciboscaja (id_recibos INT PRIMARY KEY, fecha DATE, estado VARCHAR(1), tipo VARCHAR(2), id_recaudo INT, descripcion VARCHAR(200))',
            $ingreso('pptorecibocajappto'),
            'CREATE TABLE tesorecaudos (id_recaudo INT PRIMARY KEY, tercero VARCHAR(20))',
            'CREATE TABLE tesoliquidapredial (idpredial INT PRIMARY KEY, tercero VARCHAR(20))',
            'CREATE TABLE tesoindustria (id_industria INT PRIMARY KEY, tercero VARCHAR(20))',
            'CREATE TABLE tesoreservas (id INT PRIMARY KEY, fecha DATE, estado VARCHAR(1), valor DOUBLE)',
            "CREATE TABLE tesoreservas_det (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, id_reserva INT, rubro VARCHAR(45), fuente VARCHAR(45), vigencia_gasto VARCHAR(5),
                clasificacion INT, clasificador VARCHAR(30), valor DOUBLE)",
            $ingreso('pptoretencionpago'),
            'CREATE TABLE tesopagotercerosvigant (id_pago INT PRIMARY KEY, fecha DATE, estado VARCHAR(1), tercero VARCHAR(20), concepto VARCHAR(200))',
        ] as $sql) {
            $db->statement($sql);
        }
    }
}
