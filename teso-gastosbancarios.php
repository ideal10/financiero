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
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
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

		function guardar() {
			if (document.form2.codigo.value != '' && document.form2.nombre.value != '' && document.form2.tipog.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.codigo.focus();
				document.form2.codigo.select();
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

		function funcionmensaje() {
			document.location.href = "teso-editagastosbancarios.php?id=" + document.getElementById('codigo').value;
		}
	</script>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-gastosbancarios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscagastosbancarios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	$vigencia = date('Y');
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	if (!$_POST['oculto']) {
		$sqlr = "select  MAX(RIGHT(codigo,2)) from tesogastosbancarios  order by codigo Desc";
		$res = mysqli_query($linkbd, $sqlr);
		$row = ($res ? mysqli_fetch_row($res) : null);
		$_POST['codigo'] = $row[0] + 1;
		if (strlen($_POST['codigo']) == 1) {
			$_POST['codigo'] = '0' . $_POST['codigo'];
		}
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['valoradicion'] = 0;
		$_POST['valorreduccion'] = 0;
		$_POST['valortraslados'] = 0;
		$_POST['valor'] = 0;
	}
	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		//**** busca cuenta
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="6">.: Agregar Notas Bancarias</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td style="width:5%;" class="saludo1">Codigo:</td>
				<td style="width:2%;">
					<input name="codigo" id="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
				</td>
				<td style="width:5%;" class="saludo1">Nombre:</td>
				<td style="width:30%;">
					<input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)">
					<input name="oculto" id="oculto" type="hidden" value="1">
				</td>

				<td style="width:5%;" class="saludo1">Tipo Nota:</td>
				<td>
					<select name="tipog" onChange="validar()" id="tipog">
						<option value="">Seleccione ...</option>
						<option value="I" <?php if ($_POST['tipog'] == 'I') echo "SELECTED"; ?>>Ingreso</option>
						<option value="G" <?php if ($_POST['tipog'] == 'G') echo "SELECTED"; ?>>Gasto</option>
					</select>
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td colspan="4" class="titulos">Agregar Detalle Notas Bancarias</td>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">Concepto Contable:</td>
				<td>
					<select name="concecont" id="concecont" style="width:51.5%;">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "Select * from conceptoscontables  where modulo='4' and tipo='GB' order by codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
							$i = $row[0];
							echo "<option value=$row[0] ";
							if ($i == $_POST['concecont']) {
								echo "SELECTED";
								$_POST['concecontnom'] = $row[1];
							}
							echo " >" . $row[0] . " - " . $row[3] . " - " . $row[1] . "</option>";
						}
						?>
					</select>
				</td>
			</tr>
			<?php
			if ($_POST['tipog'] == 'I') {
			?>
				<tr>
					<td style="width:10%;" class="saludo1">Cuenta presupuestal: </td>
					<td colspan="3" valign="middle">
						<input type="text" id="cuenta" name="cuenta" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus(); document.getElementById('cuenta').select();">
						<input type="hidden" value="" name="bc" id="bc">
						<a href="#" onClick="mypop=window.open('cuentasppto-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();">
							<img src="imagenes/buscarep.png" align="absmiddle" border="0">
						</a>
						<input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" style="width:36.7%;" readonly>
					</td>
				</tr>
			<?php
			}
			//**** busca cuenta
			if ($_POST['bc'] != '') {
				$nresul = buscacuentapres($_POST['cuenta'], 2);
				if ($nresul != '') {
					$_POST['ncuenta'] = $nresul;
					echo "
							<script>
							document.getElementById('agregar').focus();
							document.getElementById('agregar').select();
							</script>";
				} else {
					$_POST['ncuenta'] = "";
					echo "
							<script>
								alert('Cuenta Incorrecta');
								document.form2.cuenta.focus();
							</script>";
				}
			}
			?>
		</table>
	</form>
	<?php
	$oculto = $_POST['oculto'];
	if ($_POST['oculto'] == '2') {
		if ($_POST['nombre'] != "") {
			$nr = "1";
			$sqlr = "INSERT INTO tesogastosbancarios (codigo,nombre,tipo,estado)VALUES ('$_POST[codigo]','" . mb_convert_encoding($_POST['nombre'], 'ISO-8859-1') . "','$_POST[tipog]' ,'S')";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "
						<script>
							despliegamodalm('visible','2','Manejador de Errores de la Clase BD No se pudo ejecutar la petición');
							document.getElementById('valfocus').value='2';
						</script>";
			} else {
				//  echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Gasto Bancario con Exito</center></td></tr></table>";
				$sqlr = "INSERT INTO tesogastosbancarios_det (codigo,concepto,modulo,tipoconce,cuentapres,estado,vigencia)VALUES ('$_POST[codigo]','$_POST[concecont]','4', 'GB', '$_POST[cuenta]','S',$vigusu)";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "
							<script>
								despliegamodalm('visible','2','Manejador de Errores de la Clase BD No se pudo ejecutar la petición');
								document.getElementById('valfocus').value='2';
							</script>";
				} else {
					echo "<script>despliegamodalm('visible','1','Se ha almacenado el Detalle del Ingreso con Exito');</script>";
				}
			}
		} else {
			echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear el Centro Costo</H2></center></td></tr></table>";
		}
	}
	?>
	</div>
	</div>
</body>

</html>