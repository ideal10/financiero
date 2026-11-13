<?php
	require '../../comun.inc';
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$out = ['error' => false];

	$action="show";

    if(isset($_GET['action'])){
        $action=$_GET['action'];
    }

    if($action == "show")
    {

        $id = $_GET['id'];

        $sqlCabecera = "SELECT id_acuerdo,concepto,fecha,vigencia,valor FROM tesosuperavit WHERE id = $id ";
        $resCabecera = mysqli_query($linkbd,$sqlCabecera);
        $rowCabecera = $resCabecera instanceof \mysqli_result ? mysqli_fetch_row($resCabecera) : null;

        $sqlAcuerdo = "SELECT numero_acuerdo FROM ccpetacuerdos WHERE id_acuerdo = $rowCabecera[0]";
        $resAcuerdo = mysqli_query($linkbd,$sqlAcuerdo);
        $rowAcuerdo = $resAcuerdo instanceof \mysqli_result ? mysqli_fetch_row($resAcuerdo) : null;

        $acuerdo    = $rowCabecera[0]. ' - '.$rowAcuerdo[0];
        $concepto   = $rowCabecera[1];
        $fecha      = $rowCabecera[2];
        $vigencia   = $rowCabecera[3];
        $valorTotal = $rowCabecera[4];

        $sqlDetalles = "SELECT rubro,fuente,vigencia_gasto,clasificador,valor,clasificador_superavit FROM tesosuperavit_det WHERE id_tesosuperavit = $id ";
        $resDetalles = mysqli_query($linkbd,$sqlDetalles);
        $detalles = [];

        while($rowDetalles = $resDetalles instanceof \mysqli_result ? mysqli_fetch_row($resDetalles) : null)
        {
            array_push($detalles,$rowDetalles);
        }

        $out['acuerdo']    = $acuerdo;
        $out['concepto']   = $concepto;
        $out['fecha']      = $fecha;
        $out['vigencia']   = $vigencia;
        $out['valorTotal'] = $valorTotal;
        $out['detalles']   = $detalles;
    }





header("Content-type: application/json");
echo json_encode($out);
die();

?>
