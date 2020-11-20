<?php
	require '../comun.inc';
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	function selconsecutivo($base,$campo)
	{
		$conexion=conectar_v7();
		$sqlr="SELECT MAX(CONVERT($campo, SIGNED INTEGER)) FROM $base";
		$resp = mysqli_query($conexion,$sqlr);
		while ($row =mysqli_fetch_row($resp)){$mx=$row[0];}
		$mx=$mx+1;
		return $mx;
	}
	if(isset($_GET['numid']))
	{
		$sqlr="SELECT MAX(id) FROM ccpproyectospresupuesto";
		$resp = mysqli_query($linkbd,$sqlr);
		while ($row =mysqli_fetch_row($resp)){$mx=$row[0];}
		$mx=$mx+1;
		$out['numid']=$mx;
	}
	if(isset($_GET['guardar']))
	{
		$guardar=$_GET['guardar'];
		switch ($guardar)
		{
			case 'cabecera':
				$numid=$_POST['idnum'];
				$codigo=$_POST['codigo'];
				$vigencia=$_POST['vigencia'];
				$nombre=$_POST['nombre'];
				$descripcion=$_POST['descripcion'];
				$valortotal=$_POST['valortotal'];
				$sql="INSERT INTO ccpproyectospresupuesto (id,codigo,vigencia,nombre,descripcion,valortotal,aprobado,estado) VALUES ('$numid', '$codigo','$vigencia','$nombre', '$descripcion','$valortotal','N','S')";
				mysqli_query($linkbd,$sql);
				break;
			case 'productos':
				$numid=$_POST['idnum'];
				$codigo=$_POST['infproyectos'];
				for($x=0;$x < count($codigo);$x++)
				{ 
					$productos = explode(",", $codigo[$x]);
					$idproducto=selconsecutivo('ccpproyectospresupuesto_productos','id');
					$sql="INSERT INTO ccpproyectospresupuesto_productos (id,codproyecto,sector,programa,subprograma,producto,indicador,estado) VALUES ('$idproducto','$numid','$productos[2]','$productos[3]','$productos[4]','$productos[0]','$productos[1]','S')";
					mysqli_query($linkbd,$sql);
					unset($productos);
				}
				break;
			//default: echo 'H:'.$guardar;
		}
	}
	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>