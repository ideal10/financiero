<?php
	require '../../comun.inc';
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$out = ['error' => false];

	function selconsecutivo($base,$campo)
	{
		$conexion=conectar_v7();
		$sqlr="SELECT MAX(CONVERT($campo, SIGNED INTEGER)) FROM $base";
		$resp = mysqli_query($conexion,$sqlr);
		while ($row =$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null){$mx=$row[0];}
		$mx=$mx+1;
		return $mx;
	}
	if(isset($_GET['numid']))
	{
		$sqlr="SELECT MAX(id) FROM ccpproyectospresupuesto";
		$resp = mysqli_query($linkbd,$sqlr);
		while ($row =$resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null){$mx=$row[0];}
		$mx=$mx+1;
		$out['numid']=$mx;
	}
	if(isset($_GET['guardar']))
	{
		$guardar = $_GET['guardar'];
		switch ($guardar)
		{
			case 'cabecera':
			{
				$numid=$_POST['idnum'];
				$idunidadej=$_POST['idunidadej'];
				$codigo=$_POST['codigo'];
				$vigencia=$_POST['vigencia'];
				$nombre=$_POST['nombre'];
				$descripcion=$_POST['descripcion'];
				$valortotal=$_POST['valortotal'];
				$sql="DELETE FROM ccpproyectospresupuesto WHERE id = $numid";
				mysqli_query($linkbd,$sql);
				//$sql="DELETE FROM ccpproyectospresupuesto_productos WHERE codproyecto = $numid";
				//$res=mysqli_query($linkbd,$sql);
				//$sql="DELETE FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $numid";
				//$res=mysqli_query($linkbd,$sql);
				$sql="INSERT INTO ccpproyectospresupuesto (id,idunidadej,codigo,vigencia,nombre,descripcion,valortotal,aprobado,estado) VALUES ('$numid', '$idunidadej', '$codigo','$vigencia','$nombre', '$descripcion','$valortotal','N','S')";
				mysqli_query($linkbd,$sql);
			}break;
			case 'productos':
			{
				$numid=$_POST['idnum'];
				$codigo=$_POST['infproyectos'];

				for($x=0;$x < count(is_countable($codigo) ? $codigo : (array) $codigo);$x++)
				{
					$productos = explode(",", $codigo[$x]);
					$idproducto=selconsecutivo('ccpproyectospresupuesto_productos','id');
					$sql="INSERT INTO ccpproyectospresupuesto_productos (id,codproyecto,sector,programa,subprograma,producto,indicador,estado) VALUES ('$idproducto','$numid','$productos[2]','$productos[3]','$productos[4]','$productos[0]','$productos[1]','S')";
					mysqli_query($linkbd,$sql);
					unset($productos);
				}
			}break;
			case 'ccuentascuin':
			{
				$numid=$_POST['idnum'];
				$codigo=$_POST['infcuentascuin'];
				for($x=0;$x < count(is_countable($codigo) ? $codigo : (array) $codigo);$x++)
				{
					$cuentas = explode(",", $codigo[$x]);
					if($cuentas[6]=='CSF')
					{
						$valcsf=$cuentas[4];
						$valssf=0;
					}
					else
					{
						$valcsf=0;
						$valssf=$cuentas[4];
					}
					$idcuenta=selconsecutivo('ccpproyectospresupuesto_presupuesto','id');
					$sql="INSERT INTO ccpproyectospresupuesto_presupuesto (id,codproyecto,id_fuente,medio_pago,rubro,clasificacion,seccion,divicion,grupo, clase,subclase,identidad,nitentidad,codigocuin,valorcsf,valorssf,estado,indicador_producto,metas,politicas_publicas,vigencia_gasto) VALUES ('$idcuenta','$numid','$cuentas[5]','$cuentas[6]','$cuentas[0]','1','','','','','','$cuentas[1]','$cuentas[2]','$cuentas[3]','$valcsf','$valssf','S','$cuentas[7]','$cuentas[8]','$cuentas[9]','$cuentas[10]')";

					mysqli_query($linkbd,$sql);
					unset($cuentas);
				}
			}break;
			case 'ccuentassinclasificador':
			{
				$numid = $_POST['idnum'];
				$codigo = $_POST['infcuentassinclasificador'];
				$sql = "DELETE FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = '$numid'";
				mysqli_query($linkbd,$sql);
				for($x =0;$x < count(is_countable($codigo) ? $codigo : (array) $codigo);$x++)
				{
					$cuentas = explode(",", $codigo[$x]);
					if($cuentas[3] == 'CSF')
					{
						$valcsf = $cuentas[1];
						$valssf = 0;
					}
					else
					{
						$valcsf = 0;
						$valssf = $cuentas[1];
					}
					$idcuenta=selconsecutivo('ccpproyectospresupuesto_presupuesto','id');
					$sql="INSERT INTO ccpproyectospresupuesto_presupuesto (id, codproyecto, id_fuente, medio_pago, rubro, clasificacion, seccion, divicion, grupo, clase, subclase, identidad, nitentidad, codigocuin, valorcsf, valorssf, estado, indicador_producto, metas, politicas_publicas, vigencia_gasto) VALUES ('$idcuenta', '$numid', '$cuentas[2]', '$cuentas[3]', '$cuentas[0]', 0, '', '', '', '', '', 0, '', '', '$valcsf', '$valssf', 'S', '$cuentas[4]', 0, '$cuentas[6]', '$cuentas[7]')";
					mysqli_query($linkbd,$sql);
					unset($cuentas);
				}
			}break;
			case 'cuentasb':
			{
				$numid=$_POST['idnum'];
				$codigo=$_POST['infcuentasb'];
				for($x=0;$x < count(is_countable($codigo) ? $codigo : (array) $codigo);$x++)
				{
					$cuentas = explode(",", $codigo[$x]);
					if($cuentas[9]=='CSF')
					{
						$valcsf=$cuentas[7];
						$valssf=0;
					}
					else
					{
						$valcsf=0;
						$valssf=$cuentas[7];
					}
					$idcuenta=selconsecutivo('ccpproyectospresupuesto_presupuesto','id');
					$sql="INSERT INTO ccpproyectospresupuesto_presupuesto (id,codproyecto,id_fuente,medio_pago,rubro,clasificacion,seccion,divicion,grupo, clase,subclase,identidad,nitentidad,codigocuin,valorcsf,valorssf,estado,indicador_producto,metas,politicas_publicas,vigencia_gasto) VALUES ('$idcuenta','$numid','$cuentas[8]','$cuentas[9]','$cuentas[0]','$cuentas[1]', '$cuentas[2]','$cuentas[3]','$cuentas[4]','$cuentas[5]', '$cuentas[6]','','','','$valcsf','$valssf','S','$cuentas[11]','$cuentas[12]','$cuentas[13]','$cuentas[14]')";

					mysqli_query($linkbd,$sql);
					unset($cuentas);
				}
			}break;
			//default: echo 'H:'.$guardar;
		}
	}
	if(isset($_GET['accion']))
	{
		$accion=$_GET['accion'];
		switch ($accion)
		{
			case 'inicialproyecto':
			{
				$idproy=$_GET['idproy'];
				$sql="SELECT id,idunidadej,codigo,vigencia,nombre,descripcion,valortotal,aprobado,estado FROM ccpproyectospresupuesto WHERE id='$idproy'";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;
			case 'unidadejecutora':
			{
				$idunieje = $_GET['idunieje'];
				//$sql="SELECT nombre FROM pptouniejecu WHERE id_cc='$idunieje'";
				$sql = "SELECT id_unidad_ejecutora, nombre FROM pptoseccion_presupuestal WHERE id_seccion_presupuestal = '$idunieje'";
				$res = mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;
			case 'proyectosradicados':
			{
				$sql = "SELECT id, codigo, nombre, valortotal FROM ccpproyectospresupuesto WHERE estado = 'S' AND vigencia = '".$_GET['vigencia']."' ORDER BY id DESC";
				$res = mysqli_query($linkbd,$sql);
				$proyectosradicados = [];
				while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($proyectosradicados, $row);
				}
				$out['proyectosradicados'] = $proyectosradicados;
			}break;
			case 'iniciaproductos':
			{
				$idunieje=$_GET['idunieje'];
				$sql="SELECT T1.sector,T1.programa,T1.subprograma,T1.producto,T1.indicador,T2.indicador_producto,T2.producto FROM ccpproyectospresupuesto_productos AS T1 INNER JOIN ccpetproductos AS T2 ON T2.codigo_indicador = T1.indicador WHERE T1.codproyecto='$idunieje'";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;
			case 'iniciasector':
			{
				$idproy=$_GET['idproy'];
				$sql="SELECT DISTINCT (T1.sector),T2.nombre FROM ccpproyectospresupuesto_productos AS T1 INNER JOIN ccpetsectores AS T2 ON T2.codigo = T1.sector WHERE T1.codproyecto='$idproy'";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;
			case 'iniciaprograma':
			{
				$idproy=$_GET['idproy'];
				$sql="SELECT DISTINCT (T1.programa),T1.subprograma,T2.nombre,T2.nombre_subprograma FROM ccpproyectospresupuesto_productos AS T1 INNER JOIN ccpetprogramas AS T2 ON T2.codigo= T1.programa WHERE T1.codproyecto='$idproy'";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;
			case 'iniciasinclasificador':
			{
				$idproy=$_GET['idproy'];
				$sql="
				SELECT DISTINCT T1.id_fuente, T1.medio_pago, T1.rubro, T1.valorcsf, T1.valorssf, '', T3.nombre, T1.indicador_producto, T1.metas, T1.politicas_publicas, T1.vigencia_gasto, T4.indicador_producto
				FROM ccpproyectospresupuesto_presupuesto AS T1
				INNER JOIN ccpet_fuentes_cuipo AS T3 ON T3.codigo_fuente = T1.id_fuente
				INNER JOIN ccpetproductos AS T4 ON T1.indicador_producto=T4.codigo_indicador
				WHERE T1.codproyecto='$idproy' AND clasificacion='0'";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}

				if($codigos == NULL)
				{
					$sql="SELECT DISTINCT T1.id_fuente, T1.medio_pago, T1.rubro, T1.valorcsf, T1.valorssf, T2.nombre, T3.nombre,T1.indicador_producto,T1.metas,T1.politicas_publicas,T1.vigencia_gasto,T4.indicador_producto FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN cuentasccpet AS T2 ON T2.codigo=T1.rubro INNER JOIN ccpet_fuentes_cuipo AS T3 ON T3.codigo_fuente=T1.id_fuente INNER JOIN ccpetproductos AS T4 ON T1.indicador_producto=T4.codigo_indicador WHERE T1.codproyecto='$idproy' AND clasificacion='0'";
					$res=mysqli_query($linkbd,$sql);
					$codigos = [];

					while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
					{
						array_push($codigos, $row);
					}

					$out['codigos'] = $codigos;
				}
				else
				{
					$out['codigos'] = $codigos;
				}

			}break;
			case 'iniciaclasificador1':
			{
				$idproy=$_GET['idproy'];
				$sql="SELECT DISTINCT T1.id_fuente, T1.medio_pago,T1.rubro,T1.identidad,T1.nitentidad,T1.codigocuin,T1.valorcsf,T1.valorssf,T2.nombre,T3.fuente_financiacion,T1.indicador_producto,T1.metas,T1.politicas_publicas,T1.vigencia_gasto,T4.indicador_producto FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN ccpet_cuin AS T2 ON T2.id_entidad=T1.identidad AND T2.nit=T1.nitentidad INNER JOIN ccpet_fuentes AS T3 ON T3.id=T1.id_fuente INNER JOIN ccpetproductos AS T4 ON T1.indicador_producto=T4.codigo_indicador WHERE T1.codproyecto='$idproy' AND clasificacion='1'";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}

				if($codigos == NULL)
				{
					$sql="SELECT DISTINCT T1.id_fuente, T1.medio_pago,T1.rubro,T1.identidad,T1.nitentidad,T1.codigocuin,T1.valorcsf,T1.valorssf,T2.nombre,T3.nombre,T1.indicador_producto,T1.metas,T1.politicas_publicas,T1.vigencia_gasto,T4.indicador_producto FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN ccpet_cuin AS T2 ON T2.id_entidad=T1.identidad AND T2.nit=T1.nitentidad INNER JOIN ccpet_fuentes_cuipo AS T3 ON T3.codigo_fuente=T1.id_fuente INNER JOIN ccpetproductos AS T4 ON T1.indicador_producto=T4.codigo_indicador WHERE T1.codproyecto='$idproy' AND clasificacion='1'";
					$res=mysqli_query($linkbd,$sql);
					$codigos = [];
					while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
					{
						array_push($codigos, $row);
					}
					$out['codigos'] = $codigos;
				}
				else
				{
					$out['codigos'] = $codigos;
				}


			}break;
			case 'iniciaclasificador2':
			{
				$idproy=$_GET['idproy'];
				$sql="SELECT DISTINCT T1.id_fuente, T1.medio_pago,T1.rubro,T1.seccion,T1.divicion,T1.grupo,T1.clase,T1.subclase,T1.valorcsf,T1.valorssf,T2.nombre, T3.fuente_financiacion,T4.titulo,T1.subproducto,T1.indicador_producto,T1.metas,T1.politicas_publicas,T1.vigencia_gasto,T5.indicador_producto FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN cuentasccpet AS T2 ON T2.codigo=T1.rubro INNER JOIN ccpet_fuentes AS T3 ON T3.id=T1.id_fuente INNER JOIN ccpetbienestransportables AS T4 ON T4.grupo = T1.subclase INNER JOIN ccpetproductos AS T5 ON T1.indicador_producto=T5.codigo_indicador WHERE T1.codproyecto='$idproy' AND clasificacion='2' ";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}

				if($codigos == NULL)
				{
					$sql="SELECT DISTINCT T1.id_fuente, T1.medio_pago,T1.rubro,T1.seccion,T1.divicion,T1.grupo,T1.clase,T1.subclase,T1.valorcsf,T1.valorssf,T2.nombre, T3.nombre,T4.titulo,T1.subproducto,T1.indicador_producto,T1.metas,T1.politicas_publicas,T1.vigencia_gasto,T5.indicador_producto FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN cuentasccpet AS T2 ON T2.codigo=T1.rubro INNER JOIN ccpet_fuentes_cuipo AS T3 ON T3.codigo_fuente=T1.id_fuente INNER JOIN ccpetbienestransportables AS T4 ON T4.grupo = T1.subclase INNER JOIN ccpetproductos AS T5 ON T1.indicador_producto=T5.codigo_indicador WHERE T1.codproyecto='$idproy' AND clasificacion='2' ";
					$res=mysqli_query($linkbd,$sql);
					$codigos = [];
					while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
					{
						array_push($codigos, $row);
					}

					$out['codigos'] = $codigos;
				}
				else
				{
					$out['codigos'] = $codigos;
				}

			}break;
			case 'iniciaclasificador3':
			{
				$idproy=$_GET['idproy'];
				$sql="SELECT DISTINCT T1.id_fuente, T1.medio_pago,T1.rubro,T1.seccion,T1.divicion,T1.grupo,T1.clase,T1.subclase,T1.valorcsf,T1.valorssf,T2.nombre, T3.fuente_financiacion,T4.titulo,T1.indicador_producto,T1.metas,T1.politicas_publicas,T1.vigencia_gasto,T5.producto FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN cuentasccpet AS T2 ON T2.codigo=T1.rubro INNER JOIN ccpet_fuentes AS T3 ON T3.id=T1.id_fuente INNER JOIN ccpetservicios AS T4 ON T4.grupo = T1.subclase INNER JOIN ccpetproductos AS T5 ON T1.indicador_producto=T5.codigo_indicador WHERE T1.codproyecto='$idproy' AND clasificacion='3'";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				if($codigos == NULL)
				{
					$sql="SELECT DISTINCT T1.id_fuente, T1.medio_pago,T1.rubro,T1.seccion,T1.divicion,T1.grupo,T1.clase,T1.subclase,T1.valorcsf,T1.valorssf,T2.nombre, T3.nombre,T4.titulo,T1.indicador_producto,T1.metas,T1.politicas_publicas,T1.vigencia_gasto,T5.producto FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN cuentasccpet AS T2 ON T2.codigo=T1.rubro INNER JOIN ccpet_fuentes_CUIPO AS T3 ON T3.codigo_fuente=T1.id_fuente INNER JOIN ccpetservicios AS T4 ON T4.grupo = T1.subclase INNER JOIN ccpetproductos AS T5 ON T1.indicador_producto=T5.codigo_indicador WHERE T1.codproyecto='$idproy' AND clasificacion='3'";
					$res=mysqli_query($linkbd,$sql);
					$codigos = [];

					while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
					{
						array_push($codigos, $row);
					}

					$out['codigos'] = $codigos;
				}
				else
				{
					$out['codigos'] = $codigos;
				}
			}break;
		}
	}
	if(isset($_GET['buscar']))
	{
		$buscar=$_GET['buscar'];
		switch ($buscar)
		{
			case 'nombregrupo':
			{
				$grupo=$_GET['grupo'];
				$sql = "SELECT titulo FROM ccpetbienestransportables WHERE grupo like '$grupo'";
				$res = mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;
			case 'nombregrupos':
			{
				$grupo=$_GET['grupo'];
				$sql = "SELECT titulo FROM ccpetservicios WHERE grupo like '$grupo'";
				$res = mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;
			case 'subproducto':
			{
				$keywordsubproductos = $_POST['keywordsubproductos'];
				if(isset($_GET['seccion']))
				{
					if($_GET['seccion']!='')
					{
						$idt="AND LEFT(grupo,".$_GET['nivel'].")='".$_GET['seccion']."'";
					}
					else {$idt='';}
				}
				else {$idt='';}
				$sql="SELECT MAX(version) FROM ccpetbienestransportables";
				$res = mysqli_query($linkbd,$sql);
				$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$maxversion=$row[0];
				$sql = "SELECT grupo, titulo, ciiu, sistema_armonizado, cpc FROM ccpetbienestransportables WHERE concat_ws(' ', grupo, titulo) like '%$keywordsubproductos%' AND version='$maxversion' AND LENGTH(grupo) = '7' $idt";
				$res = mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;
			case 'valsubproducto':
			{
				if(isset($_POST['codigo']))
				{
					if(isset($_POST['seccion']))
					{
						if($_POST['seccion']!='')
						{
							$idt="AND LEFT(grupo,".$_POST['nivel'].")='".$_POST['seccion']."'";
						}
						else {$idt='';}
					}
					else {$idt='';}
					$sql="SELECT MAX(version) FROM ccpetbienestransportables";
					$res = mysqli_query($linkbd,$sql);
					$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
					$maxversion=$row[0];
					$sql = "SELECT titulo FROM ccpetbienestransportables WHERE concat_ws(' ', grupo, titulo) like '%".$_POST['codigo']."%' AND version='$maxversion' $idt";
					$res = mysqli_query($linkbd,$sql);
					$codigos = [];
					while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
					{
						array_push($codigos, $row);
					}
					$out['codigos'] = $codigos;
				}
			}break;
			case 'valsubclases':
			{
				if(isset($_POST['codigo']))
				{
					if(isset($_POST['seccion']))
					{
						if($_POST['seccion']!='')
						{
							$idt="AND LEFT(grupo,".$_POST['nivel'].")='".$_POST['seccion']."'";
						}
						else {$idt='';}
					}
					else {$idt='';}
					$sql="SELECT MAX(version) FROM ccpetservicios";
					$res = mysqli_query($linkbd,$sql);
					$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
					$maxversion=$row[0];
					$sql = "SELECT titulo FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%".$_POST['codigo']."%' AND version='$maxversion' $idt";
					$res = mysqli_query($linkbd,$sql);
					$codigos = [];
					while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
					{
						array_push($codigos, $row);
					}
					$out['codigos'] = $codigos;
				}
			}break;
			case 'valsubclaseb':
			{
				if(isset($_POST['codigo']))
				{
					if(isset($_POST['seccion']))
					{
						if($_POST['seccion']!='')
						{
							$idt="AND LEFT(grupo,".$_POST['nivel'].")='".$_POST['seccion']."'";
						}
						else {$idt='';}
					}
					else {$idt='';}
					$sql="SELECT MAX(version) FROM ccpetbienestransportables";
					$res = mysqli_query($linkbd,$sql);
					$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
					$maxversion=$row[0];
					$sql = "SELECT titulo FROM ccpetbienestransportables WHERE concat_ws(' ', grupo, titulo) like '%".$_POST['codigo']."%' AND version='$maxversion' $idt";
					$res = mysqli_query($linkbd,$sql);
					$codigos = [];
					while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
					{
						array_push($codigos, $row);
					}
					$out['codigos'] = $codigos;
				}
			}break;
			case 'subclaseb':
			{
				$keywordsubclase = $_POST['keywordsubclase'];
				if(isset($_GET['seccion']))
				{
					if($_GET['seccion']!='')
					{
						$idt="AND LEFT(grupo,".$_GET['nivel'].")='".$_GET['seccion']."'";
					}
					else {$idt='';}
				}
				else {$idt='';}
				$sql="SELECT MAX(version) FROM ccpetbienestransportables";
				$res = mysqli_query($linkbd,$sql);
				$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$maxversion=$row[0];
				$sql = "SELECT grupo, titulo, ciiu, sistema_armonizado, cpc FROM ccpetbienestransportables WHERE concat_ws(' ', grupo, titulo) like '%$keywordsubclase%' AND version='$maxversion' AND LENGTH(grupo) = '5' $idt";
				$res = mysqli_query($linkbd,$sql);
				$subClases = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($subClases, $row);
				}
				$out['subClases'] = $subClases;
			}break;
			case 'subclases':
			{
				$keywordsubclase = $_POST['keywordsubclase'];
				if(isset($_GET['seccion']))
				{
					if($_GET['seccion']!='')
					{
						$idt="AND LEFT(grupo,".$_GET['nivel'].")='".$_GET['seccion']."'";
					}
					else {$idt='';}
				}
				else {$idt='';}
				$sql="SELECT MAX(version) FROM ccpetservicios";
				$res = mysqli_query($linkbd,$sql);
				$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$maxversion=$row[0];
				$sql = "SELECT grupo, titulo, ciiu,'', cpc FROM ccpetservicios WHERE concat_ws(' ', grupo, titulo) like '%$keywordsubclase%' AND version='$maxversion' AND LENGTH(grupo) = '5' $idt";
				$res = mysqli_query($linkbd,$sql);
				$subClases = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($subClases, $row);
				}
				$out['subClases'] = $subClases;
			}break;
			case 'valindicproducto':
			{
				if(isset($_POST['codigo']))
				{
					$sql="SELECT MAX(version) FROM ccpetbienestransportables";
					$res = mysqli_query($linkbd,$sql);
					$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
					$maxversion=$row[0];
					$sql = "SELECT indicador_producto,cod_producto,producto FROM ccpetproductos WHERE codigo_indicador = '".$_POST['codigo']."' AND version='$maxversion'";
					$res = mysqli_query($linkbd,$sql);
					$codigos = [];
					while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
					{
						array_push($codigos, $row);
					}
					$out['codigos'] = $codigos;
				}
			}break;
			case 'valprograma':
			{
				$sql="SELECT MAX(version) FROM ccpetprogramas";
				$res = mysqli_query($linkbd,$sql);
				$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$maxversion=$row[0];
				$sqlr = "SELECT nombre,codigo_subprograma,nombre_subprograma FROM ccpetprogramas WHERE codigo = '".$_GET['programa']."' AND version='$maxversion'";
				$res=mysqli_query($linkbd,$sqlr);
				$programas = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($programas, $row);
				}
				$out['programas'] = $programas;
			}break;
			case 'valsector':
			{
				$sql = "SELECT MAX(version) FROM ccpetsectores";
				$res = mysqli_query($linkbd,$sql);
				$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$maxversion=$row[0];
				$sqlr="SELECT nombre FROM ccpetsectores WHERE codigo='".$_GET['sector']."' AND version='$maxversion'";
				$res = mysqli_query($linkbd,$sqlr);
				$sectores = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($sectores, $row);
				}
				$out['sectores'] = $sectores;
			}break;
			case 'years':
			{
				$sqlr="SELECT anio FROM admbloqueoanio WHERE bloqueado='N' ORDER BY anio DESC";
				$res = mysqli_query($linkbd,$sqlr);
				$anio = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($anio, $row);
				}
				$out['anio'] = $anio;
			}break;
		}
	}
	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>
