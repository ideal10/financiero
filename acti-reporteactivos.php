<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
ini_set('max_execution_time', 99999999);
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
//error_reporting(E_ALL);
//ini_set('display_errors', '1');
if (!isset($_POST['clasificacion'])) {
	$_POST['clasificacion'] = 'N';
	$_POST['tipo'] = 'N';
	$_POST['grupo'] = 'N';
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Activos fijos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<style>
		input[type='text'] {
			height: 30px;
		}

		input[type='search'] {
			height: 30px;
		}

		select {
			height: 30px;
		}
	</style>
	<script>
		function mostrar() {
			if (document.getElementById("cuerpo1").style.visibility == 'visible') {
				document.getElementById("cuerpo1").style.visibility = 'hidden';
			} else {
				document.getElementById("cuerpo1").style.visibility = 'visible';
			}
		}

		function guardar() {
			if (document.form2.periodo.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.listar.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Seleccione un MES para realizar la Depreciaci�n');
			}
		}

		function clasifica(formulario) {
			//document.form2.action="presu-recursos.php";
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.form2.cuenta.value != "" && document.form2.cc.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				vvend = document.getElementById('elimina');
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function buscacc(e) {
			if (document.form2.cc.value != "") {
				document.form2.bcc.value = '1';
				document.form2.submit();
			}
		}

		function validar2() {
			document.form2.oculto.value = 2;
			document.form2.action = "presu-concecontablesconpes.php";
			document.form2.submit();
		}

		function validar() {
			document.form2.submit();
		}

		function creaplaca() {
			clasi = document.getElementById("clasificacion").value;
			grup = document.getElementById("grupo").value;
			cons = document.getElementById("consecutivo").value;
			document.getElementById("placa").value = clasi + '-' + grup + '-' + cons;
		}

		function agregardetalle() {
			if (document.form2.cuentadeb.value != "" && document.form2.cc.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function buscaract() {
			document.form2.listar.value = 2;
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='acti-reporteactivos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='acti-reporteactivos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="window.open('<?php echo "acti-reporteactivoscsv.php?clasificacion=" . $_POST['clasificacion'] . "&tipo=" . $_POST['tipo'] . "&grupo=" . $_POST['grupo'] . "&fecha1=" . $_POST['fecha1'] . "&fecha2=" . $_POST['fecha2'] . "&placa1=" . $_POST['placaini'] . "&placa2=" . $_POST['placafin']; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<!-- <div class="loading" id="divcarga"><span>Cargando...</span></div> -->
		<?php
		$vigencia = date('Y');
		$vs = " ";
		if (!@$_POST['oculto']) {
			$fec = date("d/m/Y");
			$_POST['fecha'] = $fec;
			$_POST['vigencia'] = $vigencia;
			$_POST['vigdep'] = $vigencia;
			$_POST['valor'] = 0;
			$vs = " style=visibility:visible";
			// echo"<script>document.getElementById('divcarga').style.display='none';</script>";
		}
		if (@$_POST['bc'] == '1') //**** busca cuenta
		{
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		if (@$_POST['bcc'] == '1') //**** busca centro costo
		{
			$nresul = buscacentro($_POST['cc']);
			if ($nresul != '') {
				$_POST['ncc'] = $nresul;
			} else {
				$_POST['ncc'] = "";
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="10">.: Reporte de Activos</td>
				<td style="width:7%"><label class="boton02" onClick="location.href='acti-principal.php'">Cerrar</label></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">Fecha Inicial:</td>
				<td style="width:15%;"><input type="text" name="fecha1" value="<?php echo @$_POST['fecha1'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a></td>
				<td class="saludo1" style="width:2cm;">Fecha Final:</td>
				<td style="width:15%;"><input name="fecha2" type="text" value="<?php echo @$_POST['fecha2'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a></td>

				<td class="saludo1" style="width:2cm;">Placa Inicial:</td>
				<td><input type="search" name="placaini" id="placaini" value="<?php echo @$_POST['placaini']; ?>" style="width:100%;" /></td>
				<td class="saludo1" style="width:2cm;">Placa Final:</td>
				<td><input type="search" name="placafin" id="placafin" value="<?php echo @$_POST['placafin']; ?>" style="width:100%;" /></td>

			</tr>
			<tr>
				<td class="saludo1">.: Clase:</td>
				<td>
					<select id="clasificacion" name="clasificacion" onChange="document.form2.submit()" style="width:100%">
						<option value="">...</option>
						<?php
						$sqlr = "SELECT * from actipo where niveluno='0' and estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['clasificacion']) {
								echo "<option value='$row[0]' SELECTED>" . $row[0] . ' - ' . strtoupper($row[1]) . "</option>";
							} else {
								echo "<option value='$row[0]'>" . $row[0] . ' - ' . strtoupper($row[1]) . "</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="clasificacion2" id="clasificacion2" value="<?php echo @$_POST['clasificacion'] ?>" onKeyUp="return tabular(event,this)" />
				</td>
				<td class="saludo1">.: Grupo:</td>
				<td>
					<select id="grupo" name="grupo" onChange="document.form2.submit()" style="width:100%">
						<option value="">...</option>
						<?php
						$sqlr = "SELECT * from actipo where niveluno='" . $_POST['clasificacion'] . "' and estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['grupo']) {
								echo "<option value='$row[0]' SELECTED>" . $row[0] . ' - ' . strtoupper($row[1]) . "</option>";
							} else {
								echo "<option value='$row[0]'>" . $row[0] . ' - ' . strtoupper($row[1]) . "</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="grupo2" id="grupo2" value="<?php echo @$_POST['grupo'] ?>" onKeyUp="return tabular(event,this)" />
				</td>
				<td class="saludo1">.: Tipo:</td>
				<td>
					<select id="tipo" name="tipo" onChange="document.form2.submit()" style="width:100%">
						<option value="">...</option>
						<?php
						$sqlr = "SELECT * from actipo where niveluno='" . $_POST['grupo'] . "' and niveldos = '" . $_POST['clasificacion'] . "' and estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['tipo']) {
								echo "<option value='$row[0]' SELECTED>" . $row[0] . ' - ' . strtoupper($row[1]) . "</option>";
								$_POST['nombre'] = $row[1];
							} else {
								echo "<option value='$row[0]'>" . $row[0] . ' - ' . strtoupper($row[1]) . "</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="tipo2" id="tipo2" value="<?php echo @$_POST['tipo'] ?>" onKeyUp="return tabular(event,this)" />
					<input type="hidden" name="nombre" id="nombre" value="<?php echo @$_POST['nombre'] ?>" onKeyUp="return tabular(event,this)" />
				</td>
				<input name="oculto" type="hidden" value="1"><input name="listar" type="hidden" value="1"></td>
				<td style="padding-bottom:1px" colspan="2"><em class="botonflecha" onClick="buscaract()">Buscar</em></td>
			</tr>
		</table>
		<div class="subpantalla" style="height:60%; width:99.6%;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="18">Listado de Activos</td>
				</tr>
				<tr class="titulos2">
					<td>No</td>
					<td>Placa</td>
					<td>Fecha Activacion</td>
					<td>Fecha Compra</td>
					<td>Nombre</td>
					<td>Clasificacion</td>
					<td>Grupo</td>
					<td>Tipo</td>
					<td>Ref.</td>
					<td>Mod.</td>
					<td>Serial</td>
					<td>Origen</td>
					<td>Valor</td>
					<td>Valor Depreciado</td>
					<td>Valor de Correccion</td>
					<td>Valor por Depreciar</td>
					<td>Fecha Ultima Depre</td>
				</tr>
				<?php
				if (@$_POST['listar'] == '2') {
					if ($_POST['clasificacion'] != '') {
						$criterio = " and DET.clasificacion='" . $_POST['clasificacion'] . "'";
					} else {
						$criterio = '';
					}
					if ($_POST['tipo'] != '') {
						$criterio2 = " and DET.tipo='" . $_POST['tipo'] . "'";
					} else {
						$criterio2 = '';
					}
					if ($_POST['grupo'] != '') {
						$criterio3 = " and DET.grupo='" . $_POST['grupo'] . "'";
					} else {
						$criterio3 = '';
					}
					if ($_POST['fecha1'] != '') {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha1'], $fech1);
						$f1 = $fech1[3] . "-" . $fech1[2] . "-" . $fech1[1];
						if (@$_POST['fecha2'] != '') {
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fech2);
							$f2 = $fech2[3] . "-" . $fech2[2] . "-" . $fech2[1];
							$criterio4 = " AND CAB.fechareg between '$f1' AND '$f2'";
						} else {
							$criterio4 = " AND CAB.fechareg >= '$f1'";
						}
					} else if (@$_POST['fecha2'] != '') {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fech2);
						$f2 = $fech2[3] . "-" . $fech2[2] . "-" . $fech2[1];
						$criterio4 = " AND CAB.fechareg <= '$f2'";
					} else {
						$criterio4 = "";
					}
					if ($_POST['placaini'] != '') {
						if ($_POST['placafin'] != '') {
							$criterio5 = " AND DET.placa between '" . $_POST['placaini'] . "' AND '" . $_POST['placafin'] . "'";
						} else {
							$criterio5 = "AND DET.placa = '" . $_POST['placaini'] . "'";
						}
					} else {
						$criterio5 = '';
					}
					$fechadep = @$_POST['vigdep'] . '-' . @$_POST['periodo'] . '-01';
					$sqlr = "SELECT * FROM acticrearact_det AS DET INNER JOIN acticrearact AS CAB ON CAB.codigo = DET.codigo WHERE DET.estado='S'  $criterio $criterio3 $criterio2 $criterio4 $criterio5	ORDER BY placa";
					$row = view($sqlr);
					$resp = mysqli_query($linkbd, $sqlr);
					$tama = count(is_countable($row) ? $row : (array) $row);
					$con = 1;
					$co = "zebra1";
					$co2 = 'zebra2';
					$cuentas[] = [];
					$sumavalor = 0;
					$sumavalordep = 0;
					$sumaxvalordep = 0;
					$sumavalordepmen = 0;
					$vector_origen = consultar_origen();
					$sumsubtotal1 = 0;
					$sumsubtotal2 = 0;
					$sumsubtotal3 = 0;
					$sumsubtotal4 = 0;
					$sumsubtotal5 = 0;
					while ($con <= $tama) {
						@$cuentas[$row[$con - 1]['clasificacion']][0] = $row[$con - 1]['clasificacion'];
						@$cuentas[$row[$con - 1]['clasificacion']][1] += $row[$con - 1]['valdepmen'];
						@$cuentas[$row[$con - 1]['clasificacion']][2] = $row[$con - 1]['cc'];

						$sqlr = "Select nombre from actipo where tipo='1' and codigo='" . $row[$con - 1]['clasificacion'] . "' and estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						$cla = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

						$sqlr = "Select nombre from actipo where tipo='2' and niveluno='" . $row[$con - 1]['clasificacion'] . "' and codigo='" . $row[$con - 1]['grupo'] . "' and estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						$gru = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

						$sqlr = "Select nombre from actipo where tipo='3' and niveluno='" . $row[$con - 1]['grupo'] . "' and niveldos='" . $row[$con - 1]['clasificacion'] . "' and codigo='" . $row[$con - 1]['tipo'] . "' and estado='S'";
						$resp = mysqli_query($linkbd, $sqlr);
						$tip = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

						$agesdep = $row[$con - 1]['nummesesdep'];
						$fechacorte = '2013-09-30';
						$fechareg = $row[$con - 1]['fechact'];
						$meses = diferenciamesesfechas($fechareg, $fechacorte);
						$valordep = 0;
						$sqlrDep = "SELECT SUM(valcredito) FROM comprobante_det WHERE (tipo_comp='22' OR tipo_comp='78') AND numacti='" . $row[$con - 1]['placa'] . "'";
						$rowDep = view($sqlrDep);

						//var_dump($rowDep);
						$valordep = $rowDep[0]["SUM(valcredito)"];
						@$valorcorrec = $row[$con - 1]['valorcorrec'];
						$valoract = $row[$con - 1]['valor'];
						$valdepmen = $row[$con - 1]['valdepmen'];
						if ($meses < $agesdep) {
							$mesesdep = $row[$con - 1]['mesesdepacum'];
							$fechadep = sumamesesfecha($row[$con - 1]['fechact'], $mesesdep);
							//$valordep=$row[$con-1]['valdepact'];
						} else {
							$mesesdep = $row[$con - 1]['mesesdepacum'];
							$fechadep = sumamesesfecha($row[$con - 1]['fechact'], $mesesdep);
							//$valordep=$row[$con-1]['valdepact'];
						}
						$valxdep = round($valoract - $valordep, 2);
						if ($con == 1) {
							$sumsubtotal1 = 1;
							$sumsubtotal2 = $valoract;
							$sumsubtotal3 = $valordep;
							$sumsubtotal4 = $valorcorrec;
							$sumsubtotal5 = $valxdep;
							$codtipo = $tip[0];
						} else if ($codtipo == $tip[0]) {
							$sumsubtotal1++;
							$sumsubtotal2 += $valoract;
							$sumsubtotal3 += $valordep;
							$sumsubtotal4 += $valorcorrec;
							$sumsubtotal5 += $valxdep;
						} else {
							echo "
								<tr class='titulos1' style='text-align:right;'>
									<td colspan='12'>Totales: $sumsubtotal1</td>
									<td>" . number_format((float) ($sumsubtotal2 ?? 0), 2, ',', '.') . "</td>
									<td>" . number_format((float) ($sumsubtotal3 ?? 0), 2, ',', '.') . "</td>
									<td>" . number_format((float) ($sumsubtotal4 ?? 0), 2, ',', '.') . "</td>
									<td>" . number_format((float) ($sumsubtotal5 ?? 0), 2, ',', '.') . "</td>
									<td></td>
								</tr>";
							$sumsubtotal1 = 1;
							$sumsubtotal2 = $valoract;
							$sumsubtotal3 = $valordep;
							$sumsubtotal4 = $valorcorrec;
							$sumsubtotal5 = $valxdep;
							$codtipo = $tip[0];
						}
						echo "<tr class='$co'>
							<td>$con</td>
							<td>" . $row[$con - 1]['placa'] . "</td>
							<td>" . $row[$con - 1]['fechacom'] . "</td>
							<td>" . $row[$con - 1]['fechacom'] . "</td>
							<td>" . $row[$con - 1]['nombre'] . "</td>
							<td>" . $cla[0] . "</td>
							<td>" . @$gru[0] . "</td>
							<td>" . $tip[0] . "</td>
							<td>" . $row[$con - 1]['referencia'] . "</td>
							<td>" . $row[$con - 1]['modelo'] . "</td>
							<td>" . $row[$con - 1]['serial'] . "</td>
							<td>" . @$vector_origen['0' . $row[$con - 1]['origen']] . "</td>
							<td style='text-align:right;'>" . number_format((float) ($valoract ?? 0), 2, ',', '.') . "</td>
							<td style='text-align:right;'>" . number_format((float) ($valordep ?? 0), 2, ',', '.') . "</td>
							<td style='text-align:right;'>" . number_format((float) ($valorcorrec ?? 0), 2, ',', '.') . "</td>
							<td style='text-align:right;'>" . number_format((float) ($valxdep ?? 0), 2, ',', '.') . "</td>
							<td>$fechadep</td></tr>";
						$con += 1;
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
						$sumavalor += $valoract;
						$sumavalordep += $valordep;
						@$sumavalorcorrec += $valorcorrec;
						$sumaxvalordep += $valxdep;
						@$sumavalordepmen += $valdepmen;
					}
					echo "
						<tr class='titulos1' style='text-align:right;'>
							<td colspan='12'>Totales: $sumsubtotal1</td>
							<td>" . number_format((float) ($sumsubtotal2 ?? 0), 2, ',', '.') . "</td>
							<td>" . number_format((float) ($sumsubtotal3 ?? 0), 2, ',', '.') . "</td>
							<td>" . number_format((float) ($sumsubtotal4 ?? 0), 2, ',', '.') . "</td>
							<td>" . number_format((float) ($sumsubtotal5 ?? 0), 2, ',', '.') . "</td>
							<td></td>
						</tr>
						<tr class='$co' style='text-align:right;'>
							<td colspan='12'>TOTALES:  " . ($con - 1) . "</td>
							<td>" . number_format((float) ($sumavalor ?? 0), 2, ',', '.') . "</td>
							<td>" . number_format((float) ($sumavalordep ?? 0), 2, ',', '.') . "</td>
							<td>" . number_format((float) ($sumavalorcorrec ?? 0), 2, ',', '.') . "</td>
							<td>" . number_format((float) ($sumaxvalordep ?? 0), 2, ',', '.') . "</td>
							<td>" . number_format((float) ($sumavalordepmen ?? 0), 2, ',', '.') . "</td>
						</tr>";
				}
				?>
			</table>
	</form>
	</div>
	</div>
</body>

</html>