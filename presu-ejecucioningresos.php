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
error_reporting(0);
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "contra-productos-ventana.php";
			}
		}

		function despliegamodal2(_valor, _nomcu) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuentasgral-ventana03.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=" + _nomcu + "&nobjeto=000";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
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
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.elimina.value = variable;
					//eli=document.getElementById(elimina);
					vvend = document.getElementById('elimina');
					//eli.value=elimina;
					vvend.value = variable;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}

		function pdf() {
			document.form2.action = "presu-ejecucioningresospdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "presu-ejecucioningresosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validar() {
			document.getElementById('oculto').value = '3';
			document.form2.submit();
		}
		var expanded = false;

		function showCheckboxes() {
			var checkboxes = document.getElementById("checkboxes");
			if (!expanded) {
				checkboxes.style.display = "block";
				expanded = true;
			} else {
				checkboxes.style.display = "none";
				expanded = false;
			}
		}
		var expanded1 = false;

		function showCheckboxes1() {
			var checkboxes1 = document.getElementById("checkboxes1");
			if (!expanded1) {
				checkboxes1.style.display = "block";
				expanded1 = true;
			} else {
				checkboxes1.style.display = "none";
				expanded1 = false;
			}
		}

		function direccionaCuentaGastos(row) {
			var cell = row.getElementsByTagName("td")[0];
			var id = cell.innerHTML;
			var fechai = document.form2.fecha.value;
			var fechaf = document.form2.fecha2.value;
			window.open("presu-auxiliarcuentaingresos.php?cod=" + id + "&fechai=" + fechai + "&fechaf=" + fechaf);

		}
	</script>

	<style type="text/css">
		.multiselect {
			width: 200px;
		}

		.selectBox {
			position: relative;

		}

		.selectBox select {
			width: 100%;
			font-weight: bold;
		}

		.overSelect {
			position: absolute;
			left: 0;
			right: 0;
			top: 0;
			bottom: 0;

		}

		#checkboxes {
			display: none;
			border: 1px #dadada solid;
			position: absolute;
			width: 13%;
			overflow-y: scroll;
			z-index: 999999999;
		}

		#checkboxes1 {
			display: none;
			border: 1px #dadada solid;
			position: absolute;
			width: 13%;
			overflow-y: scroll;
			z-index: 9999;
		}

		#checkboxes label,
		#checkboxes1 label {
			display: block;
			background: #ECEFF1;
			border-bottom: 1px solid #CFD8DC;
			font-size: 10px;
		}

		#checkboxes label:last-child,
		#checkboxes1 label:last-child {
			display: block;
			background: #ECEFF1;
			border-bottom: none;
		}

		#checkboxes label:hover,
		#checkboxes1 label:hover {
			background-color: #02aa71;
			cursor: pointer;
		}
	</style>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('descargartxt.php?id=<?php echo $informes[$_POST['reporte']] . '.txt'; ?>&dire=archivos','_blank')" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Exportar Contraloría</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M288 248v28c0 6.6-5.4 12-12 12H108c-6.6 0-12-5.4-12-12v-28c0-6.6 5.4-12 12-12h168c6.6 0 12 5.4 12 12zm-12 72H108c-6.6 0-12 5.4-12 12v28c0 6.6 5.4 12 12 12h168c6.6 0 12-5.4 12-12v-28c0-6.6-5.4-12-12-12zm108-188.1V464c0 26.5-21.5 48-48 48H48c-26.5 0-48-21.5-48-48V48C0 21.5 21.5 0 48 0h204.1C264.8 0 277 5.1 286 14.1L369.9 98c9 8.9 14.1 21.2 14.1 33.9zm-128-80V128h76.1L256 51.9zM336 464V176H232c-13.3 0-24-10.7-24-24V48H48v416h288z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('archivos/FORMATO_6_Ejecucion_Presupuestal_de_Ingresos.csv','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar SIA</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-ejecucionpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="presu-ejecucioningresos.php">
		<input type="hidden" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia']; ?>">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				/* $linkbd=conectar_bd();
			  $sqlr="select *from pptocuentaspptoinicial where cuenta=$_POST[cuenta] and vigencia=". $vigusu;
			  $res=mysql_query($sqlr,$linkbd);
			  $row=mysql_fetch_row($res);
			  $_POST[valor]=$row[5];		  
			  $_POST[valor2]=$row[5];	*/
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		?>
		<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
			<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
		</div>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="12">.: Ejecucion Ingresos</td>
				<td width="7%" class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="12%" class="saludo1">Fecha Inicial:</td>
				<td width="12%"><input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="8" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px;" align="absmiddle" border="0"></a> </td>
				<td width="12%" class="saludo1">Fecha Final: </td>
				<td width="12%"><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="8" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px;" align="absmiddle" border="0"></a>
				</td>
				<td style="width:5%" class="saludo1">Unidad(es): </td>
				<td style="width:10%">
					<div class="multiselect">
						<div class="selectBox" onclick="showCheckboxes()">
							<select>
								<option id="texto">Selecciona...</option>
							</select>
							<div class="overSelect"></div>
						</div>
						<div id="checkboxes">
							<?php
							$sql = "Select * from pptouniejecu  WHERE estado='S' order by id_cc";
							$query = mysqli_query($linkbd, $sql);

							while ($row = $query instanceof \mysqli_result ? mysqli_fetch_array($query) : null) {
								echo "<label for='" . $row[0] . "'>";
								echo "<input type='checkbox' class='" . $row[0] . "' id='$row[0]' name='unidad'/>$row[0] - $row[1]";
								echo "</label>";
							}
							?>
						</div>
					</div>
					<input type="hidden" name="filtros" id="filtros" value="">
				</td>
				<td style="width:5%" class="saludo1">Orden: </td>
				<td style="width:7%">
					<select name="orden" id="orden" style="width: 100%">
						<option value="">Seleccione ....</option>
						<option value="ASC" <?php if ($_POST['orden'] == "ASC") {
												echo "selected";
											} ?>>Ascendente</option>
						<option value="DESC" <?php if ($_POST['orden'] == "DESC") {
													echo "selected";
												} ?>>Descendente</option>
					</select>
				</td>
				<td style="width:5%" class="saludo1">Fuente: </td>
				<td style="width:30%">
					<select name="ffunc" id="ffunc" style="width: 100%">
						<option value="">Seleccione ....</option>
						<?php
						$sql = "SELECT codigo,nombre FROM pptofutfuentefunc UNION SELECT codigo,nombre FROM pptofutfuenteinv ORDER BY CAST(codigo AS SIGNED) ASC";
						$result = mysqli_query($linkbd, $sql);
						while ($row = $result instanceof \mysqli_result ? mysqli_fetch_row($result) : null) {
							echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
						}
						?>
					</select>
				</td>

				<td width="5%">
					<input type="button" name="generar" value="Generar" onClick="validar()">
					<input type="hidden" value="<?php echo $_POST['oculto']; ?>" name="oculto" id="oculto">
				</td>
				<td width="33%"></td>
			</tr>
			<tr>
				<td class="saludo1">Cuenta Inicial:</td>
				<td><input type="text" id="cuenta1" name="cuenta1" size="8" onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta1'] ?>" onClick="document.getElementById('cuenta1').focus();document.getElementById('cuenta1').select();"><a href="#" onClick="mypop=window.open('cuentasppto-ventanac1.php?ti=1&c=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>
				<td class="saludo1">Cuenta Final:</td>
				<td><input type="text" id="cuenta2" name="cuenta2" size="8" onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta2'] ?>" onClick="document.getElementById('cuenta2').focus();document.getElementById('cuenta2').select();"><a href="#" onClick="mypop=window.open('cuentasppto-ventanac1.php?ti=1&c=2','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>
				<td style="width:5%" class="saludo1">Clasificacion: </td>
				<td style="width:10%">
					<div class="multiselect">
						<div class="selectBox" onclick="showCheckboxes1()">
							<select>
								<option id="texto1">Selecciona...</option>
							</select>
							<div class="overSelect"></div>
						</div>
						<div id="checkboxes1">
							<?php
							$contenido = "";
							$sql = "Select * from dominios where nombre_dominio like 'CLASIFICACION_RUBROS' and TIPO='I' $contenido order by descripcion_dominio ASC";

							$query = mysqli_query($linkbd, $sql);
							$i = 10;
							while ($row = $query instanceof \mysqli_result ? mysqli_fetch_array($query) : null) {
								echo "<label for='" . $i . "' style='color:#BDBDBD'>";
								echo "<input type='checkbox' class='" . $i . "' name='clasifica' id='" . $i . "' disabled/>$i - " . strtoupper($row[2]) . " ";
								echo "</label>";
								$i++;
							}
							?>
						</div>
						<input type="hidden" name="filtrosclases" id="filtrosclases" value="">
					</div>
				</td>
				<td style="width=5%" class="saludo1">Sector: </td>
				<td style="width=7%">
					<select name="sectores" id="sectores">
						<option value="">Seleccione ....</option>
						<?php
						$sqlr = "Select * from presusectores order by sector ASC";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = $row[0];
							echo "<option value=$row[0] ";
							if (0 == strcmp($i, $_POST['sectores'])) {
								echo "SELECTED";
							}
							echo " >" . $row[0] . "</option>";
						}
						?>
					</select>
				</td>
				<td style="width:5%" class="saludo1">Regalias: </td>
				<td style="width:30%; border: 1px dashed gray">

					<input type="checkbox" name="regalias" id="regalias" <?php if (isset($_POST['regalias'])) {
																				echo "CHECKED";
																			} ?> />
				</td>
			</tr>
		</table>
		<?php

		if ($_POST['oculto'] == 2) {
			preg_match("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'], $fecha1);
			$fechaf = $fecha1[3] . "-" . $fecha1[2] . "-" . $fecha1[1];
			preg_match("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha2'], $fecha2);
			$fechaf2 = $fecha2[3] . "-" . $fecha2[2] . "-" . $fecha2[1];
			if ($_POST['vereg'] == '1') {
				if ($fecha1[3] == $fecha2[3]) {
					$correcto = 1;
					$sqlv = "SELECT vigencia, vigenciaf FROM pptocuentas WHERE vigencia='$fecha1[3]' AND regalias='S'";
					$resv = mysqli_query($linkbd, $sqlv);
					if (($resv instanceof \mysqli_result ? mysqli_num_rows($resv) : null) != 0) {
						$todos = 1;
					} else {
						$todos = 0;
					}
				} else {
					$correcto = 0;
					echo "<script>despliegamodalm('visible','1','El Presupuesto General SOLO Aplica para Una Vigencia');</script>";
				}
			} elseif ($_POST['vereg'] == '2') {
				if ($fecha1[3] == $fecha2[3]) {
					$correcto = 1;
					$sqlv = "SELECT vigencia, vigenciaf FROM pptocuentas WHERE vigencia='$fecha1[3]' AND regalias='S'";
					//echo $sqlv;
					$resv = mysqli_query($linkbd, $sqlv);
					if (($resv instanceof \mysqli_result ? mysqli_num_rows($resv) : null) != 0) {
						$todos = 1;
					} else {
						$todos = 0;
					}
				} else {
					$numvig = $fecha2[3] - $fecha1[3];
					if (($numvig > 0) && ($numvig < 3)) {
						$vigenciarg = $fecha1[3] . ' - ' . $fecha2[3];
						$sqlv2 = "SELECT * FROM pptocuentas WHERE vigenciarg='$vigenciarg'";
						$resv2 = mysqli_query($linkbd, $sqlv2);
						if (($resv2 instanceof \mysqli_result ? mysqli_num_rows($resv2) : null) != 0) {
							$correcto = 1;
							if ($numvig > 0) {
								$todos = 1;
							} else {
								$sqlv = "SELECT vigencia, vigenciaf FROM pptocuentas WHERE vigencia='$fecha1[3]' AND regalias='S'";
								$resv = mysqli_query($linkbd, $sqlv);
								if (($resv instanceof \mysqli_result ? mysqli_num_rows($resv) : null) != 0) {
									$todos = 1;
								} else {
									$todos = 0;
								}
							}
						} else {
							$correcto = 0;
							echo "<script>despliegamodalm('visible','1','Su Busqueda NO corresponde a una Vigencia del SGR');</script>";
						}
					} else {
						$correcto = 0;
						echo "<script>despliegamodalm('visible','1','La Vigencia para SGR se puede Consultar Maximo por 2 Años');</script>";
					}
				}
			}
		}
		//**** busca cuenta
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
		?>
				<script>
					document.form2.fecha.focus();
					document.form2.fecha.select();
				</script>
			<?php
			} else {
				$_POST['ncuenta'] = "";
			?>
				<script>
					alert("Cuenta Incorrecta");
					document.form2.cuenta.focus();
				</script>
		<?php
			}
		}
		?>
		<table>

		</table>
		<?php
		if ($_POST['oculto'] == 3) {
		?>


			<?php

			//$vigencia=$_SESSION[vigencia];
			$fech1 = explode("/", $_POST['fecha']);
			$fech2 = explode("/", $_POST['fecha2']);
			$f1 = $fech1[2] . "-" . $fech1[1] . "-" . $fech1[0];
			$f2 = $fech2[2] . "-" . $fech2[1] . "-" . $fech2[0];
			$_POST['vigencia'] = $fech1[2];
			$cuentaInicial = '';
			$cuentaFinal = '';
			$iter = "zebra1";
			$iter2 = "zebra2";
			if (isset($_POST['cuenta1'])) {
				if (!empty($_POST['cuenta1']))
					$cuentaInicial = $_POST['cuenta1'];
			}
			if (isset($_POST['cuenta2'])) {
				if (!empty($_POST['cuenta2']))
					$cuentaFinal = $_POST['cuenta2'];
			}
			$cuentaPadre = [];
			$vectorDif = [];
			cuentasAux();
			$namearch2 = "archivos/" . $informes[$_POST['reporte']] . ".txt";
			$Descriptor2 = fopen($namearch2, "w+");
			if (!empty($_POST['regalias'])) {
				echo "<div class='subpantallac5' style='height:60%; width:99.6%; margin-top:0px; overflow-x:scroll' id='divdet'>
				<table class='inicio' align='center' id='valores' >
					<tr class='titulos'>
				<td colspan='15'>.: Ejecucion Cuentas</td>
			</tr>
			<tr class='titulos2'>
				<td id='col1' >Cuenta</td>
				<td id='col2' >Nombre</td>
				<td id='col2' >Fuente</td>
				<td id='col3' >Disponibilidad Inicial</td>
				<td id='col3' >Presupuesto Inicial</td>
				<td id='col4' >Adicion</td>
				<td id='col5' >Reduccion</td>
				<td id='col6' >Presupuesto Definitivo</td>
				<td id='col7' >Superavit Fiscal</td>
				<td id='col8' >Recaudos Anteriores</td>
				<td id='col9' >Recaudos de Consulta</td>
				<td id='col10' >Total Recaudos</td>
				<td id='col11' >Saldo por Recaudar</td>
				<td id='col12' >% En Ejecucion</td>
			</tr>
				<tbody>";
			} else {
				echo "<div class='subpantallac5' style='height:50%; width:99.6%; margin-top:0px; overflow-x:scroll' id='divdet'>
				<table class='inicio' align='center' id='valores' >
					<tr class='titulos'>
				<td colspan='15'>.: Ejecucion Cuentas</td>
			</tr>
			<tr class='titulos2'>
				<td id='col1' >Cuenta</td>
				<td id='col2' >Nombre</td>
				<td id='col2' >Fuente</td>
				<td id='col3' >Presupuesto Inicial</td>
				<td id='col4' >Adicion</td>
				<td id='col5' >Reduccion</td>
				<td id='col6' >Presupuesto Definitivo</td>
				<td id='col7' >Superavit Fiscal</td>
				<td id='col8' >Recaudos Anteriores</td>
				<td id='col9' >Recaudos de Consulta</td>
				<td id='col10' >Total Recaudos</td>
				<td id='col11' >Saldo por Recaudar</td>
				<td id='col12' >% En Ejecucion</td>
			</tr>
				<tbody>";
			}


			$elimina = "DELETE FROM pptoejecucionpresu_ingresos";
			mysqli_query($linkbd, $elimina);

			for ($i = 0; $i < sizeof($cuentaPadre); $i++) {
				buscaCuentasHijo($cuentaPadre[$i]);
			}

			$sqlRep = "SELECT * FROM meci_reportepersonalizado WHERE sist_cod='90' ORDER BY id_reporte";
			$resRep = mysqli_query($linkbd, $sqlRep);
			$rowRep = $resRep instanceof \mysqli_result ? mysqli_fetch_row($resRep) : null;
			$sqlReporte = $rowRep[5];

			$namearch = "archivos/FORMATO_6_Ejecucion_Presupuestal_de_Ingresos.csv";
			$Descriptor1 = fopen($namearch, "w+");
			$totPresuInicial = 0;
			$totDispobilidad = 0;
			$totAdiciones = 0;
			$totReducciones = 0;
			$totPresuDefinitivo = 0;
			$totIngresos_ant = 0;
			$totIngresos_mes = 0;
			$totIngresos_tot = 0;
			$totSaldo = 0;
			$totPorcentaje = 0;
			$totSuperavit = 0;
			foreach ($cuentas as $key => $value) {
				$numeroCuenta = $cuentas[$key]['numCuenta'];
				$nombreCuenta = $cuentas[$key]['nomCuenta'];
				$fuenteCuenta = $cuentas[$key]['fuenCuenta'];
				$presupuestoInicial = $cuentas[$key]['presuInicial'];
				$disponibilidad = $cuentas[$key]['disponibilidad'];
				$adicion = $cuentas[$key]['adicion'];
				$reduccion = $cuentas[$key]['reduccion'];
				$presupuestoDefinitivo = $cuentas[$key]['presuDefinitivo'];
				$ingresos_ant = $cuentas[$key]['ingreso_ant'];
				$ingresos_mes = $cuentas[$key]['ingreso_mes'];
				$ingresos_tot = $cuentas[$key]['ingreso_tot'];
				$superavit = $cuentas[$key]['superavit'];
				$saldo_ing = $cuentas[$key]['saldo_ing'];
				$porcentaje = $cuentas[$key]['porcentaje'];
				$tipo = $cuentas[$key]['tipo'];
				$tasa = $cuentas[$key]['tasa'];
				$saldo = 0;
				$style = '';
				if ($saldo < 0) {
					$style = 'background: yellow';
				}
				fputs($Descriptor2, "D\t" . $numeroCuenta . "\t" . $_POST['periodo'] . "\t" . $vigusu . "\tPROGRAMACIONDEINGRESOS\r\n");
				$nombreCuentaff = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $nombreCuenta);
				if (!empty($numeroCuenta)) //----bloque nuevo 17/01/2016
				{
					if ($tipo == 'Auxiliar' || $tipo == 'auxiliar') {
						$totPresuInicial += $cuentas[$key]['presuInicial'];
						$totDispobilidad += $cuentas[$key]['disponibilidad'];
						$totAdiciones += $cuentas[$key]['adicion'];
						$totReducciones += $cuentas[$key]['reduccion'];
						$totPresuDefinitivo += $cuentas[$key]['presuDefinitivo'];
						$totIngresos_ant += $cuentas[$key]['ingreso_ant'];
						$totIngresos_mes += $cuentas[$key]['ingreso_mes'];
						$totIngresos_tot += $cuentas[$key]['ingreso_tot'];
						$totSuperavit += $cuentas[$key]['superavit'];
						$totSaldo += $cuentas[$key]['saldo_ing'];
						$totPorcentaje += $cuentas[$key]['porcentaje'];
						echo "<tr style='font-size:9px; text-rendering: optimizeLegibility;$style' class='$iter' ondblclick='direccionaCuentaGastos(this)'>";
						if (!empty($_POST['regalias'])) {
							echo "
							<td id='1' style='width: 5%'>$numeroCuenta</td>
							<td id='2' style='width: 15%'>$nombreCuentaff</td>
							<td id='2' style='width: 15%'>$fuenteCuenta</td>
							<td id='3' style='width: 5.5%'>" . number_format((float) ($disponibilidad ?? 0), 2, ",", ".") . "</td>
							<td id='3' style='width: 5.5%'>" . number_format((float) ($presupuestoInicial ?? 0), 2, ",", ".") . "</td>
							<td id='4' style='width: 4.5%'>" . number_format((float) ($adicion ?? 0), 2, ",", ".") . "</td>
							<td id='5' style='width: 4.5%'>" . number_format((float) ($reduccion ?? 0), 2, ",", ".") . "</td>
							<td id='6' style='width: 5%'>" . number_format((float) ($presupuestoDefinitivo ?? 0), 2, ",", ".") . "</td>
							<td id='7' style='width: 4.5%'>" . number_format((float) ($superavit ?? 0), 2, ",", ".") . "</td>
							<td id='8' style='width: 4.5%'>" . number_format((float) ($ingresos_ant ?? 0), 2, ",", ".") . "</td>
							<td id='9' style='width: 4.5%'>" . number_format((float) ($ingresos_mes ?? 0), 2, ",", ".") . "</td>
							<td id='10' style='width: 4.5%'>" . number_format((float) ($ingresos_tot ?? 0), 2, ",", ".") . "</td>
							<td id='11' style='width: 4.5%'>" . number_format((float) ($saldo_ing ?? 0), 2, ",", ".") . "</td>
							<td id='12' style='width: 4.5%'>" . $porcentaje . "%</td>";
						} else {
							echo "
							<td id='1' style='width: 5%'>$numeroCuenta</td>
							<td id='2' style='width: 15%'>$nombreCuentaff</td>
							<td id='2' style='width: 15%'>$fuenteCuenta</td>
							<td id='3' style='width: 5.5%'>" . number_format((float) ($presupuestoInicial ?? 0), 2, ",", ".") . "</td>
							<td id='4' style='width: 4.5%'>" . number_format((float) ($adicion ?? 0), 2, ",", ".") . "</td>
							<td id='5' style='width: 4.5%'>" . number_format((float) ($reduccion ?? 0), 2, ",", ".") . "</td>
							<td id='6' style='width: 5%'>" . number_format((float) ($presupuestoDefinitivo ?? 0), 2, ",", ".") . "</td>
							<td id='7' style='width: 4.5%'>" . number_format((float) ($superavit ?? 0), 2, ",", ".") . "</td>
							<td id='8' style='width: 4.5%'>" . number_format((float) ($ingresos_ant ?? 0), 2, ",", ".") . "</td>
							<td id='9' style='width: 4.5%'>" . number_format((float) ($ingresos_mes ?? 0), 2, ",", ".") . "</td>
							<td id='10' style='width: 4.5%'>" . number_format((float) ($ingresos_tot ?? 0), 2, ",", ".") . "</td>
							<td id='11' style='width: 4.5%'>" . number_format((float) ($saldo_ing ?? 0), 2, ",", ".") . "</td>
							<td id='12' style='width: 4.5%'>" . $porcentaje . "%</td>";
						}
						echo "</tr>";
					} else {
						echo "<tr style='font-weight:bold; font-size:9px; text-rendering: optimizeLegibility' class='$iter'>";
						if (!empty($_POST['regalias'])) {
							echo "
							<td id='1' style='width: 5%'>$numeroCuenta</td>
							<td id='2' style='width: 15%'>$nombreCuentaff</td>
							<td id='2' style='width: 15%'>$fuenteCuenta</td>
							<td id='3' style='width: 5.5%'>" . number_format((float) ($disponibilidad ?? 0), 2, ",", ".") . "</td>
							<td id='3' style='width: 5.5%'>" . number_format((float) ($presupuestoInicial ?? 0), 2, ",", ".") . "</td>
							<td id='4' style='width: 4.5%'>" . number_format((float) ($adicion ?? 0), 2, ",", ".") . "</td>
							<td id='5' style='width: 4.5%'>" . number_format((float) ($reduccion ?? 0), 2, ",", ".") . "</td>
							<td id='6' style='width: 5%'>" . number_format((float) ($presupuestoDefinitivo ?? 0), 2, ",", ".") . "</td>
							<td id='7' style='width: 4.5%'>" . number_format((float) ($superavit ?? 0), 2, ",", ".") . "</td>
							<td id='8' style='width: 4.5%'>" . number_format((float) ($ingresos_ant ?? 0), 2, ",", ".") . "</td>
							<td id='9' style='width: 4.5%'>" . number_format((float) ($ingresos_mes ?? 0), 2, ",", ".") . "</td>
							<td id='10' style='width: 4.5%'>" . number_format((float) ($ingresos_tot ?? 0), 2, ",", ".") . "</td>
							<td id='11' style='width: 4.5%'>" . number_format((float) ($saldo_ing ?? 0), 2, ",", ".") . "</td>
							<td id='12' style='width: 4.5%'>" . ROUND(($ingresos_tot / $presupuestoDefinitivo) * 100, 2) . "%</td>";
						} else {
							echo "
							<td id='1' style='width: 5%'>$numeroCuenta</td>
							<td id='2' style='width: 15%'>$nombreCuentaff</td>
							<td id='2' style='width: 15%'>$fuenteCuenta</td>
							<td id='3' style='width: 5.5%'>" . number_format((float) ($presupuestoInicial ?? 0), 2, ",", ".") . "</td>
							<td id='4' style='width: 4.5%'>" . number_format((float) ($adicion ?? 0), 2, ",", ".") . "</td>
							<td id='5' style='width: 4.5%'>" . number_format((float) ($reduccion ?? 0), 2, ",", ".") . "</td>
							<td id='6' style='width: 5%'>" . number_format((float) ($presupuestoDefinitivo ?? 0), 2, ",", ".") . "</td>
							<td id='7' style='width: 4.5%'>" . number_format((float) ($superavit ?? 0), 2, ",", ".") . "</td>
							<td id='8' style='width: 4.5%'>" . number_format((float) ($ingresos_ant ?? 0), 2, ",", ".") . "</td>
							<td id='9' style='width: 4.5%'>" . number_format((float) ($ingresos_mes ?? 0), 2, ",", ".") . "</td>
							<td id='10' style='width: 4.5%'>" . number_format((float) ($ingresos_tot ?? 0), 2, ",", ".") . "</td>
							<td id='11' style='width: 4.5%'>" . number_format((float) ($saldo_ing ?? 0), 2, ",", ".") . "</td>
							<td id='12' style='width: 4.5%'>" . ROUND(($ingresos_tot / $presupuestoDefinitivo) * 100, 2) . "%</td>";
						}
						echo "</tr>";
					}
					fputs($Descriptor2, "D\t" . $numeroCuenta . "\t" . $nombreCuenta . "\t" . $fuenteCuenta . "\t" . number_format((float) ($presupuestoInicial ?? 0), 2, ",", ".") . "\t" . number_format((float) ($adicion ?? 0), 2, ",", ".") . "\t" . number_format((float) ($reduccion ?? 0), 2, ",", ".") . "\t" . number_format((float) ($presupuestoDefinitivo ?? 0), 2, ",", ".") . "\t" . number_format((float) ($superavit ?? 0), 2, ",", ".") . "\t" . number_format((float) ($ingresos_ant ?? 0), 2, ",", ".") . "\t" . number_format((float) ($ingresos_mes ?? 0), 2, ",", ".") . "\t" . number_format((float) ($ingresos_tot ?? 0), 2, ",", ".") . "\t" . number_format((float) ($saldo_ing ?? 0), 2, ",", ".") . "\t" . ROUND(($ingresos_tot / $presupuestoDefinitivo) * 100, 2) . "\r\n");
					$inserta = "INSERT INTO pptoejecucionpresu_ingresos(cuenta,pptoinicial,adicion,reduccion,pptodefinitivo,supavit,rec_ant, rec_consul,rec_tot,saldo,porc_ejec,unidad,vigencia,nombre) VALUES ('$numeroCuenta',$presupuestoInicial,$adicion,$reduccion, $presupuestoDefinitivo, $superavit,$ingresos_ant,$ingresos_mes,$ingresos_tot,$saldo_ing," . ROUND(($ingresos_tot / $presupuestoDefinitivo) * 100, 2) . ",'central', '$_POST[vigencia]','$nombreCuentaff')";
					mysqli_query($linkbd, $inserta);

					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}  //----bloque nuevo 17/01/2016

				echo "<input type='hidden' name='codcuenta[]' id='codcuenta[]' value='" . $numeroCuenta . "' />";
				echo "<input type='hidden' name='nomcuenta[]' id='nomcuenta[]' value='" . $nombreCuenta . "' />";
				echo "<input type='hidden' name='fuente[]' id='fuente[]' value='" . $fuenteCuenta . "' />";
				echo "<input type='hidden' name='pdcuenta[]' id='pdcuenta[]' value='" . $disponibilidad . "' />";
				echo "<input type='hidden' name='picuenta[]' id='picuenta[]' value='" . round($presupuestoInicial, 2) . "' />";
				echo "<input type='hidden' name='padcuenta[]' id='padcuenta[]' value='" . round($adicion, 2) . "' />";
				echo "<input type='hidden' name='psvcuenta[]' id='psvcuenta[]' value='" . round($superavit, 2) . "' />";
				echo "<input type='hidden' name='predcuenta[]' id='predcuenta[]' value='" . round($reduccion, 2) . "' />";
				echo "<input type='hidden' name='pdefcuenta[]' id='pdefcuenta[]' value='" . round($presupuestoDefinitivo, 2) . "' />";
				echo "<input type='hidden' name='vantcuenta[]' id='vantcuenta[]' value='" . round($ingresos_ant, 2) . "' />";
				echo "<input type='hidden' name='vmescuenta[]' id='vmescuenta[]' value='" . round($ingresos_mes, 2) . "' />";
				echo "<input type='hidden' name='vtotcuenta[]' id='vtotcuenta[]' value='" . round($ingresos_tot, 2) . "' />";
				echo "<input type='hidden' name='vsalcuenta[]' id='vsalcuenta[]' value='" . round($saldo_ing, 2) . "' />";
				echo "<input type='hidden' name='vporcuenta[]' id='vporcuenta[]' value='" . ROUND(($ingresos_tot / $presupuestoDefinitivo) * 100, 2) . "' />";
				echo "<input type='hidden' name='tcodcuenta[]' id='tcodcuenta[]' value='" . $tipo . "' />";
			}
			$result = mysqli_query($linkbd, $sqlReporte);
			while ($row = $result instanceof \mysqli_result ? mysqli_fetch_assoc($result) : null) {
				fputs($Descriptor1, $row['CodigoRubro'] . "," . $row['DescripcionIngreso'] . "," . $row['AforoInicial'] . "," . $row['Adiciones'] . "," . $row['Reduciones'] . "," . $row['AforoDefinitivo'] . "," . $row['TotalRecaudado'] . "," . $row['SaldoPorRecaudar'] . "," . $row['porcentajeRecaudar'] . "\r\n");
			}
			fclose($Descriptor1);
			echo "</tbody></table>
		</div>";
			echo "<div class='subpantallac5' style='height:20%; width:99.6%; margin-top:0px; overflow-x:hidden' id='divdet'>";
			if (!empty($_POST['regalias'])) {
				echo "<table class='inicio' align='center' id='valores' >
					<tr><td class='saludo1'>Disponibilidad Inicial</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totDispobilidad ?? 0)) . "</td><td class='saludo1'>Presupueso Inicial</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totPresuInicial ?? 0)) . "</td><td class='saludo1'>Adiciones</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totAdiciones ?? 0)) . "</td><td class='saludo1'>Reducciones</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totReducciones ?? 0)) . "</td><td class='saludo1'>Presupuesto Definitivo</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totPresuDefinitivo ?? 0)) . "</td></tr><tr><td class='saludo1'>Superavit</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totSuperavit ?? 0)) . "</td><td class='saludo1'>Recaudo anterior</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totIngresos_ant ?? 0)) . "</td><td class='saludo1'>Recaudo mes</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totIngresos_mes ?? 0)) . "</td><td class='saludo1'>Recaudo total</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totIngresos_tot ?? 0)) . "</td></tr>
					</table>";
			} else {
				echo "<table class='inicio' align='center' id='valores' >
					<tr><td class='saludo1'>Presupueso Inicial</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totPresuInicial ?? 0)) . "</td><td class='saludo1'>Adiciones</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totAdiciones ?? 0)) . "</td><td class='saludo1'>Reducciones</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totReducciones ?? 0)) . "</td><td class='saludo1'>Presupuesto Definitivo</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totPresuDefinitivo ?? 0)) . "</td></tr><tr><td class='saludo1'>Superavit</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totSuperavit ?? 0)) . "</td><td class='saludo1'>Recaudo anterior</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totIngresos_ant ?? 0)) . "</td><td class='saludo1'>Recaudo mes</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totIngresos_mes ?? 0)) . "</td><td class='saludo1'>Recaudo total</td><td style='width: 6%;border-right: 1px solid gray'>$" . number_format((float) ($totIngresos_tot ?? 0)) . "</td></tr>
					</table>";
			}

			echo "</div>";
			?>

		<?php
		}
		function generarUnidad($conector, $tabla, $arreglo)
		{
			$resultado = "$conector ";
			$tiene = false;
			$unidades = "";
			for ($i = 0; $i < count($arreglo); $i++) {
				$unidades .= ($arreglo[$i]) . ",";
			}
			$unidades = substr($unidades, 0, -1);
			$resultado .= "$tabla.unidad IN ($unidades)";
			return $resultado;
		}

		function cuentasAux()
		{
			global $cuentas, $vigencia, $f1, $f2, $cuentaPadre, $cuentaInicial, $cuentaFinal, $vectorDif;
			$linkbd = conectar_bd();
			$orden = 'cuenta';
			$buqueda = " ";
			$vectorBusqueda = explode("-", $_POST['filtros']);
			$vectorBusquedaClases = explode("-", $_POST['filtrosclases']);
			$tieneAntes = false;
			if (sizeof($vectorBusqueda) > 1) {
				if (!$tieneAntes) {
					$buqueda .= generarUnidad("AND", "pptocuentas", $vectorBusqueda);
				} else {
					$buqueda .= generarUnidad("OR", "pptocuentas", $vectorBusqueda);
				}
			}

			$tieneAntes = false;
			$regalias = "AND pptocuentas.regalias='N' ";
			for ($i = 0; $i < sizeof($vectorBusquedaClases); $i++) {
				if ($vectorBusquedaClases[$i] == '11') {
					$regalias = "";
					if (!$tieneAntes)
						$buqueda .= " AND (pptocuentas.clasificacion LIKE '%reservas-ingresos%'";
					else
						$buqueda .= " OR pptocuentas.clasificacion LIKE '%reservas-ingresos%'";
					$tieneAntes = true;
				}
				if ($vectorBusquedaClases[$i] == '10') {
					$regalias = "";
					if (!$tieneAntes)
						$buqueda .= " AND (pptocuentas.clasificacion LIKE '%ingresos%'";
					else
						$buqueda .= " OR pptocuentas.clasificacion LIKE '%ingresos%'";
					$tieneAntes = true;
				}
				if ($vectorBusquedaClases[$i] == '12') {
					$regalias = "";
					if (!$tieneAntes)
						$buqueda .= " AND (pptocuentas.clasificacion LIKE '%sgr-ingresos%'";
					else
						$buqueda .= " OR pptocuentas.clasificacion LIKE '%sgr-ingresos%'";
					$tieneAntes = true;
				}
			}
			if (isset($_POST['regalias'])) {
				if (!empty($_POST['regalias'])) {
					$regalias = "AND pptocuentas.regalias='S' ";
				}
			}
			$pos = stripos($buqueda, "pptocuentas.clasificacion");
			if ($pos != null) {
				$buqueda .= ")";
			}
			$tabla2 = "";
			if (isset($_POST['sectores'])) {
				if (!empty($_POST['sectores'])) {
					$buqueda .= " AND pptocuentas_sectores.cuenta=pptocuentas.cuenta AND pptocuentas_sectores.sector LIKE '%$_POST[sectores]%' AND (pptocuentas_sectores.vigenciai=$vigencia OR pptocuentas_sectores.vigenciaf=$vigencia)";
					$tabla2 = ",pptocuentas_sectores";
				}
			}
			if (isset($_POST['ffunc'])) {
				if (!empty($_POST['ffunc'])) {
					$buqueda .= "AND (pptocuentas.futfuentefunc=$_POST[ffunc] OR pptocuentas.futfuenteinv=$_POST[ffunc]) ";
				}
			}

			if (empty($cuentaInicial) || empty($cuentaFinal)) {
				$sql = "SELECT pptocuentas.cuenta,pptocuentas.nombre,pptocuentas.tipo,pptocuentas.futfuentefunc,pptocuentas.futfuenteinv,SUBSTR(pptocuentas.cuenta,1,1) AS c,pptocuentas.regalias,pptocuentas.vigencia,pptocuentas.vigenciaf FROM pptocuentas,pptocuentas_pos $tabla2 WHERE pptocuentas.estado='S' AND pptocuentas.clasificacion LIKE '%ingresos%' AND pptocuentas_pos.cuentapos = pptocuentas.cuenta AND pptocuentas_pos.tipo LIKE '%ingresos%' $regalias AND (pptocuentas.vigencia=$vigencia OR pptocuentas.vigenciaf=$vigencia) AND pptocuentas_pos.vigencia=$vigencia $buqueda ORDER BY pptocuentas_pos.posicion,pptocuentas_pos.cuentapos";
			} else {
				$sql = "SELECT pptocuentas.cuenta,pptocuentas.nombre,pptocuentas.tipo,pptocuentas.futfuentefunc,pptocuentas.futfuenteinv,SUBSTR(pptocuentas.cuenta,1,1) AS c,pptocuentas.regalias,pptocuentas.vigencia,pptocuentas.vigenciaf FROM pptocuentas,pptocuentas_pos $tabla2 WHERE pptocuentas.estado='S' AND pptocuentas.clasificacion LIKE '%ingresos%' AND pptocuentas_pos.cuentapos = pptocuentas.cuenta AND pptocuentas_pos.tipo LIKE '%ingresos%' $regalias AND (pptocuentas.vigencia=$vigencia OR pptocuentas.vigenciaf=$vigencia) AND pptocuentas.cuenta between '$cuentaInicial' AND '$cuentaFinal' AND pptocuentas_pos.vigencia=$vigencia $buqueda ORDER BY pptocuentas_pos.posicion,pptocuentas_pos.cuentapos";
			}
			$result = mysqli_query($linkbd, $sql);
			$cont = $result instanceof \mysqli_result ? mysqli_num_rows($result) : null;

			while ($row = $result instanceof \mysqli_result ? mysqli_fetch_row($result) : null) {
				if ($row[2] == 'Auxiliar' || $row[2] == 'auxiliar') {
					$arregloCuenta = generaReporteIngresos($row[0], $vigencia, $f1, $f2);
					$cuentas[$row[0]]["numCuenta"] = $row[0];
					$cuentas[$row[0]]["nomCuenta"] = $row[1];
					$cuentas[$row[0]]["disponibilidad"] = $arregloCuenta[8];
					$cuentas[$row[0]]["presuInicial"] = $arregloCuenta[0];
					$cuentas[$row[0]]["fuenCuenta"] = obtenerFuente($row[3], $row[4]);
					$cuentas[$row[0]]["adicion"] = $arregloCuenta[1];
					$cuentas[$row[0]]["reduccion"] = $arregloCuenta[2];
					$cuentas[$row[0]]["presuDefinitivo"] = $arregloCuenta[3];
					$cuentas[$row[0]]["ingreso_ant"] = $arregloCuenta[4];
					$cuentas[$row[0]]["ingreso_mes"] = $arregloCuenta[5];
					$cuentas[$row[0]]["ingreso_tot"] = $arregloCuenta[6];
					$cuentas[$row[0]]["superavit"] = $arregloCuenta[7];
					$cuentas[$row[0]]["saldo_ing"] = $arregloCuenta[3] - $arregloCuenta[6];
					$cuentas[$row[0]]["porcentaje"] = round(($arregloCuenta[6] / $arregloCuenta[3]) * 100, 2);
					$cuentas[$row[0]]["tipo"] = "Auxiliar";
				} else {

					$cuentas[$row[0]]["numCuenta"] = $row[0];
					$cuentas[$row[0]]["nomCuenta"] = $row[1];
					$cuentas[$row[0]]["presuInicial"] = 0;
					$cuentas[$row[0]]["disponibilidad"] = 0;
					$cuentas[$row[0]]["fuenCuenta"] = obtenerFuente($row[3], $row[4]);
					$cuentas[$row[0]]["adicion"] = 0;
					$cuentas[$row[0]]["reduccion"] = 0;
					$cuentas[$row[0]]["presuDefinitivo"] = 0;
					$cuentas[$row[0]]["ingreso_ant"] = 0;
					$cuentas[$row[0]]["ingreso_mes"] = 0;
					$cuentas[$row[0]]["ingreso_tot"] = 0;
					$cuentas[$row[0]]["superavit"] = 0;
					$cuentas[$row[0]]["saldo_ing"] = 0;
					$cuentas[$row[0]]["porcentaje"] = 0;
					$cuentas[$row[0]]["tipo"] = "Mayor";
					$cuentaPadre[] = $row[0];
				}
			}
		}

		function buscaCuentasHijo($cuenta)
		{
			global $cuentas, $linkbd, $vigencia, $f1, $f2, $cuentaPadre;
			$arreglo = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
			$numcuenta = strlen($cuenta);

			if (($numcuenta == 1 || $numcuenta == 2) && !is_numeric($cuenta)) {
				$sql = "SELECT cuenta FROM pptocuentas WHERE cuenta LIKE '%$cuenta%' AND estado='S' AND clasificacion  LIKE '%ingresos%' AND (vigencia=$vigencia or vigenciaf=$vigencia) AND (tipo='Auxiliar' OR tipo='auxiliar')";
			} else {
				$sql = "SELECT cuenta FROM pptocuentas WHERE cuenta LIKE '$cuenta%' AND estado='S' AND clasificacion  LIKE '%ingresos%' AND (vigencia=$vigencia or vigenciaf=$vigencia)  AND (tipo='Auxiliar' OR tipo='auxiliar')";
			}
			$result = mysqli_query($linkbd, $sql);
			$acumdisponibilidad = 0.0;
			$acumpptoini = 0.0;
			$acumadic = 0.0;
			$acumredu = 0.0;
			$acumpptodef = 0.0;
			$acumingreso_ant = 0.0;
			$acumingreso_mes = 0.0;
			$acumingreso_tot = 0.0;
			$acumsuperavit = 0.0;
			$acumsaldoingresos = 0.0;
			$acumporcentaje = 0.0;
			while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
				$acumdisponibilidad += $cuentas[$row[0]]["disponibilidad"];
				$acumpptoini += $cuentas[$row[0]]["presuInicial"];
				$acumadic += $cuentas[$row[0]]["adicion"];
				$acumredu += $cuentas[$row[0]]["reduccion"];
				$acumpptodef += $cuentas[$row[0]]["presuDefinitivo"];
				$acumingreso_ant += $cuentas[$row[0]]["ingreso_ant"];
				$acumingreso_mes += $cuentas[$row[0]]["ingreso_mes"];
				$acumingreso_tot += $cuentas[$row[0]]["ingreso_tot"];
				$acumsuperavit += $cuentas[$row[0]]["superavit"];
				$acumsaldoingresos += $cuentas[$row[0]]["saldo_ing"];
				$acumporcentaje += $cuentas[$row[0]]["porcentaje"];
			}
			$cuentas[$cuenta]["disponibilidad"] = $acumdisponibilidad;
			$cuentas[$cuenta]["presuInicial"] = $acumpptoini;
			$cuentas[$cuenta]["adicion"] = $acumadic;
			$cuentas[$cuenta]["reduccion"] = $acumredu;
			$cuentas[$cuenta]["presuDefinitivo"] = $acumpptodef;
			$cuentas[$cuenta]["ingreso_ant"] = $acumingreso_ant;
			$cuentas[$cuenta]["ingreso_mes"] = $acumingreso_mes;
			$cuentas[$cuenta]["ingreso_tot"] = $acumingreso_tot;
			$cuentas[$cuenta]["superavit"] = $acumsuperavit;
			$cuentas[$cuenta]["saldo_ing"] = $acumsaldoingresos;
			$cuentas[$cuenta]["porcentaje"] = $acumporcentaje;
		}
		function obtenerFuente($fuenFuncion, $fuenInversion)
		{
			global $linkbd;
			$codigo = '';
			$nombre = '';
			if (!empty($fuenFuncion) && $fuenFuncion != null) {
				$sql = "SELECT codigo,nombre FROM pptofutfuentefunc WHERE codigo=$fuenFuncion";
			} else {
				$sql = "SELECT codigo,nombre FROM pptofutfuenteinv WHERE codigo=$fuenInversion";
			}
			$result = mysqli_query($linkbd, $sql);
			while ($row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null) {
				$codigo = $row[0];
				$nombre = $row[1];
				break;
			}
			return $codigo . " - " . $nombre;
		}


		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	<script type="text/javascript">
		jQuery(function($) {
			if (jQuery) {
				var countChecked = function() {
					var texto = "";

					$("input[name=unidad]").change(function() {
						if ($(this).attr("class") == "01" && $(this).is(":checked")) {
							$('input[name=clasifica]').attr("disabled", false);
							$('input[name=clasifica]').closest('label').css('color', 'black');
						} else if ($(this).attr("class") == "01" && !($(this).is(":checked"))) {
							if ($("input[name=unidad][class=02]").is(":checked") || $("input[name=unidad][class=03]").is(":checked")) {
								$('input[name=clasifica]').not(document.getElementById("14")).attr("disabled", true);
								$('input[name=clasifica]').not(document.getElementById("14")).closest('label').css('color', '#BDBDBD');

							} else {
								$('input[name=clasifica]').attr("disabled", true);
								$('input[name=clasifica]').closest('label').css('color', '#BDBDBD');
							}

							$('input[name=clasifica]').attr("checked", false);

						}
						if ($(this).attr("class") == "02" && $(this).is(":checked")) {
							$('input[name=clasifica][id=14]').attr("disabled", false);
							$('input[name=clasifica][id=14]').closest('label').css('color', 'black');
						} else if ($(this).attr("class") == "02" && !($(this).is(":checked"))) {

							if ($("input[name=unidad][class=01]").is(":checked") || $("input[name=unidad][class=03]").is(":checked")) {
								$('input[name=clasifica][id=14]').attr("disabled", false);
								$('input[name=clasifica][id=14]').closest('label').css('color', 'black');

							} else {
								$('input[name=clasifica][id=14]').attr("disabled", true);
								$('input[name=clasifica][id=14]').closest('label').css('color', '#BDBDBD');
							}


							$('input[name=clasifica][id=14]').attr("checked", false);

						}
						if ($(this).attr("class") == "03" && $(this).is(":checked")) {
							$('input[name=clasifica][id=14]').attr("disabled", false);
							$('input[name=clasifica][id=14]').closest('label').css('color', 'black');
						} else if ($(this).attr("class") == "03" && !($(this).is(":checked"))) {
							if ($("input[name=unidad][class=01]").is(":checked") || $("input[name=unidad][class=02]").is(":checked")) {
								$('input[name=clasifica][id=14]').attr("disabled", false);
								$('input[name=clasifica][id=14]').closest('label').css('color', 'black');

							} else {
								$('input[name=clasifica][id=14]').attr("disabled", true);
								$('input[name=clasifica][id=14]').closest('label').css('color', '#BDBDBD');
							}


							$('input[name=clasifica][id=14]').attr("checked", false);
						}
					});


					$("input[name=unidad]:checked").each(function() {
						texto += ($(this).attr('class')) + "-";

					});



					if (texto == '') {
						$("#texto").text("Selecciona...");
					} else {
						$("#texto").text(texto.substring(0, texto.length - 1));
						$('input[name=filtros]').val(texto.substring(0, texto.length - 1));
					}

				};

				var countChecked1 = function() {
					var texto = "";

					$("input[name=clasifica]:checked").each(function() {
						texto += ($(this).attr('id')) + "-";
					});
					if (texto == '') {
						$("#texto1").text("Selecciona...");
					} else {
						$("#texto1").text(texto.substring(0, texto.length - 1));
						$('input[name=filtrosclases]').val(texto.substring(0, texto.length - 1));


					}

				};

				countChecked();
				countChecked1();
				$("input[name=unidad][type=checkbox]").on("click", countChecked);
				$("input[name=clasifica][type=checkbox]").on("click", countChecked1);

				$('#valores tbody tr:first-child td').each(function(index, el) {
					if ($(this).attr('id') == '1') {

						$('#col1').css('width', $(this).css('width'));


					}
					if ($(this).attr('id') == '2') {

						$('#col2').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '3') {

						$('#col3').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '4') {

						$('#col4').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '5') {

						$('#col5').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '6') {

						$('#col6').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '7') {

						$('#col7').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '8') {

						$('#col8').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '9') {

						$('#col9').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '10') {

						$('#col10').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '11') {

						$('#col11').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '12') {

						$('#col12').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '13') {

						$('#col13').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '14') {

						$('#col14').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '15') {

						$('#col15').css('width', $(this).css('width'));
					}
				});

			}

		});
	</script>
	<script>
		jQuery(function($) {
			var user = "<?php echo $_SESSION['cedulausu']; ?>";
			var bloque = '';
			$.post('peticionesjquery/seleccionavigencia.php', {
				usuario: user
			}, selectresponse);


			$('#cambioVigencia').change(function(event) {
				var valor = $('#cambioVigencia').val();
				var user = "<?php echo $_SESSION['cedulausu']; ?>";
				var confirma = confirm('¿Realmente desea cambiar la vigencia?');
				if (confirma) {
					var anobloqueo = bloqueo.split("-");
					var ano = anobloqueo[0];
					if (valor < ano) {
						if (confirm("Tenga en cuenta va a entrar a un periodo bloqueado. Desea continuar")) {
							$.post('peticionesjquery/cambiovigencia.php', {
								valor: valor,
								usuario: user
							}, updateresponse);
						} else {
							location.reload();
						}

					} else {
						$.post('peticionesjquery/cambiovigencia.php', {
							valor: valor,
							usuario: user
						}, updateresponse);
					}

				} else {
					location.reload();
				}

			});

			function updateresponse(data) {
				json = eval(data);
				if (json[0].respuesta == '2') {
					alert("Vigencia modificada con exito");
				} else if (json[0].respuesta == '3') {
					alert("Error al modificar la vigencia");
				}
				location.reload();
			}

			function selectresponse(data) {
				json = eval(data);
				$('#cambioVigencia').val(json[0].vigencia);
				bloqueo = json[0].bloqueo;
			}

		});
	</script>
	</div>
	</div>
</body>

</html>