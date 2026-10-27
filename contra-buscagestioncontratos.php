<?php //V 1000 12/12/16 
?>
<?php
error_reporting(0);
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>:: IDEAL 10 - Contrataci&oacute;n</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function cambioswitch(id, valor) {
			document.getElementById('idestado').value = id;
			if (valor == 1) {
				despliegamodalm('visible', '4', 'Desea Activar este Proceso de Contrato', '1');
			} else {
				despliegamodalm('visible', '4', 'Desea Desactivar este Proceso de Contrato', '2');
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

		function pasar(proceso) {
			window.location.href = 'contra-editagestioncontratos.php?idproceso=' + proceso;
		}
	</script>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("contra");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("contra"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='contra-gestioncontratos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("contra"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" id="impre" disabled class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="contra-buscagestioncontratos.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
			$_POST['cambioestado'] = "";
			$_POST['nocambioestado'] = "";
		}
		if ($_POST['cambioestado'] != "") {
			if ($_POST['cambioestado'] == "1") {
				$sqlr = "UPDATE contraprocesos SET estado='S' WHERE codsolicitud='$_POST[idestado]'";
				mysqli_fetch_row(mysqli_query($linkbd, $sqlr));
			} else {
				$sqlr = "UPDATE contraprocesos SET estado='N' WHERE codsolicitud='$_POST[idestado]'";
				mysqli_fetch_row(mysqli_query($linkbd, $sqlr));
			}
			echo "<script>document.form2.cambioestado.value=''</script>";
			$_POST['cambioestado'] = '';
		}
		//*****************************************************************
		if ($_POST['nocambioestado'] != "") {
			if ($_POST['nocambioestado'] == "1") {
				$_POST['lswitch1'][$_POST['idestado']] = 1;
			} else {
				$_POST['lswitch1'][$_POST['idestado']] = 0;
			}
			echo "<script>document.form2.nocambioestado.value=''</script>";
			$_POST['nocambioestado'] = '';
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="4">:: Buscar Procesos de Contratacion </td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='contra-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:4cm;">N&deg; Proceso o de Contrato:</td>
				<td style="width:15%;"><input type="search" name="numerodc" id="numerodc" value="<?php echo $_POST['numerodc']; ?>" style="width:95%;"></td>
				<td class="saludo1" style="width:2cm;">Descripci&oacute;n:</td>
				<td>
					<input type="search" name="ndescrip" id="ndescrip" value="<?php echo $_POST['ndescrip']; ?>" style="width:50%">&nbsp;
					<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
		<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>">
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantallac5" style="height:68.5%;overflow-x:hidden;">
			<?php
			$crit1 = "";
			$crit2 = "";
			$tibusqueda = "";
			if ($_POST['numerodc'] != "") {
				$crit1 = "WHERE concat_ws(' ', idproceso,contrato) LIKE '%$_POST[numerodc]%'";
			}
			if ($_POST['ndescrip'] != "") {
				if ($crit1 == "") {
					$crit2 = " WHERE objeto LIKE '%$_POST[ndescrip]%'";
				} else {
					$crit2 = " AND objeto LIKE '%$_POST[ndescrip]%'";
				}
			}
			$sqlr = "SELECT * FROM contraprocesos $crit1 $crit2";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = mysqli_num_rows($resp);
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			$cond2 = "";
			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			}
			$sqlr = "SELECT * FROM contraprocesos $crit1 $crit2 ORDER BY idproceso ASC $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$con = 1;
			$numcontrol = $_POST['nummul'] + 1;
			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px;cursor:default;'/>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;'/>";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'/>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'/>";
			}
			if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px;cursor:default;'/>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'/>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'/>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'/>";
			}
			echo "
				<table class='inicio' align='center' width='80%'>
					<tr>
						<td colspan='13' class='titulos'>.: Resultados Busqueda:</td>
						<td class='submenu' colspan='2' style='width:7%'>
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
					<tr class='saludo3'>
						<td colspan='14'>Encontrados: $_POST[numtop]</td>
					</tr>
					<tr>
						<td class='titulos2' style='width:4%' rowspan='2'>Proceso</td>
						<td class='titulos2' style='width:6%' rowspan='2'>Fecha</td>
						<td class='titulos2' style='width:4%' rowspan='2'>Vigencia</td>
						<td class='titulos2' style='width:41%' rowspan='2'>Objeto</td>
						<td class='titulos2' style='width:8%' rowspan='2'>Modalidad</td>
						<td class='titulos2' style='width:8%' rowspan='2'>Procedimiento</td>
						<td class='titulos2' style='width:8%' rowspan='2'>Tipo Contrato</td>
						<td class='titulos2' style='width:5%' rowspan='2'>No Contrato</td>
						<td class='titulos2' style='width:10%; text-align:center;' colspan='4'>Fase Actual</td>
						<td class='titulos2' style='width:5%' rowspan='2' colspan='2'>Estado</td>
						<td class='titulos2' style='width:3%' rowspan='2'>EDITAR</td>
					</tr>
					<tr>
						<td class='titulos2' title='Datos Precontractuales'>DP</td>
						<td class='titulos2' title='Anexos Precontractuales'>AP</td>
						<td class='titulos2' title='Datos Contrataci&oacute;n'>DC</td>
						<td class='titulos2' title='Anexos Contrataci&oacute;n'>AC</td>
					</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			while ($row = mysqli_fetch_row($resp)) {
				switch ($row[11]) {
					case 'S':
						$tiest = 'Activo';
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='$tiest'";
						$coloracti = "#0F0";
						$_POST['lswitch1'][$row[0]] = 0;
						$abilitado = "";
						break;
					case 'A':
						$tiest = 'Ligado a Solicitud';
						$imgsem = "src='imagenes/sema_azulON.jpg' title='$tiest'";
						$coloracti = "#4398FF";
						$_POST['lswitch1'][$row[0]] = 0;
						$abilitado = "disabled";
						break;
					case 'N':
						$tiest = 'Inactivo';
						$imgsem = "src='imagenes/sema_rojoON.jpg' title='$tiest'";
						$coloracti = "#C00";
						$_POST['lswitch1'][$row[0]] = 1;
						$abilitado = "";
				}
				$modalidad = buscar_dominio('MODALIDAD_SELECCION', $row[4], '', 'S', 'DESCRIPCION_VALOR');
				$smodalidad = buscar_dominio('MODALIDAD_SELECCION', $row[5], $row[4], 'S', 'DESCRIPCION_VALOR');
				$sqlrcl = "SELECT nombre FROM contraclasecontratos where id='$row[6]'";
				$rowcl = mysqli_fetch_row(mysqli_query($linkbd, $sqlrcl));
				$sqlrsf = "SELECT * FROM contraestadosemf where idcontrato='$row[0]'";
				$rowsf = mysqli_fetch_row(mysqli_query($linkbd, $sqlrsf));
				$cmrojo = "src='imagenes/sema_rojoON.jpg'";
				$cmamarillo = "src='imagenes/sema_amarilloON.jpg' title='Informaci&oacute;n Incompleta'";
				$cmverde = "src='imagenes/sema_verdeON.jpg' title='Informaci&oacute;n Completa'";
				$cmamarilloa = "src='imagenes/sema_amarilloON.jpg' title='Anexos Incompletos'";
				$cmverdea = "src='imagenes/sema_verdeON.jpg' title='Anexos Completos'";
				for ($xy = 1; $xy <= 4; $xy++) {
					if (($xy == 1) || ($xy == 3)) {
						switch ($rowsf[$xy]) {
							case "0":
								$csemf[$xy] = $cmrojo;
								break;
							case "1":
							case "2":
								$csemf[$xy] = $cmamarillo;
								break;
							case "3":
								$csemf[$xy] = $cmverde;
								break;
						}
					} else {
						switch ($rowsf[$xy]) {
							case "0":
								$csemf[$xy] = $cmrojo;
								break;
							case "1":
								$csemf[$xy] = $cmamarilloa;
								break;
							case "2":
								$csemf[$xy] = $cmverdea;
								break;
						}
					}
				}
				echo "
						<tr class='$iter' onDblClick='pasar($row[0])'>	
							<td>$row[0]</td>
							<td>" . date("d-m-Y", strtotime($row[1])) . "</td>
							<td>$row[2]</td>
							<td>$row[3]</td>
							<td>$modalidad</td>
							<td>$smodalidad</td>
							<td>" . ucwords(strtolower($rowcl[0])) . "</td>
							<td>$row[8]</td>
							<td style='text-align:center;'><img $csemf[1] style='width:20px'/></td>
							<td style='text-align:center;'><img $csemf[2] style='width:20px'/></td>
							<td style='text-align:center;'><img $csemf[3] style='width:20px'/></td>
							<td style='text-align:center;'><img $csemf[4] style='width:20px'/></td>
							<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
							<td ><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='alert();cambioswitch(\"$row[0]\",\"" . $_POST['lswitch1'][$row[0]] . "\")' Title='$tiest' $abilitado /></td>
							<td><a href='contra-editagestioncontratos.php?idproceso=$row[0]'><center><img src='imagenes/b_edit.png'></center></a></td>
						</tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			if ($_POST['numtop'] == 0) {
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
	</form>
</body>

</html>