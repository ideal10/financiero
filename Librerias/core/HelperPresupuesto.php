<?php
require_once BASE_URL.'/Librerias/core/Helpers.php';

/**
    * Retorna todas las dependencias que encuentre en estado 'S' activo
    * @return array retorna array con id, codigo dependencia y nombre
*/
function getAllDependencias() {
    $con = new Mysql();
    $sql = "
        SELECT
            id,
            id_seccion_presupuestal AS codigo,
            nombre
        FROM
            pptoseccion_presupuestal
        WHERE
            estado = 'S'
        ORDER BY
            id ASC
    ";
    $row = $con->select_all($sql);
    return $row;
}

function ultimaVersionCatalogoIngresos() {
    $con = new Mysql();
    $sql = "
        SELECT 
            MAX(version) AS ultima_version
        FROM 
            cuentasingresosccpet
    ";
    return $con->select($sql)['ultima_version'];
}

function ultimaVersionCatalogoGastos() {
    $con = new Mysql();
    $sql = "
        SELECT 
            MAX(version) AS ultima_version
        FROM 
            cuentasccpet
    ";
    return $con->select($sql)['ultima_version'];
}