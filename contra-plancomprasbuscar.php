<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Planeacion estrategica</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function redireccion(compro) {
			var vigencia = document.getElementById("vigenciactual").value;
			window.location.href = 'contra-plancompraseditar.php?codid=' + compro + '&vigen=' + vigencia;
		}

		function pdf() {
			document.form2.action = "plan-plancompraspdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "contra-plancompraslistaexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function cambioswitch(id, valor) {
			document.getElementById('idestado').value = id;
			if (valor == 1) {
				despliegamodalm('visible', '4', 'Desea Activar este Plan de Adquisiciones', '1');
			} else {
				despliegamodalm('visible', '4', 'Desea Desactivar este Plan de Adquisiciones', '2');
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
						document.getElementById('ventanam').src = "ventana-consulta2.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function respuestaconsulta(estado, pregunta) {
			if (estado == "S") {
				switch (pregunta) {
					case "1":
						document.form2.cambioestado.value = "1";
						break;
					case "2":
						document.form2.cambioestado.value = "0";
						break;
				}
			} else {
				switch (pregunta) {
					case "1":
						document.form2.nocambioestado.value = "1";
						break;
					case "2":
						document.form2.nocambioestado.value = "0";
						break;
				}
			}
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'plan']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'plan']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='almacen/movimientos/plan-adquisiciones/crear'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("plan"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="contra-plancomprasbuscar.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
			$_POST['cambioestado'] = "";
			$_POST['nocambioestado'] = "";
			$_POST['vigenciactual'] = vigencia_usuarios($_SESSION['cedulausu']);
		}
		if ($_POST['cambioestado'] != "") {
			if ($_POST['cambioestado'] == "1") {
				$sqlr = "UPDATE contraplancompras SET estado='S' WHERE codplan='$_POST[idestado]'";
				mysqli_query($linkbd, $sqlr);
			} else {
				$sqlr = "UPDATE contraplancompras SET estado='N' WHERE codplan='$_POST[idestado]'";
				mysqli_query($linkbd, $sqlr);
			}
			echo "<script>document.form2.cambioestado.value=''</script>";
		}
		//*****************************************************************
		if ($_POST['nocambioestado'] != "") {
			if ($_POST['nocambioestado'] == "1") {
				$_POST['lswitch1'][$_POST['idestado']] = 1;
			} else {
				$_POST['lswitch1'][$_POST['idestado']] = 0;
			}
			echo "<script>document.form2.nocambioestado.value=''</script>";
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="4">:: Buscar Plan de Compras</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='contra-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm">Descripci&oacute;n:</td>
				<td>
					<input type="search" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion']; ?>" style="width:55%">&nbsp;
					<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="iddel" id="iddel" value="<?php echo $_POST['iddel'] ?>">
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
		<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<input type="hidden" name="vigenciactual" id="vigenciactual" value="<?php echo $_POST['vigenciactual']; ?>">
		<div class="subpantallac5" style="height:68.5%;overflow-x:hidden;">
			<?php
			$crit1 = " ";
			$crit2 = " ";
			if ($_POST['descripcion'] != "") {
				$crit2 = "AND descripcion LIKE '%$_POST[descripcion]%' ";
			}
			$sqlr = "SELECT * FROM contraplancompras WHERE vigencia='$_POST[vigenciactual]' $crit1 $crit2";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));
			$cond2 = "";
			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			}
			$sqlr = "SELECT * FROM contraplancompras WHERE vigencia='$_POST[vigenciactual]' $crit1 $crit2 ORDER BY CAST(codplan AS INT) DESC $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$con = 1;
			$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;
			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px;cursor:default;'/>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;'/>";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'/>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'/>";
			}
			if ((\App\LegacyNumber::of($_POST['numpos']) == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px;cursor:default;'/>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'/>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'/>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'/>";
			}
			echo "
					<table class='inicio' align='center' width='75%'>
						<tr>
							<td colspan='12' class='titulos'>.: Resultados Busqueda:</td>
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
						<tr>
							<td colspan='12'>Total Adquisiciones: $_POST[numtop]</td>
						</tr>
						<tr>
							<td class='titulos2' style='width:5%;'>Item</td>
							<td class='titulos2' style='width:6%;'>Codigo UNSPSC</td>
							<td class='titulos2' style='width:6%;'>Clasificadores</td>
							<td class='titulos2' >Descripci&oacute;n</td>
							<td class='titulos2' style='width:7%;'>Fecha Estimada Inicial</td>
							<td class='titulos2' style='width:5%;'>Duracion Estimada</td>
							<td class='titulos2' style='width:12%;'>Modalidad Seleccion</td>
							<td class='titulos2' style='width:15%;'>Fuente</td>
							<td class='titulos2' style='width:10%;'>Vlr Estimado</td>
							<td class='titulos2' style='width:10%;'>Vlr Estimado Vig Actual</td>
							<td class='titulos2' colspan='2' style='width:5%;'>ESTADO</td>
							<td class='titulos2' style='width:5%;'>Editar</td>
						</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			$k = 0;
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				switch ($row[14]) {
					case 'S':
						$tiest = 'Activo';
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='$tiest'";
						$coloracti = "#0F0";
						$_POST['lswitch1'][$row[0]] = 0;
						$mosedita = "<a href='contra-plancompraseditar.php?codid=$row[0]&vigen=$row[1]'><img src='imagenes/b_edit.png' style='width:18px' title='Editar'></a>";
						$abilitado = "";
						break;
					case 'A':
						$tiest = 'Ligado a Solicitud';
						$imgsem = "src='imagenes/sema_azulON.jpg' title='$tiest'";
						$coloracti = "#4398FF";
						$_POST['lswitch1'][$row[0]] = 0;
						$mosedita = "<img src='imagenes/candado.png' style='width:18px' title='No Editable'>";
						$abilitado = "disabled";
						break;
					case 'N':
						$tiest = 'Inactivo';
						$imgsem = "src='imagenes/sema_rojoON.jpg' title='$tiest'";
						$coloracti = "#C00";
						$_POST['lswitch1'][$row[0]] = 1;
						$mosedita = "<img src='imagenes/candado.png' style='width:18px' title='No Editable'>";
						$abilitado = "";
				}
				$con2 = $con + \App\LegacyNumber::of($_POST['numpos']);
				$comcodigo = str_replace("-", "</br>", $row[4]);
				$fuentes = str_replace("-", "</br>", $row[9]);
				$clasificadores = str_replace("-", "</br>", $row[16]);
				$sqlr2 = "SELECT modalidad FROM contramodalidad WHERE id='$row[8]'";
				$row2 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr2)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$sqlr3 = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE version=(SELECT MAX(version) FROM ccpet_fuentes_cuipo) AND codigo_fuente = '$row[9]'";
				$row3 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr3)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$duramostrar = "";
				$duraciones = explode('/', $row[7]);
				if ($duraciones[0] > 1) {
					$duramostrar = "$duraciones[0] Dias ";
				} elseif ($duraciones[0] == 1) {
					$duramostrar = "$duraciones[0] Dia ";
				}
				if ($duraciones[0] > 1 && $duraciones[1] > 1) {
					$duramostrar = "$duramostrar y ";
				}
				if ($duraciones[1] > 1) {
					$duramostrar = "$duraciones[1] Meses";
				} elseif ($duraciones[1] == 1) {
					$duramostrar = "$duraciones[1] Mes";
				}
				echo "
						<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase' onDblClick='redireccion($row[0])'>
							<td>$row[0]</td>
							<td>$comcodigo</td>
							<td>$clasificadores</td>
							<td>$row[5]</td>
							<td style='text-align:center;'>" . date('d-m-Y', strtotime($row[6])) . "</td>
							<td style='text-align:center;'>$duramostrar</td>
							<td>$row2[0]</td>
							<td>$fuentes</td>
							<td style='text-align:right;'>$" . number_format((float) ($row[10] ?? 0), 2) . "</td>
							<td style='text-align:right;'>$" . number_format((float) ($row[11] ?? 0), 2) . "</td>
							<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
							<td><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"" . $row[0] . "\",\"" . $_POST['lswitch1'][$row[0]] . "\")' Title='$tiest' $abilitado /></td>
							<td style='text-align:center;'>$mosedita</td>
						</tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
				$sqlr2 = "SELECT modalidad FROM contramodalidad WHERE id='$row[8]'";
				$row2 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr2)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$_POST['adqmodalidad2'][] = $row2[0];
				$sqlr3 = "SELECT nombre FROM (SELECT codigo,nombre FROM pptofutfuentefunc UNION SELECT codigo,nombre FROM pptofutfuentefunc) AS tabla WHERE codigo='$row[9]'";
				$row3 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr3)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				$_POST['adqfuente2'][] = $row3[0];
			}
			if (\App\LegacyNumber::of($_POST['numtop']) == 0) {
				echo "
					<table class='inicio'>
						<tr>
							<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda<img src='imagenes\alert.png' style='width:25px'></td>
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
					echo "<a  onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";
				} else {
					echo "<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";
				}
			}
			echo "			&nbsp;&nbsp;<a>$imagenforward</a>
									&nbsp;<a>$imagensforward</a>
								</td>
							</tr>
						</table>";
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
		<input type='hidden' name='adqprodtodos[]' value='".$_POST[adqprodtodos][$k]."' />
		<input type='hidden' name='adqindice[]' value='".$_POST[adqindice][$k]."' />
		<input type='hidden' name='adqdescripcion[]' value='".$_POST[adqdescripcion][$k]."' />
		<input type='hidden' name='adqfecha2[]' value='".$_POST[adqfecha2][$k]."' />
		<input type='hidden' name='adqduracion[]' value='".$_POST[adqduracion][$k]."' />
		<input type='hidden' name='adqmodalidad[]' value='".$_POST[adqmodalidad][$k]."' />
		<input type='hidden' name='adqfuente[]' value='".$_POST[adqfuente][$k]."' />
		<input type='hidden' name='adqvlrestimado[]' value='".$_POST[adqvlrestimado][$k]."' />
		<input type='hidden' name='adqvlrvig[]' value='".$_POST[adqvlrvig][$k]."' />
		<input type='hidden' name='adqfecha[]' value='".$_POST[adqfecha][$k]."' />
		<input type='hidden' name='adqprodtodosg[]' value='".$_POST[adqprodtodosg][$k]."' />
		<input type='hidden' name='adqrequierevig[]' value='".$_POST[adqrequierevig][$k]."' />
		<input type='hidden' name='adqestadovigfut[]' value='".$_POST[adqestadovigfut][$k]."' />
		<input type='hidden' name='codigoadqisicion[]' value='".$_POST[codigoadqisicion][$k]."' />
		<input type='hidden' name='adqmodalidad2[]' value='".$_POST[adqmodalidad2][$k]."' />
		<input type='hidden' name='adqfuente2[]' value='".$_POST[adqfuente2][$k]."' />
	</form>
	</div>
	</div>
</body>

</html>