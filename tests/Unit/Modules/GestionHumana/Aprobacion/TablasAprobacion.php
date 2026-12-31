<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Aprobacion;

use App\Audit\AuditContext;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use mysqli;
use Tests\Unit\Modules\Contabilidad\Comprobante\VoucherDatabase;

/**
 * La liquidación 5 de abril de 2026: 11 gana 1.000 de sueldo y 200 de prima, le descuentan 50 y
 * aporta 40; 12, de inversión en educación (sector 22), gana 500. El empleador aporta 85 de salud
 * por 11. La planilla 6 son los mismos aportes.
 */
trait TablasAprobacion
{
    use VoucherDatabase;

    private function tablasAprobacion(): mysqli
    {
        $con = $this->voucherDatabase();
        $this->createConceptAccountsTable($con);
        $valores = 'devendias DOUBLE NOT NULL DEFAULT 0, salud DOUBLE NOT NULL DEFAULT 0, saludemp DOUBLE NOT NULL DEFAULT 0, pension DOUBLE NOT NULL DEFAULT 0, pensionemp DOUBLE NOT NULL DEFAULT 0, fondosolid DOUBLE NOT NULL DEFAULT 0, retefte DOUBLE NOT NULL DEFAULT 0, otrasdeduc DOUBLE NOT NULL DEFAULT 0, netopagar DOUBLE NOT NULL DEFAULT 0, cajacf DOUBLE NOT NULL DEFAULT 0, sena DOUBLE NOT NULL DEFAULT 0, icbf DOUBLE NOT NULL DEFAULT 0, instecnicos DOUBLE NOT NULL DEFAULT 0, esap DOUBLE NOT NULL DEFAULT 0, arp DOUBLE NOT NULL DEFAULT 0';
        $textos = "tercero_eps VARCHAR(15) NOT NULL DEFAULT '800', tercero_arl VARCHAR(15) NOT NULL DEFAULT '801', tercero_afp VARCHAR(15) NOT NULL DEFAULT '802', ptto_salario VARCHAR(1) NOT NULL DEFAULT 'F', ptto_pago VARCHAR(1) NOT NULL DEFAULT 'F', ptto_para VARCHAR(1) NOT NULL DEFAULT 'F', indicador_producto VARCHAR(50) NOT NULL DEFAULT ''";
        $con->multi_query("CREATE TABLE humnomina (id_nom INT PRIMARY KEY, estado VARCHAR(1), tipo TINYINT, descripcion VARCHAR(50), mes INT, vigencia INT);
            CREATE TABLE humnomina_det (id INT AUTO_INCREMENT PRIMARY KEY, id_nom INT, cedulanit VARCHAR(30), idfuncionario VARCHAR(10), tipopago VARCHAR(2), cc VARCHAR(2) NOT NULL DEFAULT '01', tipo_contrato TINYINT NOT NULL DEFAULT 1, $valores, $textos);
            CREATE TABLE humnomina_det_desc (id INT AUTO_INCREMENT PRIMARY KEY, id_nom INT, descripcion TEXT, valor INT, tipo_pago VARCHAR(10), tipo_retencion VARCHAR(10), tipo_descuento VARCHAR(10), contrato_id INT, id_descuento INT);
            CREATE TABLE humretenempleados (id INT, modo_pago VARCHAR(3));
            CREATE TABLE humvariablesretenciones (codigo VARCHAR(5), beneficiario VARCHAR(20));
            CREATE TABLE humvariablesretenciones_det (codigo VARCHAR(5), cuenta VARCHAR(10), credito VARCHAR(1), fechainicial DATE);
            CREATE TABLE tesomediodepagossf (id INT, cuentacontable VARCHAR(10));
            CREATE TABLE humparametrosliquida (sueldo VARCHAR(2), aprendiz_sena VARCHAR(2), salud_empleador VARCHAR(2), salud_empleado VARCHAR(2), pension_empleador VARCHAR(2), pension_empleado VARCHAR(2), cajacompensacion VARCHAR(2), arp VARCHAR(2), icbf VARCHAR(2), sena VARCHAR(2), esap VARCHAR(2), iti VARCHAR(2));
            CREATE TABLE configbasica (nit VARCHAR(20), cajac_doc VARCHAR(20), icbf_doc VARCHAR(20), sena_doc VARCHAR(20), esap_cod VARCHAR(20), istec_doc VARCHAR(20));
            CREATE TABLE ccpethumvariables (codigo VARCHAR(2), nombre VARCHAR(50), funcionamiento VARCHAR(2), inversion VARCHAR(2), gastoscomerc VARCHAR(2), estado VARCHAR(1));
            CREATE TABLE humparafiscalesccpet_det (id_det INT AUTO_INCREMENT PRIMARY KEY, codigo VARCHAR(2), funcionamiento VARCHAR(2), inversion VARCHAR(2), gastoscomerc VARCHAR(2), estado VARCHAR(1));
            CREATE TABLE ccpet_cuentasectores (id INT, id_sector VARCHAR(2), id_cuenta VARCHAR(4));
            CREATE TABLE humnomina_aprobado (id_aprob INT, id_nom INT, fecha DATE, estado VARCHAR(1), tipo_mov VARCHAR(3), id_cdp INT, tercero VARCHAR(50), ntercero VARCHAR(20), persoaprobo VARCHAR(20), vigencia VARCHAR(4), id_solicitud INT, descripcion TEXT, id_rp INT);
            CREATE TABLE tesoegresosnomina (id_egreso INT, id_orden INT, estado VARCHAR(1));
            CREATE TABLE dominios (nombre_dominio VARCHAR(50), valor_inicial VARCHAR(50), valor_final VARCHAR(50));
            CREATE TABLE auditoria (id INT AUTO_INCREMENT PRIMARY KEY, modulo_id INT, opcion_id INT, usuario_id INT, accion VARCHAR(20), ip VARCHAR(50), nombre_funcion VARCHAR(100), fecha DATETIME, consecutivo VARCHAR(50), detalle LONGTEXT);
            CREATE TABLE hum_nom_cdp_rp (id INT AUTO_INCREMENT PRIMARY KEY, nomina INT, cdp INT, rp INT, vigencia INT, estado VARCHAR(2), solicitud INT);
            CREATE TABLE ccpetcdp (consvigencia INT, vigencia INT, tipo_mov VARCHAR(3), valor DOUBLE);
            CREATE TABLE ccpet_solicitudnomina_cdp_cab (consecutivo INT, vigencia INT, estado VARCHAR(1), total DOUBLE);
            CREATE TABLE ccpetrp (consvigencia INT, idcdp INT, vigencia INT, tipo_mov VARCHAR(3), estado VARCHAR(1), valor DOUBLE, fecha DATE, tercero VARCHAR(20));
            INSERT INTO humnomina VALUES (5, 'S', 1, 'ABRIL', 4, 2026), (6, 'S', 2, 'PLANILLA', 4, 2026), (90, 'N', 1, 'OTRA', 4, 2026);
            INSERT INTO humnomina_det (id_nom, cedulanit, idfuncionario, tipopago, devendias, salud, otrasdeduc, netopagar) VALUES (5, '11', 1, '01', 1000, 40, 50, 910), (5, '11', 1, '06', 200, 0, 0, 200);
            INSERT INTO humnomina_det (id_nom, cedulanit, idfuncionario, tipopago, devendias, netopagar, ptto_salario, indicador_producto) VALUES (5, '12', 2, '01', 500, 500, 'I', '220100100');
            INSERT INTO humnomina_det (id_nom, cedulanit, idfuncionario, tipopago, saludemp, cajacf) VALUES (6, '11', 1, '01', 85, 30);
            INSERT INTO humnomina_det_desc (id_nom, descripcion, valor, tipo_pago, tipo_retencion, tipo_descuento, contrato_id, id_descuento) VALUES (5, 'LIBRANZA', 50, '01', '07', 'DE', 1, 3), (5, 'DE OTRO CONTRATO', 9, '01', '07', 'DE', 2, 3);
            INSERT INTO humretenempleados VALUES (3, 'CSF');
            INSERT INTO humvariablesretenciones VALUES ('07', '900');
            INSERT INTO humvariablesretenciones_det VALUES ('07', '242490', 'S', '2021-01-01'), ('07', '242499', 'S', '2025-01-01');
            INSERT INTO humparametrosliquida VALUES ('01', '0', '26', '34', '25', '35', '28', '29', '30', '31', '32', '33');
            INSERT INTO configbasica VALUES ('899', '803', '', '', '', '');
            INSERT INTO ccpethumvariables VALUES ('01', 'SUELDO', '01', '01', '', 'S'), ('06', 'PRIMA', '06', '06', '', 'S');
            INSERT INTO humparafiscalesccpet_det (codigo, funcionamiento, inversion, gastoscomerc, estado) VALUES ('26', '26', '26', '', 'S'), ('34', '34', '34', '', 'S'), ('28', '28', '28', '', 'S');
            INSERT INTO ccpet_cuentasectores VALUES (1, '22', '5501'), (2, '19', '5502');
            INSERT INTO conceptoscontables_det (codigo, tipo, tipocuenta, cuenta, cc, debito, credito, estado, modulo, fechainicial, asociado_a, destino_compra) VALUES
                ('01', 'F', 'N', '510199', '01', 'S', 'N', 'S', '2', '2021-01-01', '251199', ''), ('01', 'F', 'N', '510101', '01', 'S', 'N', 'S', '2', '2025-01-01', '251101', ''), ('01', 'F', 'N', '999999', '01', 'S', 'N', 'S', '4', '2026-01-01', '999999', ''),
                ('01', 'IN', 'N', '550201', '01', 'S', 'N', 'S', '2', '2025-01-01', '251101', ''), ('01', 'IN', 'N', '550101', '01', 'S', 'N', 'S', '2', '2025-01-01', '251101', ''),
                ('06', 'F', 'N', '510106', '01', 'S', 'N', 'S', '2', '2025-01-01', '251106', ''),
                ('34', 'F', 'N', '242402', '01', 'N', 'S', 'S', '2', '2021-01-01', '', ''), ('26', 'F', 'N', '510303', '01', 'S', 'N', 'S', '2', '2021-01-01', '242403', ''), ('28', 'F', 'N', '510302', '01', 'S', 'N', 'S', '2', '2021-01-01', '242404', '');
            INSERT INTO cuentasnicsp VALUES ('510101', 'Sueldos', '', '', '', '', 'S');
            INSERT INTO terceros (cedulanit, persona, nombre1, nombre2, apellido1, apellido2, razonsocial) VALUES ('11', 2, 'ANA', '', 'RUIZ', 'PAZ', ''), ('12', 2, 'LUIS', '', 'MORA', '', ''), ('700', 1, '', '', '', '', 'OPERADOR PILA');
            INSERT INTO dominios VALUES ('PERMISO_MODIFICA_DOC', '1', '2026-04-01');
            INSERT INTO hum_nom_cdp_rp (nomina, cdp, rp, vigencia, estado, solicitud) VALUES (5, 7, 20, 2026, 'S', 3), (5, 7, 21, 2026, 'S', 3), (6, 8, 22, 2026, 'S', 4);
            INSERT INTO ccpetcdp VALUES (7, 2026, '201', 1700), (8, 2026, '201', 115);
            INSERT INTO ccpet_solicitudnomina_cdp_cab VALUES (3, 2026, 'S', 1700), (4, 2026, 'S', 115);
            INSERT INTO ccpetrp VALUES (20, 7, 2026, '201', 'S', 1200, '2026-04-09', '11'), (21, 7, 2026, '201', 'S', 500, '2026-04-10', '12'), (22, 8, 2026, '201', 'S', 115, '2026-04-10', '700')");
        while ($con->more_results()) {
            $con->next_result();
        }

        return $con;
    }

    private function guardia(mysqli $con): WriteGuard
    {
        return WriteGuard::forUser(new PeriodoCerrado($con), '1');
    }

    private function auditoria(): AuditContext
    {
        return new AuditContext(2, 855, 1, '127.0.0.1', '2026-12-31 08:00:00');
    }

    /** @return list<list<string>> */
    private function filas(mysqli $con, string $sql): array
    {
        return array_map(static fn (array $fila): array => array_map(strval(...), $fila), $con->query($sql)->fetch_all());
    }
}
