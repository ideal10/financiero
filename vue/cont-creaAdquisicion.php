<?php 
require '../comun.inc';
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");

$out = array('error' => false);

$action = "show";

if($_GET['action'] != ''){
    $action = $_GET['action'];
}

if($action == 'show'){

    $sqlr = 'SELECT MAX(codigo) FROM conceptoscontables WHERE modulo=3 AND tipo=\'GF\' ORDER BY codigo DESC';
    $res = mysqli_query($linkbd, $sqlr);
    $row = mysqli_fetch_row($res);

    $tipo = $_GET['tipogf'];
    $conceptos = array();
    //$codigo = '';
    $codigo = $row[0]+1;

    if(strlen($codigo) === 1)
    {
        $codigo = '0'.$codigo;
    }

    $sqlr = "SELECT C.codigo, C.nombre FROM conceptoscontables C, conceptoscontableshermanos  WHERE C.modulo = '3' AND C.tipo='$tipo' AND C.codigo = CH.codigo  AND C.modulo = CH.modulo AND CH.tipo = C.tipo AND CH.principal='1'";

    $res=mysqli_query($linkbd, $sqlr);

    while ($row =mysqli_fetch_row($res))
    {
        array_push($conceptos, $row);
    }



    $sqlrS = 'SELECT id_cc, nombre FROM centrocosto WHERE estado=\'S\'';

    $resS = mysqli_query($linkbd, $sqlrS);

    $centroCostos = array();

    while($rowS = mysqli_fetch_row($resS))
    {
        array_push($centroCostos, $rowS);
    }

    $vigencia=date(Y);

    $out['codigo'] = $codigo;
    $out['vigencia'] = $vigencia;
    $out['conceptos'] = $conceptos;
    $out['centroCostos'] = $centroCostos;
}

if($action == 'buscarCuentas'){

    $sqlr = 'SELECT * FROM (SELECT cn1.cuenta,cn1.nombre,cn1.naturaleza,cn1.centrocosto,cn1.tercero,cn1.tipo,cn1.estado FROM cuentasnicsp AS cn1 INNER JOIN cuentasnicsp AS cn2 ON cn2.tipo=\'Auxiliar\'  AND cn2.cuenta LIKE CONCAT( cn1.cuenta,  \'%\' ) WHERE cn1.tipo=\'Mayor\' GROUP BY cn1.cuenta UNION SELECT cuenta,nombre,naturaleza,centrocosto,tercero,tipo,estado FROM cuentasnicsp WHERE tipo=\'Auxiliar\') AS tabla ORDER BY 1';
    
    $res = mysqli_query($linkbd, $sqlr);

    $cuentas = array();
    while($row = mysqli_fetch_row($res))
    {
        array_push($cuentas, $row);
    }
    //var_dump($cuentas);
    $out['cuentas'] = $cuentas;
}

header("Content-type: application/json");
echo json_encode($out);
die();