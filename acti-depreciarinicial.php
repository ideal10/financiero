<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
ini_set('max_execution_time', 7200);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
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
	<title>IDEAL 10 - Activos fijos</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function guardar() {
			despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
		}

		function despliegamodal2(_valor, v) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
				document.form2.submit();
			} else {
				if (v == 1) {
					document.getElementById('ventana2').src = "cuentas-ventana1.php?fecha=01/01/2018";
				} else if (v == 2) {
					document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=solicita";
				} else if (v == 3) {
					document.getElementById('ventana2').src = "cuentas-ventana3.php?fecha=" + document.form2.fecha1.value;
				} else if (v == 4) {
					document.getElementById('ventana2').src = "cuentas-ventana4.php?fecha=" + document.form2.fecha1.value;
				}
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "2") {
					document.getElementById('valfocus').value = '1';
					document.getElementById('codigo').focus();
					document.getElementById('codigo').select();
				}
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
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function funcionmensaje() {
			document.location.href = "acti-depreciarinicial.php";
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.listar.value = 2;
					document.form2.submit();
					break;
			}
		}

		function validar() {
			document.form2.submit();
		}

		function buscaract() {
			var validacion01 = document.getElementById('fc_1198971546').value;
			if (validacion01.trim() != '') {
				document.form2.listar.value = 2;
				document.form2.oculto.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Seleccione hasta que fecha va a depreciar.');
			}
		}

		function iratras() {
			location.href = "acti-gestiondelosactivos.php";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='acti-depreciarinicial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='acti-buscagestionactivos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onclick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	$vigencia = date('Y');
	$vs = " ";
	if (!$_POST['oculto']) {
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		//$_POST[fecha2]='2017-12-31';
		$_POST['vigencia'] = $vigencia;
		$_POST['vigdep'] = $vigencia;
		$sqlr = "SELECT MAX(codigo) FROM acti_deprecia_inicial";
		//echo $sqlr;
		$res = mysqli_query($linkbd, $sqlr);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['codigo'] = $row[0] + 1;
		$_POST['valor'] = 0;
		$vs = " style=visibility:visible";
	}
	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">

		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="11">.: Gestion de Activos - Depreciaci&oacute;n Inicial</td>
				<td class="cerrar"><a href="acti-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Documento:</td>
				<td valign="middle">
					<input name="codigo" type="text" id="codigo" size="10" value="<?php echo $_POST['codigo']; ?>" onKeyUp="return tabular(event,this)" readonly />
				</td>
				<td class="salud1" style='width:8%'>Cuenta Debito:</td>
				<td style='width:8%'>
					<input name="cuentact" id="cuentact" type="text" value="<?php echo $_POST['cuentact'] ?>" onKeyUp="return tabular(event,this) " style="width:60%;" onBlur="validar2()">
					<input name="cuentact_" type="hidden" value="<?php echo $_POST['cuentact_'] ?>">&nbsp;<img src="imagenes/find02.png" style="width:20px;" onClick="despliegamodal2('visible',1);" title="Buscar cuenta" class="icobut" />

				</td>
				<td><input type="text" name="ncuentact" style="width:100%;" value="<?php echo $_POST['ncuentact'] ?>" readonly></td>
				<td class="saludo1">Fecha:</td>
				<td>
					<input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias"><input id="fc_1198971545" title="DD/MM/YYYY" name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)"><a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
				</td>
				<td class="saludo1">Depreciar hasta: </td>
				<td>
					<input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias"><input id="fc_1198971546" title="DD/MM/YYYY" name="fecha2" type="text" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)"><a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
				</td>

				<td>
					<input name="vigdep" type="hidden" id="vigdep" value="<?php echo $_POST['vigdep'] ?>" size="4" maxlength="4" readonly>
					<input name="oculto" type="hidden" value="1">
					<input name="listar" type="hidden" value="1">
				</td>
				<td>
					<input type="button" name="buscar" value="Buscar" onClick="buscaract()">
				</td>
			</tr>
		</table>
		<div class="subpantalla" style="height:66.5%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<thead>
					<tr>
						<td class="titulos" colspan="12">Listado de Activos - Depreciaci&oacute;n Inicial</td>
					</tr>
					<tr>
						<td class="titulos2">
							<center>No</center>
						</td>
						<td class="titulos2">
							<center>Placa</center>
						</td>
						<td class="titulos2">
							<center>Fecha Activacion</center>
						</td>
						<td class="titulos2">
							<center>Nombre</center>
						</td>
						<td class="titulos2">
							<center>Valor</center>
						</td>
						<td class="titulos2">
							<center>Meses de depreciacion total</center>
						</td>
						<td class="titulos2">
							<center>Valor de depreciacion mes</center>
						</td>
						<td class="titulos2">
							<center>Meses de depreciacion a la fecha indicada</center>
						</td>
						<td class="titulos2">
							<center>Valor depreciacion a la fecha indicada</center>
						</td>
						<td class="titulos2">
							<center>Saldo</center>
						</td>
					</tr>
				</thead>
				<?php
				if ($_POST['listar'] == '2') {
					echo "<div class='loading' id='divcarga'><span>Cargando...</span></div>";
					$sqlr = "SELECT * FROM acticrearact_det WHERE acticrearact_det.estado='S' ORDER BY acticrearact_det.placa";
					$resp = mysqli_query($linkbd, $sqlr);
					$con = 1;
					$co = "zebra1";
					$co2 = 'zebra2';
					//$cuentas[]=array();
					$x = 0;
					$result = 0;
					while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_assoc($resp) : null) {
						$nivel1 = '';
						$nivel2 = '';
						$codplaca = '';
						/*$cuentas[$row[9]][0]=$row[9];
					$cuentas[$row[9]][1]+=$row[21];	
					$cuentas[$row[9]][2]=$row[14];*/
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
						$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
						$mesesdic = diferenciamesesfechas($row["fechacom"], $fechaf);
						$valoract = $row["valor"];
						$codplaca = substr($row["placa"], 0, 1);
						$nivel1 = substr($row["placa"], 1, 2);
						$nivel2 = substr($row["placa"], 3, 3);
						if ($row["bloque"] == '1') {
							$sqlr1 = "SELECT * FROM actipo WHERE codigo='$nivel2' AND niveluno='$nivel1' AND niveldos='$codplaca'";
							$res1 = mysqli_query($linkbd, $sqlr1);
							$row1 = $res1 instanceof \mysqli_result ? mysqli_fetch_assoc($res1) : null;
							$mesesdeptot = $row1["deprecia"];
						} else {
							$mesesdeptot = $row["nummesesdep"];
						}


						if ($mesesdeptot > 0) {
							$valordepm = $valoract / $mesesdeptot;
						} else {
							$valordepm = 0;
						}


						if ($mesesdeptot > $mesesdic) {
							$valordic = round($valordepm * $mesesdic, 2);
						} else if ($mesesdeptot < $mesesdic) {
							$valordic = round($valordepm * $mesesdeptot, 2);
						} else {
							$valordic = 0;
						}

						$saldo = $valoract - $valordic;
						if ($saldo < '0') {
							$saldo = 0;
						}
						//arreglo
						$sqlrConsultar = "SELECT numerotipo FROM comprobante_det WHERE numacti='" . $row['placa'] . "' AND tipo_comp='22'";
						$resConsultar = mysqli_query($linkbd, $sqlrConsultar);
						$rowConsultar = $resConsultar instanceof \mysqli_result ? mysqli_fetch_assoc($resConsultar) : null;
						if ($rowConsultar['numerotipo'] != '') {
							$result += 1;
						} else {
							$_POST['dplaca'][$x] = $row["placa"];
							$_POST['dfecact'][$x] = $row["fechacom"];
							$_POST['dnombre'][$x] = $row["nombre"];
							$_POST['dvalact'][$x] = $valoract;       		//valor activo
							$_POST['dmesesdept'][$x] = $mesesdeptot;		//Meses de depreciacion total 
							$_POST['dvalordepm'][$x] = $valordepm;         	//Valor de depreciacion mes
							$_POST['dmesesdic'][$x] = $mesesdic;	 		//Meses de depreciacion a diciembre 2017
							$_POST['dvalordic'][$x] = $valordic;		 	//Valor depreciacion a 31 de diciembre 2017 
							$_POST['dsaldo'][$x] = $saldo;		 			//Saldo	 		 
							//fin arreglo
							echo "<tbody> <tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
							<td style='width:3%'>$con</td>
							<td style='width:4%'>
								<input name='dplaca[]' value='" . $_POST['dplaca'][$x] . "' type='text' style='width:100%' class='inpnovisibles' readonly>
							</td>
							<td style='width:5%'>
								<input name='dfecact[]' value='" . cambiar_fecha($_POST['dfecact'][$x]) . "' type='text' style='width:100%' class='inpnovisibles' readonly>
							</td>
							<td style='width:18%'>
								<input name='dnombre[]' value='" . $_POST['dnombre'][$x] . "' type='text' style='width:100%' class='inpnovisibles' readonly>
							</td>
							<td style='width:6%'>
								<input name='dvalact[]' value='" . number_format((float) ($_POST['dvalact'][$x] ?? 0), 2, ',', '.') . "' type='text' style='width:100%; text-align:right;' class='inpnovisibles' readonly>
							</td>
							<td style='width:4%'>
								<input name='dmesesdept[]' value='" . $_POST['dmesesdept'][$x] . "' type='text' style='width:100%; text-align:right;' class='inpnovisibles' readonly>
							</td>
							<td style='width:4%'>
								<input name='dvalordepm[]' value='" . number_format((float) ($_POST['dvalordepm'][$x] ?? 0), 2, ',', '.') . "' type='text' style='width:100%; text-align:right;' class='inpnovisibles' readonly>
							</td>
							<td style='width:4%'>
								<input name='dmesesdic[]' value='" . $_POST['dmesesdic'][$x] . "' type='text' style='width:100%; text-align:right;' class='inpnovisibles' readonly>
							</td>
							<td style='width:3%'>
								<input name='dvalordic[]' value='" . number_format((float) ($_POST['dvalordic'][$x] ?? 0), 2, ',', '.') . "' type='text' style='width:100%; text-align:center;' class='inpnovisibles' readonly>
							</td>
							<td style='width:6%'>
								<input name='dsaldo[]' value='" . number_format((float) ($_POST['dsaldo'][$x] ?? 0), 2, ',', '.') . "' type='text' style='width:100%; text-align:center;' class='inpnovisibles' readonly>
								<input name='dcc[]' type='hidden' value='" . $row['cc'] . "'>
								<input name='dnumacti[]' type='hidden' value='" . $row['codigo'] . "'>
							</td>
						</tr></tbody>";
							$con += 1;
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
							$x++;
						}
					}
					echo "<script>document.getElementById('divcarga').style.display='none';</script>";
					if ($result > 0) {
						echo "<script>despliegamodalm('visible','2','Hay activos que ya estan depreciados, no se incluiran en esta depreciacion inicial.');</script>";
					}
				}
				?>
			</table>
			<?php
			//echo $_POST[oculto];
			$cuentanp = [];
			if ($_POST['oculto'] == 2) {
				$srl = "SELECT nit FROM configbasica";
				$rs = mysqli_query($linkbd, $srl);
				$ro = $rs instanceof \mysqli_result ? mysqli_fetch_row($rs) : null;
				$tercero = substr($ro[0], 0, 9);
				/*$srl="SELECT max(numerotipo) FROM comprobante_cab WHERE tipo_comp='100'";
				$rs=mysql_query($srl,$linkbd);
				$ro=mysql_fetch_row($rs);*/
				$cod = $_POST['codigo'];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaG = "$fecha[3]-$fecha[2]-$fecha[1]";
				$bloq = bloqueos($_SESSION['cedulausu'], $fechaG);

				if ($bloq >= 1) {

					$vigenciaG = $fecha[3];
					$consec = $_POST['codigo'];
					$sqlValidacion = "SELECT fecha FROM acti_deprecia_inicial WHERE codigo = $consec-1";
					$resValidacion = mysqli_query($linkbd, $sqlValidacion);
					$rowValidacion = $resValidacion instanceof \mysqli_result ? mysqli_fetch_row($resValidacion) : null;

					if ($rowValidacion[0] == '') {
						$rowValidacion[0] = $fechaG;
					}

					if ($fechaG >= $rowValidacion[0]) {

						$sqlr = "INSERT INTO acti_deprecia_inicial (codigo,fecha,nombre,vigencia,estado) VALUES ('" . $_POST['codigo'] . "', '$fechaG', 'DEPRECIACION INICIAL', '" . $vigenciaG . "', 'S')";
						//echo $sqlr;
						mysqli_query($linkbd, $sqlr);
						$sqlrt = "INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito, total_credito,diferencia,estado) VALUES ('$cod','22','$fechaG','DEPRECICION INICIAL ',0,0,0,0,'1') ON DUPLICATE KEY UPDATE numerotipo='$cod',tipo_comp='100'";
						mysqli_query($linkbd, $sqlrt);
						$sqlrdl = "DELETE FROM comprobante_det WHERE tipo_comp='22' AND numerotipo='$cod'";
						mysqli_query($linkbd, $sqlrdl);
						for ($x = 0; $x < count((array) $_POST['dplaca']); $x++) {
							$tipo = substr($_POST['dplaca'][$x], 0, 6);
							$sqlr = "SELECT * FROM acti_depreciacionactivos_det WHERE tipo='$tipo'";
							$res = mysqli_query($linkbd, $sqlr);
							$row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null;
							if ($row["cuenta_debito"] != '') {
								$sqlr3 = "INSERT INTO acti_deprecia_inicial_det (codigo, placa,nombre, fechact, valor, mesesdeptot, valdepmes, mesesdepdic, valdepdic,saldo, estado) VALUES ('" . $_POST['codigo'] . "', '" . $_POST['dplaca'][$x] . "','" . $_POST['dnombre'][$x] . "', '" . cambiar_fecha($_POST['dfecact'][$x]) . "', '" . $_POST['dvalact'][$x] . "','" . $_POST['dmesesdept'][$x] . "', '" . $_POST['dvalordepm'][$x] . "', '" . $_POST['dmesesdic'][$x] . "', " . $_POST['dvalordic'][$x] . "," . $_POST['dsaldo'][$x] . ",'S')";
								mysqli_query($linkbd, $sqlr3);
								$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito, estado, vigencia,tipo_comp,numerotipo,numacti) values ('22 $cod','" . $_POST['cuentact'] . "','$tercero','" . $_POST['dcc'][$x] . "' , '" . $_POST['dplaca'][$x] . $_POST['dnombre'][$x] . "','','" . $_POST['dvalordic'][$x] . "','0','1','$vigenciaG','22','$cod','" . $_POST['dplaca'][$x] . "')";
								mysqli_query($linkbd, $sqlr);
								$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito, estado, vigencia,tipo_comp,numerotipo,numacti) values ('22 $cod','" . $row['cuenta_credito'] . "','$tercero','" . $_POST['dcc'][$x] . "' , '" . $_POST['dplaca'][$x] . "-" . $_POST['dnombre'][$x] . "','','0','" . $_POST['dvalordic'][$x] . "','1','$vigenciaG','22','$cod','" . $_POST['dplaca'][$x] . "')";
								mysqli_query($linkbd, $sqlr);
							} else {
								$cuentanp[] = $_POST['dplaca'][$x];
							}
							if (count($cuentanp) == '0') {
								echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado con Exito <img src='imagenes\confirm.png'></center></td></tr></table>";
								echo "<script>funcionmensaje();</script>";
							}
						}
						echo "<script>document.form2.oculto.value='';</script>";
					} else {
						echo "<script>despliegamodalm('visible', '2', 'Fecha de actual documento inferior a la del anterior documento');</script>";
					}
				} else {
					echo "<script>despliegamodalm('visible', '2', 'Fecha bloqueada');</script>";
				}
			}
			for ($d = 0; $d < count($cuentanp); $d++) {
				echo "<div class='saludo1'>No Parametrizada: $cuentanp[$d]</div>";
			}
			?>
		</div>
		<?php
		if (count($cuentanp) != '0') {
			echo "<div class='saludo1'>Se almaceno con exito, pero tiene activos sin parametrizar</div>";
		}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>