<?php
	require_once '../../comun.inc';
	require '../../funciones.inc';

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	if(isset($_GET['accion'])){
		$accion = $_GET['accion'];
		switch ($accion){
			case 'sel1':{
				$sqltt = "SELECT codigo FROM redglobal WHERE tipo = 'IN'";
				$restt = mysqli_query($linkbd,$sqltt);
				$rowtt = mysqli_fetch_row($restt);
				$unidadlocal = $rowtt[0];
				$datosproceso1 = array();
				$sql = "SELECT T1.id_trasladocab, T1.fecha, T1.ncuentaban1, T1.tercero1, T1.tipo_traslado, T1.valor, T2.concepto, T2.vigencia, T2.origen FROM tesotraslados AS T1 INNER JOIN tesotraslados_cab AS T2 ON T1.id_trasladocab = T2.id_consignacion WHERE T2.estado = 'S' AND T1.fecha BETWEEN '".$_POST['fecha1']."' AND '".$_POST['fecha2']."' ORDER BY T1.id_trasladocab ASC";
				$res = mysqli_query($linkbd,$sql);
				while($row = mysqli_fetch_row($res)){
					if($row[8] != ''){
						if($row[8] == $unidadlocal){
							$varcuenta = $vardebito = $varcredito = '';
							$datos = array();
							$sqlcuen = "SELECT cuenta FROM tesobancosctas WHERE ncuentaban = '$row[2]'";
							$rescuen = mysqli_query($linkbd,$sqlcuen);
							$rowcuen = mysqli_fetch_row($rescuen);
							$sqlcomp= "SELECT cuenta, detalle, valdebito, valcredito FROM comprobante_det WHERE tipo_comp = '10' AND  vigencia ='$row[7]' AND numerotipo = '$row[0]' AND cuenta = '$rowcuen[0]'";
							$rescomp = mysqli_query($linkbd,$sqlcomp);
							$rowcomp = mysqli_fetch_row($rescomp);
							if(trim($rowcomp[0]) != ''){
								$varcuenta = trim($rowcomp[0]);
							}
							else{
								$varcuenta = '-';
							}
							if($rowcomp[2] != ''){
								$vardebito = $rowcomp[2];
							}
							else{
								$vardebito = 0;
							}
							if($rowcomp[3] != ''){
								$varcredito = $rowcomp[3];
							}
							else{
								$varcredito = 0;
							}
							array_push($datos, $row[0]);
							array_push($datos, $row[1]);
							array_push($datos, $row[2]);
							array_push($datos, $row[3]);
							array_push($datos, $row[4]);
							array_push($datos, $row[5]);
							array_push($datos, $row[6]);
							array_push($datos, $row[7]);
							array_push($datos, $varcuenta);
							array_push($datos, $rowcomp[1]);
							array_push($datos, $vardebito);
							array_push($datos, $varcredito);
							array_push($datosproceso1, $datos);
						}
					}

				}
				$out['datosproceso1'] = $datosproceso1;
			}break;
		}
	}

	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>