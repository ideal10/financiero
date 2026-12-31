<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<script>
		//************* ver reporte *************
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

		function generar() {
			document.form2.oculto.value = '1';
			document.form2.submit();
		}

		function validar() {
			document.form2.submit();
		}

		function buscarp(e) {
			if (document.form2.rp.value != "") {
				document.form2.brp.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function agregardetalled() {
			if (document.form2.retencion.value != "" && document.form2.vporcentaje.value != "") {
				document.form2.agregadetdes.value = 1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			//eli=document.getElementById(elimina);
			vvend = document.getElementById('elimina');
			//eli.value=elimina;
			vvend.value = variable;
			document.form2.submit();
		}

		function eliminard(variable) {
			document.form2.eliminad.value = variable;
			//eli=document.getElementById(elimina);
			vvend = document.getElementById('eliminad');
			//eli.value=elimina;
			vvend.value = variable;
			document.form2.submit();
		}
		//************* genera reporte ************
		//***************************************
		function guardar() {
			if (document.form2.fecha.value != '') {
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

		function calcularpago() {
			//alert("dddadadad");
			valorp = document.form2.valor.value;
			descuentos = document.form2.totaldes.value;
			valorc = valorp - descuentos;
			document.form2.valorcheque.value = valorc;
			document.form2.valoregreso.value = valorp;
			document.form2.valorretencion.value = descuentos;
		}

		function agregardetalled() {
			if (document.form2.retencion.value != "") {
				var tipoRetencion = document.form2.tipoRetencion.value;
				if (tipoRetencion == 'C') {
					var tipoRete = document.form2.tiporet.value;
					if (tipoRete != '') {
						document.form2.agregadetdes.value = 1;
						//document.form2.chacuerdo.value=2;
						document.form2.submit();
					} else {
						alert("Falta seleccionar el tipo de retencion");
					}
				} else {
					document.form2.agregadetdes.value = 1;
					//document.form2.chacuerdo.value=2;
					document.form2.submit();
				}
			} else {
				alert("Seleccione una retencion");
			}
		}

		function eliminard(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.eliminad.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('eliminad');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function pdf() {
			document.form2.action = "pdfbancoretencion.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function excell() {
			document.form2.action = "teso-pagotercerosdetalleexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script src="css/calendario.js"></script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-pagotercerosdetalle.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-reportesparatrasladar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$_POST['vigencia'] = $vigusu;
			$vigencia = $vigusu;
			$vact = $vigusu;
			//*********** cuenta origen va al credito y la destino al debito
			if (!$_POST['oculto']) {
				$sqlr = "select *from cuentapagar where estado='S' ";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['cuentapagar'] = $row[1];
				}
				$check1 = "checked";
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				//$_POST[valor]=0;
				//$_POST[valorcheque]=0;
				//$_POST[valorretencion]=0;
				//$_POST[valoregreso]=0;
				//$_POST[totaldes]=0;
				$_POST['vigencia'] = $vigusu;
				$sqlr = "select max(id_pago) from tesopagoterceros";
				$res = mysqli_query($linkbd, $sqlr);
				$consec = 0;
				$r = ($res ? mysqli_fetch_row($res) : null);
				$consec = $r[0];
				$consec += 1;
				$_POST['idcomp'] = $consec;
			}
			switch ($_POST['tabgroup1']) {
				case 1:
					$check1 = 'checked';
					break;
				case 2:
					$check2 = 'checked';
					break;
				case 3:
					$check3 = 'checked';
			}
			?>
			<form name="form2" method="post" action="">
				<?php
				$meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
					}
				}
				?>
				<table class="inicio" align="center">
					<tr>
						<td colspan="6" class="titulos">Declaraci&oacute;n Retenciones</td>
						<td width="5%" class="cerrar">
							<a href="teso-principal.php">Cerrar</a>
						</td>
					</tr>
					<tr>
						<td class="saludo1" style="width:10%">Fecha: </td>
						<td style="width:12%">
							<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>"
								style="width:100%; align-content: center;"
								onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
								id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"
								readonly>
						</td>
						<td class="saludo1" style="width:15%">Mes/a&ntilde;o:</td>
						<td style="width:20%">
							<select name="mes" onChange="validar()">
								<option value="">Seleccione ...</option>
								<?php
								for ($x = 1; $x <= 12; $x++) {
								?>
									<option value="<?php echo $x ?>" <?php if ($_POST['mes'] == $x) echo "  SELECTED" ?>>
										<?php echo $meses[$x] ?></option>
								<?php
								}
								?>
							</select>
							<select name="vigencias" id="vigencias" onChange="validar()">
								<option value="">Sel..</option>
								<?php
								$sqlr = "SELECT anio FROM admbloqueoanio WHERE bloqueado='N' ORDER BY anio DESC";
								$res = mysqli_query($linkbd, $sqlr);

								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									echo "<option  value=$row[0] ";
									if ($row[0] == $_POST['vigencias']) {
										echo " SELECTED";
									}
									echo " >" . $row[0] . "</option>";
								}
								?>
							</select>
						</td>
						<td></td>
					</tr>
					<tr>
						<td class="saludo1">Valor a Pagar:</td>
						<td>
							<input name="valorpagar" type="text" id="valorpagar" onKeyUp="return tabular(event,this)"
								value="<?php echo $_POST['valorpagar'] ?>" style="width:100%" readonly>
						</td>
						<td class="saludo1">Retenciones e Ingresos:</td>
						<td colspan="2">
							<?php
							$reten = [];
							$nreten = [];
							?>
							<select name="retencion" style="width:60%" onChange="validar()"
								onKeyUp="return tabular(event,this)">
								<option value="">Seleccione ...</option>
								<option value="t" <?php if ($_POST['retencion'] == 't') echo "  SELECTED" ?>>Todos</option>
								<?php
								//PARA LA PARTE CONTABLE SE TOMA DEL DETALLE DE LA PARAMETRIZACION LAS CUENTAS QUE INICIAN EN 2**********************

								$sqlr = "select *from tesoretenciones where estado='S' AND destino!='' order by codigo";
								$res = mysqli_query($linkbd, $sqlr);
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									echo "<option value='R-$row[0]' ";
									$i = $row[0];

									if ('R-' . $i == $_POST['retencion']) {
										echo "SELECTED";
										$_POST['nretencion'] = 'R - ' . $row[1] . " - " . $row[2];
									}
									echo ">R - " . $row[1] . " - " . $row[2] . "</option>";
									$reten[] = 'R-' . $row[0];
									$nreten[] = 'R - ' . $row[1] . " - " . $row[2];
								}
								$sqlr = "select *from tesoingresos where estado='S' order by codigo";
								$res = mysqli_query($linkbd, $sqlr);
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									echo "<option value='I-$row[0]' ";
									$i = $row[0];

									if ('I-' . $i == $_POST['retencion']) {
										echo "SELECTED";
										$_POST['nretencion'] = 'I - ' . $row[1] . " - " . $row[2];
									}
									echo ">I - $row[0] - " . $row[1] . " - " . $row[2] . "</option>";
									$reten[] = 'I-' . $row[0];
									$nreten[] = 'I - ' . $row[1] . " - " . $row[2];
								}
								?>
							</select>
							<input type="hidden" value="<?php echo $_POST['nretencion'] ?>" name="nretencion"><input
								type="hidden" value="<?php echo $_POST['oculto'] ?>" name="oculto">
							<?php
							$tipoRetencion = '';
							$tipoRetencion = buscaTipoDeRetencion(substr($_POST['retencion'], -2));
							if ($tipoRetencion == 'C') {
							?>
								<select name="tiporet" id="tiporet">
									<option value="">Seleccione...</option>
									<option value="N" <?php if ($_POST['tiporet'] == 'N') echo "SELECTED" ?>>Nacional</option>
									<option value="D" <?php if ($_POST['tiporet'] == 'D') echo "SELECTED" ?>>Departamental
									</option>
									<option value="M" <?php if ($_POST['tiporet'] == 'M') echo "SELECTED" ?>>Municipal</option>
								</select>
							<?php
							}
							?>
							<input type='hidden' name='tipoRetencion' id='tipoRetencion'
								value='<?php echo $tipoRetencion ?>'>
							<input type="button" name="agregard" id="agregard" value="   Agregar   "
								onClick="agregardetalled()">
							<input type="hidden" value="0" name="agregadetdes">
						</td>
					</tr>
				</table>
				<div class="subpantallac4" style="height:180px;">
					<table class="inicio" style="overflow:scroll">
						<?php
						if ($_POST['eliminad'] != '') {
							//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
							$posi = $_POST['eliminad'];
							unset($_POST['ddescuentos'][$posi]);
							unset($_POST['dndescuentos'][$posi]);
							unset($_POST['dntipoRetencion'][$posi]);
							unset($_POST['dntipoRet'][$posi]);
							$_POST['ddescuentos'] = is_array($_POST['ddescuentos']) ? array_values($_POST['ddescuentos']) : null;
							$_POST['dndescuentos'] = is_array($_POST['dndescuentos']) ? array_values($_POST['dndescuentos']) : null;
							$_POST['dntipoRetencion'] = is_array($_POST['dntipoRetencion']) ? array_values($_POST['dntipoRetencion']) : null;
							$_POST['dntipoRet'] = is_array($_POST['dntipoRet']) ? array_values($_POST['dntipoRet']) : null;
						}
						if ($_POST['agregadetdes'] == '1') {
							if ($_POST['retencion'] == 't') {
								//echo "DDDDD".count(is_array($_POST[retencion] ?? null) ? $_POST[retencion] : []);
								for ($x = 0; $x < count(is_array($reten ?? null) ? $reten : []); $x++) {
									// echo "f:".$k;
									$_POST['ddescuentos'][] = $reten[$x];
									$_POST['dndescuentos'][] = $nreten[$x];
								}
								$_POST['agregadetdes'] = '0';
							} else {
								$_POST['ddescuentos'][] = $_POST['retencion'];
								$_POST['dndescuentos'][] = $_POST['nretencion'];
								$_POST['dntipoRetencion'][] = $_POST['tiporet'];
								$_POST['dntipoRet'][] = $_POST['tipoRetencion'];
								$_POST['agregadetdes'] = '0';
						?>
								<script>
									document.form2.porcentaje.value = 0;
									document.form2.vporcentaje.value = 0;
									document.form2.retencion.value = '';
									document.form2.tiporet.value = '';
									document.form2.tipoRetencion.value = '';
								</script>

						<?php
							}
						}
						?>
						<tr>
							<td class="titulos">Retenciones e Ingresos</td>
							<td class="titulos2">
								<img src="imagenes/del.png">
								<input type='hidden' name='eliminad' id='eliminad'>
							</td>
						</tr>
						<?php
						$totaldes = 0;
						//echo "v:".$_POST[valor];
						for ($x = 0; $x < count((array) $_POST['ddescuentos']); $x++) {
							echo "<tr>
								<td class='saludo2'>
									<input name='dndescuentos[]' value='" . $_POST['dndescuentos'][$x] . "' type='text' size='100' readonly>
									<input name='ddescuentos[]' value='" . $_POST['ddescuentos'][$x] . "' type='hidden'>
									<input name='dntipoRetencion[]' value='" . $_POST['dntipoRetencion'][$x] . "' type='hidden'>
									<input name='dntipoRet[]' value='" . $_POST['dntipoRet'][$x] . "' type='hidden'>
								</td>";
							echo "		<td class='saludo2'><a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a></td>
							</tr>";
						}
						$_POST['valorretencion'] = $totaldes;

						?>
						<script>
							document.form2.totaldes.value = <?php echo $totaldes; ?>;
							//calcularpago();
							document.form2.valorretencion.value = <?php echo $totaldes; ?>;
						</script>
						<?php
						$_POST['valorcheque'] = $_POST['valoregreso'] - $_POST['valorretencion'];
						?>
					</table>
					<?php
					//***** busca tercero
					if ($_POST['bt'] == '1') {
						$nresul = buscatercero($_POST['tercero']);
						if ($nresul != '') {
							$_POST['ntercero'] = $nresul;
					?>
							<script>
								document.getElementById('retencion').focus();
								document.getElementById('retencion').select();
							</script>
						<?php
						} else {
							$_POST['ntercero'] = "";
						?>
							<script>
								alert("Tercero Incorrecto o no Existe")
								document.form2.tercero.focus();
							</script>
					<?php
						}
					}
					?>
				</div>
				<div class="subpantallac6" style="width:99.6%; height:210px; overflow-x:hidden;">
					<table class="inicio" style="overflow:scroll">
						<tr>
							<td class="titulos">Retenciones / Ingresos</td>
							<td class="titulos">Banco</td>
							<td class="titulos">Cuenta Bancaria</td>
							<td class="titulos">Contabilidad</td>
							<td class="titulos">Valor</td>
							<td></td>
						</tr>
						<?php

						$_POST['mddescuentos'] = [];
						$_POST['mnbancos'] = [];
						$_POST['mctanbancos'] = [];
						$_POST['mtdescuentos'] = [];
						$_POST['mddesvalores'] = [];
						$_POST['mddesvalores2'] = [];
						$_POST['mdndescuentos'] = [];
						$_POST['mdctas'] = [];
						$totalpagar = 0;

						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
						$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						//**** buscar movimientos
						for ($x = 0; $x < count((array) $_POST['ddescuentos']); $x++) {
							$tm = strlen($_POST['ddescuentos'][$x]);
							//********** RETENCIONES *********
							if (str_starts_with($_POST['ddescuentos'][$x], 'R')) {
								$query = "SELECT conta_pago FROM tesoparametros";
								$resultado = mysqli_query($linkbd, $query);
								$arreglo = ($resultado ? mysqli_fetch_row($resultado) : null);
								$opcion = $arreglo[0];
								if ($opcion == '1') {
									$sqlr = "select tesoordenpago_retenciones.id_retencion, sum(tesoordenpago_retenciones.valor),tesoordenpago.base,tesoordenpago.iva,tesoordenpago.id_orden, tesoegresos.banco, tesoegresos.cuentabanco from tesoordenpago, tesoordenpago_retenciones,tesoegresos where tesoegresos.id_orden=tesoordenpago.id_orden AND ".\Modules\Tesoreria\Egreso\PagosSql::unoPorOrden('tesoegresos')." AND MONTH(tesoordenpago.fecha)='$_POST[mes]' AND YEAR(tesoordenpago.fecha)='" . $_POST['vigencias'] . "' and tesoordenpago_retenciones.id_retencion='" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "' and tesoordenpago.id_orden=tesoordenpago_retenciones.id_orden AND tesoordenpago.estado!='R' AND tesoordenpago.tipo_mov='201' AND tesoegresos.estado = 'S' GROUP BY tesoegresos.banco, tesoegresos.cuentabanco order BY tesoordenpago.id_orden ";
									$res = mysqli_query($linkbd, $sqlr);
									//	 echo "<br> ".$sqlr;
									while ($row = ($res ? mysqli_fetch_row($res) : null)) {
										/* $sqlrBanco = "SELECT banco, cuentabanco FROM tesoegresos WHERE id_orden = '$row[4]'";
										$resBanco = mysqli_query($linkbd, $sqlrBanco);
										$rowBanco = ($resBanco ? mysqli_fetch_row($resBanco) : null); */
										$crit = '';
										if ($_POST['dntipoRet'][$x] == 'C') {
											$crit = "AND destino='" . $_POST['dntipoRetencion'][$x] . "' AND conceptoingreso!= '-1'";
										}
										$sqlr = "select *from tesoretenciones_det where codigo='$row[0]' $crit ORDER BY porcentaje DESC";
										$rowRete = view($sqlr);
										//var_dump(count(is_array($rowRete ?? null) ? $rowRete : []));
										$valorProcentaje = 0;
										$idRetencion = '';
										for ($xx = 0; $xx < count(is_array($rowRete ?? null) ? $rowRete : []); $xx++) {
											if ($idRetencion == $rowRete[$xx]['codigo']) {
												$valorProcentaje = $val2 + $rowRete[$xx]['porcentaje'];
											} else {
												$valorProcentaje = $rowRete[$xx]['porcentaje'];
												$idRetencion = $rowRete[$xx]['codigo'];
											}

											$val2 = 0;
											$val2 = $rowRete[$xx]['porcentaje'];

											$rest = substr($rowRete[$xx]['tipoconce'], -2);
											$sq = "select fechainicial from conceptoscontables_det where codigo='" . $rowRete[$xx]['conceptoingreso'] . "' and modulo='" . $rowRete[$xx]['modulo'] . "' and tipo='$rest' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
											$re = mysqli_query($linkbd, $sq);
											while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
												$_POST['fechacausa'] = $ro["fechainicial"];
											}
											$sqlr = "select * from conceptoscontables_det where codigo='" . $rowRete[$xx]['conceptoingreso'] . "' and modulo='" . $rowRete[$xx]['modulo'] . "' and tipo='$rest' and fechainicial='" . $_POST['fechacausa'] . "'";
											$rst = mysqli_query($linkbd, $sqlr);
											$row1 = ($rst ? mysqli_fetch_assoc($rst) : null);
											if ($_POST['dntipoRet'][$x] == 'C' || $_POST['retencion'] == 't') {
												if ($valorProcentaje <= 100) {
													$_POST['mtdescuentos'][] = 'R';
													$_POST['mddesvalores'][] = $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
													$_POST['mddesvalores2'][] = $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
													$_POST['mddescuentos'][] = $row[0];
													$_POST['mdctas'][] = $row1['cuenta'];
													$_POST['mnbancos'][] = buscatercero(buscabanco($row[5]));
													$_POST['mctanbancos'][] = $row[6];
													$_POST['mdndescuentos'][] = buscaretencion($row[0]);
													$totalpagar += $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
												}
											} else {
												$_POST['mtdescuentos'][] = 'R';
												$_POST['mddesvalores'][] = $row[1];
												$_POST['mddesvalores2'][] = $row[1];
												$_POST['mddescuentos'][] = $row[0];
												$_POST['mdctas'][] = $row1['cuenta'];
												$_POST['mnbancos'][] = buscatercero(buscabanco($row[5]));
												$_POST['mctanbancos'][] = $row[6];
												$_POST['mdndescuentos'][] = buscaretencion($row[0]);
												$totalpagar += $row[1];
											}
										}
									}

									$sqlr = "select tesoordenpago_retenciones.id_retencion, sum(tesoordenpago_retenciones.valor),tesoordenpago.base,tesoordenpago.iva,tesoordenpago.id_orden from tesoordenpago, tesoordenpago_retenciones where NOT EXISTS (SELECT * FROM tesoegresos WHERE tesoegresos.id_orden = tesoordenpago.id_orden) AND MONTH(tesoordenpago.fecha)='$_POST[mes]' AND YEAR(tesoordenpago.fecha)='" . $_POST['vigencias'] . "' and tesoordenpago_retenciones.id_retencion='" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "' and tesoordenpago.id_orden=tesoordenpago_retenciones.id_orden AND tesoordenpago.estado!='R' AND tesoordenpago.tipo_mov='201' order BY tesoordenpago.id_orden ";


									$res = mysqli_query($linkbd, $sqlr);
									//	 echo "<br> ".$sqlr;
									while ($row = ($res ? mysqli_fetch_row($res) : null)) {
										/* $sqlrBanco = "SELECT banco, cuentabanco FROM tesoegresos WHERE id_orden = '$row[4]'";
										$resBanco = mysqli_query($linkbd, $sqlrBanco);
										$rowBanco = ($resBanco ? mysqli_fetch_row($resBanco) : null); */
										$crit = '';
										if ($_POST['dntipoRet'][$x] == 'C') {
											$crit = "AND destino='" . $_POST['dntipoRetencion'][$x] . "' AND conceptoingreso!= '-1'";
										}
										$sqlr = "select *from tesoretenciones_det where codigo='$row[0]' $crit ORDER BY porcentaje DESC";
										$rowRete = view($sqlr);
										//var_dump(count(is_array($rowRete ?? null) ? $rowRete : []));
										$valorProcentaje = 0;
										$idRetencion = '';
										for ($xx = 0; $xx < count(is_array($rowRete ?? null) ? $rowRete : []); $xx++) {
											if ($idRetencion == $rowRete[$xx]['codigo']) {
												$valorProcentaje = $val2 + $rowRete[$xx]['porcentaje'];
											} else {
												$valorProcentaje = $rowRete[$xx]['porcentaje'];
												$idRetencion = $rowRete[$xx]['codigo'];
											}

											$val2 = 0;
											$val2 = $rowRete[$xx]['porcentaje'];

											$rest = substr($rowRete[$xx]['tipoconce'], -2);
											$sq = "select fechainicial from conceptoscontables_det where codigo='" . $rowRete[$xx]['conceptoingreso'] . "' and modulo='" . $rowRete[$xx]['modulo'] . "' and tipo='$rest' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
											$re = mysqli_query($linkbd, $sq);
											while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
												$_POST['fechacausa'] = $ro["fechainicial"];
											}
											$sqlr = "select * from conceptoscontables_det where codigo='" . $rowRete[$xx]['conceptoingreso'] . "' and modulo='" . $rowRete[$xx]['modulo'] . "' and tipo='$rest' and fechainicial='" . $_POST['fechacausa'] . "'";
											$rst = mysqli_query($linkbd, $sqlr);
											$row1 = ($rst ? mysqli_fetch_assoc($rst) : null);
											if ($_POST['dntipoRet'][$x] == 'C' || $_POST['retencion'] == 't') {
												if ($valorProcentaje <= 100) {
													$_POST['mtdescuentos'][] = 'R';
													$_POST['mddesvalores'][] = $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
													$_POST['mddesvalores2'][] = $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
													$_POST['mddescuentos'][] = $row[0];
													$_POST['mdctas'][] = $row1['cuenta'];
													$_POST['mnbancos'][] = "Sin Egreso";
													$_POST['mctanbancos'][] = "Sin Egreso";
													$_POST['mdndescuentos'][] = buscaretencion($row[0]);
													$totalpagar += $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
												}
											} else {
												$_POST['mtdescuentos'][] = 'R';
												$_POST['mddesvalores'][] = $row[1];
												$_POST['mddesvalores2'][] = $row[1];
												$_POST['mddescuentos'][] = $row[0];
												$_POST['mdctas'][] = $row1['cuenta'];
												$_POST['mnbancos'][] = "Sin Egreso";
												$_POST['mctanbancos'][] = "Sin Egreso";
												$_POST['mdndescuentos'][] = buscaretencion($row[0]);
												$totalpagar += $row[1];
											}
										}
									}
								} else {
									$sqlr = "select distinct tesoordenpago_retenciones.id_retencion, sum(tesoordenpago_retenciones.valor), tesoegresos.banco, tesoegresos.cuentabanco from tesoordenpago, tesoordenpago_retenciones,tesoegresos where tesoegresos.id_orden=tesoordenpago.id_orden and tesoegresos.estado='S' and MONTH(tesoegresos.fecha)='$_POST[mes]' AND YEAR(tesoegresos.fecha)='" . $_POST['vigencias'] . "' and tesoordenpago_retenciones.id_retencion='" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "' and tesoordenpago.id_orden=tesoordenpago_retenciones.id_orden AND tesoegresos.ESTADO='S' AND tesoegresos.tipo_mov='201' AND tesoordenpago.tipo_mov='201' GROUP BY tesoegresos.banco, tesoegresos.cuentabanco";
									$res = mysqli_query($linkbd, $sqlr);
									//echo "<br> ".$sqlr;
									while ($row = ($res ? mysqli_fetch_row($res) : null)) {
										$crit = '';
										if ($_POST['dntipoRet'][$x] == 'C') {
											$crit = "AND destino='" . $_POST['dntipoRetencion'][$x] . "' AND conceptoingreso!= '-1'";
										}
										$sqlr = "select *from tesoretenciones_det where codigo='$row[0]' $crit ORDER BY porcentaje DESC";
										$rowRete = view($sqlr);
										//var_dump($sqlr);die;
										$valorProcentaje = 0;
										$idRetencion = '';
										for ($xx = 0; $xx < count(is_array($rowRete ?? null) ? $rowRete : []); $xx++) {
											if ($idRetencion == $rowRete[$xx]['codigo']) {
												$valorProcentaje = $val2 + $rowRete[$xx]['porcentaje'];
											} else {
												$valorProcentaje = $rowRete[$xx]['porcentaje'];
												$idRetencion = $rowRete[$xx]['codigo'];
											}

											$val2 = 0;
											$val2 = $rowRete[$xx]['porcentaje'];

											$rest = substr($rowRete[$xx]['tipoconce'], -2);
											$sq = "select fechainicial from conceptoscontables_det where codigo='" . $rowRete[$xx]['conceptoingreso'] . "' and modulo='" . $rowRete[$xx]['modulo'] . "' and tipo='$rest' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
											$re = mysqli_query($linkbd, $sq);
											while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
												$_POST['fechacausa'] = $ro["fechainicial"];
											}
											$sqlr = "select * from conceptoscontables_det where codigo='" . $rowRete[$xx]['conceptoingreso'] . "' and modulo='" . $rowRete[$xx]['modulo'] . "' and tipo='$rest' and fechainicial='" . $_POST['fechacausa'] . "'";
											$rst = mysqli_query($linkbd, $sqlr);
											$row1 = ($rst ? mysqli_fetch_assoc($rst) : null);
											if ($_POST['dntipoRet'][$x] == 'C' || $_POST['retencion'] == 't') {
												if ($valorProcentaje <= 100) {
													$_POST['mtdescuentos'][] = 'R';
													$_POST['mddesvalores'][] = $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
													$_POST['mddesvalores2'][] = $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
													$_POST['mddescuentos'][] = $row[0];
													$_POST['mdctas'][] = $row1['cuenta'];
													$_POST['mnbancos'][] = buscatercero(buscabanco($row[2]));
													$_POST['mctanbancos'][] = $row[3];
													$_POST['mdndescuentos'][] = buscaretencion($row[0]);
													$totalpagar += $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
												}
											} else {
												$_POST['mtdescuentos'][] = 'R';
												$_POST['mddesvalores'][] = $row[1];
												$_POST['mddesvalores2'][] = $row[1];
												$_POST['mddescuentos'][] = $row[0];
												$_POST['mdctas'][] = $row1['cuenta'];
												$_POST['mnbancos'][] = buscatercero(buscabanco($row[2]));
												$_POST['mctanbancos'][] = $row[3];
												$_POST['mdndescuentos'][] = buscaretencion($row[0]);
												$totalpagar += $row[1];
											}
										}
									}
									while ($row = ($res ? mysqli_fetch_row($res) : null)) {
										$sqlr = "select *from tesoretenciones_det where codigo='$row[0]' ORDER BY porcentaje DESC";
										$res2 = mysqli_query($linkbd, $sqlr);
										$valorProcentaje = 0;
										$idRetencion = '';
										while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
											if ($idRetencion == $rowRete[$xx]['codigo']) {
												$valorProcentaje = $val2 + $rowRete[$xx]['porcentaje'];
											} else {
												$valorProcentaje = $rowRete[$xx]['porcentaje'];
												$idRetencion = $rowRete[$xx]['codigo'];
											}

											$val2 = 0;
											$val2 = $rowRete[$xx]['porcentaje'];

											$rest = substr($row2[6], -2);
											$sq = "select fechainicial from conceptoscontables_det where codigo='$row2[4]' and modulo='$row2[5]' and tipo='$rest' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
											$re = mysqli_query($linkbd, $sq);
											while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
												$_POST['fechacausa'] = $ro["fechainicial"];
											}
											$sqlr = "select * from conceptoscontables_det where codigo='$row2[4]' and modulo='$row2[5]' and tipo='$rest' and fechainicial='" . $_POST['fechacausa'] . "'";
											$rst = mysqli_query($linkbd, $sqlr);
											$row1 = ($rst ? mysqli_fetch_assoc($rst) : null);
											if (substr($row1['cuenta'], 0, 1) == 2) {
												if ($valorProcentaje <= 100) {
													$vpor = $row2[7];
													$_POST['mtdescuentos'][] = 'R';
													$_POST['mddesvalores'][] = $row[1] * ($vpor / 100);
													$_POST['mddesvalores2'][] = $row[1] * ($vpor / 100);
													$_POST['mddescuentos'][] = $row[0];
													$_POST['mdctas'][] = $row1['cuenta'];
													$_POST['mnbancos'][] = buscatercero(buscabanco($row[2]));
													$_POST['mctanbancos'][] = $row[3];
													$_POST['mdndescuentos'][] = buscaretencion($row[0]);
													$totalpagar += $row[1] * ($vpor / 100);
												}
											}
										}
									}
								}


								$sqlr = "SELECT DISTINCT tesopagotercerosvigant_retenciones.id_retencion, sum(tesopagotercerosvigant_retenciones.valor), tesopagotercerosvigant.banco FROM tesopagotercerosvigant_retenciones, tesopagotercerosvigant where tesopagotercerosvigant.id_pago=tesopagotercerosvigant_retenciones.id_egreso and tesopagotercerosvigant.estado='S' and MONTH(tesopagotercerosvigant.fecha)='$_POST[mes]' AND YEAR(tesopagotercerosvigant.fecha)='" . $_POST['vigencias'] . "' and tesopagotercerosvigant_retenciones.id_retencion='" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "' GROUP BY tesopagotercerosvigant.banco";
								$res = mysqli_query($linkbd, $sqlr);
								//echo "<br> ".$sqlr;
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									$crit = '';
									if ($_POST['dntipoRet'][$x] == 'C') {
										$crit = "AND destino='" . $_POST['dntipoRetencion'][$x] . "' AND conceptoingreso!= '-1'";
									}
									$sqlr = "select *from tesoretenciones_det where codigo='$row[0]' $crit ORDER BY porcentaje DESC";
									$rowRete = view($sqlr);
									//var_dump($sqlr);die;
									$valorProcentaje = 0;
									$idRetencion = '';
									for ($xx = 0; $xx < count(is_array($rowRete ?? null) ? $rowRete : []); $xx++) {
										if ($idRetencion == $rowRete[$xx]['codigo']) {
											$valorProcentaje = $val2 + $rowRete[$xx]['porcentaje'];
										} else {
											$valorProcentaje = $rowRete[$xx]['porcentaje'];
											$idRetencion = $rowRete[$xx]['codigo'];
										}

										$val2 = 0;
										$val2 = $rowRete[$xx]['porcentaje'];

										$rest = substr($rowRete[$xx]['tipoconce'], -2);
										$sq = "select fechainicial from conceptoscontables_det where codigo='" . $rowRete[$xx]['conceptoingreso'] . "' and modulo='" . $rowRete[$xx]['modulo'] . "' and tipo='$rest' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
										$re = mysqli_query($linkbd, $sq);
										while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
											$_POST['fechacausa'] = $ro["fechainicial"];
										}
										$sqlr = "select * from conceptoscontables_det where codigo='" . $rowRete[$xx]['conceptoingreso'] . "' and modulo='" . $rowRete[$xx]['modulo'] . "' and tipo='$rest' and fechainicial='" . $_POST['fechacausa'] . "'";
										$rst = mysqli_query($linkbd, $sqlr);
										$row1 = ($rst ? mysqli_fetch_assoc($rst) : null);
										if ($_POST['dntipoRet'][$x] == 'C' || $_POST['retencion'] == 't') {
											if ($valorProcentaje <= 100) {
												$_POST['mtdescuentos'][] = 'R';
												$_POST['mddesvalores'][] = $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
												$_POST['mddesvalores2'][] = $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
												$_POST['mddescuentos'][] = $row[0];
												$_POST['mdctas'][] = $row1['cuenta'];
												$_POST['mnbancos'][] = buscatercero(buscabanco($row[2]));
												$_POST['mctanbancos'][] = buscaCuentaBancaria($row[2]);
												$_POST['mdndescuentos'][] = buscaretencion($row[0]);
												$totalpagar += $row[1] * ($rowRete[$xx]['porcentaje'] / 100);
											}
										} else {
											$_POST['mtdescuentos'][] = 'R';
											$_POST['mddesvalores'][] = $row[1];
											$_POST['mddesvalores2'][] = $row[1];
											$_POST['mddescuentos'][] = $row[0];
											$_POST['mdctas'][] = $row1['cuenta'];
											$_POST['mnbancos'][] = buscatercero(buscabanco($row[2]));
											$_POST['mctanbancos'][] = buscaCuentaBancaria($row[2]);
											$_POST['mdndescuentos'][] = buscaretencion($row[0]);
											$totalpagar += $row[1];
										}
									}
								}
							}
							// echo "<br>cccc".count(is_array($_POST[mddescuentos] ?? null) ? $_POST[mddescuentos] : []);
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
							$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
							//****** INGRESOS *******
							if (str_starts_with($_POST['ddescuentos'][$x], 'I')) {
								//$sqlr="select distinct tesorecaudos_det.ingreso, sum(tesorecaudos_det.valor), tesoreciboscaja.cuentabanco,tesoreciboscaja.cuentacaja from tesorecaudos, tesorecaudos_det,tesoreciboscaja where tesorecaudos.estado='P' and MONTH(tesoreciboscaja.fecha)='$_POST[mes]' and YEAR(tesoreciboscaja.fecha)='".$_POST[vigencias]."' and tesorecaudos_det.ingreso='".substr($_POST[ddescuentos][$x],2,$tm-2)."' and tesorecaudos.id_recaudo=tesorecaudos_det.id_recaudo and tesorecaudos.id_recaudo=tesoreciboscaja.id_recaudo and tesoreciboscaja.tipo=3";
								$sqlr = "select distinct tesoreciboscaja_det.ingreso, sum(tesoreciboscaja_det.valor), tesoreciboscaja.cuentabanco,tesoreciboscaja.cuentacaja from  tesoreciboscaja_det,tesoreciboscaja where tesoreciboscaja.estado='S' and MONTH(tesoreciboscaja.fecha)='$_POST[mes]' and YEAR(tesoreciboscaja.fecha)='" . $_POST['vigencias'] . "' and tesoreciboscaja_det.ingreso='" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "' and tesoreciboscaja_det.id_recibos=tesoreciboscaja.id_recibos AND tesoreciboscaja.ESTADO='S' GROUP BY tesoreciboscaja_det.ingreso, tesoreciboscaja.cuentabanco";
								$res = mysqli_query($linkbd, $sqlr);
								// echo "<br> - ".$sqlr;
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									$sqlr = "select *from  tesoingresos_det where codigo='$row[0]' and vigencia=(SELECT max(vigencia) from tesoingresos_det where codigo='$row[0]')";
									$res2 = mysqli_query($linkbd, $sqlr);
									//echo "$row[0] - ".$sqlr;
									while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
										$sq = "select fechainicial from conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' and fechainicial<'$fechaf1' and cuenta!='' order by fechainicial asc";
										//echo $sq;
										$re = mysqli_query($linkbd, $sq);
										while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
											$_POST['fechacausa'] = $ro["fechainicial"];
										}
										$sqlr = "select *from  conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' and fechainicial='" . $_POST['fechacausa'] . "' group by cuenta";
										$res3 = mysqli_query($linkbd, $sqlr);


										/* $sqlr="select *from  conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' ";
										$res3=mysqli_query($linkbd,$sqlr); */
										// echo "$row2[1] - ".$sqlr;
										while ($row3 = ($res3 ? mysqli_fetch_row($res3) : null)) {
											if (str_starts_with($row3[4], '2')) {
												$vpor = $row2[5];
												$_POST['mtdescuentos'][] = 'I';
												$_POST['mddesvalores'][] = $row[1] * ($vpor / 100);
												$_POST['mddesvalores2'][] = $row[1] * ($vpor / 100);
												$_POST['mddescuentos'][] = $row[0];
												$_POST['mdctas'][] = $row3[4];
												$_POST['mdndescuentos'][] = buscaingreso($row[0]);
												$_POST['mnbancos'][] = buscatercero(buscabanco($row[2]));
												$_POST['mctanbancos'][] = buscabancocn2($row[2], buscabanco($row[2]));
												$totalpagar += $row[1] * ($vpor / 100);
												//$nv=buscaingreso($row[0]);
												//echo "ing:$nv";
											}
										}
									}
								}
								//*****INGRESOS PROPIOS
								$sqlr = "select distinct tesosinreciboscaja_det.ingreso, sum(tesosinreciboscaja_det.valor), tesosinreciboscaja.cuentabanco,tesosinreciboscaja.cuentacaja from  tesosinreciboscaja_det,tesosinreciboscaja where tesosinreciboscaja.estado='S' and MONTH(tesosinreciboscaja.fecha)='$_POST[mes]' and YEAR(tesosinreciboscaja.fecha)='" . $_POST['vigencias'] . "' and tesosinreciboscaja_det.ingreso='" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "' and tesosinreciboscaja_det.id_recibos=tesosinreciboscaja.id_recibos GROUP BY tesosinreciboscaja_det.ingreso, tesosinreciboscaja.cuentabanco";
								$res = mysqli_query($linkbd, $sqlr);
								//echo "<br> - ".$sqlr;
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									$sqlr = "select *from  tesoingresos_det where codigo='$row[0]' and vigencia=(SELECT max(vigencia) from tesoingresos_det where codigo='$row[0]')";
									$res2 = mysqli_query($linkbd, $sqlr);
									//echo "$row[0] - ".$sqlr;
									while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
										$sq = "select fechainicial from conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' and fechainicial<'$fechaf1' and cuenta!='' order by fechainicial asc";
										//echo $sq;
										$re = mysqli_query($linkbd, $sq);
										while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
											$_POST['fechacausa'] = $ro["fechainicial"];
										}
										$sqlr = "select *from  conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' and fechainicial='" . $_POST['fechacausa'] . "' group by cuenta";
										$res3 = mysqli_query($linkbd, $sqlr);
										/* $sqlr="select *from  conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' ";
										$res3=mysqli_query($linkbd,$sqlr); */
										// echo "$row2[1] - ".$sqlr;
										while ($row3 = ($res3 ? mysqli_fetch_row($res3) : null)) {
											if (str_starts_with($row3[4], '2') || str_starts_with($row3[4], '4') || substr($row3[4], 0, 1) == 3 || substr($row3[4], 0, 1) == 1) {
												$vpor = $row2[5];
												$_POST['mtdescuentos'][] = 'I';
												$_POST['mddesvalores'][] = $row[1] * ($vpor / 100);
												$_POST['mddesvalores2'][] = $row[1] * ($vpor / 100);
												$_POST['mddescuentos'][] = $row[0];
												$_POST['mdctas'][] = $row3[4];
												$_POST['mdndescuentos'][] = buscaingreso($row[0]);
												$_POST['mnbancos'][] = buscatercero(buscabanco($row[2]));
												$_POST['mctanbancos'][] = buscabancocn2($row[2], buscabanco($row[2]));
												$totalpagar += $row[1] * ($vpor / 100);
												break;
												//$nv=buscaingreso($row[0]);
												//echo "ing:$nv";
											}
										}
									}
								}
								//****** RECAUDO TRANSFERENCIAS *******
								$sqlr = "select distinct tesorecaudotransferencia_det.ingreso, sum(tesorecaudotransferencia_det.valor), tesorecaudotransferencia.banco,tesorecaudotransferencia.ncuentaban from  tesorecaudotransferencia_det,tesorecaudotransferencia where tesorecaudotransferencia.estado='S' and MONTH(tesorecaudotransferencia.fecha)='$_POST[mes]' and YEAR(tesorecaudotransferencia.fecha)='" . $_POST['vigencias'] . "' and tesorecaudotransferencia_det.ingreso='" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "' and tesorecaudotransferencia_det.id_recaudo=tesorecaudotransferencia.id_recaudo group by tesorecaudotransferencia_det.ingreso";
								$res = mysqli_query($linkbd, $sqlr);
								// echo "<br> - ".$sqlr;
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									$sqlr = "select *from  tesoingresos_det where codigo='$row[0]' and vigencia=(SELECT max(vigencia) from tesoingresos_det where codigo='$row[0]')";
									$res2 = mysqli_query($linkbd, $sqlr);
									//echo "$row[0] - ".$sqlr;
									while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
										$sq = "select fechainicial from conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' and fechainicial<'$fechaf1' and cuenta!='' order by fechainicial asc";
										//echo $sq;
										$re = mysqli_query($linkbd, $sq);
										while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
											$_POST['fechacausa'] = $ro["fechainicial"];
										}
										$sqlr = "select *from  conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' and fechainicial='" . $_POST['fechacausa'] . "' group by cuenta";
										$res3 = mysqli_query($linkbd, $sqlr);
										/* $sqlr="select *from  conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' ";
										$res3=mysqli_query($linkbd,$sqlr); */
										// echo "$row2[1] - ".$sqlr;
										while ($row3 = ($res3 ? mysqli_fetch_row($res3) : null)) {
											if (str_starts_with($row3[4], '2')) {
												$vpor = $row2[5];
												$_POST['mtdescuentos'][] = 'I';
												$_POST['mddesvalores'][] = $row[1] * ($vpor / 100);
												$_POST['mddesvalores2'][] = $row[1] * ($vpor / 100);
												$_POST['mddescuentos'][] = $row[0];
												$_POST['mdctas'][] = $row3[4];
												$_POST['mdndescuentos'][] = buscaingreso($row[0]);
												$totalpagar += $row[1] * ($vpor / 100);
												//$nv=buscaingreso($row[0]);
												//echo "ing:$nv";
											}
										}
									}
								}
							}
							//********************************
						}
						// echo "<br>c...".count(is_array($_POST[mddescuentos] ?? null) ? $_POST[mddescuentos] : []);
						$retencion = $_POST['mdndescuentos'][0];
						$acumulador = 0;
						for ($x = 0; $x < count((array) $_POST['mddescuentos']); $x++) {
							// echo "<br>".count(is_array($_POST[mddescuentos] ?? null) ? $_POST[mddescuentos] : []);
							if ($retencion != $_POST['mdndescuentos'][$x]) {
								$ncheck = 'check' . $x;
								echo "<tr style = 'background-color: #03fccf; font-size: 14px; padding: 4px 6px;'>
										<td colspan = '4' >
											Total de retencion " . $retencion . "
										</td>
										<td>
											" . number_format(round($acumulador, 0), 0) . "
										</td>
										<td></td>
									</tr>";
								$acumulador = 0;
							}

							$ncheck = 'check' . $x;
							echo "<tr>
								<td class='saludo2'>
									<input name='mdndescuentos[]' value='" . $_POST['mdndescuentos'][$x] . "' type='text' style='width:100%' readonly>
									<input name='mddescuentos[]' value='" . $_POST['mddescuentos'][$x] . "' type='hidden'>
									<input name='mtdescuentos[]' value='" . $_POST['mtdescuentos'][$x] . "' type='hidden'>
								</td>
								<td class='saludo2'>
									<input name='mnbancos[]' value='" . $_POST['mnbancos'][$x] . "' type='text' style='width:100%' readonly>
								</td>
								<td class='saludo2'>
									<input name='mctanbancos[]' value='" . $_POST['mctanbancos'][$x] . "' type='text' style='width:100%' readonly>
								</td>
								<td class='saludo2'>
									<input name='mdctas[]' value='" . $_POST['mdctas'][$x] . "' type='text' style='width:100%' readonly>
								</td>
								<td class='saludo2'>
									<input name='mddesvalores[]' value='" . round($_POST['mddesvalores'][$x], 0) . "'  type='hidden'>
									<input name='mddesvalores2[]' value='" . number_format((float) ($_POST['mddesvalores2'][$x] ?? 0), 0) . "' type='text' style='width:100%' readonly>
								</td>
								<td><input type='checkbox' name='$ncheck' id='$ncheck' value='$x'></td>
							</tr>";
							$acumulador += round($_POST['mddesvalores'][$x], 0);

							if ($x == count((array) $_POST['mddescuentos']) - 1) {
								$ncheck = 'check' . $x;
								echo "<tr style = 'background-color: #03fccf; font-size: 14px; padding: 4px 6px;'>
										<td colspan = '4' >
											Total de retencion " . $retencion . "
										</td>
										<td>
											" . number_format(round($acumulador, 0), 0) . "
										</td>
										<td></td>
									</tr>";
								$acumulador = 0;
							}

							$retencion = $_POST['mdndescuentos'][$x];
						}
						$resultado = convertir($totalpagar);
						$_POST['letras'] = $resultado . " PESOS M/CTE";
						echo "<tr><td></td><td></td><td></td><td>Total:</td><td><input type='hidden' name='totalpago2' value='" . round($totalpagar, 0) . "' ><input type='text' name='totalpago' value='" . number_format((float) ($totalpagar ?? 0), 0) . "' size='15' readonly></td></tr>";
						echo "<tr><td colspan='3'><input name='letras' type='text' value='$_POST[letras]' size='150' ></td>";
						?>
						<script>
							document.form2.valorpagar.value = <?php echo round($totalpagar, 0); ?>;
							//calcularpago();
						</script>
					</table>
				</div>
				<?php
				//echo "oculto".$_POST[oculto];
				if ($_POST['oculto'] == '2') {
					//**verificacion de guardado anteriormente *****
					$sqlr = "select count(*) from tesopagoterceros where id_pago=$_POST[idcomp] ";
					$res = mysqli_query($linkbd, $sqlr);
					//echo $sqlr;
					$r = ($res ? mysqli_fetch_row($res) : null);
					$numerorecaudos = $r[0];
					if ($numerorecaudos == 0) {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
						$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						//************CREACION DEL COMPROBANTE CONTABLE ************************
						/* The payment and its voucher (type 12, written through VoucherStore) are saved together or not at all. */
						$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(12, (int) $_POST['idcomp']);
						$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, (string) $_POST['concepto']);
						$chequeTransferencia = $_POST['ncheque'] . $_POST['ntransfe'];
						$linkbd->begin_transaction();
						try {
							$sqlr = "insert into tesopagoterceros (`id_pago`, `tercero`, `banco`, `cheque`, `transferencia`, `valor`, `mes`, `concepto`, `cc`, `estado`,fecha) values ($_POST[idcomp],'$_POST[tercero]','$_POST[banco]', '$_POST[ncheque]','$_POST[ntransfe]',$totalpagar,'$_POST[mes]' , '$_POST[concepto]','$_POST[cc]','S','$fechaf')";
							mysqli_query($linkbd, $sqlr);
							//***busca el consecutivo del comprobante contable
							//echo "<br>C:".count(is_array($_POST[mddescuentos] ?? null) ? $_POST[mddescuentos] : []);
							for ($x = 0; $x < count((array) $_POST['mddescuentos']); $x++) {
								$ncheck = 'check' . $x;
								if (isset($_POST[$ncheck])) {
									echo "<script>document.form2." . $ncheck . ".cheched=true;	</script>";
									echo "Seleccionado " . $ncheck . "<br>";
									$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['mdctas'][$x], (string) $_POST['tercero'], (string) $_POST['cc'], "PAGO RECAUDO A TERCERO MES " . $meses[$_POST['mes']], (float) $_POST['mddesvalores'][$x], 0.0, ['cheque' => $chequeTransferencia]));

									//*** Cuenta BANCO **
									$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $_POST['cc'], "PAGO RECAUDO A TERCERO MES " . $meses[$_POST['mes']], 0.0, (float) $_POST['mddesvalores'][$x], ['cheque' => $chequeTransferencia]));

									$sqlr = "insert into tesopagoterceros_det(`id_pago`, `movimiento`, `tipo`, `valor`, `cuenta`, `estado`) values ($_POST[idcomp],'" . $_POST['mddescuentos'][$x] . "','" . $_POST['mtdescuentos'][$x] . "'," . $_POST['mddesvalores'][$x] . ",'" . $_POST['mdctas'][$x] . "','S')";
									mysqli_query($linkbd, $sqlr);
								}
							}
							\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save($voucherKey, $linkbd, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
							$linkbd->commit();
							echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Recaudo a Terceros con Exito <img src='imagenes/confirm.png'><script>pdf()</script></center></td></tr></table>";
						} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
							$linkbd->rollback();
							\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
							echo "<table class='inicio'><tr><td class='saludo1'><center><img src='imagenes/alert.png'>No se guardó el pago: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</center></td></tr></table>";
						} catch (\Throwable $e) {
							$linkbd->rollback();
							\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
							throw $e;
						}
					} //*** if de guardado
					else {
						echo "<table class='inicio'><tr><td class='saludo1'><center><img src='imagenes/alert.png'>Ya Se ha almacenado un documento con ese consecutivo</center></td></tr></table>";
					}
				}
				?>
			</form>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>