<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header('Content-Type: text/html; charset=ISO-8859-1');
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
require "conversor.php";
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
	<title>IDEAL 10 - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script type="text/javascript" src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		function redireccionar1() {

			valorSeleccionado = document.form2.tipomovimiento.value;
			switch (valorSeleccionado) {
				case '201':
					document.location = 'presu-cdp.php?tipo=201';
					break;

				case '401':
					document.location = 'presu-cdp-crear.php?tipo=401';
					break;

				case '402':
					document.location = 'presu-cdp-reversarp.php?tipo=402';
					break;
			}
		}

		function redireccionardestino() {
			valordir = document.form2.destinocdp.value;
			switch (valordir) {
				case '1':
					document.location = 'presu-cdpcontra.php?vdir=1';
					break;

				case '2':
					document.location = 'presu-cdp.php?vdir=2';
					break;

				case '3':
					document.location = 'presu-cdpnomina.php?vdir=3';
					break;
			}
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "presu-cdp.php";
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "presu-cdp.php";
				document.form2.submit();
			}
		}

		function redireccionar() {
			window.locationf = "presu-cdp-crear.php";
		}

		function guardar() {
			var fechabloqueo = document.form2.fechabloq.value;
			var fechadocumento = document.form2.fecha.value;
			var nuevaFecha = fechadocumento.split("/");
			var fechaCompara = nuevaFecha[2] + "-" + nuevaFecha[1] + "-" + nuevaFecha[0];
			var validacion00 = document.form2.solicita.value;
			if ((Date.parse(fechabloqueo)) > (Date.parse(fechaCompara))) {
				despliegamodalm('visible', '2', 'Fecha de documento menor que fecha de bloqueo');
			} else {
				var vigencia = "<?php echo vigencia_usuarios($_SESSION['cedulausu']) ?>";
				if (vigencia == nuevaFecha[2]) {
					if (document.form2.vigencia.value != '' && document.form2.fecha.value != '' && validacion00.trim() != '') {
						despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
					} else {
						despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
						document.form2.fecha.focus();
						document.form2.fecha.select();
					}
				} else {
					despliegamodalm('visible', '2', 'La fecha del documento debe coincidir con su vigencia');
				}


			}


		}

		function validar(formulario) {

			document.form2.action = "presu-cdp.php";
			document.form2.submit();
		}

		function validar2(formulario) {
			document.form2.chacuerdo.value = 2;
			document.form2.action = "presu-cdp.php";
			document.form2.submit();
		}

		function validarcdp() {
			sinpuntitos3('valor', 'valorvl', document.form2.cadecimal.value);
			valorp = document.getElementById("valor").value;
			nums = valorp;
			if (nums < 0 || nums > parseFloat(document.form2.saldo.value)) {
				despliegamodalm('visible', '2', 'Valor Superior al Disponible ' + document.form2.saldo.value);
				document.form2.cuenta.select();
				document.form2.cuenta.focus();
				msg = 0;
			} else {
				msg = 1;
			}
			return msg;
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = 2;
				document.form2.submit();
			}
		}

		function agregardetalle() {
			//document.form2.bc.value=2;
			if (document.form2.cuenta.value != "" && document.form2.fuente.value != "" && parseFloat(document.form2.valor.value) >= 0) {
				$resp = validarcdp();
				if ($resp == 1) {
					document.form2.agregadet.value = 1;
					//document.form2.chacuerdo.value=2;
					document.form2.submit();
				}
			} else {
				despliegamodalm('visible', '2', 'Falta informacion para poder Agregar');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '2');
		}

		function pdf() {
			document.form2.action = "pdfcdispre.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function capturaTecla(e) {
			var tcl = (document.all) ? e.keyCode : e.which;
			if (tcl == 115) {
				alert(tcl);
				return tabular(e, elemento);
			}
		}

		function despliegamodal2(_valor, ventana) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				if (ventana == 1) {
					document.getElementById('ventana2').src = "cuentasppto-ventana01.php?ti=2";
				} else if (ventana == 2) {
					document.getElementById('ventana2').src = "cdp-reversar-ventana.php";
				} else if (ventana == 3) {
					document.getElementById('ventana2').src = "contra-soladquisicionesproyectos.php";
				}

			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('valfocus').value = '0';
						document.getElementById('ncuenta').value = '';
						document.getElementById('fuente').value = '';
						document.getElementById('saldo').value = 0;
						document.getElementById('cuenta').focus();
						document.getElementById('cuenta').select();
						break;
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
				}
			}
		}

		function funcionmensaje() {
			var numdocar = document.getElementById('numero').value;
			var vigencar = document.getElementById('vigencia').value;
			document.location.href = "presu-cdpver.php?is=" + numdocar + "&vig=" + vigencar;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					document.form2.action = "pdfcdp.php";
					break;
				case "2":
					document.form2.chacuerdo.value = 2;
					document.form2.oculto.value = "3";
					document.form2.submit();
					break;
			}
		}
		jQuery(function($) {
			$('#valorvl').autoNumeric('init');
		});
	</script>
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
			<button type="button" onClick="location.href='presu-cdp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='presu-buscacdp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("presu"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" <?php if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
							echo "src='imagenes/print.png' title='Imprimir' onClick='pdf()' class='mgbt' style='width:29px;'";
						} else {
							echo "src='imagenes/printd.png' class='mgbt1' style='width:29px;'";
						} ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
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
	<?php
	//$vigencia=date(Y);
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	$_POST['vigencia'] = vigencia_usuarios($_SESSION['cedulausu']);
	$vigencia = $vigusu;
	if ($_POST['oculto'] == '') {
		//$_POST[vigencia]=$_SESSION[vigencia]; 
		$_POST['tipomovimiento'] = $_GET['tipo'];
		$_POST['destinocdp'] = $_GET['vdir'];
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['valor'] = 0;
		$_POST['cuentaing'] = 0;
		$_POST['cuentagas'] = 0;
		$_POST['cuentaing2'] = 0;
		$_POST['cadecimal'] = $_SESSION["spdecimal"];
		$sqlr = "select max(consvigencia) from pptocdp where vigencia=$_POST[vigencia] and tipo_mov='201'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$maximo = $r[0];
		}
		if (!$maximo) {
			$_POST['numero'] = 1;
		} else {
			$_POST['numero'] = $maximo + 1;
		}
	}
	//**** busca cuenta
	if ($_POST['bc'] != '') {
		//$tipo=substr($_POST[cuenta],0,1);			
		$nresul = buscacuentapres($_POST['cuenta'], 2);
		if ($nresul != '') {
			$_POST['ncuenta'] = $nresul;
			//$sqlr="select *from pptocuentaspptoinicial where cuenta='$_POST[cuenta]' and vigencia=".$_POST[vigencia];
			$sqlr = "select *from pptocuentas where cuenta='$_POST[cuenta]' and (vigencia=" . $vigusu . " or   vigenciaf=$vigusu)";
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['valor'] = 0;
			//$_POST[saldo]=$row[6];	
			$vigenciai = $row[25];
			$clasifica = $row[29];
			//echo $_POST[cuenta].'  '.$vigenciai.'   '.$vigusu.'<br>';
			$vsal = generaSaldo($_POST['cuenta'], $vigenciai, $vigusu);
			//echo '------------->'.$vsal.'<br>';
			$_POST['saldo'] = round($vsal, 2);
			$_POST['calculado'] = "$" . number_format((float) generaSaldo($_POST['cuenta'], $vigenciai, $vigusu), 2, ',', '.');
			$ind = substr($_POST['cuenta'], 0, 1);
			//$reg=substr($_POST[cuenta],0,1);					  	
			$criterio = "and (pptocuentas.vigencia=" . $vigusu . " or  pptocuentas.vigenciaf=$vigusu) ";
			if ($clasifica == 'funcionamiento') {
				$sqlr = "select pptocuentas.futfuentefunc,pptocuentas.pptoinicial,pptofutfuentefunc.nombre from pptocuentas,pptofutfuentefunc where pptocuentas.cuenta='$_POST[cuenta]'  and pptocuentas.futfuentefunc=pptofutfuentefunc.codigo " . $criterio;
				$_POST['tipocuenta'] = 2;
				// echo $sqlr;
			}
			if ($clasifica == 'deuda') {
				$sqlr = "select pptocuentas.futfuenteinv,pptocuentas.pptoinicial,pptofutfuenteinv.nombre from pptocuentas,pptofutfuenteinv where pptocuentas.cuenta='$_POST[cuenta]' and pptofutfuenteinv.codigo=pptocuentas.futfuenteinv " . $criterio;
				$_POST['tipocuenta'] = 3;
			}
			if ($clasifica == 'inversion') {
				$sqlr = "select pptocuentas.futfuenteinv,pptocuentas.pptoinicial,pptofutfuenteinv.nombre from pptocuentas,pptofutfuenteinv where pptocuentas.cuenta='$_POST[cuenta]' and pptofutfuenteinv.codigo=pptocuentas.futfuenteinv " . $criterio;
				$_POST['tipocuenta'] = 4;
			}
			if ($clasifica == 'sgr-gastos') {
				$sqlr = "select pptocuentas.futfuenteinv,pptocuentas.pptoinicial from pptocuentas where pptocuentas.cuenta='$_POST[cuenta]'  " . $criterio;
				$_POST['tipocuenta'] = 6;
			}

			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			if ($row[1] != '' || $row[1] != 0) {
				$_POST['cfuente'] = $row[0];
				$_POST['fuente'] = buscafuenteppto($_POST['cuenta'], $vigusu);
				$_POST['valor'] = 0;
			} else {
				$_POST['cfuente'] = "";
				$_POST['fuente'] = "";
			}
		} else {
			$_POST['ncuenta'] = "";
			$_POST['fuente'] = "";
			$_POST['cfuente'] = "";
			$_POST['valor'] = "";
		}
	}

	$sqlv = "select *from dominios where nombre_dominio='VIGENCIA_PD' and tipo='S'";
	$resv = mysqli_query($linkbd, $sqlv);
	$wv = $resv instanceof \mysqli_result ? mysqli_fetch_row($resv) : null;
	$_POST['vigenciaini'] = $wv[0];
	$_POST['vigenciafin'] = $wv[1];
	?>
	<form name="form2" method="post" action="">
		<?php
		$sesion = $_SESSION['cedulausu'];
		$sqlr = "SELECT valor_final FROM dominios WHERE nombre_dominio = 'PERMISO_MODIFICA_DOC' AND valor_inicial = '$sesion'";
		$resp = mysqli_query($linkbd, $sqlr);
		$fechaBloqueo = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
		echo "<input type='hidden' name='fechabloq' id='fechabloq' value='$fechaBloqueo[0]' />";
		?>
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<input type="hidden" name="cadecimal" id="cadecimal" value="<?php echo $_POST['cadecimal']; ?>" />
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Tipo de Movimiento Disponibilidad Presupuestal </td>
			</tr>
			<tr>
				<td style="width:30%">
					<select name="tipomovimiento" id="tipomovimiento" onChange="redireccionar1()">
						<?php
						$user = $_SESSION['cedulausu'];
						$sql = "SELECT * from permisos_movimientos WHERE usuario='$user' AND estado='T' ";
						$res = mysqli_query($linkbd, $sql);
						$num = $res instanceof \mysqli_result ? mysqli_num_rows($res) : null;
						if ($num == 1) {
							$sqlr = "select * from tipo_movdocumentos where estado='S' and modulo=3 AND (id='2' OR id='4')";
							$resp = mysqli_query($linkbd, $sqlr);
							while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
								if ($_POST['tipomovimiento'] == $row[0] . $row[1]) {
									echo "<option value='$row[0]$row[1]' SELECTED >$row[0]$row[1]-$row[2]</option>";
								} else {
									echo "<option value='$row[0]$row[1]'>$row[0]$row[1]-$row[2]</option>";
								}
							}
						} else {
							$sql = "SELECT codmov,tipomov from permisos_movimientos WHERE usuario='$user' AND estado='S' AND modulo='3' AND transaccion='PGA' ";
							$res = mysqli_query($linkbd, $sql);
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								if ($_POST['tipomovimiento'] == $row[0]) {
									echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
								} else {
									echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
								}
							}
						}

						?>
					</select>
				</td>
				<td class="saludo1" style="width:6.5%;">
					CDP
				</td>
				<td>
					<select name="destinocdp" id="destinocdp" onChange="redireccionardestino()">
						<option value="1" <?php if ($_POST['destinocdp'] == '1') echo "SELECTED"; ?>>CDP Contratacion</option>
						<option value="2" <?php if ($_POST['destinocdp'] == '2') echo "SELECTED"; ?>>CDP Basico</option>
						<option value="3" <?php if ($_POST['destinocdp'] == '3') echo "SELECTED"; ?>>CDP Nomina</option>
					</select>
				</td>
			</tr>
		</table>

		<table class="inicio">
			<tr>
				<td class="titulos" colspan="8">.: Certificado Disponibilidad Presupuestal </td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='presu-principal.php'">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:7%;">Vigencia:</td>
				<td style="width:8%;"><input type="text" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia'] ?>" style="width:90%;" readonly></td>
				<td class="saludo1" style="width:7%;;">N&uacute;mero:</td>
				<td style="width:8%;"><input name="numero" type="text" id="numero" value="<?php echo $_POST['numero'] ?>" style="width:90%;" readonly></td>
				<td class="saludo1" style="width:2cm;">Fecha:</td>
				<td colspan="1">
					<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" onClick="displayCalendarFor('fc_1198971545');" class="icobut" />
					<input type="hidden" name="chacuerdo" value="1">
				</td>
			</tr>
			<tr>
				<input type="hidden" value="1" name="oculto">
				<td class="saludo1">Solicita:</td>
				<td colspan="3" style="width:40%;"><input type="text" name="solicita" id="solicita" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['solicita'] ?>" style="width:96.5%;" /></td>
				<td class="saludo1">Objeto:</td>
				<td colspan="3"><input name="objeto" type="text" id="objeto" onKeyUp="return tabular(event,this)" value="<?php echo htmlspecialchars($_POST['objeto']) ?>" style="width:100%;" /></td>
			</tr>
		</table>
		<input type="hidden" name="vigenciaini" value="<?php echo $_POST['vigenciaini'] ?>">
		<input type="hidden" name="vigenciafin" value="<?php echo $_POST['vigenciafin'] ?>">
		<table class="inicio">
			<tr>
				<td colspan="8" class="titulos">Cuentas</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;"> Tipo de Gasto:</td>
				<td>
					<select name="tipocuenta" id="tipocuenta" onKeyUp="return tabular(event,this)" onChange="validar()">
						<option value="2" <?php if ($_POST['tipocuenta'] == '2') echo "SELECTED"; ?>>Funcionamiento</option>
						<option value="3" <?php if ($_POST['tipocuenta'] == '3') echo "SELECTED"; ?>>Deuda</option>
						<option value="4" <?php if ($_POST['tipocuenta'] == '4') echo "SELECTED"; ?>>Inversion</option>
						<option value="5" <?php if ($_POST['tipocuenta'] == '5') echo "SELECTED"; ?>>Reservas</option>
						<option value="6" <?php if ($_POST['tipocuenta'] == '6') echo "SELECTED"; ?>>Sgr-Gastos</option>
					</select>
				</td>

				<?php
				if (\App\LegacyNumber::of($_POST['tipocuenta']) == 4 || \App\LegacyNumber::of($_POST['tipocuenta']) == 6) {
					echo "
							<td class='saludo1'>Nombre</td>
							<td>
								<input type='text' name='codigoproy' id='codigoproy' value='" . $_POST['codigoproy'] . "'>
								<a href='#' onClick=\"despliegamodal2('visible','3');\"><img src='imagenes/find02.png' style='width:20px;cursor:pointer;'/></a>
							</td>
							<td colspan='3'>
								<input type='text' name='nproyecto' id='nproyecto' value='" . $_POST['nproyecto'] . "' style='width:100%;'>
								<input type='hidden' name='conproyec' id='conproyec' value='" . 'conproyec' . "'>
							</td>
						</tr>";
					$sqln = "SELECT nombre, orden FROM plannivelespd WHERE inicial='$_POST[vigenciaini]' AND final='$_POST[vigenciafin]' ORDER BY orden";
					$resn = mysqli_query($linkbd, $sqln);
					$n = 0;
					$j = 0;
					while ($wres = $resn instanceof \mysqli_result ? mysqli_fetch_array($resn) : null) {
						if (strcmp($wres[0], 'INDICADORES') != 0) {
							if ($wres[1] == 1) $buspad = '';
							elseif ($_POST['arrpad'][($j - 1)] != "")
								$buspad = $_POST['arrpad'][($j - 1)];
							else
								$buspad = '';
							if ($n == 0) {
								echo "<tr>";
							}
							echo "<td class='saludo1'>" . strtoupper($wres[0]) . "</td>
								<td colspan='3'>
									<select name='niveles[$j]'  onChange='validar()' onKeyUp='return tabular(event,this)' style='width:100%;'>
										<option value=''>Seleccione....</option>";
							$sqlr = "SELECT * FROM presuplandesarrollo WHERE padre='$buspad' AND vigencia='$_POST[vigenciaini]' AND vigenciaf='$_POST[vigenciafin]' ORDER BY codigo";
							$res = mysqli_query($linkbd, $sqlr);
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								if ($row[0] == $_POST['niveles'][$j]) {
									$_POST['arrpad'][$j] = $row[0];
									$_POST['codmet'] = $row[0];
									$_POST['nommet'] = $row[1];
									echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
								} else {
									echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
								}
							}
							echo "</select>
									<input type='hidden' name='arrpad[$j]' value='" . $_POST['arrpad'][$j] . "' >
									<input type='hidden' name='codmet' value='" . $_POST['codmet'] . "' >
									<input type='hidden' name='nommet' value='" . $_POST['nommet'] . "' >
								</td>";
							$n++;
							if ($n > 1) {
								$n = 0;
								echo "</tr>";
							}
							$j++;
						}
					}
				} // **** fin de if de inversion
				else {
					echo "</tr>";
				}
				?>
			<tr>
				<td class="saludo1">Cuenta:</td>
				<td style="width:15%"><input type="text" id="cuenta" name="cuenta" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();" style="width:80%;" /><input type="hidden" value="" name="bc" id="bc">&nbsp;<img src="imagenes/find02.png" style="width:20px;cursor:pointer;" class="icobut" onClick="despliegamodal2('visible',1);" title="Listado de Cuentas"></td>
				<td colspan="3" style="width:30%"><input type="text" name="ncuenta" id="ncuenta" value="<?php echo $_POST['ncuenta'] ?>" style="width:100%" readonly></td>
				<td class="saludo1" style="width:8%;">Fuente:</td>
				<td>
					<input type="text" name="fuente" id="fuente" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['fuente'] ?>" style="width:83%;" readonly>
					<input type="hidden" name="cfuente" value="<?php echo $_POST['cfuente'] ?>">
				</td>
			</tr>
			<tr>
				<td class="saludo1">Valor:</td>
				<td>
					<input type="hidden" name="valor" id="valor" value="<?php echo $_POST['valor'] ?>" />
					<input type="text" name="valorvl" id="valorvl" data-a-sign="$" data-a-dec="<?php echo $_SESSION["spdecimal"]; ?>" data-a-sep="<?php echo $_SESSION["spmillares"]; ?>" data-v-min='0' onKeyUp="sinpuntitos3('valor','valorvl','" .$_SESSION["spdecimal"]."');return tabular(event,this);" value="<?php echo $_POST['valorvl']; ?>" style='width:80%;text-align:right;' />
				</td>
				<td class="saludo1">Saldo:</td>
				<td><input type="text" name="saldo" id="saldo" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['saldo'] ?>" $state readonly>


					<input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()">
					<input type="hidden" value="0" name="agregadet">
				</td>

			</tr>
		</table>
		<div class="subpantallac2" style="height:40%; width:99.6%; overflow-x:hidden;">
			<table class="inicio" width="99%">
				<tr>
					<td class="titulos" colspan="6">Detalle CDP</td>
				</tr>
				<tr>
					<td class="titulos2" style="width:8%">Cuenta</td>
					<td class="titulos2" style="width:20%">Nombre Cuenta</td>
					<td class="titulos2">Fuente</td>
					<td class="titulos2" style="width:20%">Meta</td>
					<td class="titulos2" style="width:12%">Valor</td>
					<td class="titulos2" style="width:5%">Eliminar</td>
				</tr>
				<?php
				if ($_POST['oculto'] == '3') {
					$posi = $_POST['elimina'];
					//echo "<TR><TD>ENTROS :".$_POST[elimina]." $posi</TD></TR>";
					$cuentagas = 0;
					$cuentaing = 0;
					$diferencia = 0;
					// array_splice($_POST[dcuentas],$posi, 1);
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dgastos'][$posi]);
					unset($_POST['dcfuentes'][$posi]);
					unset($_POST['dfuentes'][$posi]);
					unset($_POST['dmetas'][$posi]);
					unset($_POST['dnmetas'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dgastos'] = is_array($_POST['dgastos']) ? array_values($_POST['dgastos']) : null;
					$_POST['dfuentes'] = is_array($_POST['dfuentes']) ? array_values($_POST['dfuentes']) : null;
					$_POST['dcfuentes'] = is_array($_POST['dcfuentes']) ? array_values($_POST['dcfuentes']) : null;
					$_POST['dmetas'] = is_array($_POST['dmetas']) ? array_values($_POST['dmetas']) : null;
					$_POST['dnmetas'] = is_array($_POST['dnmetas']) ? array_values($_POST['dnmetas']) : null;
					$_POST['elimina'] = '';
				}
				if ($_POST['agregadet'] == '1') {
					$ch = esta_en_array($_POST['dcuentas'], $_POST['cuenta']);
					if ($ch != '1') {
						$cuentagas = 0;
						$cuentaing = 0;
						$diferencia = 0;
						$_POST['dcuentas'][] = $_POST['cuenta'];
						$_POST['dncuentas'][] = $_POST['ncuenta'];
						$_POST['dfuentes'][] = $_POST['fuente'];
						$_POST['dcfuentes'][] = $_POST['cfuente'];
						$_POST['valor'] = $_POST['valor'];
						$_POST['dgastos'][] = $_POST['valor'];
						$_POST['dmetas'][] = $_POST['codmet'];
						$_POST['dnmetas'][] = $_POST['nommet'];
						$_POST['agregadet'] = 0;
						echo "
                                <script>
                                    document.form2.cuenta.value='';
                                    //document.form2.meta.value='';	
                                    //document.form2.nmeta.value='';								
                                    document.form2.ncuenta.value='';
                                    document.form2.fuente.value='';
                                    document.form2.cfuente.value='';
                                    document.form2.valor.value=0;
                                    document.form2.valorvl.value='';	
                                    document.form2.saldo.value='';			
                                    document.form2.cuenta.focus();	
                                </script>";
					} else {
						echo "<script>despliegamodalm('visible','2','Ya existe este Rubro en el CDP');</script>";
					}
				}
				?>
				<input type='hidden' name='elimina' id='elimina'>
				<?php
				// echo "<TR><TD>t :".count($_POST[dcuentas])."</TD></TR>";
				$co = "saludo1a";
				$co2 = "saludo2";
				$_POST['cuentagas'] = 0;
				for ($x = 0; $_POST['dcuentas'] != null && $x < count((array) $_POST['dcuentas']); $x++) {
					echo "
                        <input type='hidden' name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "'/>
                        <input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'/>
                        <input type='hidden' name='dcfuentes[]' value='" . $_POST['dcfuentes'][$x] . "'/>
                        <input type='hidden' name='dfuentes[]' value='" . $_POST['dfuentes'][$x] . "'/>
                        <input type='hidden' name='dmetas[]' value='" . $_POST['dmetas'][$x] . "'/>
                        <input type='hidden' name='dnmetas[]' value='" . $_POST['dnmetas'][$x] . "'/>
                        <input type='hidden' name='dgastos[]' value='" . $_POST['dgastos'][$x] . "'/>
                        <tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
                            <td>" . $_POST['dcuentas'][$x] . "</td>
                            <td>" . $_POST['dncuentas'][$x] . "</td>
                            <td>" . $_POST['dfuentes'][$x] . "</td>
                            <td>" . $_POST['dnmetas'][$x] . "</td>
						<td style='text-align:right;' onDblClick='llamarventana(this,$x)'>$ " . number_format((float) ($_POST['dgastos'][$x] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "</td>
                            <td style='text-align:center;'><a style='cursor:pointer' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td>
                        </tr>";
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
					$gas = $_POST['dgastos'][$x];
					$gas = $gas;
					$_POST['cuentagas'] = \App\LegacyNumber::of($_POST['cuentagas']) + \App\LegacyNumber::of($gas);
					$resultado = convertir($_POST['cuentagas']);
					$_POST['letras'] = $resultado . " Pesos";
				}
				echo "
					<input type='hidden' id='cuentagas' name='cuentagas' value='$_POST[cuentagas]'/>
					<input type='hidden' id='letras' name='letras' value='$_POST[letras]'/>
                    <tr class='$iter' style='text-align:right;'>
                        <td colspan='4'>Total:</td>
                        <td>$ " . number_format((float) ($_POST['cuentagas'] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "</td>
                    </tr>
                    <tr class='titulos2'>
						<td>Son:</td>
						<td colspan='5'>$resultado</td>
					</tr>";
				?>
			</table>
			<?php
			//***************PARTE PARA INSERTAR Y ACTUALIZAR LA INFORMACION
			if ($_POST['oculto'] == '2') {
				$scsolicita = eliminar_comillas($_POST['solicita']);
				$scobjeto = $_POST['objeto'];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
				if ($bloq >= 1) {
					$sqlr = "select count(*) from pptocdp where vigencia='$_POST[vigencia]' and consvigencia=$_POST[numero]";
					$res = mysqli_query($linkbd, $sqlr);
					while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						$numerorecaudos = $r[0];
					}
					if ($numerorecaudos == 0) {
						$nr = "1";
						//************** modificacion del presupuesto **************
						$sqlr = "INSERT INTO pptocdp (vigencia,consvigencia,fecha,valor,estado,solicita,objeto,saldo,tipo_mov,user) values('$_POST[vigencia]','$_POST[numero]', '$fechaf','$_POST[cuentagas]','S','$scsolicita','$scobjeto','$_POST[cuentagas]','201','" . $_SESSION['nickusu'] . "')";

						if (!mysqli_query($linkbd, $sqlr)) {
							$e = mysqli_error(mysqli_query($linkbd, $sqlr));
							echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petición: ');</script>";
						} else {

							for ($x = 0; $_POST['dcuentas'] != null && $x < count((array) $_POST['dcuentas']); $x++) {

								$sqlr = "update pptocuentaspptoinicial set saldos=saldos-" . $_POST['dgastos'][$x] . " where cuenta='" . $_POST['dcuentas'][$x] . "' and (vigencia=$vigusu or vigenciaf=$vigusu)";
								$res = mysqli_query($linkbd, $sqlr);
								$sqlr = "INSERT INTO pptocdp_detalle (vigencia,consvigencia,cuenta,fuente,valor,estado,saldo,saldo_liberado,tipo_mov) values('$_POST[vigencia]','$_POST[numero]','" . $_POST['dcuentas'][$x] . "','" . $_POST['dcfuentes'][$x] . "','" . $_POST['dgastos'][$x] . "','S','" . $_POST['dgastos'][$x] . "',0,'201')";
								$res = mysqli_query($linkbd, $sqlr);
								$sqlr = "INSERT INTO presucdpplandesarrollo (id_cdp,vigencia,codigo_meta,fecha,tipogasto,rubro) values($_POST[numero],$_POST[vigencia],'" . $_POST['dmetas'][$x] . "','$fechaf',$_POST[tipocuenta],'" . $_POST['dcuentas'][$x] . "')";
								mysqli_query($linkbd, $sqlr);
								//****crea comprobante presupuesto  cdp

								//echo $sqlr;



								echo "<script>despliegamodalm('visible','1','Se ha almacenado el CDP con Exito');</script>";
							}
							$sqlr = "INSERT INTO pptosaldocdp (cdp,saldo,vigencia) values('$_POST[numero]','$_POST[cuentagas]','$_POST[vigencia]')";
							mysqli_query($linkbd, $sqlr);
						}
					} else {
						echo "<script>despliegamodalm('visible','2','Ya Existe un CDP con este Numero');</script>";
					}
				} else {
					echo "<script>despliegamodalm('visible','2',' No Tiene los Permisos para Modificar este Documento');</script>";
				}
			} //*** if de control de guardado
			?>
		</div>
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

</html>