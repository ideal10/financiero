<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Contrato;

use App\Audit\AuditContext;
use Illuminate\Database\Connection;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\GestionHumana\ParametrosNomina\ParametrosNomina;
use Modules\GestionHumana\ParametrosNomina\ParametrosNominaRepository;
use Tests\Unit\RunsMigration;
use Tests\Unit\ThrowawayDatabase;

/** Las tablas de un contrato laboral como en producción, con lo que se puede escoger. Sin contratos. */
trait TablasContrato
{
    use RunsMigration;
    use ThrowawayDatabase;

    private function contratoDatabase(): Connection
    {
        $con = $this->throwawayDatabase();
        $condiciones = 'tipo TINYINT NOT NULL, periodo INT NOT NULL, fecha_inicial DATETIME NOT NULL, fecha_final DATETIME NOT NULL, fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, banco VARCHAR(10) NOT NULL,
            cuenta VARCHAR(50) NOT NULL, cargo_id INT NOT NULL, jornada TEXT NOT NULL, contrato TEXT NOT NULL';
        foreach ([
            "CREATE TABLE hum_contratos (id INT AUTO_INCREMENT PRIMARY KEY, tercero VARCHAR(50) NOT NULL, $condiciones, automatico TINYINT NOT NULL DEFAULT 0, descuento TINYINT NOT NULL DEFAULT 0, estado VARCHAR(20) NOT NULL DEFAULT 'ACTIVO',
                tipo_vinculacion VARCHAR(20) NOT NULL DEFAULT '') ENGINE=InnoDB",
            "CREATE TABLE hum_contratos_renovacion (id INT AUTO_INCREMENT PRIMARY KEY, novedad_id INT NOT NULL, tercero VARCHAR(50) NOT NULL, $condiciones) ENGINE=InnoDB",
            'CREATE TABLE hum_contratos_novedades (id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT NOT NULL, tipo INT NOT NULL, motivo_id INT NOT NULL DEFAULT 0, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, fecha_retiro DATE NULL) ENGINE=InnoDB',
            'CREATE TABLE hum_contratos_motivos (id INT AUTO_INCREMENT PRIMARY KEY, motivo VARCHAR(100) NOT NULL) ENGINE=InnoDB COLLATE=utf8mb4_unicode_ci',
            "INSERT INTO hum_contratos_motivos VALUES (1, 'RENUNCIA'), (2, 'PENSION')",
            'CREATE TABLE hum_novedadespagos_cab (id DOUBLE AUTO_INCREMENT PRIMARY KEY, mes VARCHAR(2), vigencia VARCHAR(4), estado VARCHAR(1), fecha_nueva DATE) ENGINE=InnoDB',
            'CREATE TABLE hum_novedadespagos (id DOUBLE AUTO_INCREMENT PRIMARY KEY, codigo DOUBLE, idfun DOUBLE) ENGINE=InnoDB',
            'CREATE TABLE hum_contratos_ptto (id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT NOT NULL, vinculacion VARCHAR(1) NOT NULL, ptto_salario VARCHAR(1) NOT NULL, ptto_pago VARCHAR(1) NOT NULL, unidad_id VARCHAR(10) NOT NULL, seccion_id VARCHAR(10) NOT NULL,
                cc_id VARCHAR(10) NOT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, ptto_para VARCHAR(1) NOT NULL, fuente VARCHAR(30) NOT NULL, id_bpin VARCHAR(25) NOT NULL, indicador VARCHAR(10) NOT NULL, meta VARCHAR(200) NOT NULL) ENGINE=InnoDB',
            "CREATE TABLE hum_contratos_ptto_pagos (id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT NOT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, unidad VARCHAR(10) NOT NULL, seccion VARCHAR(10) NOT NULL, centro VARCHAR(10) NOT NULL,
                porcentaje DOUBLE NOT NULL, estado VARCHAR(1) NOT NULL DEFAULT 'S') ENGINE=InnoDB",
            'CREATE TABLE hum_contratos_seguridad (id INT AUTO_INCREMENT PRIMARY KEY, contrato_id INT NOT NULL, fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, tercero_eps VARCHAR(30) NOT NULL, tercero_arl VARCHAR(30) NOT NULL, tercero_afp VARCHAR(30) NOT NULL,
                tercero_fondo VARCHAR(30) NOT NULL, fecha_eps DATETIME NOT NULL, fecha_arl DATETIME NOT NULL, fecha_afp DATETIME NOT NULL, fecha_fondo DATETIME NOT NULL, cesantias VARCHAR(1) NOT NULL, riesgo_id INT NOT NULL, salud FLOAT NOT NULL, pension FLOAT NOT NULL) ENGINE=InnoDB',
            'CREATE TABLE hum_contratos_anexos (id INT AUTO_INCREMENT PRIMARY KEY, tipo VARCHAR(20) NOT NULL, documento_id INT NOT NULL, ruta VARCHAR(50) NOT NULL) ENGINE=InnoDB',
            "CREATE TABLE auditoria (id BIGINT AUTO_INCREMENT PRIMARY KEY, modulo_id INT, opcion_id INT NOT NULL, usuario_id INT NOT NULL, accion ENUM('crear','editar','anular','eliminar','reversar','reflejar','exportar','cerrar','reabrir'), ip VARCHAR(100) NOT NULL,
                nombre_funcion VARCHAR(300), fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, consecutivo TEXT NOT NULL, detalle TEXT NOT NULL) ENGINE=InnoDB",
            // ANA ocupa el cargo 1; el 2 está vacante. El tercero 50 está inactivo y el 900 es la EPS.
            'CREATE TABLE terceros (id_tercero INT PRIMARY KEY, cedulanit VARCHAR(30), tipodoc INT, persona VARCHAR(1), nombre1 VARCHAR(100), nombre2 VARCHAR(100), apellido1 VARCHAR(100), apellido2 VARCHAR(100), razonsocial VARCHAR(200), direccion VARCHAR(200), estado VARCHAR(1)) ENGINE=InnoDB',
            "INSERT INTO terceros VALUES (1, '10', 1, '2', 'ANA', '', 'RUIZ', '', '', 'CALLE 1', 'S'), (2, '20', 1, '2', 'LUIS', '', 'PAZ', '', '', '', 'S'), (5, '50', 1, '2', 'EVA', '', 'SOL', '', '', '', 'N'), (9, '900', 2, '1', '', '', '', '', 'EPS UNO', '', 'S')",
            "CREATE TABLE docindentidad (id_tipodocid INT, nombre VARCHAR(50))",
            "INSERT INTO docindentidad VALUES (1, 'Cédula de ciudadanía')",
            'CREATE TABLE teso_cuentas_terceros (id INT PRIMARY KEY, id_tercero INT, codigo_banco VARCHAR(10), numero_cuenta VARCHAR(50))',
            "INSERT INTO teso_cuentas_terceros VALUES (1, 1, '07', '111'), (2, 1, '07', '222'), (3, 2, '07', '333')",
            'CREATE TABLE hum_bancosfun (codigo VARCHAR(10), nombre VARCHAR(100))',
            "INSERT INTO hum_bancosfun VALUES ('07', 'BANCO S.A.')",
            'CREATE TABLE planaccargos (codcargo INT PRIMARY KEY, nombrecargo VARCHAR(100), clasificacion INT, dependencia VARCHAR(10))',
            "INSERT INTO planaccargos VALUES (1, 'Conductor', 1, '01'), (2, 'Auxiliar', 1, '01')",
            'CREATE TABLE planacareas (codarea VARCHAR(10), nombrearea VARCHAR(100))',
            "INSERT INTO planacareas VALUES ('01', 'GOBIERNO')",
            'CREATE TABLE humnivelsalarial (id_nivel INT, nombre VARCHAR(100))',
            "INSERT INTO humnivelsalarial VALUES (1, 'NIVEL 1')",
            'CREATE TABLE '.NivelSalarialRepository::VALORES.' (nivel_id INT, vigencia INT, valor DOUBLE)',
            'INSERT INTO '.NivelSalarialRepository::VALORES.' VALUES (1, 2026, 1000000)',
            'CREATE TABLE planestructura_terceros (codestter INT PRIMARY KEY, codcargo INT, cedulanit VARCHAR(30), estado VARCHAR(1))',
            "INSERT INTO planestructura_terceros VALUES (1, 1, '10', 'S'), (2, 2, '20', 'N')",
            'CREATE TABLE humperiodos (id_periodo INT PRIMARY KEY, nombre VARCHAR(50))',
            "INSERT INTO humperiodos VALUES (1, 'MENSUAL'), (2, 'QUINCENAL')",
            'CREATE TABLE pptouniejecu (id_cc VARCHAR(10), nombre VARCHAR(100), estado VARCHAR(1))',
            "INSERT INTO pptouniejecu VALUES ('16', 'CENTRAL', 'S'), ('18', 'CONCEJO', 'S')",
            'CREATE TABLE pptoseccion_presupuestal (id INT PRIMARY KEY, id_seccion_presupuestal VARCHAR(10), id_unidad_ejecutora VARCHAR(10), nombre VARCHAR(100), estado VARCHAR(1), vigencia INT)',
            "INSERT INTO pptoseccion_presupuestal VALUES (1, '01', '16', 'CENTRAL', 'S', 2026), (2, '02', '18', 'CONCEJO', 'S', 2026)",
            'CREATE TABLE centrocosto (id_cc VARCHAR(10), nombre VARCHAR(100), estado VARCHAR(1))',
            "INSERT INTO centrocosto VALUES ('01', 'CENTRAL', 'S'), ('02', 'CONCEJO', 'S')",
            'CREATE TABLE centrocostos_seccionpresupuestal (id_cc VARCHAR(10), id_sp VARCHAR(10))',
            "INSERT INTO centrocostos_seccionpresupuestal VALUES ('01', '01'), ('02', '02')",
            'CREATE TABLE ccpproyectospresupuesto (id INT PRIMARY KEY, codigo VARCHAR(30), nombre VARCHAR(200), vigencia INT, estado VARCHAR(1))',
            "INSERT INTO ccpproyectospresupuesto VALUES (33, '2024-33', 'APOYO', 2026, 'S'), (34, '2023-34', 'VIEJO', 2025, 'S')",
            'CREATE TABLE ccpproyectospresupuesto_presupuesto (id INT PRIMARY KEY, codproyecto INT, indicador_producto VARCHAR(20), id_fuente VARCHAR(30), metas VARCHAR(50))',
            "INSERT INTO ccpproyectospresupuesto_presupuesto VALUES (1, 33, '4501', '1.2', '5'), (2, 34, '4501', '1.2', '0')",
            'CREATE TABLE ccpetproductos (codigo_indicador VARCHAR(20), indicador_producto VARCHAR(200))',
            "INSERT INTO ccpetproductos VALUES ('4501', 'Casos atendidos')",
            'CREATE TABLE ccpet_fuentes_cuipo (codigo_fuente VARCHAR(30), nombre VARCHAR(200), version VARCHAR(5))',
            "INSERT INTO ccpet_fuentes_cuipo VALUES ('1.2', 'SGP', '1'), ('1.3', 'Propios', '1')",
            'CREATE TABLE hum_nivelesarl (id INT PRIMARY KEY, detalle VARCHAR(200), tarifa DOUBLE, estado VARCHAR(1))',
            "INSERT INTO hum_nivelesarl VALUES (1, 'Oficina', 0.522, 'S')",
            'CREATE TABLE configbasica (nit VARCHAR(30), razonsocial VARCHAR(200), direccion VARCHAR(200), representante VARCHAR(200), meta TINYINT)',
            "INSERT INTO configbasica VALUES ('800', 'MUNICIPIO', 'CARRERA 1', 'Rita Mar', 1)",
            'CREATE TABLE humparafiscalesccpet (codigo VARCHAR(4), porcentaje DOUBLE)',
            "INSERT INTO humparafiscalesccpet VALUES ('21', 4), ('26', 4.5)",
            'CREATE TABLE '.ParametrosNominaRepository::TABLA." (id INT PRIMARY KEY, aprueba VARCHAR(20) DEFAULT '', ".implode(', ', array_map(static fn (array $campo): string => "{$campo[0]} VARCHAR(8) DEFAULT '0'", ParametrosNomina::CAMPOS)).')',
            'INSERT INTO '.ParametrosNominaRepository::TABLA." (id, salud_empleado, pension_empleado) VALUES (1, '21', '26')",
        ] as $sql) {
            $con->query($sql);
        }
        $this->migrate($con, '2026_12_30_000175_create_hum_contratos_cargos');
        $this->migrate($con, '2026_12_31_000183_add_cargo_preliquidacion');

        return $this->throwawayConnection();
    }

    /**
     * Lo que manda el formulario de un empleado público, con lo que se cambie.
     *
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private static function entrada(array $cambios = []): array
    {
        return $cambios + [
            'tercero' => '10', 'cargo' => '1', 'tipo_vinculacion' => 'empleado_publico', 'tipo' => '', 'periodo' => 1, 'fecha_ingreso' => '2026-02-01', 'fecha_terminacion' => '', 'banco' => '07', 'cuenta' => '111',
            'vinculacion' => 'P', 'ptto_salario' => 'F', 'ptto_pago' => 'F', 'ptto_para' => 'F', 'unidad' => '16', 'seccion' => '01', 'centro' => '01', 'proyecto' => null, 'fuente' => '',
            'forma_pago' => [['unidad' => '16', 'seccion' => '01', 'centro' => '01', 'porcentaje' => 100]],
            'eps' => '900', 'arl' => '', 'afp' => '', 'fondo' => '', 'fecha_eps' => '', 'fecha_arl' => '', 'fecha_afp' => '', 'fecha_fondo' => '', 'cesantias' => 'A', 'riesgo' => 1, 'salud' => 4, 'pension' => 4,
        ];
    }

    /** @return array<string, mixed>  el documento de un contrato de trabajo */
    private static function documento(): array
    {
        return [
            'jornada' => 2, 'horario' => ['inicio' => '08:00', 'final' => '17:30', 'inicio_sabado' => '08:00', 'final_sabado' => '12:00', 'inicio_domingo' => '', 'final_domingo' => ''],
            'empleador' => ['Pagar.'], 'trabajador' => ['Cumplir.', ' '], 'clausulas' => [['clausula' => 'Primera.', 'paragrafo' => 'Uno.'], ['clausula' => '', 'paragrafo' => '']],
        ];
    }

    private static function auditoria(): AuditContext
    {
        return new AuditContext(2, 1017, 7, '10.0.0.1', '2026-02-01 08:00:00');
    }
}
