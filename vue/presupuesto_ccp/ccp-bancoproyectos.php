<?php
	require '../../comun.inc';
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
				$idunidadej=$_POST['idunidadej'];
				$codigo=$_POST['codigo'];
				$vigencia=$_POST['vigencia'];
				$nombre=$_POST['nombre'];
				$descripcion=$_POST['descripcion'];
				$valortotal=$_POST['valortotal'];
				$sql="INSERT INTO ccpproyectospresupuesto (id,idunidadej,codigo,vigencia,nombre,descripcion,valortotal,aprobado,estado) VALUES ('$numid', '$idunidadej', '$codigo','$vigencia','$nombre', '$descripcion','$valortotal','N','S')";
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
			case 'ccuentascuin':
				$numid=$_POST['idnum'];
				$codigo=$_POST['infcuentascuin'];
				for($x=0;$x < count($codigo);$x++)
				{
					$cuentas = explode(",", $codigo[$x]);
					$idcuenta=selconsecutivo('ccpproyectospresupuesto_cuentacuin','id');
					$sql="INSERT INTO ccpproyectospresupuesto_cuentacuin (id,codproyecto,identidad,nitentidad,codigocuin,valor,estado) VALUES ('$idcuenta','$numid','$cuentas[0]','$cuentas[1]','$cuentas[2]','$cuentas[3]','S')";
					mysqli_query($linkbd,$sql);
					unset($cuentas);
				}
				break;
			case 'ccuentassinclasificador':
				$numid=$_POST['idnum'];
				$codigo=$_POST['infcuentassinclasificador'];
				for($x=0;$x < count($codigo);$x++)
				{
					$cuentas = explode(",", $codigo[$x]);
					$idcuenta=selconsecutivo('ccpproyectospresupuesto_sinclasificador','id');
					$sql="INSERT INTO ccpproyectospresupuesto_sinclasificador (id,codproyecto,rubro,valor,estado) VALUES ('$idcuenta','$numid','$cuentas[0]','$cuentas[1]','S')";
					mysqli_query($linkbd,$sql);
					unset($cuentas);
				}
				break;
			case 'cuentasb':
				$numid=$_POST['idnum'];
				$codigo=$_POST['infcuentasb'];
				for($x=0;$x < count($codigo);$x++)
				{
					$cuentas = explode(",", $codigo[$x]);
					$idcuenta=selconsecutivo('ccpproyectospresupuesto_presupuestob','id');
					$sql="INSERT INTO ccpproyectospresupuesto_presupuestob (id,codproyecto,rubro,clasificacion,seccion,divicion,grupo,clase,subclase,valor,estado) VALUES ('$idcuenta','$numid','$cuentas[0]','$cuentas[1]','$cuentas[2]','$cuentas[3]','$cuentas[4]','$cuentas[5]','$cuentas[6]','$cuentas[7]','S')";
					mysqli_query($linkbd,$sql);
					unset($cuentas);
				}
				break;
			case 'fuentes':
				$numid=$_POST['idnum'];
				$codigo=$_POST['inffuentes'];
				for($x=0;$x < count($codigo);$x++)
				{
					$fuentes = explode(",", $codigo[$x]);
					$idfuente=selconsecutivo('ccpproyectospresupuesto_fuentes','id');
					$sql="INSERT INTO ccpproyectospresupuesto_fuentes (id,codproyecto,id_fuente,estado) VALUES ('$idfuente','$numid','$fuentes[0]','S')";
					mysqli_query($linkbd,$sql);
					unset($fuentes);
				}
			//default: echo 'H:'.$guardar;
		}
	}
	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>