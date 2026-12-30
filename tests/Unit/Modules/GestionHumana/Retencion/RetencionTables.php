<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\GestionHumana\Retencion;

use mysqli;

/** Las tablas de nómina que lee y escribe la retención, vacías. */
final class RetencionTables
{
    public static function crear(mysqli $con, string $datos = ''): void
    {
        $con->multi_query("CREATE TABLE humnomina (id_nom INT PRIMARY KEY, mes INT, vigencia VARCHAR(4), estado VARCHAR(1), novedad_id INT, retroactivo TINYINT DEFAULT 0, tipo TINYINT DEFAULT 1);
            CREATE TABLE humnomina_det (id_nom INT, cedulanit VARCHAR(30), tipopago VARCHAR(2), detalle VARCHAR(100), devendias DOUBLE, salud DOUBLE DEFAULT 0, pension DOUBLE DEFAULT 0, fondosolid DOUBLE DEFAULT 0, retefte DOUBLE DEFAULT 0);
            CREATE TABLE hum_novedadespagos_cab (id INT PRIMARY KEY, mes VARCHAR(2), vigencia VARCHAR(4), descripcion VARCHAR(200), estado VARCHAR(1), prenomina INT);
            CREATE TABLE hum_retencionesfun_cab (id INT AUTO_INCREMENT PRIMARY KEY, novedad_id INT, total DOUBLE, estado VARCHAR(1) DEFAULT 'S', id_nom INT DEFAULT 0, tipo_retencion VARCHAR(10), fecha DATE);
            CREATE TABLE hum_retencionesfun (id INT AUTO_INCREMENT PRIMARY KEY, fecha DATE, tiporetencion DOUBLE, docfuncionario VARCHAR(50), nomfuncionario VARCHAR(200), salbasico DOUBLE, valorretencion DOUBLE, mes VARCHAR(2), vigencia VARCHAR(4), estadopago VARCHAR(1), estado VARCHAR(1), tipopago VARCHAR(2), id_nom INT, cc VARCHAR(11), cod_funcionario VARCHAR(10), dependiente VARCHAR(1), procedimiento TINYINT NULL, vivienda DOUBLE DEFAULT 0, medicina DOUBLE DEFAULT 0, valor_calculado DOUBLE NULL, base DOUBLE NULL, pasos LONGTEXT NULL);
            CREATE TABLE auditoria (id INT AUTO_INCREMENT PRIMARY KEY, modulo_id INT, opcion_id INT, usuario_id INT, accion VARCHAR(100), ip VARCHAR(50), nombre_funcion VARCHAR(200), fecha DATETIME, consecutivo VARCHAR(50), detalle LONGTEXT);".$datos);
        while ($con->more_results()) {
            $con->next_result();
        }
    }
}
