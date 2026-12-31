<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Almacen</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script>
		function cambioswitch(id, valor) {
			document.getElementById('idestado').value = id;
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

		function guardar() {
			if (document.form2.documento.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
			}
		}

		function validar(formulario) {
			document.form2.action = "inve-buscagestioninventario.php";
			document.form2.submit();
		}

		function cleanForm() {
			document.form2.nombre1.value = "";
			document.form2.nombre2.value = "";
			document.form2.apellido1.value = "";
			document.form2.apellido2.value = "";
			document.form2.documento.value = "";
			document.form2.codver.value = "";
			document.form2.telefono.value = "";
			document.form2.direccion.value = "";
			document.form2.email.value = "";
			document.form2.web.value = "";
			document.form2.celular.value = "";
			document.form2.razonsocial.value = "";
		}

		function redirecciona(cod, mov, ent) {
			window.location.href = "inve-editagestioninventario.php?is=" + cod + "&mov=" + mov + "&ent=" + ent;
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='inve-gestioninventarioentrada.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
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
	if ($_POST['oculto'] == "") {
		$_POST['cambioestado'] = "";
		$_POST['nocambioestado'] = "";
	}
	if (($_POST['oculto'] == "") || ($_POST['oculto'] == "1")) {
		$_POST['numpos'] = 0;
		$_POST['numres'] = 10;
		$_POST['nummul'] = 0;
	}
	if ($_POST['cambioestado'] != "") {
		if ($_POST['cambioestado'] == "1") {
			$sqlr = "UPDATE almdestinocompra SET estado='S' WHERE codigo='" . $_POST['idestado'] . "'";
			($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
		} else {
			$sqlr = "UPDATE almdestinocompra SET estado='N' WHERE codigo='" . $_POST['idestado'] . "'";
			($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
		}
		echo "<script>document.form2.cambioestado.value=''</script>";
	}
	if ($_POST['nocambioestado'] != "") {
		if ($_POST['nocambioestado'] == "1") {
			$_POST['lswitch1'][$_POST['idestado']] = 1;
		} else {
			$_POST['lswitch1'][$_POST['idestado']] = 0;
		}
		echo "<script>document.form2.nocambioestado.value=''</script>";
	}
	?>
	<form name="form2" method="post" action="inve-buscagestioninventario.php">
		<table class="inicio ancho" align="center">
			<tr>
				<td class="titulos" colspan="11">:: Buscar Gestion de Inventario</td>
				<td class="cerrar" style="width:7%" onClick="location.href='inve-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1a" style="width:6.5%;">Fecha Inicial:</td>
				<td style="width:9%;"><input name="fecha1" type="text" value="<?php echo $_POST['fecha1'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:100%;" title="DD/MM/YYYY" class="colordobleclik" autocomplete="off" onDblClick="displayCalendarFor('fc_1198971545');" title="Calendario" onChange=""></td>
				<td class="saludo1a" style="width:6.5%;">Fecha Final:</td>
				<td style="width:9%;"><input name="fecha2" type="text" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:100%;" title="DD/MM/YYYY" class="colordobleclik" autocomplete="off" onDblClick="displayCalendarFor('fc_1198971546');" title="Calendario" onChange=""></td>
				<td class="saludo1a" style="width:4%">Codigo:</td>
				<td style="width:5%"><input name="documento" type="text" id="documento" value="<?php echo $_POST['documento']; ?>"></td>
				<td class="saludo1a" style="width:10%">Tipo de Movimiento:</td>
				<td style="width:10%">
					<select name="tipomov" id="tipomov" onChange="validar()" style="width:90%">
						<option value="1" <?php if ($_POST['tipomov'] == '1') echo "SELECTED"; ?>>1 - Entrada</option>
						<option value="3" <?php if ($_POST['tipomov'] == '3') echo "SELECTED"; ?>>3 - Reversi&oacute;n de Entrada</option>
					</select>
				</td>
				<td class='saludo1a' style="width:7%">Tipo Entrada:</td>
				<td style="width:25%">
					<select name='tipoentrada' id='tipoentrada' onChange='validar()' style="width:100%">
						<option value=''>Seleccione ....</option>
						<?php
						$sqlr = "SELECT * FROM almtipomov WHERE tipom='" . $_POST['tipomov'] . "' ORDER BY tipom, codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ($row[0] == $_POST['tipoentrada']) {
								$_POST['tipoentrada'] = $row[0];
								$_POST['ntipoentrada'] = $row[2];
								echo "<option value='$row[0]' SELECTED>$row[1]$row[0] - $row[2]</option>";
							} else {
								echo "<option value='$row[0]'>$row[1]$row[0] - $row[2]</option>";
							}
						}
						?>
					</select>
				</td>
				<td colspan="2"><em class="botonflechaverde" onClick="document.form2.submit();">Buscar</em></td>
			</tr>
		</table>
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>" />
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>" />
		<input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado']; ?>" />
		<div class="subpantalla" style="height:66.5%; width:99.6%; overflow-x:hidden;">
			<?php
			$fech1 = explode("/", $_POST['fecha1']);
			$fech2 = explode("/", $_POST['fecha2']);
			$f1 = $fech1[2] . "-" . $fech1[1] . "-" . $fech1[0];
			$f2 = $fech2[2] . "-" . $fech2[1] . "-" . $fech2[0];
			$crit1 = " ";
			$crit2 = " ";

			if ($_POST['tipomov'] == '') {
				$_POST['tipomov'] = '1';
			}
			if ($_POST['tipomov'] != "") {
				$crit1 = "AND almginventario.tipomov LIKE '%" . $_POST['tipomov'] . "%'";
			}
			if ($_POST['documento'] != "") {
				$crit2 = "AND almginventario.consec LIKE '%" . $_POST['documento'] . "%'";
			}
			if ($_POST['tipoentrada'] != "") {
				$crit3 = "AND almginventario.tiporeg LIKE '%" . $_POST['tipoentrada'] . "%'";
			}
			if ($_POST['fecha1'] != "" && $_POST['fecha2'] != "") {
				$crit4 = " and fecha BETWEEN '$f1' AND '$f2' ";
			} else {
				$crit4 = " ";
			}
			if ($_POST['oculto'] != '0') {
				$sqlr = "SELECT * FROM almginventario WHERE almginventario.estado <> ''$crit1 $crit2 $crit3 $crit4 ORDER BY almginventario.codigo";
				$resp = mysqli_query($linkbd, $sqlr);
				$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
				$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
				$sqlr = "SELECT * FROM almginventario WHERE almginventario.estado <> '' $crit1 $crit2 $crit3 $crit4 ORDER BY almginventario.codigo DESC";
				$resp = mysqli_query($linkbd, $sqlr);
				$con = 1;
				$numcontrol = $_POST['nummul'] + 1;
				if ($nuncilumnas == $numcontrol) {
					$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
					$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px'>";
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
						<table class='inicio' align='center' width='80%'>
							<tr>
								<td colspan='5' class='titulos'>.: Resultados Busqueda:</td>
							</tr>
							<tr>
								<td colspan='5'>Destino de Compra Encontrados: " . $_POST['numtop'] . "</td>
							</tr>
							<tr>
								<td class='titulos2' style='width:5%'>Codigo</td>
								<td class='titulos2' style='width:8%'>Fecha</td>
								<td class='titulos2' style='width:20%'>Tipo de Movimiento</td>
								<td class='titulos2' >Nombre</td>
								<td class='titulos2' style='width:5%'>Editar</td>
							</tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					echo "
							<tr class='$iter' onDblClick='redirecciona($row[9],$row[2],\"$row[3]\")'>
								<td>" . $row[9] . "</td>
								<td style='text-align:center;'>" . date('d-m-Y', strtotime($row[1])) . "</td>
								<td>";
					if ($row[2] > 2) {
						$tpmov = 'REVERSION';
					} else {
						$tpmov = '';
					}
					$sqlm = "SELECT * FROM almtipomov WHERE codigo='$row[3]' AND tipom='$row[2]'";
					$respm = mysqli_query($linkbd, $sqlm);
					$rowm = $respm instanceof \mysqli_result ? mysqli_fetch_row($respm) : null;
					$tpmov .= ' ' . $rowm[2];
					echo $tpmov . "</td>
								<td>" . strtoupper($row[8]) . "</td>
								<td><a href='inve-editagestioninventario.php?is=$row[9]&mov=$row[2]&ent=$row[3]'><center><img src='imagenes/b_edit.png'></center></a></td>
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
				echo "
									&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
								</td>
							</tr>
						</table>";
			} else {
				echo "<table class='inicio'><tr><td class='saludo1a'><center> Seleccione uno o varios filtros y oprima buscar, para visualizar los registros almacenados.  <img src='imagenes\confirm.png'> </center></tr></table>";
			}
			?>
			<input name="oculto" type="hidden" value="1">
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
	</form>
	</div>
	</div>
</body>

</html>