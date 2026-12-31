<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
$linkbd = conectar_v7();
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Servicios publicos</title>
	<style>
		form input[type='text'] {
			width: 100%;
		}
	</style>
	<script>
		function guardar() {
			if (document.form2.fecha.value != '' && document.form2.servicio.value != '' && document.form2.cliente.value != '' && document.form2.lectura.value > 0) {
				despliegamodalm('visible', '4', '¿Esta Seguro de Guardar?', '1');
			} else {
				despliegamodalm('visible', '2', 'Falta información para agregar la lectura');
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function despliegamodal2(_valor, _table) {
			document.getElementById('bgventanamodal2').style.visibility = _valor;

			if (_table == 'srvmedidores') {
				document.getElementById('ventana2').src = 'medidores-ventana.php?table=' + _table;
			} else if (_table == 'srvclientes') {
				document.getElementById('ventana2').src = 'ventana-clienteservicio.php?table=' + _table;
			}
		}

		function respuestaModalBusqueda2(tabla, id, nombre, serial, referencia) {
			switch (tabla) {
				case 'srvclientes':
					document.getElementById('cliente').value = id;
					document.getElementById('ntercero').value = nombre;
					document.getElementById('serial').value = serial;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "serv-lecturamedidores.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}
	</script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-lecturamedidores.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-buscalecturamedidores.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<?php
	if (!$_POST['oculto']) {
		$_POST['tipo'] = 'S';
		$_POST['deuda'] = 0;
		$_POST['cuotas'] = 0;
		$_POST['vcuotas'] = 0;
		$_POST['valor'] = 0;
		$sqlr = "select  MAX(cod_lectura) from srvlectura  ";
		$res = mysqli_query($linkbd, $sqlr);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['codigo'] = $row[0] + 1;
	}
	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">

		<?php
		if (@$_POST['oculto'] == "") {
			$_POST['codigo'] = selconsecutivo('srvlectura', 'id');
		}
		?>

		<table class="inicio ancho" align="center">
			<tr>
				<td class="titulos" colspan="10">.: Agregar Lectura Medidores</td>
				<td class="cerrar" onclick="location.href='serv-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1">Codigo Lectura:</td>
				<td>
					<input name="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="text-align:center" readonly>
				</td>
				<td class="saludo1">Fecha de Lectura:</td>
				<td>
					<input type="text" name="fecha" value="<?php echo @$_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;height:30px;" readonly>&nbsp;
					<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut" />
				</td>
				<td class="saludo1">Cliente:</td>
				<td>
					<input type="text" name='cliente' id='cliente' value="<?php echo @$_POST['cliente'] ?>" style="width: 100%; height: 30px;" onclick="despliegamodal2('visible', 'srvclientes');" class="colordobleclik" readonly>
				</td>
				<td colspan="2">
					<input type="text" name="ntercero" id="ntercero" value="<?php echo @$_POST['ntercero'] ?>" style="width:100%;height:30px;" readonly>
				</td>

			</tr>
			<tr>
				<!-- <td class="saludo1">Medidor:</td>
					<td>
						<input type="text" name='serial' id='serial' value="<?php echo @$_POST['serial'] ?>" style="width: 100%; height: 30px;" onclick="despliegamodal2('visible', 'srvmedidores');" class="colordobleclik" readonly>
						<input type="hidden" name='id_medidor' id='id_medidor' value="<?php echo $_POST['id_medidor'] ?>">
					</td> -->

				<td class="tamano01">Servicio:</td>
				<td>
					<select name="servicio" id="servicio" style="width:100%;">
						<option value="-1">Seleccione ...</option>
						<?php
						$sqlr = "SELECT * FROM srvservicios";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if (@$_POST['servicio'] == $row[0]) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1">Lectura de Medidor:</td>
				<td>
					<input id="lectura" type="text" name="lectura" value="<?php echo $_POST['lectura'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" min=0 onBlur="">
				</td>
			</tr>
			<tr>

				<td class="saludo1">Novedad Lectura:</td>
				<td colspan="3">
					<input name="observacion" type="text" value="<?php echo $_POST['observacion'] ?>" onKeyUp="return tabular(event,this)">
					<input name="oculto" type="hidden" value="1">
				</td>
			</tr>
		</table>
	</form>
	<?php
	if ($_POST['oculto'] == '2') {
		if ($_POST['fecha'] != "" && $_POST['cliente'] != "" && $_POST['lectura'] != "" &&  $_POST['servicio'] != "") {
			preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'] ?? '', $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

			$nr = "1";
			$sqlr = "INSERT INTO srvlectura (fecha,id_cliente,id_servicio,valormedicion,observacion)VALUES ('$fechaf','$_POST[cliente]','$_POST[servicio]',$_POST[lectura],'$_POST[observacion]')";

			if (!mysqli_query($linkbd, $sqlr)) {
				$e = mysqli_error($linkbd);

				echo "
                            <script> 
                                despliegamodalm('visible', '2', 'No se pudo ejecutar la peticion');
                            </script>";
			} else {
				echo "
                            <script>
								despliegamodalm('visible', '1', 'Se ha almacenado con Exito');
                            </script>";
			}
		} else {
			echo "
                            <script> 
                                despliegamodalm('visible', '2', 'Falta información para llenar la lectura');
                            </script>";
		}
	}
	?>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>