<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
sesion();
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
	<title>::IDEAL-MIPG</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function pdf() {
			document.form2.action = "plan-pdftareasas.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "plan-actareasxcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("meci");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("meci"); ?></tr>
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
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("meci"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf();" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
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
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="plan-actareasbusca.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['tinforme'] = "";
			$_POST['oculto'] = "0";
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">:: Tareas Programadas </td>
				<td class="cerrar" style="width:7%" onClick="location.href='meci-principal.php'">&nbsp;Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3cm">Tipo de Tarea:</td>
				<td style="width:15%">
					<select id="tinforme" name="tinforme" class="elementosmensaje" style="width:95%" onKeyUp="return tabular(event,this)" onChange="limbusquedas();">
						<option value="" <?php if ($_POST['tinforme'] == "") {
												echo " SELECTED";
											} ?>>Todas Las Tareas</option>
						<option value="TR" <?php if ($_POST['tinforme'] == "TR") {
												echo " SELECTED";
											} ?>>Tareas Internas</option>
						<option value="RA" <?php if ($_POST['tinforme'] == "RA") {
												echo " SELECTED";
											} ?>>Tareas Externas</option>
					</select>
				</td>
				<td class="saludo1" style="width:3cm">Estado de Tarea:</td>
				<td style="width:15%">
					<select id="testado" name="testado" class="elementosmensaje" style="width:95%" onKeyUp="return tabular(event,this)" onChange="limbusquedas();">
						<option value="" <?php if ($_POST['testado'] == "") {
												echo " SELECTED";
											} ?>>Todos Los Estados</option>
						<option value="LN" <?php if ($_POST['testado'] == "LN") {
												echo " SELECTED";
											} ?>>Solo Lectura Sin Ver</option>
						<option value="LS" <?php if ($_POST['testado'] == "LS") {
												echo " SELECTED";
											} ?>>Solo Lectura Vistos</option>
						<option value="AN" <?php if ($_POST['testado'] == "AN") {
												echo " SELECTED";
											} ?>>Para Constestar</option>
						<option value="AC" <?php if ($_POST['testado'] == "AC") {
												echo " SELECTED";
											} ?>>Contestadas</option>
						<option value="AR" <?php if ($_POST['testado'] == "AR") {
												echo " SELECTED";
											} ?>>Redirigidas</option>
						<option value="AV" <?php if ($_POST['testado'] == "AV") {
												echo " SELECTED";
											} ?>>Vencidas</option>
						<option value="CN" <?php if ($_POST['testado'] == "CN") {
												echo " SELECTED";
											} ?>>Consultas Sin Contestas</option>
						<option value="CS" <?php if ($_POST['testado'] == "CS") {
												echo " SELECTED";
											} ?>>Consultas Sin Contestas</option>
					</select>
				</td>
				<td style="width:3cm" class="saludo1">C&oacute;digo:</td>
				<td><input type="search" name="nradicacion" id="nradicacion" value="<?php echo $_POST['nradicacion']; ?>" style="width:50%" onBlur="limbusquedas();"></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1">Fecha Inicial:</td>
				<td>
					<input type="date" name="fechaini" id="fc_01" title="YYYY-MM-DD" value="<?php echo $_POST['fechaini']; ?>" max="2999-12-31" onKeyUp="return tabular(event,this);" style="width:80%;" />&nbsp;<a onClick="displayCalendarFor('fc_01');"><img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" /></a>
				</td>
				<td class="saludo1">Fecha Final:</td>
				<td>
					<input type="date" name="fechafin" id="fc_02" title="YYYY-MM-DD" value="<?php echo $_POST['fechafin']; ?>" max="2999-12-31" onKeyUp="return tabular(event,this);" style="width:80%;" />&nbsp;<a onClick="displayCalendarFor('fc_02');"><img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" /></a>
				</td>
				<td><input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
			</tr>
		</table>
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantallac5" style="height:65%; width:99.5%; overflow-x:hidden">
			<?php
			$crit1 = $crit2 = $crit3 = $crit4 = '';
			if ($_POST['fechaini'] != "" xor $_POST['fechafin'] != "") {
				if ($_POST['fechaini'] == "") {
					echo "
							<script>
								Swal.fire({
									icon: 'error',
									title: 'Error!',
									text: 'Se deben ingresar la fecha inicial',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 2500
								});
							</script>";
				} else {
					echo "
							<script>
								Swal.fire({
									icon: 'error',
									title: 'Error!',
									text: 'Se deben ingresar la fecha final',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 2500
								});
							</script>";
				}
			} elseif ($_POST['fechaini'] != "" && $_POST['fechafin'] != "") {
				$fecini = explode("-", date('d-m-Y', strtotime($_POST['fechaini'])));
				$fecfin = explode("-", date('d-m-Y', strtotime($_POST['fechafin'])));
				if (gregoriantojd($fecfin[1], $fecfin[0], $fecfin[2]) < gregoriantojd($fecini[1], $fecini[0], $fecini[2])) {
					echo "
							<script>
								Swal.fire({
									icon: 'error',
									title: 'Error!',
									text: 'La fecha inicial no debe ser mayor a la fecha final',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 2500
								});
							</script>";
				} else {
					$crit4 = " AND TB1.fechasig BETWEEN CAST('" . $_POST['fechaini'] . "' AS DATE) AND CAST('" . $_POST['fechafin'] . "' AS DATE)";
				}
			}
			switch ($_POST['tinforme']) {
				case "":
					$crit1 = "";
					break;
				case "TR":
					$crit1 = " AND TB1.tipot='TR'";
					break;
				case "RA":
					$crit1 = " AND TB1.tipot='RA'";
					break;
			}
			switch ($_POST['testado']) {
				case "":
					$crit2 = "";
					break;
				case "LN":
					$crit2 = " AND TB1.estado='LN'";
					break;
				case "LS":
					$crit2 = " AND TB1.estado='LS'";
					break;
				case "AN":
					$crit2 = " AND TB1.estado='AN'";
					break;
				case "AC":
					$crit2 = " AND TB1.estado='AC'";
					break;
				case "AR":
					$crit2 = " AND TB1.estado='AR'";
					break;
				case "CN":
					$crit2 = " AND TB1.estado='CN'";
					break;
				case "CC":
					$crit2 = " AND TB1.estado='CC'";
					break;
				case "AV":
					$crit2 = " AND (TB2.fechalimite <> '0000-00-00' AND (TB1.estado='AN' AND (TB2.fechalimite <= CURDATE())) OR ((TB1.estado='AC') AND (TB2.fechalimite <= TB1.fechares)))";
			}
			if ($_POST['nradicacion'] != "") {
				$crit3 = " AND TB2.codigobarras LIKE '%" . $_POST['nradicacion'] . "%'";
			} else {
				$crit3 = "";
			}
			$sqlr = "SELECT TB1.*,TB2.numeror,TB2.fechalimite,TB2.descripcionr,TB2.codigobarras,TB2.estado,TB2.estado2 FROM planacresponsables TB1, planacradicacion TB2 WHERE TB1.codradicacion=TB2.numeror AND TB1.tipot=TB2.tipot AND TB1.usuariocon='" . $_SESSION['cedulausu'] . "' $crit1 $crit2 $crit3 $crit4";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = mysqli_num_rows($resp);
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			$cond2 = "";
			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT " . $_POST['numpos'] . ", " . $_POST['numres'];
			}
			$sqlr = "SELECT TB1.*,TB2.numeror,TB2.fechalimite,TB2.descripcionr,TB2.codigobarras,TB2.estado,TB2.estado2 FROM planacresponsables TB1, planacradicacion TB2 WHERE TB1.codradicacion=TB2.numeror AND TB1.tipot=TB2.tipot AND TB1.usuariocon='" . $_SESSION['cedulausu'] . "' $crit1 $crit2 $crit3 $crit4 ORDER BY TB1.codigo DESC $cond2";
			$res = mysqli_query($linkbd, $sqlr);
			$numcontrol = $_POST['nummul'] + 1;
			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			echo "
					<table class='inicio'>
				<tr>
					<td class='titulos' colspan='9'>:: Lista de Tareas Asignadas</td>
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
								<option value='-1'";
			if ($_POST['renumres'] == '-1') {
				echo 'selected';
			}
			echo ">Todos</option>
							</select>
						</td>
				</tr>
				<tr><td colspan='10'>Tareas Encontrados: " . $_POST['numtop'] . "</td></tr>
				<tr>
					<td class='titulos2' rowspan='2' style='width:8%;'>C&oacute;digo</td>
					<td class='titulos2' rowspan='2' style='width:8%;'>Fecha Asignaci&oacute;n</td>
					<td class='titulos2' rowspan='2' style='width:8%;'>Fecha Limite</td>
					<td class='titulos2' rowspan='2' style='width:30%;'>Asignado Por</td>
					<td class='titulos2' rowspan='2' >Descripci&oacute;n</td>
					<td class='titulos2' rowspan='2' style='width:5%;'>Tipo</td>
					<td class='titulos2' rowspan='2' style='width:5%;'>Acci&oacute;n</td>
					<td class='titulos2' colspan='2' style='width:10%;text-align:center;'>Estado</td>
					<td class='titulos2' rowspan='2' style='width:5%;'>Concluida</td>
				</tr>
				<tr>
					<td class='titulos2' style='width:5%;'>Usuario</td>
					<td class='titulos2'>Tarea</td>
				</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			while ($row = mysqli_fetch_row($res)) {
				$nresul = buscaresponsable($row[4]);
				if ($row[10] == '1') {
					$paginar = "onClick='location.href=\"plan-tareasresponder.php?idradicado=$row[1]&idresponsable=$row[0]&tipoe=$row[6]&tiporad=$row[10]\"'";
					$paginav = "onClick='location.href=\"plan-tareasremirar.php?idradicado=$row[1]&idresponsable=$row[0]&tipoe=$row[6]&tiporad=$row[10]\"'";
					$paginam = "onClick='location.href=\"plan-tareasremodificar.php?idradicado=$row[1]&idresponsable=$row[0]\"'";
				} else {
					$paginar = "onClick='location.href=\"plan-actareasresponder.php?idradicado=$row[1]&idresponsable=$row[0]&tipoe=$row[6]&tiporad=$row[10]\"'";
					$paginav = "onClick='location.href=\"plan-actareasmirar.php?idradicado=$row[1]&idresponsable=$row[0]&tipoe=$row[6]&tiporad=$row[10]\"'";
					$paginam = "onClick='location.href=\"plan-actareasmodificar.php?idradicado=$row[1]&idresponsable=$row[0]\"'";
				};
				switch ($row[20]) {
					case "AC":
						if ($row[17] != "0000-00-00") {
							$imgcon = "<img src='imagenes/confirm3.png' style='height:20px;' title='Concluida'>";
							$fecha01 = explode('-', date('d-m-Y', strtotime($row[3])));
							$fecha01g = gregoriantojd($fecha01[1], $fecha01[0], $fecha01[2]);
							$fecha02 = explode('-', date('d-m-Y', strtotime($row[17])));
							$fecha02g = gregoriantojd($fecha02[1], $fecha02[0], $fecha02[2]);
							if ($fecha02g <= $fecha01g) {
								$imgtar = "<img src='imagenes/sema_rojoON.jpg' style='height:20px;' title='Vencida'/>";
							} else {
								$imgtar = "<img src='imagenes/sema_verdeON.jpg' style='height:20px;' title='Contestada'/>";
							}
							$feclim = date('d-m-Y', strtotime($row[17]));
						} else {
							$imgcon = "<img src='imagenes/confirm3.png' style='height:20px;'>";
							$feclim = "Sin Limite";
							$imgtar = "<img src='imagenes/sema_verdeON.jpg' style='height:20px;' title='Contestada'/>";
						}
						break;
					case "AN":
						if ($row[17] != "0000-00-00") {
							$imgcon = "<img src='imagenes/confirm3d.png' style='height:20px;' title='No Concluida'>";
							$fecha01 = explode('-', date("d-m-Y"));
							$fecha01g = gregoriantojd($fecha01[1], $fecha01[0], $fecha01[2]);
							$fecha02 = explode('-', date('d-m-Y', strtotime($row[17])));
							$fecha02g = gregoriantojd($fecha02[1], $fecha02[0], $fecha02[2]);
							if ($fecha02g <= $fecha01g) {
								$imgtar = "<img src='imagenes/sema_rojoON.jpg' style='height:20px;' title='Vencida'/>";
							} else {
								$imgtar = "<img src='imagenes/sema_amarilloON.jpg' style='height:20px;' title='Pendiente'/>";
							}
							$feclim = date('d-m-Y', strtotime($row[17]));
						} else {
							$imgcon = "<img src='imagenes/confirm3d.png' style='height:20px;'>";
							$feclim = "Sin Limite";
							$imgtar = "<img src='imagenes/sema_amarilloON.jpg' style='height:20px;' title='Pendiente'/>";
						}
						break;
					case "LS":
						$imgcon = "<img src='imagenes/confirm3.png' style='height:20px;'>";
						$feclim = "Sin Limite";
						$imgtar = "<img src='imagenes/sema_verdeON.jpg' style='height:20px;' title='Revisada'/>";
						break;
					case "LN":
						$imgcon = "<img src='imagenes/confirm3d.png' style='height:20px;'>";
						$feclim = "Sin Limite";
						$imgtar = "<img src='imagenes/sema_amarilloON.jpg' style='height:20px;' title='Sin Revisadar'/>";
						break;
				}
				switch ($row[6]) {
					case "LN":
						$imgtip = "<img src='imagenes/lectura.png' style='height:20px;' title='Informativa'/>";
						$icopreoce = "<a $paginav><img src='imagenes/lupa02.png' style='width:21px;cursor:pointer;' title='Mirar'/></a>";
						$estadosol = "<img src='imagenes/sema_amarilloON.jpg' style='height:22px;' title='Sin Revisar'/>";
						break;
					case "LS":
						$imgtip = "<img src='imagenes/lectura.png' style='height:20px;' title='Informativa'>";
						$icopreoce = "<a $paginav><img src='imagenes/lupa02.png' style='width:21px;cursor:pointer;' title='Mirar'/></a>";
						$estadosol = "<img src='imagenes/sema_verdeON.jpg' style='height:20px;' title='Revisada'>";
						break;
					case "AN":
						$imgtip = "<img src='imagenes/escritura.png' style='height:22px;' title='Tarea'/>";
						$estadosol = "<img src='imagenes/sema_amarilloON.jpg' style='height:22px;' title='Sin Contestar'/>";
						$icopreoce = "<a $paginar><img src='imagenes/b_edit.png' style='width:18px;cursor:pointer;' title='Contestar'/></a>";
						break;
					case "AC":
						$imgtip = "<img src='imagenes/escritura.png' style='height:20px;' title='Tarea'/>";
						$estadosol = "<img src='imagenes/sema_verdeON.jpg' style='height:20px;' title='Contestada'/>";
						$icopreoce = "<a $paginav><img src='imagenes/lupa02.png' style='width:21px;cursor:pointer;' title='Mirar'/></a>";
						break;
					case "AR":
						$imgtip = "<img src='imagenes/redirigido.png' style='height:22px;' title='Redirigida'/>";
						$estadosol = "<img src='imagenes/sema_amarilloON.jpg' style='height:20px;' title='Contestada'/>";
						$icopreoce = "<a $paginar><img src='imagenes/b_edit.png' style='width:18px;cursor:pointer;' title='Contestar'/></a>";
						break;
					case "CN":
						$imgtip = "<img src='imagenes/consulta01.png' style='height:22px;' title='Consuta'/>";
						$estadosol = "<img src='imagenes/sema_amarilloON.jpg' style='height:20px;' title='Sin Contestar'/>";
						$icopreoce = "<a $paginar><img src='imagenes/b_edit.png' style='width:18px;cursor:pointer;' title='Editar' /></a>";
						break;
					case "CS":
						$imgtip = "<img src='imagenes/consulta01.png' style='height:22px;' title='Consuta'/>";
						$estadosol = "<img src='imagenes/sema_verdeON.jpg' style='height:20px;' title='Contestada'/>";
						$icopreoce = "<a $paginav><img src='imagenes/lupa02.png' style='width:21px;cursor:pointer;' title='Mirar'/></a>";
						break;
				}
				if ($row[21] == 3) {
					$imgtar = "<img src='imagenes/sema_amarilloOFF.jpg' title='Anulado' style='height:20px;'/>";
					$icopreoce = "<a $paginav><img src='imagenes/lupa02.png' style='width:21px;cursor:pointer;' title='Mirar'/></a>";
				}
				echo "
						<tr class='$iter'>
							<td>$row[19]</td>
							<td>" . date('d-m-Y', strtotime($row[2])) . "</td>
							<td>$feclim</td>
							<td>$nresul</td>
							<td>$row[18]</td>
							<td style='text-align:center;'>$imgtip</td>
							<td style='text-align:center;'>$icopreoce</td>
							<td style='text-align:center;'>$estadosol</td>
							<td style='text-align:center;'>$imgtar</td>
							<td style='text-align:center;'>$imgcon</td>
						</tr>";
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			if ($_POST['numtop'] == 0) {
				echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda " . $tibusqueda . "<img src='imagenes\alert.png' style='width:25px'></td>
							</tr>
						</table>";
			}
			echo "
						</table>
						<table class='inicio'>
							<tr>
								<td style='text-align:center;'>
									<a>$imagensback</a>&nbsp;
									<a>$imagenback</a>&nbsp;&nbsp;";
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
					echo "<a onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";
				} else {
					echo "<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";
				}
			}
			echo "			&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
								</td>
							</tr>
						</table>";
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
		<input type="hidden" id="oculto" name="oculto" value="<?php echo $_POST['oculto'] ?>">
	</form>
</body>

</html>