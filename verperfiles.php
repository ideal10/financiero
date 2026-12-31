<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
ini_set('max_execution_time', 3600);
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["usuario"];
$_SESSION["perfil"];
$_SESSION["linkset"];
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Administración</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		//************* ver reporte ************
		//***************************************
		$(window).load(function() {
			$('#cargando').hide();
		});

		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
	</script>
	<script>
		function habilitar(chkbox) {
			habdesv = document.getElementsByName('habdes[]');
			chks = document.getElementsByName('asigna[]');
			for (var i = 0; i < cali.length; i++) {
				if (chks.item(i) == chkbox) {
					if (chkbox.checked == true) {
						habdesv.item(i).value = "1";
						//	alert("cabio"+habdesv.item(i).value)
					} else
						habdesv.item(i).value = "0";
					//	alert("cabio"+habdesv.item(i).value)

				}
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='addperfil.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='perfiles.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('adm-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	if ($_POST['oculto'] == "") {
		$sqlr = "select * from roles where id_rol=$_POST[codigo]";
		$resp = mysqli_query($linkbd, $sqlr);
		$fila = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
		// $fila = oci_fetch_array($resp,OCI_BOTH);
		$cr = $fila[0];
		$nombre = $fila[1];
		$des = $fila[3];
		//desconectar_bd();
	} else {
		$cr = $_POST['codigo'];
		$nombre = $_POST['nombre'];
		$des = $_POST['valor'];
	}
	if ($_POST['oculto'] == "") {
	?>
		<form name="form2" method="post" action="">
			<div class="loading" id="divcarga"><span>Cargando...</span></div>
			<table width="60%" class="inicio" align="center">
				<tr>
					<td class="titulos" colspan="2">:: Informacion Perfil</td>
					<td style='width:7%' class='cerrar'><a href='adm-principal.php'> Cerrar</a></td>
				</tr>
				<tr>
					<td class="saludo1">:&middot; Nombre: </td>
					<td><input name="nombre" type="text" id="nombre" size="45" value="<?php echo $nombre ?>"></td>
				</tr>
				<tr>
					<td class="saludo1">:&middot; Descripcion: </td>
					<td>
						<input name="valor" type="text" id="valor" size="70" value="<?php echo $des ?>">
						<input name="oculto" type="hidden" id="oculto" value="1">
						<input name="codigo" type="hidden" id="codigo" value="<?php echo $cr ?>">
					</td>
				</tr>
			</table>
			<div class="subpantallap" style="height:64.8%; width:99.6%; overflow-x:hidden;">
				<?php
				//*****tabla de Privilegios *****
				echo " 
						<table width='50%'  class='inicio' align='center'>
							<tr class='titulos'>
								<td height='25' colspan='5'>:: Privilegios del Perfil</td>
							</tr>
							<tr>
								<td class='titulos2' width='10'><center>Item</center></td>
								<td class='titulos2' width='30'><center>Modulo</center></td>
								<td class='titulos2' width='30'><center>Menú</center></td>
								<td class='titulos2' width=''><center>Nombre</center></td>
								<td class='titulos2' width='10' height='25'><center> Sel </center></td>
							</tr>";
				$linkbd = conectar_v7();
				//********Sacar los privilegios****
				$_SESSION['idexacli'] = [];
				$_SESSION['valexacli'] = [];
				if ($cr == 1) {
					$sqlr = "Select distinct opciones.id_opcion,opciones.nom_opcion,opciones.ruta_opcion,opciones.niv_opcion,opciones.est_opcion,opciones.orden,opciones.modulo,modulo_rol.id_modulo,modulos.nombre,niveles.nombre from modulo_rol,opciones,modulos,niveles where modulo_rol.id_rol=$cr and modulo_rol.id_modulo=opciones.modulo and modulos.id_modulo=modulo_rol.id_modulo and opciones.modulo=niveles.id_modulo and niveles.id_nivel=opciones.niv_opcion group by opciones.id_opcion,opciones.nom_opcion,opciones.ruta_opcion,opciones.niv_opcion,opciones.est_opcion,opciones.orden,opciones.modulo,modulo_rol.id_modulo,modulos.nombre,niveles.nombre order by modulos.nombre, niveles.nombre";
				} else {
					$sqlr = "Select distinct opciones.id_opcion, opciones.nom_opcion, opciones.ruta_opcion, opciones.niv_opcion, opciones.est_opcion, opciones.orden,opciones.modulo, modulo_rol.id_modulo, modulos.nombre, niveles.nombre from modulo_rol,opciones,modulos,niveles where modulo_rol.id_rol=$cr and modulo_rol.id_modulo=opciones.modulo and modulos.id_modulo=modulo_rol.id_modulo and opciones.modulo=niveles.id_modulo and niveles.id_nivel=opciones.niv_opcion and opciones.especial<>'S' group by opciones.id_opcion,opciones.nom_opcion,opciones.ruta_opcion,opciones.niv_opcion,opciones.est_opcion,opciones.orden,opciones.modulo,modulo_rol.id_modulo,modulos.nombre,niveles.nombre order by modulos.nombre, niveles.nombre";
				}
				//	$sqlr="Select * from opciones,modulos where modulos.id_modulo=opciones.modulo and opciones.modulo=(Select modulo_rol.id_modulo from modulo_rol where modulo_rol.id_rol=$_SESSION[nivel]) order by opciones.nom_opcion";
				//echo "sql:$sqlr";
				$sqlr2 = "select rol_priv.id_opcion, opciones.nom_opcion,rol_priv.id_opcion,roles.id_rol, rol_priv.id_rol from roles,rol_priv,opciones where rol_priv.id_opcion=opciones.id_opcion  ";
				$sqlr2 = $sqlr2 . "and	 roles.id_rol=rol_priv.id_rol and rol_priv.id_rol=$cr";
				$iter = 'saludo1';
				$iter2 = 'saludo2';
				//	echo "$sqlr2";
				$resp = mysqli_query($linkbd, $sqlr2);
				//$resp = oci_parse ($linkbd, $sqlr2);
				//oci_execute ($resp);
				$i = 0;
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					$_SESSION['idexacli'][$i] = $row[0];
					$_SESSION['valexacli'][$i] = $row[1];
					$i += 1;
				}
				//oci_free_statement($resp);
				$resp = mysqli_query($linkbd, $sqlr);
				//$resp = oci_parse ($linkbd, $sqlr);
				//oci_execute ($resp);
				$i = 1;
				while ($row =  $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					echo "
							<tr class='$iter'>
								<td>$i</td>
								<td>$row[8]</td>
								<td>$row[9]</td>
								<td>$row[1]</td>";
					$i += 1;
					if (!esta_en_array($_SESSION['idexacli'], $row[0])) {
						echo "<td><center><input type='checkbox' name=tabla[] value='$row[0]' ></td></tr>";
					} else {
						$pos = pos_en_array($_SESSION['idexacli'], $row[0]);
						$valor = $_SESSION['idexacli'][$pos];
						echo "<td><center><input type='checkbox' name=tabla[] value='$row[0]'checked ></td></tr>"; //***** para cuando se registre las sesiones y las variables de sesion
					}
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table><script>document.getElementById('divcarga').style.display='none';</script>";
				?>
			</div>
		</form>
	<?php
	}
	$oculto = $_POST['oculto'];
	if ($oculto != "") {
		/*$i=1;
Foreach ($_POST[tabla] as $id)
{
$vd2=$id;
$v[$i]=$vd2;
$i+=1;
}*/
		$linkbd = conectar_v7();
		$sqlr = "update roles set nom_rol='$_POST[nombre]',desc_rol='$_POST[valor]' where id_rol=$_POST[codigo]";
		$resp = mysqli_query($linkbd, $sqlr);
		//$resp=oci_parse ($linkbd, $sqlr);
		//oci_execute ($resp);
		//sacar el consecutivo
		$sqlr = "Delete from rol_priv where id_rol=$_POST[codigo]";
		//$resp=oci_parse ($linkbd, $sqlr);
		//oci_execute ($resp);
		//echo "$sqlr<br>";
		$resp = mysqli_query($linkbd, $sqlr);
		$i = 1;
		foreach ($_POST['tabla'] as $id) //For ($i=1;$i<=count($v);$i++)
		{
			$sqlr = "Select MAX(id_rolpri) from rol_priv ";
			//$statement = oci_parse ($linkbd, $sqlr);
			//oci_execute ($statement);
			$statement = mysqli_query($linkbd, $sqlr);
			$nr = 0;
			//while ($row = oci_fetch_array ($statement, OCI_BOTH))
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				$nr = $row[0] + 1;
			}
			if ($nr == 0) {
				$nr = 1;
			}
			//		oci_free_statement($statement);
			$vd2 = $id;
			$v[$i] = $vd2;
			$sqlr = "insert into rol_priv (id_rol,id_opcion,est_rolpriv) values($_POST[codigo],$v[$i],'1')";
			//$resp=oci_parse ($linkbd, $sqlr);
			//oci_execute ($resp);
			//echo $sqlr."<br>";
			$resp = mysqli_query($linkbd, $sqlr);
			$i += 1;
		}

		echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado con Exito</center></td></tr></table>";
		//oci_free_statement($resp);
		//oci_close($linkdb);
	}
	?>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>