<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require '../../comun.inc';
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$out = ['error' => false];

	$action="show";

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
		$guardar=$_GET['guardar'];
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
				$sql="INSERT INTO ccpproyectospresupuesto (id,idunidadej,codigo,vigencia,nombre,descripcion,valortotal,aprobado,estado) VALUES ('$numid', '$idunidadej', '$codigo','$vigencia','$nombre', '$descripcion','$valortotal','N','S')";
				mysqli_query($linkbd,$sql);
			}break;
			case 'productos':
			{
				$numid=$_POST['idnum'];
				$codigo=$_POST['infproyectos'];
				$valorpro=$_POST['valproductos'];
				for($x=0;$x < count(is_countable($codigo) ? $codigo : (array) $codigo);$x++)
				{
					$productos = explode(",", $codigo[$x]);
					$idproducto=selconsecutivo('ccpproyectospresupuesto_productos','id');
					$sql="INSERT INTO ccpproyectospresupuesto_productos (id,codproyecto,sector,programa,subprograma,producto,indicador,estado,valortotal) VALUES ('$idproducto','$numid','$productos[2]','$productos[3]','$productos[4]','$productos[0]','$productos[1]','S','".$valorpro[$productos[5]]."')";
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
					$sql="INSERT INTO ccpproyectospresupuesto_presupuesto (id,codproyecto,id_fuente,medio_pago,rubro,clasificacion,seccion,divicion,grupo, clase,subclase,identidad,nitentidad,codigocuin,valorcsf,valorssf,estado,indicador_producto,politicas_publicas,vigencia_gasto) VALUES ('$idcuenta','$numid','$cuentas[5]', '$cuentas[6]','$cuentas[0]','1','','','','','','$cuentas[1]','$cuentas[2]','$cuentas[3]','$valcsf','$valssf','S','$cuentas[8]','$cuentas[9]','$cuentas[10]')";
					mysqli_query($linkbd,$sql);
					unset($cuentas);
				}
			}break;
			case 'ccuentassinclasificador':
			{
				$numid=$_POST['idnum'];
				$codigo=$_POST['infcuentassinclasificador'];
				for($x=0;$x < count(is_countable($codigo) ? $codigo : (array) $codigo);$x++)
				{
					$cuentas = explode(",", $codigo[$x]);
					if($cuentas[3]=='CSF')
					{
						$valcsf=$cuentas[1];
						$valssf=0;
					}
					else
					{
						$valcsf=0;
						$valssf=$cuentas[1];
					}
					$idcuenta=selconsecutivo('ccpproyectospresupuesto_presupuesto','id');
					$sql="INSERT INTO ccpproyectospresupuesto_presupuesto (id,codproyecto,id_fuente,medio_pago,rubro,clasificacion,seccion,divicion,grupo,clase, subclase,identidad,nitentidad,codigocuin,valorcsf,valorssf,estado,indicador_producto,politicas_publicas,vigencia_gasto) VALUES ('$idcuenta','$numid','$cuentas[2]','$cuentas[3]', '$cuentas[0]','0', '','','','','','','','','$valcsf','valssf','S','$cuentas[5]','$cuentas[7]','$cuentas[8]')";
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
					$sql="INSERT INTO ccpproyectospresupuesto_presupuesto (id,codproyecto,id_fuente,medio_pago,rubro,clasificacion,seccion,divicion,grupo, clase,subclase,subproducto,identidad,nitentidad,codigocuin,valorcsf,valorssf,estado,indicador_producto,politicas_publicas,vigencia_gasto) VALUES ('$idcuenta','$numid', '$cuentas[8]','$cuentas[9]','$cuentas[0]','$cuentas[1]','$cuentas[2]','$cuentas[3]','$cuentas[4]','$cuentas[5]', '$cuentas[6]','$cuentas[10]', '','','','$valcsf','$valssf', 'S','$cuentas[12]','$cuentas[13]','$cuentas[14]')";
					mysqli_query($linkbd,$sql);
					unset($cuentas);
				}
			}break;
			case 'gglobal':
			{
				//guardar cabecera

				$actoAdministrativo = $_POST['actoAdmin'];

				//guardar gastos

				$gastos = $_POST['infGastos'];
				for($x=0;$x < count(is_countable($gastos) ? $gastos : (array) $gastos);$x++)
				{
					$cuentas = explode(",", $gastos[$x]);
					//var_dump($cuentas);

					$sqlr = "SELECT id FROM ccpetadicion_inversion WHERE id_acuerdo = '$actoAdministrativo' AND codigo = '$cuentas[0]' ";
					$resp = mysqli_query($linkbd, $sqlr);
					$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
					if($row[0] == NULL)
					{
						$sqlrInt = "INSERT INTO ccpetadicion_inversion (id_unidad_ejecutora, codigo, vigencia, nombre, descripcion, valortotal, id_acuerdo, aprobado, estado) VALUES ('$cuentas[1]', '$cuentas[0]', '$cuentas[3]', '$cuentas[2]', '$cuentas[2]', '', '$actoAdministrativo', 'N', 'S')";
						mysqli_query($linkbd, $sqlrInt);
						$id = mysqli_insert_id($linkbd);
					}
					else
					{
						$id = $row[0];
					}

					if($cuentas[9]=='CSF')
					{
						$valcsf=$cuentas[11];
						$valssf=0;
					}
					else
					{
						$valcsf=0;
						$valssf=$cuentas[11];
					}

					$sqlr = "INSERT INTO ccpetadicion_inversion_detalles (codproyecto, id_fuente, rubro, subclase, valorcsf, valorssf, indicador_producto, metas, politicas_publicas, vigencia_gasto, estado) VALUES ('$id', '$cuentas[5]', '$cuentas[4]', '$cuentas[10]', '$valcsf', '$valssf', '$cuentas[12]', '$cuentas[8]', '$cuentas[7]', '$cuentas[6]', 'S')";
					mysqli_query($linkbd, $sqlr);
					
					unset($cuentas);
				}

				$ingresos = $_POST['infIngresos'];
				for($x=0;$x < count(is_countable($ingresos) ? $ingresos : (array) $ingresos);$x++)
				{
					$cuentasi = explode(",", $ingresos[$x]);
					//var_dump($cuentas);

					$sqlr = "SELECT MAX(id) FROM ccpetadicion_inversion WHERE id_acuerdo = '$actoAdministrativo' ";
					$resp = mysqli_query($linkbd, $sqlr);
					$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
					if($row[0] == NULL)
					{
						$sqlrInt = "INSERT INTO ccpetadicion_inversion (id_unidad_ejecutora, codigo, vigencia, nombre, descripcion, valortotal, id_acuerdo, aprobado, estado) VALUES ('$cuentasi[0]', '', '$cuentasi[1]', '', '', '', '$actoAdministrativo', 'N', 'S')";
						mysqli_query($linkbd, $sqlrInt);
						$id = mysqli_insert_id($linkbd);
					}
					else
					{
						$id = $row[0];
					}

					$sqlr = "INSERT INTO ccpetadicion_inversion_detalles (codproyecto, id_fuente, rubro, valorcsf, politicas_publicas, vigencia_gasto, estado) VALUES ('$id', '$cuentasi[3]', '$cuentasi[2]', '$cuentasi[6]', '$cuentasi[5]', '$cuentasi[4]', 'S')";
					mysqli_query($linkbd, $sqlr);
					
					unset($cuentasi);
				}
				
			}break;
			//default: echo 'H:'.$guardar;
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
				$sqlr="SELECT anio FROM admbloqueoanio WHERE bloqueado='N'";
				$res = mysqli_query($linkbd,$sqlr);
				$anio = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($anio, $row);
				}
				$out['anio'] = $anio;
			}break;
			case 'proyectosProductos':
			{
				$id = $_GET['id'];
				$unidadEjercutora = $_GET['ejecutora'];

				$sqlProyectosProductos = "SELECT sector,programa,subprograma,producto,indicador FROM ccpproyectospresupuesto_productos WHERE codproyecto = $id AND estado = 'S'";
				$resProyectosProductos = mysqli_query($linkbd,$sqlProyectosProductos);
				$codigos = [];
				$nombres = [];
				while($rowProyectosProductos = $resProyectosProductos instanceof \mysqli_result ? mysqli_fetch_row($resProyectosProductos) : null)
				{
					$sqlNombres = "SELECT S.nombre,P.nombre,P.nombre_subprograma,U.nombre,PR.producto,PR.indicador_producto FROM ccpetsectores S, ccpetprogramas P, pptouniejecu U, ccpetproductos PR WHERE S.codigo = $rowProyectosProductos[0] AND P.codigo = $rowProyectosProductos[1] AND P.codigo_subprograma = $rowProyectosProductos[2] AND U.id_cc = '$unidadEjercutora' AND PR.cod_producto = $rowProyectosProductos[3] AND PR.codigo_indicador = $rowProyectosProductos[4] ";
					$resNombres = mysqli_query($linkbd,$sqlNombres);
					while($rowNombres = $resNombres instanceof \mysqli_result ? mysqli_fetch_row($resNombres) : null)
					{
						array_push($nombres,$rowNombres);
					}

					array_push($codigos,$rowProyectosProductos);
				}

				$sqlPresupuesto = "SELECT T1.id_fuente,T1.metas,T1.rubro,T1.indicador_producto,T1.politicas_publicas,T1.vigencia_gasto,T1.medio_pago,T1.clasificacion,T1.valorcsf,T1.valorssf,T4.nombre,T5.indicador_producto FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN cuentasccpet AS T4 ON T1.rubro = T4.codigo INNER JOIN ccpetproductos AS T5 ON T1.indicador_producto = T5.codigo_indicador WHERE T1.codproyecto = $id ";

				//$sqlPresupuesto = "SELECT T1.id_fuente,T1.metas,T1.rubro,T1.indicador_producto,T1.politicas_publicas,T1.vigencia_gasto,T1.medio_pago,T1.clasificacion,T1.valorcsf,T1.valorssf,T3.meta_pdm,T4.nombre,T5.indicador_producto,T6.nombre,T7.nombre FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN ccpet_metapdm AS T3 ON T1.metas = T3.id INNER JOIN cuentasccpet AS T4 ON T1.rubro = T4.codigo INNER JOIN ccpetproductos AS T5 ON T1.indicador_producto = T5.codigo_indicador INNER JOIN ccpet_politicapublica AS T6 ON T1.politicas_publicas = T6.codigo INNER JOIN ccpet_vigenciadelgasto AS T7 ON T1.vigencia_gasto = T7.codigo WHERE T1.codproyecto = $id ";
				
				$presupuestoGasto = [];
				$resPresupuesto = mysqli_query($linkbd,$sqlPresupuesto);
				while($rowPresupuesto = $resPresupuesto instanceof \mysqli_result ? mysqli_fetch_row($resPresupuesto) : null)
				{
					array_push($presupuestoGasto,$rowPresupuesto);
				}
				$out['presupuesto'] = $presupuestoGasto;
				$out['codigos'] = $codigos;
				$out['nombres'] = $nombres;


			}break;

			case 'cuentasIngresos':
			{
				$sql="SELECT codigo, nombre, tipo FROM cuentasingresosccpet ORDER BY id";

				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;

			}break;

			case 'clasificadores':
			{
				$cuenta = $_GET['cuenta'];

				$sql="SELECT clasificadores FROM ccpetprogramarclasificadores WHERE cuenta like '$cuenta' ORDER BY clasificadores"; 
				$res=mysqli_query($linkbd,$sql);
				$row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
				$idclasificador = explode(",",$row[0]);
				$numidecla=count($idclasificador);
				if($numidecla > 0)
				{
					$codigos = [];
					for($x=0;$x < $numidecla;$x++)
					{
						if($idclasificador[$x]!='')
						{
							$sql2="SELECT id,nombre FROM ccpetclasificadores WHERE id='$idclasificador[$x]'";
							$res2=mysqli_query($linkbd,$sql2);
							$row2=$res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
							array_push($codigos, $row2);
						}
					}
					$out['cuentaclasifi'] = $codigos;
				}
			}break;
			
			case 'actos':
			{
				$sqlActos = "SELECT consecutivo, numero_acuerdo, valoradicion FROM ccpetacuerdos WHERE estado = 'S' AND valoradicion > 0 ";
				$resActos = mysqli_query($linkbd,$sqlActos);
				$codigos = [];
				$valorAdicion = [];

				while($row = $resActos instanceof \mysqli_result ? mysqli_fetch_row($resActos) : null)
				{
					$valorAdicion[$row[0]] = $row[2];
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
				$out['valorAdicion'] = $valorAdicion;
			}break;
		}
	}
	if(isset($_GET['tablas']))
	{
		$ntablas=$_GET['tablas'];
		switch ($ntablas)
		{
			case 'metas':
			{
				$sql="SELECT * FROM ccpet_metapdm ORDER BY id";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;
			case 'proyectosexistentes':
			{
				$sqlProyectos = "SELECT id,nombre,descripcion,valortotal,idunidadej,codigo,vigencia FROM ccpproyectospresupuesto WHERE estado = 'S' ORDER BY id ";
				$resProyectos = mysqli_query($linkbd,$sqlProyectos);
				$codigos = [];

				while($rowProyectos = $resProyectos instanceof \mysqli_result ? mysqli_fetch_row($resProyectos) : null)
				{
					array_push($codigos,$rowProyectos);
				}

				$out['codigos'] = $codigos;
			}break;
		}
	}

	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>