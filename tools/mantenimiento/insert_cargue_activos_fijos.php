<?php
require "../../comun.inc";
require "../../funciones.inc";
require "../../funcionesSP.inc.php";
session_start();
$linkbd=conectar_v7();
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ERROR);


$sqlActivos = "
    SELECT
        id,
        descripcion,
        responsable,
        cantidad,
        estado,
        referencia,
        modelo,
        serial,
        dependencia,
        ubicacion,
        fecha_compra,
        valor,
        tipo_activo
    FROM
        acti_cargue_activos
    WHERE
        estado_carga = 0
    ORDER BY
        id ASC
";
$rowActivos = mysqli_fetch_all(mysqli_query($linkbd, $sqlActivos), MYSQLI_ASSOC);

$codigo = selconsecutivo('acticrearact', 'codigo');
$fechaRegistro = "2026-04-01"; //Fecha manual con el que quiere contabilizar

$sqlInsertCab = "
    INSERT INTO acticrearact (
        codigo,
        fechareg,
        origen,
        documento,
        valor,
        estado,
        tipo_mov
    ) VALUES (
        $codigo,
        '$fechaRegistro',
        7,
        '',
        0,
        'S',
        101
    )
";
mysqli_query($linkbd, $sqlInsertCab);

foreach ($rowActivos as $activo) {
    // Obtener placa
    $sqlPlaca = "SELECT MAX(SUBSTR(placa, 7, 4) * 1) AS consecutivo FROM acticrearact_det WHERE SUBSTR(placa, 1, 6) LIKE '$activo[tipo_activo]%' AND tipo_mov = '101' ORDER BY placa ASC";
    $rowPlaca = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlPlaca));
    $orden = $rowPlaca['consecutivo'] + 1;
    $placa = $activo['tipo_activo'].substr("0000".$orden, -4);

    //Clase
    $clase = substr($activo['tipo_activo'], 0, 1);
    //Grupo
    $grupo = substr($activo['tipo_activo'], 1, 2);
    //Tipo
    $tipo = substr($activo['tipo_activo'], 3, 3);

    //Dependencia
    $sqlDependencia = "SELECT codarea FROM planacareas WHERE nombrearea LIKE '$activo[dependencia]'";
    $rowDependencia = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlDependencia));
    $codigoDependencia = $rowDependencia['codarea'];

    //Ubicacion
    $sqlUbicacion = "SELECT id_cc FROM actiubicacion WHERE nombre = '$activo[ubicacion]'";
    $rowUbicacion = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlUbicacion));
    $codigoUbicacion = $rowUbicacion['id_cc'];

    //Centro costos
    $centroCostos = '01';

    //Vigencia
    $vigencia = date('Y', strtotime($activo['fecha_compra']));

    //Disposición de activo
    $disposicionActivo = 1;

    $sqlInsertDet = "INSERT INTO acticrearact_det (
        codigo, 
        placa, 
        nombre, 
        clasificacion, 
        grupo, 
        tipo, 
        area,
        ubicacion, 
        cc, 
        dispoact, 
        valor, 
        saldodepact,
        referencia, 
        modelo, 
        serial, 
        estadoactivo, 
        fechacom, 
        fechact, 
        unidadmed, 
        bloque,  
        tipo_mov, 
        vigencia, 
        estado
    ) VALUES (
        $codigo,
        $placa,
        '$activo[descripcion]',
        '$clase',
        '$grupo',
        '$tipo',
        '$codigoDependencia',
        '$codigoUbicacion',
        '$centroCostos',
        $disposicionActivo,
        '$activo[valor]',
        '$activo[valor]',
        '$activo[referencia]',
        '$activo[modelo]',
        '$activo[serial]',
        '$activo[estado]',
        '$activo[fecha_compra]',
        '$activo[fecha_compra]',
        1,
        1,
        101,
        '$vigencia',
        'S'
    )";
    mysqli_query($linkbd, $sqlInsertDet);
    
    $sqlInsertResponsable = "
        INSERT INTO acticrearact_det_responsable (
            tercero,
            placa,
            estado
        ) VALUES (
            '$activo[responsable]',
            '$placa',
            'S'
        )
    ";
    mysqli_query($linkbd, $sqlInsertResponsable);

    $sqlUpdateInicial = "
        UPDATE acti_cargue_activos
        SET placa_ideal = '$placa', estado_carga = 1
        WHERE id = '$activo[id]'
    ";
    mysqli_query($linkbd, $sqlUpdateInicial);


}

echo "Proceso de cargue de activos inicial terminado";

?>