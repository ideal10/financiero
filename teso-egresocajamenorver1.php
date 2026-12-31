<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_bd();
$linkbd_V7 = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Tesoreria</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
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

		function despliegamodal2(_valor, _num) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				switch (_num) {
					case '1':
						document.getElementById('ventana2').src = "ordenpago-ventana1.php?vigencia=" + document.form2.vigencia.value;
						break;
					case '2':
						document.getElementById('ventana2').src = "tesoreria/cuentas-bancarias/ventana?tipo=C&saldo=1&campos[banco]=account&campos[nbanco]=account_name&campos[ter]=holder&campos[cb]=number&campos[tcta]=balance";
						break;
					case '3':
						document.getElementById('ventana2').src = "tesoreria/cuentas-bancarias/ventana?tipo=D&saldo=1&campos[banco]=account&campos[nbanco]=account_name&campos[ter]=holder&campos[cb]=number&campos[tcta]=balance";
						break;
					case '4':
						document.getElementById('ventana2').src = "reversar-egreso.php?vigencia=" + document.form2.vigencia.value;
						break;
				}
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

		function funcionmensaje() {
			var _cons = document.getElementById('idcomp').value;
			document.location.href = "teso-editaegresocajamenor.php?idegreso=" + _cons;
		}

		function pdf() {
			document.form2.action = "pdfegresocajamenor.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-egresocajamenor1.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='teso-buscaegresocajamenor1.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='teso-buscaegresocajamenor1.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		$vigencia = date('Y');
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if (!$_POST['oculto']) {
			$_POST['idcomp'] = $_GET['idegre'];
			$sqlr = "SELECT fecha,vigencia,tipo_egreso,actoadministrativo,valoracto,reintegro,valor_reintegro,formapago,cuentabanco, numformapago,id_rp,cc,detalle,tercero,valorrp,valorpagar FROM tesoegresocajamenor WHERE id='$_POST[idcomp]'";
			$res = mysqli_query($linkbd_V7, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['fecha'] = date('d/m/Y', strtotime($row[0]));
				$_POST['vigencia'] = $row[1];
				$_POST['tipoegreso'] = $row[2];
				$_POST['tipop'] = $row[7];
				$_POST['cb'] = $row[8];
				$_POST['cc'] = $row[11];
				$_POST['detallegreso'] = $row[12];
				$_POST['tercero'] = $row[13];
				$_POST['ntercero'] = buscatercero($_POST['tercero']);
				$_POST['valor'] = '$ ' . number_format((float) ($row[15] ?? 0), 2, ".", ",");

				if ($_POST['tipoegreso'] == 'apertura') {
					$_POST['acuerdo'] = $row[3];
					$_POST['valorac'] = '$ ' . number_format((float) ($row[4] ?? 0), 2, ".", ",");
				} else {
					$_POST['reintegro'] = $row[5];
					$_POST['valorreintegro'] = '$ ' . number_format((float) ($row[6] ?? 0), 2, ".", ",");
				}
				if ($_POST['tipop'] == 'cheque') {
					$sqlc = "SELECT TB3.nombre FROM terceros TB1,tesobancosctas TB2,cuentasnicsp TB3 WHERE TB2.tercero=TB1.cedulanit AND TB2.estado='S' AND TB3.cuenta=TB2.cuenta AND TB2.tipo='Corriente' AND TB2.cuenta='$row[8]'";
					$resc = mysqli_query($linkbd_V7, $sqlc);
					$rowc = ($resc ? mysqli_fetch_row($resc) : null);
					$_POST['nbanco'] = $rowc[0];
					$_POST['ncheque'] = $row[9];
				} else {
					$sqlc = "SELECT TB3.nombre FROM terceros TB1,tesobancosctas TB2,cuentasnicsp TB3 WHERE TB2.tercero=TB1.cedulanit AND TB2.estado='S' AND TB3.cuenta=TB2.cuenta AND TB2.cuenta='$row[8]'";
					$resc = mysqli_query($linkbd_V7, $sqlc);
					$rowc = ($resc ? mysqli_fetch_row($resc) : null);
					$_POST['nbanco'] = $rowc[0];
					$_POST['ntransfe'] = $row[9];
				}
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="12">Egreso caja menor</td>
				<td style="width:7%"><label class="boton02" onClick="location.href='teso-principal.php';">Cerrar</label></td>
			</tr>
			<tr>
				<td style="width:11%;" class="tamano01">Numero Egreso:</td>
				<td style="width:15%;">
					<input type="text" name="idcomp" id="idcomp" class="tamano02" style="width:90%;" value="<?php echo $_POST['idcomp'] ?>" readonly>
				</td>
				<td style="width:8%;" class="tamano01">Fecha: </td>
				<td style="width:15%;"><input type="text" name="fecha" id="fc_1198971545" class="tamano02" value="<?php echo $_POST['fecha'] ?>" readonly></td>
				<td style="width:10%;" class="tamano01">Vigencia: </td>
				<td style="width:10%;"><input type="text" name="vigencia" id="vigencia" class="tamano02" value="<?php echo $_POST['vigencia'] ?>" readonly></td>
				<td class="tamano01" style="width:10%;">Tipo Egreso:</td>
				<td>
					<select name="tipoegreso" id="tipoegreso" class="tamano02" style="width:100%">
						<?php
						if ($_POST['tipoegreso'] == 'apertura') {
							echo "<option value='apertura' SELECTED>Apertura</option>";
						}
						if ($_POST['tipoegreso'] == 'reintegro') {
							echo "<option value='reintegro' SELECTED>Reintegro</option>";
						}
						?>
					</select>
				</td>
			</tr>
			<?php
			if ($_POST['tipoegreso'] == 'apertura') {
				echo "
						<tr>
							<td class='tamano01'>Acto Administrativo:</td>
							<td colspan='3'>
								<select name='acuerdo' class='tamano02' style='width:100%;'>
						";
				$sqlr = "Select * from tesoacuerdo where estado='S'";
				$resp = mysqli_query($linkbd_V7, $sqlr);
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					if ($row[0] == $_POST['acuerdo']) {
						echo "<option value='$row[0]' SELECTED>$row[1]-$row[2]</option>";
					}
				}
				echo "
								</select>
							<td style='width:10%;' class='tamano01'>Valor Acuerdo:</td>
							<td style='width:10%;'><input type='text' name='valorac' value='$_POST[valorac]' class='tamano02' readonly></td>
								";
			} else {
				echo "
						<tr>
							<td class='tamano01'>Reintegro:</td>
							<td colspan='3'>
								<select name='reintegro' class='tamano02' style='width:100%;'>
						";
				$sqlr = "Select * from tesocontabilizacajamenor where finaliza='1'";
				$resp = mysqli_query($linkbd_V7, $sqlr);
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					if ($row[0] == $_POST['reintegro']) {
						echo "<option value='$row[0]' SELECTED>$row[0]-$row[1]</option>";
					}
				}
				echo "
								</select>
							<td class='tamano01'>Valor Reintegro:</td>
							<td ><input type='text' name='valorreintegro' value='$_POST[valorreintegro]' class='tamano02' readonly></td>";
			}
			?>
			<td class="tamano01" style="width:2.8cm;">Forma de Pago:</td>
			<td>
				<select name="tipop" id="tipop" class='tamano02' style="width:100%">
					<?php
					if ($_POST['tipop'] == 'cheque') {
						echo "<option value='cheque' SELECTED>Cheque</option>";
					}
					if ($_POST['tipop'] == 'transferencia') {
						echo "<option value='transferencia' SELECTED>Transferencia</option>";
					}
					?>
				</select>
			</td>
			</tr>
			<tr>
				<td class='tamano01'>Cuenta Bancaria:</td>
				<td><input type='text' name='cb' id='cb' value="<?php echo $_POST['cb']; ?>" style='width:100%' class='tamano02' readonly /></td>
				<td colspan='4'><input type='text' id='nbanco' name='nbanco' value="<?php echo $_POST['nbanco']; ?>" class='tamano02' style='width:100%' readonly></td>
				<?php
				if ($_POST['tipop'] == 'cheque') //**** if del cheques
				{
					echo " 
								<td class='tamano01'>Cheque:</td>
								<td><input type='text' id='ncheque' name='ncheque' value='$_POST[ncheque]' style='width:100%' class='tamano02' readonly/></td>
							</tr>";
				} //cierre del if de cheques
				if ($_POST['tipop'] == 'transferencia') //**** if del transferencias
				{
					echo "
								<td class='tamano01'>No Transferencia:</td>
								<td><input type='text' id='ntransfe' name='ntransfe' value='$_POST[ntransfe]' style='width:100%' class='tamano02' readonly/></td>
							</tr>";
				} //cierre del if de cheques
				?>
			<tr>
				<td class="tamano01">Centro Costo:</td>
				<td>
					<select name="cc" style="width:100%;" class='tamano02'>
						<?php
						$nombreCc = [];
						$sqlr = "SELECT * FROM centrocosto WHERE estado='S'";
						$res = mysqli_query($linkbd_V7, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							$nombreCc[$row[0]] = $row[1];
							if ($row[0] == $_POST['cc']) {
								echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="tamano01">Tercero:</td>
				<td><input type="text" id="tercero" name="tercero" value="<?php echo $_POST['tercero'] ?>" style="width:100%;" class='tamano02' readonly /></td>
				<td colspan="4"><input type="text" name="ntercero" id="ntercero" style="width:100%;" class='tamano02' value="<?php echo $_POST['ntercero'] ?>" readonly /></td>
			</tr>
			<tr>
				<td class="tamano01">Detalle Orden de Pago:</td>
				<td colspan="7"><input type="text" id="detallegreso" name="detallegreso" class='tamano02' style="width:100%;" value="<?php echo $_POST['detallegreso'] ?>" readonly /></td>
			</tr>
			<tr>
				<td class="tamano01">Valor a Pagar:</td>
				<td><input type="text" id="valor" name="valor" class='tamano02' value="<?php echo $_POST['valor'] ?>" readonly /></td>
			</tr>
		</table>
		<input type="hidden" value="1" name="oculto">
		<div class="subpantallac2">
			<table class="inicio">
				<tr>
					<td colspan="8" class="titulos">Detalle Orden de Pago</td>
				</tr>
				<?php
				echo "
						<tr>
							<td class='titulos2'>Centro costo</td>
							<td class='titulos2'>Nombre Centro costo</td>
							<td class='titulos2' style='width: 100px;'>Valor</td>
							
						</tr>";
				$sumval = 0;
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$sqlr = "SELECT cc, valor FROM tesoegresocajamenor_det WHERE id_egreso='$_POST[idcomp]' ORDER BY id";
				$res = mysqli_query($linkbd_V7, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$sumval = $sumval + $row[1];
					echo "
							<tr class='$iter'>
								<td>$row[0]</td>
								<td>" . $nombreCc[$row[0]] . "</td>
								<td style='text-align:right;'>$ " . number_format((float) ($row[1] ?? 0), 2, ".", ",") . "</td>
							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				$resultado = convertir($sumval);
				$_POST['letras'] = $resultado . " PESOS M/CTE";
				echo "
						<tr>
							<td></td>
							<td class='saludo2' style='text-align:right;'>Total:</td>
							<td class='saludo2' style='text-align:right;'>$ " . number_format((float) ($sumval ?? 0), 2, ".", ",") . "</td>
						</tr>
						<tr>
							<td  class='saludo1'>Son:</td>
							<td colspan='3' class='saludo1'><input name='letras' type='text' value='$_POST[letras]' size='90'></td>
						</tr>";
				?>
			</table>
		</div>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>