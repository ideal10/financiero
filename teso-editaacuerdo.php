<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>

	<script>
		function guardar() {
			if (document.form2.fecha.value != '' && document.form2.acuerdo.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Modificar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para Modificar el registro');
				document.form2.acuerdo.focus();
				document.form2.acuerdo.select();
			}
		}

		function clasifica(formulario) {
			//document.form2.action="presu-recursos.php";
			document.form2.submit();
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
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function funcionmensaje() {
			// document.location.href = "presu-editaacuerdos.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = '2';
					document.form2.submit();
					break;
			}
		}
	</script>
	<script>
		function adelante(scrtop, numpag, limreg, totreg, next) {
			document.getElementById('oculto').value = '1';
			document.getElementById('codigo').value = next;
			var idcta = document.getElementById('codigo').value;
			totreg++;
			document.form2.action = "teso-editaacuerdo.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&totreg=" + totreg;
			document.form2.submit();
		}

		function atrasc(scrtop, numpag, limreg, totreg, prev) {
			document.getElementById('oculto').value = '1';
			document.getElementById('codigo').value = prev;
			var idcta = document.getElementById('codigo').value;
			totreg--;
			document.form2.action = "teso-editaacuerdo.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&totreg=" + totreg;
			document.form2.submit();
		}

		function iratras(scrtop, numpag, limreg) {
			var idcta = document.getElementById('codigo').value;
			location.href = "teso-buscaracuerdo.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg;
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-acuerdo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscaracuerdo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<?php
	$vigencia = date('Y');
	?>
	<?php
	if (!$_POST['oculto']) {
		// $fec=date("d/m/Y");
		// $_POST['fecha']=$fec; 	
		$_POST['vigencia'] = $vigencia;
		$_POST['valor'] = 0;
	}
	?>
	<form name="form2" method="post" action="">
		<?php
		if ($_GET['idacuerdo'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[idacuerdo];</script>";
		}
		$sqlr = "Select * from tesoacuerdo ORDER BY tesoacuerdo.vigencia DESC, tesoacuerdo.consecutivo";
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$_POST['maximo'] = $r[0];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['idacuerdo'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "Select * from tesoacuerdo where id_acuerdo='$_POST[codrec]'";
				} else {
					$sqlr = "Select * from tesoacuerdo where id_acuerdo ='$_GET[idacuerdo]'";
				}
			} else {
				$sqlr = "Select * from tesoacuerdo ORDER BY tesoacuerdo.vigencia DESC, tesoacuerdo.consecutivo";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$row = ($res ? mysqli_fetch_row($res) : null);
			$_POST['codigo'] = $row[0];
			$_POST['numero'] = $row[1];
			$_POST['acuerdo'] = $row[2];
			preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $row[3], $ff);
			$_POST['fecha'] = $ff[3] . "/" . $ff[2] . "/" . $ff[1];
			$_POST['tipoacuerdo'] = $row[10];
			$_POST['valor'] = $row[5];
		}
		if ($_POST['oculto'] != "2") {
			$sqlr = "Select * from tesoacuerdo where id_acuerdo=$_POST[codigo] ";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
				$_POST['codigo'] = $row[0];
				$_POST['numero'] = $row[1];
				$_POST['acuerdo'] = $row[2];
				preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $row[3], $ff);
				$_POST['fecha'] = $ff[3] . "/" . $ff[2] . "/" . $ff[1];
				$_POST['valor'] = $row[5];
			}
		}
		//NEXT
		$sqln = "Select * from tesoacuerdo where id_acuerdo > '$_POST[codigo]' ORDER BY vigencia DESC, consecutivo ASC LIMIT 1";
		$resn = mysqli_query($linkbd, $sqln);
		$row = ($resn ? mysqli_fetch_row($resn) : null);
		$next = $row[0];
		//PREV
		$sqlp = "Select * from tesoacuerdo where id_acuerdo < '$_POST[codigo]' ORDER BY vigencia DESC, consecutivo DESC LIMIT 1";
		$resp = mysqli_query($linkbd, $sqlp);
		$row = ($resp ? mysqli_fetch_row($resp) : null);
		$prev = $row[0];
		?>
		<table class="inicio" align="center" width="80%">
			<tr>
				<td class="titulos" colspan="2" style="width: 95%">.: Editar Acto Administrativo </td>
				<td class="cerrar" style="width: 5%"><a href="presu-principal.php"> Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:75%;">
					<table>
						<tr>
							<td class="saludo1" style="width: 15%">Fecha: </td>
							<td style="width: 30%">
								<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" style="width: 40%" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
								<a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
								<input type="hidden" id="codigo" name="codigo" value="<?php echo $_POST['codigo'] ?>">
								<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
								<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
								<input type="hidden" value="<?php echo $_POST['edicion'] ?>" name="edicion" id="edicion">
							</td>
							<td class="saludo1" style="width: 15%">Numero:</td>
							<td valign="middle" style="width: 20%">
								<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $totreg; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
								<input type="text" id="numero" name="numero" style="width: 60%" onKeyPress="javascript:return solonumeros(event)"
									onKeyUp="return tabular(event,this)" value="<?php echo $_POST['numero'] ?>" onClick="document.getElementById('numero').focus();document.getElementById('numero').select();">
								<a onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $totreg; ?>, <?php echo $next; ?>)" style='cursor:pointer;'><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
							</td>
							<td style="width: 33%"></td>
						</tr>
						<tr>
							<td class="saludo1">Acto Administrativo:</td>
							<td valign="middle" colspan="3"><input type="text" id="acuerdo" name="acuerdo" style="width: 100%"
									onKeyUp="return tabular(event,this)" value="<?php echo $_POST['acuerdo'] ?>" onClick="document.getElementById('acuerdo').focus();document.getElementById('acuerdo').select();"></td>
						</tr>
						<tr>
							<td class="saludo1">Valor:</td>
							<td>
								<input name="valor" type="text" style="width: 80%" onKeyPress="javascript:return solonumeros(event)"
									onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valor']; ?>">
								<input name="valortraslados" type="hidden" value="<?php echo $_POST['valortraslados']; ?>"><input name="valorreduccion" type="hidden" value="0"><input name="valoradicion" type="hidden" value="0"><input name="valoradicion" type="hidden" value="0">
							</td>
							<td>
								<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto']; ?>">
							</td>
						</tr>
					</table>
				</td>
				<td colspan="3" style="width:25%; background:url(imagenes/siglas.png); background-repeat:no-repeat; background-position:right; background-size: 100% 100%;"></td>
			</tr>
		</table>
		<?php
		if (!$_POST['oculto']) {
		?>
			<script>
				document.form2.fecha.focus();
			</script>
		<?php
		}
		?>
	</form>
	<?php
	$oculto = $_POST['oculto'];
	if ($_POST['oculto'] == '2') {
		if ($_POST['acuerdo'] != "") {
			if ($_POST['edicion'] == "S") {
				$nr = "1";
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				// echo $fechaf;
				$sqlr = "update tesoacuerdo set detalle_acuerdo='$_POST[acuerdo]', fecha='$fechaf', vigencia='$fecha[3]',valor='$_POST[valor]' where id_acuerdo=$_POST[codigo]";
				// echo "sqlr:".$sqlr;
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<script>despliegamodalm('visible','2','ERROR EN LA ACTUALIZACION DEL ACUERDO');</script>";
				} else {
					echo "<table><tr><td class='saludo1'><center><h2>Se ha almacenado con Exito</h2></center></td></tr></table>";
					echo "<script>despliegamodalm('visible','1','Se ha modificado el ACUERDO con Exito');</script>";
				}
			} else {
				echo "<script>despliegamodalm('visible','2','No es posible Modificar el Acuerdo');
				document.form2.acuerdo.focus();document.form2.acuerdo.select();
			</script>";
			}
		} else {
			echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear el Acuerdo de Modificacion al Presupuesto</H2></center></td></tr></table>";
			echo "<script>document.form2.fecha.focus();</script>";
		}
	}
	?>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>