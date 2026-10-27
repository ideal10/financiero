<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "teso-buscasanciones.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Parametrización</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function guardar() {
			if (document.form2.codigo.value != '' && document.form2.nombre.value != '') {
				Swal.fire({
					icon: 'question',
					title: '¿Esta seguro de guardar la sanción?',
					showDenyButton: true,
					confirmButtonText: 'Guardar',
					confirmButtonColor: '#01CC42',
					denyButtonText: 'Cancelar',
					denyButtonColor: '#FF121A',
				}).then(
					(result) => {
						if (result.isConfirmed) {
							document.getElementById('oculto').value = '2';
							document.form2.submit();
						} else if (result.isDenied) {
							Swal.fire({
								icon: 'info',
								title: 'No se guardo la sanción',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						}
					}
				)
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Faltan información para dejar guardar',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
			}
		}
	</script>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("para");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("para"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='teso-sanciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscasanciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('para-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<?php
		$vigencia = date('Y');
		if (!$_POST['oculto']) {
			$fec = date("d/m/Y");
			$_POST['fecha'] = $fec;
			$_POST['valoradicion'] = 0;
			$_POST['valorreduccion'] = 0;
			$_POST['valortraslados'] = 0;
			$_POST['valor'] = 0;
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="9">Crear Sanción</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td style="width:5%;" class="tamano01">Código:</td>
				<td style="width:10%;">
					<input name="codigo" id='codigo' type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
				</td>
				<td style="width:5%;" class="tamano01">Nombre:</td>
				<td style="width:30%;">
					<input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;">
				</td>
				<td style="width:6%;" class="tamano01">Porcentaje:</td>
				<td><input id="valor" name="valor" type="text" value="<?php echo $_POST['valor'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width:25%;"> %</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
		<?php
		$oculto = $_POST['oculto'];
		if ($_POST['oculto'] == '2') {
			if ($_POST['nombre'] != "" && $_POST['codigo'] != "") {
				$nr = "1";
				$sqlr = "INSERT INTO tesosanciones (id_sancion, nombre, cuentacontable, cuentapptal, porcentaje, estado)VALUES ('" . $_POST['codigo'] . "', '" . $_POST['nombre'] . "', '','','" . $_POST['valor'] . "','S')";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "
							<script>
								Swal.fire({
									icon: 'error',
									title: 'Error!',
									text: 'No se pudo guardar la sanción',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 2500
								});
							</script>";
				} else {
					echo "
							<script>
								Swal.fire({
									icon: 'success',
									title: 'Se ha guardo con Exito la sanció N°: " . $_POST['codigo'] . "',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 3000
								}).then((response) => {
									location.href = 'teso-editasanciones.php?idr=" . $_POST['codigo'] . "';
								});
							</script>";
				}
			} else {
				echo "
						<script>
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: 'Falta informacion para crear la sanción',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						</script>";
			}
		}
		?>
	</form>
</body>

</html>