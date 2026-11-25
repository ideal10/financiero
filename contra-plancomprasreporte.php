<?php

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION)) {
	header("location: index.php");
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Contratación</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="botones.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function pdf() {
			document.form2.action = "contra-plancomprasbuscarpdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "contra-plancomprasexcel.php";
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'contra']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'contra']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='contra-plancompras.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('contra-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="contra-plancomprasreporte.php">
		<?php if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
		} ?>
		<input name="oculto" id="oculto" type="hidden" value="1">
		<input name="iddel" id="iddel" type="hidden" value="<?php echo $_POST['iddel'] ?>">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">:: Buscar Plan de Compras</td>
				<td class="cerrar" style="width:7%"><a href="inve-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%">Vigencia:</td>
				<td style="width:10%"><input type="text" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia']; ?>" maxlength="4" style="width:100%" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" /> </td>
				<td class="saludo1" style="width:8%">Codigo:</td>
				<td style="width:10%"><input type="text" name="codigosu" id="codigosu" value="<?php echo $_POST['codigosu']; ?>" maxlength="8" style="width:100%" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" /> </td>
				<td class="saludo1" style="width:3%">Descripci&oacute;n:</td>
				<td><input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion']; ?>" style="width:65%" /></td>
			</tr>
		</table>
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantallac5" style=" height:67%;overflow-x:hidden;">
			<?php
			$oculto = $_POST['oculto'];
			if ($oculto == "3") {
				$sqlr = "DELETE FROM contraplancompras WHERE codplan='" . $_POST['iddel'] . "'";
				mysqli_query($linkbd, $sqlr);
			?> <script>
					alert("Se Elimino la Adquisici\xf3n con exito");
					document.form2.oculto.value = "";
				</script><?php
						}
						//if($_POST[oculto])
						{
							$crit1 = " ";
							$crit2 = " ";
							$crit3 = " ";
							$_POST['detallefill'] = "";
							if ($_POST['vigencia'] != "") {
								$crit1 = "AND (vigencia LIKE '%$_POST[vigencia]%')";
								$_POST['detallefill'] = " Vigencia ($_POST[vigencia]), ";
							}
							if ($_POST['codigosu'] != "") {
								$crit2 = "AND codigosunspsc LIKE '%$_POST[codigosu]%'";
								$_POST['detallefill'] = $_POST['detallefill'] . " Codigo UNSPSC ($_POST[codigosu]), ";
							}
							if ($_POST['descripcion'] != "") {
								$crit3 = "AND descripcion LIKE '%$_POST[descripcion]%' ";
								$_POST['detallefill'] = $_POST['detallefill'] . " Descripcion ($_POST[descripcion])";
							}
							$sqlr = "SELECT * FROM contraplancompras WHERE estado='S' $crit1 $crit2 $crit3";
							$resp = mysqli_query($linkbd, $sqlr);
							$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
							$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
							$sqlr = "SELECT * FROM contraplancompras WHERE estado='S' $crit1 $crit2 $crit3  ORDER BY vigencia ASC, codplan ASC LIMIT $_POST[numpos],$_POST[numres]";
							$resp = mysqli_query($linkbd, $sqlr);
							$_POST['nresultados'] = $_POST['numtop'];
							$con = 1;
							$numcontrol = $_POST['nummul'] + 1;
							if ($nuncilumnas == $numcontrol) {
								$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
								$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
							} else {
								$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
								$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
							}
							if ($_POST['numpos'] == 0) {
								$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
								$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
							} else {
								$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
								$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
							}
							echo "
						<table class='inicio' align='center' width='75%'>
							<tr>
								<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
								<td class='submenu'>
									<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
										<option value='10'";
							if ($_POST['renumres'] == '10') {
								echo 'selected';
							}
							echo ">10</option>
										<option value='20'";
							if ($_POST['renumres'] == '20') {
								echo 'selected';
							}
							echo ">20</option>
										<option value='30'";
							if ($_POST['renumres'] == '30') {
								echo 'selected';
							}
							echo ">30</option>
										<option value='50'";
							if ($_POST['renumres'] == '50') {
								echo 'selected';
							}
							echo ">50</option>
										<option value='100'";
							if ($_POST['renumres'] == '100') {
								echo 'selected';
							}
							echo ">100</option>
									</select>
								</td>
							</tr>
							<tr>
								<td colspan='9'>Total Adquisiciones: $_POST[numtop]</td>
							</tr>
							<tr>
								<td class='titulos2' style=\"width:5%;\">Vigencia</td>
								<td class='titulos2' style=\"width:6%;\">Codigo UNSPSC</td>
								<td class='titulos2' style=\"width:30%;\">Descripcion</td>
								<td class='titulos2' style=\"width:7%;\">Fecha Estimada</td>
								<td class='titulos2' style=\"width:6%;\">Duracion Estimada</td>
								<td class='titulos2' style=\"width:12%;\">Modalidad Seleccion</td>
								<td class='titulos2' style=\"width:20%;\">Fuente</td>
								<td class='titulos2' style=\"width:10%;\">Vlr Estimado</td>
								<td class='titulos2' style=\"width:10%;\">Vlr Estimado Vig Actual</td>
							</tr>";
							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
								$con2 = $con + $_POST['numpos'];
								$comcodigo = str_replace("-", "</br>", $row[4]);
								$sqlr2 = "SELECT descripcion_valor FROM dominios  WHERE nombre_dominio='MODALIDAD_SELECCION' AND (valor_final IS NULL or valor_final ='') AND valor_inicial='" . $row[8] . "'";
								$row2 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr2)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
								$sqlr3 = "SELECT nombre FROM pptosidefrecursos WHERE codigo='$row[9]'";
								$row3 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr3)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
								echo "
								<tr class='$iter'>
									<td>$row[1]</td>
									<td>" . $comcodigo . "</td>
									<td>" . strtoupper($row[5]) . "</td>
									<td>$row[6]</td>
									<td>$row[7]</td>
									<td>$row2[0]</td>
									<td>$row3[0]</td>
									<td>$" . number_format((float) ($row[10] ?? 0), 2) . "</td>
									<td>$" . number_format((float) ($row[11] ?? 0), 2) . "</td>
									<input name='adqdescripcion[]' value='" . $row[5] . "' type='hidden' >
									<input name='adqprodtodos[]' value='" . str_replace("-", " ", $row[4]) . "' type='hidden' >
									<input name='adqprodtodos2[]' value='" . $row[4] . "' type='hidden' >
									<input name='adqfecha2[]' value='" . $row[6] . "' type='hidden' >
									<input name='adqduracion[]' value='" . $row[7] . "' type='hidden' >
									<input name='adqmodalidad2[]' value='" . $row2[0] . "' type='hidden' >
									<input name='adqfuente2[]' value='" . $row3[0] . "' type='hidden' >
									<input name='adqvlrestimado[]' value='" . $row[10] . "' type='hidden' >
									<input name='adqvlrvig[]' value='" . $row[11] . "' type='hidden' >
									<input name='vigencias[]' value='" . $row[1] . "' type='hidden' >
								</tr>";
								$con += 1;
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							echo "
						</table>
						<table class='inicio'>
							<tr>
								<td style='text-align:center;'>
									<a href='#'>$imagensback</a>&nbsp;
									<a href='#'>$imagenback</a>&nbsp;&nbsp;";
							if ($nuncilumnas <= 9) {
								$numfin = $nuncilumnas;
							} else {
								$numfin = 9;
							}
							for ($xx = 1; $xx <= $numfin; $xx++) {
								if ($numcontrol <= 9) {
									$numx = $xx;
								} else {
									$numx = $xx + ($numcontrol - 9);
								}
								if ($numcontrol == $numx) {
									echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
								} else {
									echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
								}
							}
							echo "			&nbsp;&nbsp;<a href='#'>$imagenforward</a>
										&nbsp;<a href='#'>$imagensforward</a>
									</td>
								</tr>
							</table>";
						}
							?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
		<input type="hidden" id="detallefill" name="detallefill" value="<?php echo $_POST['detallefill']; ?>">
		<input type="hidden" id="nresultados" name="nresultados" value="<?php echo $_POST['nresultados']; ?>">
	</form>
	</div>
	</div>
</body>

</html>