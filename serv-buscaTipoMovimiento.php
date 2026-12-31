<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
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
	<title>IDEAL 10 - Servicios publicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function verUltimaPos(idcta, tm, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "serv-editaTipoMovimiento.php?codigo=" + idcta + "&tm=" + tm + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}
	</script>

	<script>
		function cambioswitch(id, mov, valor) {
			document.getElementById('idestado').value = id;
			document.getElementById('tipo_movimiento').value = mov;

			if (valor == 1) {
				despliegamodalm('visible', '4', 'Desea activar este Tipo de Movimiento', '1');
			} else {
				despliegamodalm('visible', '4', 'Desea Desactivar este Tipo de Movimiento', '2');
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

	<?php
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
                window.onload=function(){
                    $('#divdet').scrollTop(" . $scrtop . ")
                }
            </script>";
	$gidcta = $_GET['idcta'];

	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-tipoMovimiento.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-buscaTipoMovimiento.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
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

	<?php
	if ($_GET['numpag'] != "") {
		$oculto = $_POST['oculto'];
		if ($oculto != 2) {
			$_POST['numres'] = $_GET['limreg'];
			$_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag'] - 1);
			$_POST['nummul'] = $_GET['numpag'] - 1;
		}
	} else {
		if ($_POST['nummul'] == "") {
			$_POST['numres'] = 10;
			$_POST['numpos'] = 0;
			$_POST['nummul'] = 0;
		}
	}
	?>

	<form name="form2" method="post" action="serv-buscaTipoMovimiento.php">

		<?php
		if ($_POST['oculto'] == "") {
			$_POST['cambioestado'] = "";
			$_POST['nocambioestado'] = "";
		}

		//*****************************************************************
		if ($_POST['cambioestado'] != "") {
			if ($_POST['cambioestado'] == "1") {
				if ($_POST['tipo_movimiento'] > 2) {
					$normal = $_POST['tipo_movimiento'] - 2;
					$reverso = $_POST['tipo_movimiento'];
				} else {
					$normal = $_POST['tipo_movimiento'];
					$reverso = $_POST['tipo_movimiento'] + 2;
				}
				$sqlr = "UPDATE srvtipo_movimiento
							SET estado = CASE 
								WHEN codigo='$_POST[idestado]' AND tipo_movimiento='$normal' THEN 'S'
								WHEN codigo='$_POST[idestado]' AND tipo_movimiento='$reverso' THEN 'S'
							END
							WHERE tipo_movimiento IN ($normal, $reverso) AND codigo IN ($_POST[idestado])";
				($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			} else {
				if ($_POST['tipo_movimiento'] > 2) {
					$normal = $_POST['tipo_movimiento'] - 2;
					$reverso = $_POST['tipo_movimiento'];
				} else {
					$normal = $_POST['tipo_movimiento'];
					$reverso = $_POST['tipo_movimiento'] + 2;
				}
				$sqlr = "UPDATE srvtipo_movimiento
							SET estado = CASE 
								WHEN codigo='$_POST[idestado]' AND tipo_movimiento='$normal' THEN 'N'
								WHEN codigo='$_POST[idestado]' AND tipo_movimiento='$reverso' THEN 'N'
							END
							WHERE tipo_movimiento IN ($normal, $reverso) AND codigo IN ($_POST[idestado])";
				($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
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
		<input name="oculto" id="oculto" type="hidden" value="1">
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>" />
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>" />
		<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>" />
		<input type="hidden" name="tipo_movimiento" id="tipo_movimiento" value="<?php echo $_POST['tipo_movimiento']; ?>" />

		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="4">:: Buscar Tipo Movimiento</td>
				<td class="cerrar"><a href="serv-principal.php">Cerrar</a></td>
			</tr>

			<tr>
				<td class="saludo1" style="width:3cm;">Nombre o C&oacute;digo:</td>
				<td>
					<input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:50%" />
					<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
				</td>
			</tr>
		</table>
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;" id="divdet">

			<?php
			$linkbd = conectar_v7();
			$crit1 = " ";
			$crit2 = " ";

			if ($_POST['nombre'] != "") {
				$crit1 = "WHERE concat_ws(' ', nombre, concat_ws('', tipo_movimiento, codigo)) LIKE '%$_POST[nombre]%'";
			}

			$sqlr = "SELECT * FROM srvtipo_movimiento  $crit1 ORDER BY tipo_movimiento";

			$resp = mysqli_query($linkbd, $sqlr);

			$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;

			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);

			$cond2 = "";

			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			}

			$sqlr = "SELECT * FROM srvtipo_movimiento $crit1 ORDER BY tipo_movimiento " . $cond2;

			$resp = mysqli_query($linkbd, $sqlr);
			$filas = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$con = 1;
			$numcontrol = $_POST['nummul'] + 1;

			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
			}

			echo "<table class='inicio' align='center' width='80%'>
			<tr>
				<td colspan='5' class='titulos'>.: Resultados Busqueda:</td>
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
				<td colspan='6'> Encontrados: $_POST[numtop]</td>
			</tr>
			<tr>
				<td width='5%' class='titulos2'>Codigo</td>
				<td class='titulos2'>Tipo Movimiento</td>
				<td class='titulos2'>Nombre</td>
				<td class='titulos2' colspan='2' width='6%'>Estado</td>
				<td class='titulos2' width='5%'>Editar</td>
			</tr>";
			//echo "nr:".$nr;
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			$filas = 1;
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
				if ($row[3] == 'S') {
					$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
					$coloracti = "#0F0";
					$_POST['lswitch1'][$row[0]] = 0;
				} else {
					$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
					$coloracti = "#C00";;
					$_POST['lswitch1'][$row[0]] = 1;
				}
				if ($gidcta != "") {
					if ($gidcta == $row[1] . $row[0]) {
						$estilo = 'background-color:#FF9';
					} else {
						$estilo = "";
					}
				} else {
					$estilo = "";
				}

				$idcta = "'" . $row[0] . "'";
				$tm = "'" . $row[1] . "'";
				$numfil = "'" . $filas . "'";
				$filtro = "'" . $_POST['nombre'] . "'";
				echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $tm, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
			 	<td>" . strtoupper($row[1]) . strtoupper($row[0]) . "</td>
			 	<td>";
				switch ($row[1]) {
					case 1:
						echo "Entrada";
						break;

					case 2:
						echo "Salida";
						break;

					case 3:
						echo "Rev.Entrada";
						break;

					case 4:
						echo "Rev.Salida";
						break;
				}
				echo "</td>
				<td>" . strtoupper($row[2]) . "</td>
				<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
				<td>
					<input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"" . $row[0] . "\",\"" . $row[1] . "\",\"" . $_POST['lswitch1'][$row[0]] . "\")' />
				</td>";
				$idcta = "'" . $row[0] . "'";
				$tm = "'" . $row[1] . "'";
				$numfil = "'" . $filas . "'";
				echo "<td style='text-align:center;'>
						<a onClick=\"verUltimaPos($idcta, $tm, $numfil, $filtro)\" style='cursor:pointer;'>
							<img src='imagenes/b_edit.png' style='width:18px' title='Editar'>
						</a>
					</td>
				</tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
				$filas++;
			}
			if ($_POST['numtop'] == 0) {
				echo "
			<table class='inicio'>
				<tr>
					<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda $tibusqueda<img src='imagenes\alert.png' style='width:25px'></td>
				</tr>
			</table>";
			}
			echo "</table>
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
			echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
						&nbsp;<a href='#'>$imagensforward</a>
					</td>
				</tr>
			</table>";
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
		<br><br>
		</td>
		</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>