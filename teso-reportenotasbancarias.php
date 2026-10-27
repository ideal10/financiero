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
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="ie=edge" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function buscatercero(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function pdf() {
			document.form2.action = "pdfreporegresos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function visualizarNotas(id) {
			let fecha1 = document.getElementById('fc_1198971545').value;
			let fecha2 = document.getElementById('fc_1198971546').value;
			window.open("teso-editanotasbancarias_new.php?id=" + id + "&fechab1=" + fecha1 + "&fechab2=" + fecha2);
		}
	</script>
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
			<button type="button" onclick="window.open('teso-reportenotasbancariasexcell.php?notaban=<?php echo $_POST['nbancarias'] ?>&fecha1=<?php echo $_POST['fecha1'] ?>&fecha2=<?php echo $_POST['fecha2'] ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-informestesoreria.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="teso-reportenotasbancarias.php">
		<?php
		if ($_POST['oculto'] == '') {
			$_POST['fecha1'] = date("01/m/Y");
			$_POST['fecha2'] = date("d/m/Y");
		}
		if ($_POST['bc'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="8">:. Buscar Pagos</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1">Notas Bancarias:</td>
				<td style="width:25%;">
					<select name="nbancarias" style="width:100%;" onKeyUp='return tabular(event,this)'>
						<option value="">Todas las Nota Bancarias</option>
						<?php
						$sqlr = "SELECT * FROM tesogastosbancarios WHERE estado='S' ORDER BY codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
							if ($row[0] == $_POST['nbancarias']) {
								$_POST['ntipocomp'] = $row[1];
								echo "<option value='$row[0]' SELECTED >$row[0] - $row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="clasecomp" value="<?php echo $_POST['clasecomp'] ?>">
				</td>
				<td class="saludo1">Fecha Inicial:</td>
				<td>
					<input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias">
					<input type="text" name="fecha1" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha1']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onchange="">
				</td>
				<td class="saludo1">Fecha Final: </td>
				<td><input type="text" name="fecha2" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off" onchange=""></td>
				<td colspan="2" style="padding-bottom:0px"><em class="botonflechaverde" onClick="document.form2.submit();">Generar</em></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<?php
		if ($_POST['bc'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
				echo "
						<script>
							document.form2.fecha.focus();
							document.form2.fecha.select();
						</script>";
			} else {
				$_POST['ntercero'] = "";
				echo "
						<script>
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: 'Tercero Incorrecto',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
							document.form2.tercero.focus();
						</script>";
			}
		}
		if ($_POST['oculto']) {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha1'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
			$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			$crit1 = " ";
			$crit2 = " ";
			$crit20 = "";
			$crit21 = "";
			if ($_POST['nbancarias'] != "") {
				$crit1 = "AND T2.gastoban LIKE '%" . $_POST['nbancarias'] . "%' ";
			}
			if ($_POST['fecha1'] != "" && $_POST['fecha2'] != "") {
				$crit2 = "AND T1.fecha BETWEEN '$fechaf' AND '$fechaf2'";
			}
			//sacar el consecutivo 
			$sqlr = "SELECT * FROM tesonotasbancarias_cab AS T1 INNER JOIN tesonotasbancarias_det AS T2 ON T1.id_comp = T2.id_notabancab WHERE T1.estado <> '' $crit1 $crit2 ORDER BY T1.id_comp DESC";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = ($resp ? mysqli_num_rows($resp) : 0);
			$con = 1;
			echo "
					<table class='tablamv3' style='height:66%; width:99.7%;'>
						<thead>
							<tr>
								<th class='titulos' style='text-align:left;'>.: Resultados Busqueda: $ntr</th>
							</tr>
							<tr>
								<th class='titulos2' style='width:5%;'>No Nota</th>
								<th class='titulos2' style='width:8%;'>Fecha</th>
								<th class='titulos2' style='width:20%;'>Concepto Nota Bancaria</th>
								<th class='titulos2' style='width:8%;'>Valor</th>
								<th class='titulos2' style='width:10%;'>Cuenta bancaria</th>
								<th class='titulos2' style='width:30%;'>Nombre cuenta</th>
								<th class='titulos2' style='width:5%;'>Concepto</th>
								<th class='titulos2' style='width:8%;'>Tipo Nota</th>
								<th class='titulos2'>Estado</th>
							</tr>
						</thead>
						<tbody style='height:83%;'>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
				if ($row[4] == 'S') {
					$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
				}
				if ($row[4] == 'N') {
					$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
				}
				$sqlrd = "SELECT sum(valor),ncuentaban FROM tesonotasbancarias_det WHERE id_notabancab='$row[1]'";
				$resn = mysqli_query($linkbd, $sqlrd);
				$rn = ($resn ? mysqli_fetch_row($resn) : null);
				$sqlr1 = "SELECT * FROM tesobancosctas tb1 INNER JOIN cuentasnicsp tb2 ON tb1.cuenta = tb2.cuenta WHERE tb1.ncuentaban = '$rn[1]'";
				$res1 = mysqli_query($linkbd, $sqlr1);
				$rn1 = ($res1 ? mysqli_fetch_assoc($res1) : null);
				$sqltn = "SELECT nombre, tipo FROM tesogastosbancarios WHERE codigo = '$row[14]'";
				$restn = mysqli_query($linkbd, $sqltn);
				$rowtn = ($restn ? mysqli_fetch_row($restn) : null);
				if ($rowtn[1] == 'G') {
					$tipnota = "GASTO";
				} else {
					$tipnota = "INGRESO";
				}
				echo "
							<input type='hidden' name='idnota[]' value='$row[1]'>
							<input type='hidden' name='fecha[]' value='$row[2]'>
							<input type='hidden' name='concepto[]' value='$row[5]'>
							<input type='hidden' name='valor[]' value='$rn[0]'>
							<input type='hidden' name='banco[]' value='" . $rn1["ncuentaban"] . "'>
							<input type='hidden' name='nbanco[]' value='" . $rn1["nombre"] . "'>
							<tr class='$iter' ondblclick=\"visualizarNotas('$row[1]')\">
								<td style='width:5%;'>$row[1]</td>
								<td style='width:8%;text-align:center;'>$row[2]</td>
								<td style='width:20.2%;'>$row[5]</td>
								<td style='width:8.3%;text-align:right;'>" . number_format($rn[0], 0) . "</td>
								<td style='width:10%;text-align:center;'>" . $rn1["ncuentaban"] . "</td>
								<td style='width:30.5%;'>" . $rn1["nombre"] . "</td>
								<td style='width:5%;text-align:center;' title='$rowtn[0]'>$row[14]</td>
								<td style='width:8.3%;text-align:center;'>$tipnota</td>
								<td style='text-align:center;'><img $imgsem style='width:18px' ></td>
							</tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "
						</tbody>
					</table>";
		}
		?>
	</form>
</body>

</html>