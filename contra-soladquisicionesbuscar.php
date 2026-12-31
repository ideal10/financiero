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
	<title>IDEAL 10 - Almacen</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="botones.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function redireccion(paa) {
			window.location.href = 'contra-soladquisicionesindexed.php?ind=2&codid=' + paa;
		}

		function pdf() {
			document.form2.action = "contra-plancomprasbuscarpdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function cambioswitch(id, valor) {
			document.getElementById('idestado').value = id;
			if (valor == 1) {
				despliegamodalm('visible', '4', 'Desea Activar esta Solicitud de Adquisiciones', '1');
			} else {
				despliegamodalm('visible', '4', 'Desea Desactivar esta Solicitud de Adquisiciones', '2');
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='contra-soladquisicionesindex.php?ind=1'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("inve"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="contra-soladquisicionesbuscar.php">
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
				$sqlr = "UPDATE contrasoladquisiciones SET estado='S' WHERE codsolicitud='$_POST[idestado]'";
				mysqli_query($linkbd, $sqlr);
			} else {
				$sqlr = "UPDATE contrasoladquisiciones SET estado='N' WHERE codsolicitud='$_POST[idestado]'";
				mysqli_query($linkbd, $sqlr);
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
				<td class="titulos" colspan="4">:: Buscar Solicitud de Adquisiciones</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='contra-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3%">Descripci&oacute;n:</td>
				<td>

					<input type="search" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion']; ?>" style="width:50%">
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
			if ($oculto == "3") {
				$sqlr = "DELETE FROM contraplancompras WHERE codplan='$_POST[iddel]'";
				mysqli_query($linkbd, $sqlr);
				echo "<script> alert('Se Elimino la Adquisici\xf3n con exito');document.form2.oculto.value='';</script>";
			}
			$crit1 = " ";
			if ($_POST['descripcion'] != "") {
				$crit1 = "WHERE descripcion like '%$_POST[descripcion]%' ";
			}
			$sqlr = "SELECT * FROM contrasoladquisiciones $crit1";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			$cond2 = "";
			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			}
			$sqlr = "SELECT * FROM contrasoladquisiciones $crit1 ORDER BY length(codsolicitud),codsolicitud DESC $cond2";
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
					<table class='inicio' align='center' width='100%'>
						<tr>
							<td colspan='14' class='titulos'>.: Resultados Busqueda:</td>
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
							<td colspan='14'>Total Adquisiciones: $_POST[numtop]</td>
						</tr>
						<tr>
							<td class='titulos2' style='width:4%;'>Codigo</td>
							<td class='titulos2' style='width:6%;'>Fecha</td>
							<td class='titulos2' >Objeto</td>
							<td class='titulos2' style='width:10%;'>Solicitante</td>
							<td class='titulos2' style='width:6%;'>Productos</td>
							<td class='titulos2' style='width:5%;'>Cuenta</td>
							<td class='titulos2' style='width:15%;'>Fuente</td>
							<td class='titulos2' style='width:7%;'>Valor</td>
							<td class='titulos2' style='width:7%;'>Total</td>
							<td class='titulos2' style='width:5%;'>CDP</td>
							<td class='titulos2' style='width:5%;'>liberado</td>
							<td class='titulos2' colspan='2' width='5%'>Estado</td>
							<td class='titulos2' style='width:5%;'>Editar</td>
						</tr>";
			$iter = 'zebra11';
			$iter2 = 'zebra22';
			$k = 0;
			while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {

				$sqlr2 = "SELECT * FROM contrasoladquisicionesgastos WHERE estado='S' AND codsolicitud='$row[0]' ORDER BY codsolicitud ASC";
				$resp2 = mysqli_query($linkbd, $sqlr2);
				$ntr2 = $resp2 instanceof \mysqli_result ? mysqli_num_rows($resp2) : null;
				$row2 = $resp2 instanceof \mysqli_result ? mysqli_fetch_row($resp2) : null;
				$comcodigo = str_replace("-", " ", $row[4]);
				$sqlr3 = "SELECT nombre FROM presuplandesarrollo WHERE codigo='$row2[2]'"; //meta
				$res3 = mysqli_query($linkbd, $sqlr3);
				$row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null;
				$ind = substr($row2[3], 0, 1); //fuente
				if ($ind == 2) {
					$sqlr4 = "SELECT nombre FROM pptofutfuentefunc WHERE codigo='$row2[4]'";
				} else {
					$sqlr4 = "SELECT nombre FROM pptofutfuenteinv WHERE codigo='$row2[4]'";
				}
				$res4 = mysqli_query($linkbd, $sqlr4);
				$row4 = $res4 instanceof \mysqli_result ? mysqli_fetch_row($res4) : null;
				$sqlr5 = "SELECT nombre FROM planproyectos WHERE consecutivo='$row2[7]'"; //PROYECTO
				$row5 = ($legacyQueryResult = mysqli_query($linkbd, $sqlr5)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
				//$dependencia=strtoupper(buscarareatrabajo($row[4]));//dependencia
				$solicitantes = explode("-", $row[3]);
				$solicitante = "";
				foreach ($solicitantes as &$valor) {
					if ($solicitante == "") {
						$solicitante = buscatercero($valor);
					} else {
						$solicitante = $solicitante . "</br>" . buscatercero($valor);
					}
				}
				unset($valor);
				if ($row[6] == "") {
					$imgcdp = "<a href='#'><img src='imagenes/sema_rojoON.jpg' title='No Solicitado' style='width:21px'></a>";
				} elseif ($row[6] == "S") {
					$imgcdp = "<a href='#'><img src='imagenes/sema_amarilloON.jpg' title='No Asignado' style='width:21px'></a>";
				} else {
					$imgcdp = "<a href='#'><img src='imagenes/sema_verdeON.jpg' title='$row[6]' style='width:21px'></a>";
				}
				if ($row[7] == "0") {
					$imglib = "<a href='#'><img src='imagenes/del3.png' title='No Liberado' style='width:21px'></a>";
				} else {
					$imglib = "<a href='#'><img src='imagenes/confirm3.png' title='Liberado' style='width:21px'></a>";
				}
				switch ($row[8]) {
					case 'S':
						$tiest = 'Activo';
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='$tiest'";
						$coloracti = "#0F0";
						$_POST['lswitch1'][$row[0]] = 0;
						$mosedita = "<a href='contra-soladquisicionesindexed.php?ind=2&codid=$row[0]'><img src='imagenes/b_edit.png' style='width:18px' title='Editar'></a>";
						if ($row[7] == "0") {
							$abilitado = "";
						} else {
							$abilitado = "disabled";
						}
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
				echo "
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase' onDblClick='redireccion($row[0])' >
								<td >$row[0]</td>
								<td >" . date('d-m-Y', strtotime($row[1])) . "</td>
								<td style='text-align:justify;'>$row[2]</td>
								<td >$solicitante</td>
								<td >$comcodigo</td>
								<td>$row2[3]</td>
								<td style='text-align:justify;'>$row4[0]</td>
								<td style='text-align:right;'>\$" . number_format((float) ($row2[5] ?? 0), 0, ".", ",") . "</td>
								<td style=\"text-align:right;\">\$" . number_format((float) ($row[5] ?? 0), 0, ".", ",") . "</td>
								<td style='text-align:center;' >$imgcdp</td>
								<td style='text-align:center;' >$imglib</td>
								<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
								<td ><input type='range' name='lswitch1[]' value='" . $_POST['lswitch1'][$row[0]] . "' min ='0' max='1' step ='1' style='background:$coloracti; width:60%' onChange='cambioswitch(\"$row[0]\",\"" . $_POST['lswitch1'][$row[0]] . "\")' Title='$tiest' $abilitado /></td>
								<td style='text-align:center;'>$mosedita</td>
							</tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
				$_POST['adqfuente2'][] = $row3[0];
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
	</div>
	</div>
</body>

</html>