<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL 10 - Control de activos</title>
	<script>
		//************* ver reporte ************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
		//************* genera reporte ************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
		//************* genera reporte ************
		function guardar() {
			if (document.form2.documento.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
			}
		}

		function validar(formulario) {
			document.form2.action = "presu-buscaconcecontablesconpes.php";
			document.form2.submit();
		}

		function cleanForm() {
			document.form2.nombre1.value = "";
			document.form2.nombre2.value = "";
			document.form2.apellido1.value = "";
			document.form2.apellido2.value = "";
			document.form2.documento.value = "";
			document.form2.codver.value = "";
			document.form2.telefono.value = "";
			document.form2.direccion.value = "";
			document.form2.email.value = "";
			document.form2.web.value = "";
			document.form2.celular.value = "";
			document.form2.razonsocial.value = "";
		}
	</script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("acti");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("acti"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='acti-clasificacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="acti-buscaclasificacion.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="4">:: Buscar Clasificacion </td>
				<td class="cerrar"><a href="acti-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Codigo:</td>
				<td><input name="documento" type="text" id="documento" value="" size="2" maxlength="2"></td>
				<td class="saludo1">Nombre:</td>
				<td><input name="nombre" type="text" value="" size="40"><input name="oculto" type="hidden" value="1"> </td>
			</tr>
		</table>
	</form>
	<div class="subpantallac5">
		<?php
		$oculto = $_POST['oculto'];
		if ($_POST['oculto']) {
			$linkbd = conectar_bd();
			$crit1 = " ";
			$crit2 = " ";
			if ($_POST['nombre'] != "")
				$crit1 = " and acticlasificacion.nombre like '%" . $_POST['nombre'] . "%' ";
			if ($_POST['documento'] != "")
				$crit2 = " and acticlasificacion.codigo like '%$_POST[documento]%' ";
			$sqlr = "select *from acticlasificacion  where acticlasificacion.estado<>'' " . $crit1 . $crit2 . " order by acticlasificacion.codigo";
			//echo $sqlr;
			$resp = mysql_query($sqlr, $linkbd);
			$ntr = mysql_num_rows($resp);
			$con = 1;
			echo "<table class='inicio' align='center' width='80%'><tr><td colspan='8' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='5'>Concepto Contable Causacion Encontrados: $ntr</td></tr><tr><td width='5%' class='titulos2'>Codigo</td><td class='titulos2' width='85%'>Nombre</td><td class='titulos2'>No Deprecia</td><td class='titulos2'>A&ntilde;os Depreciacion</td><td class='titulos2'>Estado</td><td class='titulos2' width='5%'>Editar</td></tr>";
			$iter = 'saludo1';
			$iter2 = 'saludo2';
			while ($row = mysql_fetch_row($resp)) {
				echo "<tr ><td class='$iter'>" . strtoupper($row[0]) . "</td><td class='$iter'>" . strtoupper($row[1]) . "</td><td class='$iter'>$row[2]</td><td class='$iter'>$row[3]</td><td class='$iter'>$row[4]</td><td class='$iter'><a href='acti-editarclasificacion.php?is=$row[0]'><center><img src='imagenes/buscarep.png'></center></a></td></tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "</table>";
		}
		?>
	</div>
	<br><br>
</body>

</html>