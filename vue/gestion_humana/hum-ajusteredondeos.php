<?php
	require_once '../../comun.inc';
	require '../../funciones.inc';
	require '../../funcionesnomima.inc';

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	if(isset($_GET['accion'])){
		$accion = $_GET['accion'];
		switch ($accion){
			case 'datosiniciales':{
				$numnomina = $_GET['numnomina'];
				$datosfuncionarios = array();
				$sql = "SELECT tipopago, detalle, cedulanit, idfuncionario, salud, saludemp, totalsalud, pension, pensionemp, totalpension, fondosolid, arp, cajacf, sena, icbf, instecnicos, esap, retefte, otrasdeduc, totaldeduc, netopagar, id FROM humnomina_det WHERE id_nom = '$numnomina' ORDER BY idfuncionario, tipopago";
				$res = mysqli_query($linkbd,$sql);
				while($row = mysqli_fetch_assoc($res)){
					$datos = array();
					$nombrefun = itemfuncionarios($row['idfuncionario'],'7');
					array_push($datos, $row['tipopago']);
					array_push($datos, $row['detalle']);
					array_push($datos, $row['cedulanit']);
					array_push($datos, $nombrefun);
					array_push($datos, $row['salud']);
					array_push($datos, $row['saludemp']);
					array_push($datos, $row['totalsalud']);
					array_push($datos, $row['pension']);
					array_push($datos, $row['pensionemp']);
					array_push($datos, $row['totalpension']);
					array_push($datos, $row['fondosolid']);
					array_push($datos, $row['arp']);
					array_push($datos, $row['cajacf']);
					array_push($datos, $row['sena']);
					array_push($datos, $row['icbf']);
					array_push($datos, $row['instecnicos']);
					array_push($datos, $row['esap']);
					array_push($datos, $row['retefte']);
					array_push($datos, $row['otrasdeduc']);
					array_push($datos, $row['totaldeduc']);
					array_push($datos, $row['netopagar']);
					array_push($datos, $row['id']);
					array_push($datosfuncionarios, $datos);
				}
				$out['datosfuncionarios'] = $datosfuncionarios;
			}break;
		}
	}

	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>