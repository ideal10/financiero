<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid - Tesoreria</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
		//************* genera reporte ************
		//***************************************
		function guardar() {
			if (document.form2.vigencia.value != '' && document.form2.fecha.value != '' && document.form2.acuerdo.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function clasifica(formulario) {
			//document.form2.action="presu-recursos.php";
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<?php
	$vigencia = date(Y);
	$linkbd = conectar_bd();
	?>
	<?php
	if (!$_POST['oculto']) {
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['vigencia'] = $vigencia;
		$_POST['valoradicion'] = 0;
		$_POST['valorreduccion'] = 0;
		$_POST['valortraslados'] = 0;
		$_POST['valor'] = 0;
	}
	?>
	<form name="form2" method="post" action="">
		<table class="inicio" align="center" width="80%">
			<tr>
				<td class="titulos" colspan="2">.: Configuracion Contable </td>
				<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="titulos2" width="50%">Actualizar Contabilidad</td>
				<td class="titulos2" colspan="2">Actualizar Presupuesto</td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-recibocaja-regrabar.php">Recibos de Caja </a></td>
				<td class="saludo1" colspan="2"><a href="teso-recibocaja-regrabarppto.php">Recibos de Caja </a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-sinrecibocaja-regrabar.php">Ingresos Internos</a></td>
				<td class="saludo1" colspan="2"><a href="teso-sinrecibocaja-regrabarppto.php">Ingresos Internos</a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-pagonominaver-regrabar.php">Pagar Nomina</a></td>
				<td class="saludo1" colspan="2"><a href="teso-pagonominaver-regrabarppto.php">Pagar Nomina</a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-girarcheques-regrabar.php">Egresos</a></td>
				<td class="saludo1" colspan="2"><a href="teso-girarcheques-regrabarppto.php">Egresos</a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-recaudos-regrabar.php">Otros Recaudos</a></td>
				<td class="saludo1" colspan="2"><a href="teso-editarecaudotransferenciappto.php">Recaudos Transferencias</a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-egreso-regrabar.php">Liquidacion Cuentas por Pagar</a></td>
				<td class="saludo1" colspan="2"><a href="teso-editanotasbancariasppto.php">Notas Bancarias</a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-sinrecaudos-regrabar.php">Liquidacion Ingresos Internos</a></td>
				<td class="saludo1" colspan="2"><a href="teso-editasinsituacionppto.php">Ingresos SSF</a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-editasinsituacion.php">Ingresos SSF</a></td>
				<td class="saludo1" colspan="2"><a href="teso-editasinsituacionegresoppto.php">Egresos SSF</a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-editasinsituacionegreso-regrabar.php">Egresos SSF</a></td>
				<td class="saludo1" colspan="2"><a href="teso-egreso-regrabarppto.php">Liquidacion Cuentas por Pagar</a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-industriaver-regrabar.php">Liquidacion Industria y Comercio</a></td>
			</tr>
			<tr>
				<td class="saludo1" colspan="1"><a href="teso-editapagoterceros.php">Pago Recaudo Terceros</a></td>
			</tr>
		</table>
	</form>
</body>

</html>