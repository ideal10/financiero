<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_bd();
$linkbd_v7 = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Contabilidad</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<style>
		.c9 input[type="checkbox"]:not(:checked),
		.c9 input[type="checkbox"]:checked {
			position: absolute !important;
			left: -9999px !important;
		}

		.c9 input[type="checkbox"]:not(:checked)+#t9,
		.c9 input[type="checkbox"]:checked+#t9 {
			position: relative !important;
			padding-left: 1.95em !important;
			cursor: pointer !important;
		}

		/* checkbox aspect */
		.c9 input[type="checkbox"]:not(:checked)+#t9:before,
		.c9 input[type="checkbox"]:checked+#t9:before {
			content: '' !important;
			position: absolute !important;
			left: 0 !important;
			top: -2 !important;
			width: 1.55em !important;
			height: 1.55em !important;
			border: 2px solid #ccc !important;
			background: #fff !important;
			border-radius: 4px !important;
			box-shadow: inset 0 1px 3px rgba(0, 0, 0, .1) !important;
		}

		/* checked mark aspect */
		.c9 input[type="checkbox"]:not(:checked)+#t9:after,
		.c9 input[type="checkbox"]:checked+#t9:after {
			content: url(imagenes/tilde.png) !important;
			position: absolute !important;
			top: .1em;
			left: .3em !important;
			font-size: 1.3em !important;
			line-height: 0.8 !important;
			color: #09ad7e !important;
			transition: all .2s !important;
		}

		/* checked mark aspect changes */
		.c9 input[type="checkbox"]:not(:checked)+#t9:after {
			opacity: 0 !important;
			transform: scale(0) !important;
		}

		.c9 input[type="checkbox"]:checked+#t9:after {
			opacity: 1 !important;
			transform: scale(1) !important;
		}

		/* disabled checkbox */
		.c9 input[type="checkbox"]:disabled:not(:checked)+#t9:before,
		.c9 input[type="checkbox"]:disabled:checked+#t9:before {
			box-shadow: none !important;
			border-color: #bbb !important;
			background-color: #ddd !important;
		}

		.c9 input[type="checkbox"]:disabled:checked+#t9:after {
			color: #999 !important;
		}

		.c9 input[type="checkbox"]:disabled+#t9 {
			color: #aaa !important;
		}

		/* accessibility */
		.c9 input[type="checkbox"]:checked:focus+#t9:before,
		.c9 input[type="checkbox"]:not(:checked):focus+#t9:before {
			border: 2px dotted blue !important;
		}

		/* hover style just for information */
		.c9 #t9:hover:before {
			border: 2px solid #029461 !important;
		}

		#t9 {
			background-color: white !important;
		}



		.c10 input[type="checkbox"]:not(:checked),
		.c10 input[type="checkbox"]:checked {
			position: absolute !important;
			left: -9999px !important;
		}

		.c10 input[type="checkbox"]:not(:checked)+#t10,
		.c10 input[type="checkbox"]:checked+#t10 {
			position: relative !important;
			padding-left: 1.95em !important;
			cursor: pointer !important;
		}

		/* checkbox aspect */
		.c10 input[type="checkbox"]:not(:checked)+#t10:before,
		.c10 input[type="checkbox"]:checked+#t10:before {
			content: '' !important;
			position: absolute !important;
			left: 0 !important;
			top: -2 !important;
			width: 1.55em !important;
			height: 1.55em !important;
			border: 2px solid #ccc !important;
			background: #fff !important;
			border-radius: 4px !important;
			box-shadow: inset 0 1px 3px rgba(0, 0, 0, .1) !important;
		}

		/* checked mark aspect */
		.c10 input[type="checkbox"]:not(:checked)+#t10:after,
		.c10 input[type="checkbox"]:checked+#t10:after {
			content: url(imagenes/tilde.png) !important;
			position: absolute !important;
			top: .1em;
			left: .3em !important;
			font-size: 1.3em !important;
			line-height: 0.8 !important;
			color: #09ad7e !important;
			transition: all .2s !important;
		}

		/* checked mark aspect changes */
		.c10 input[type="checkbox"]:not(:checked)+#t10:after {
			opacity: 0 !important;
			transform: scale(0) !important;
		}

		.c10 input[type="checkbox"]:checked+#t10:after {
			opacity: 1 !important;
			transform: scale(1) !important;
		}

		/* disabled checkbox */
		.c10 input[type="checkbox"]:disabled:not(:checked)+#t10:before,
		.c10 input[type="checkbox"]:disabled:checked+#t10:before {
			box-shadow: none !important;
			border-color: #bbb !important;
			background-color: #ddd !important;
		}

		.c10 input[type="checkbox"]:disabled:checked+#t10:after {
			color: #999 !important;
		}

		.c10 input[type="checkbox"]:disabled+#t10 {
			color: #aaa !important;
		}

		/* accessibility */
		.c10 input[type="checkbox"]:checked:focus+#t10:before,
		.c10 input[type="checkbox"]:not(:checked):focus+#t10:before {
			border: 2px dotted blue !important;
		}

		/* hover style just for information */
		.c10 #t10:hover:before {
			border: 2px solid #029461 !important;
		}

		#t10 {
			background-color: white !important;
		}
	</style>
	<script>
		function validatipo(e) {
			var id = e.id;
			var valor = document.form2.finaliza10.checked;
			var tieneHijos = document.getElementById('tieneHijos').value;
			if (id == 'finaliza9') {
				if (tieneHijos == '1') {
					alert('Tiene conceptos contables asociados.');
					document.form2.finaliza9.checked = true;
				} else {
					document.form2.finaliza10.checked = false;
					ocultar();
				}

			} else if (id == 'finaliza10') {
				if (tieneHijos == '1') {
					alert('Tiene conceptos contables asociados.');
					document.form2.finaliza10.checked = false;
				} else {
					document.form2.finaliza9.checked = false;
					mostrar();
				}
			}
			if (valor == false) {
				ocultar();
			}
		}

		function ocultar() {
			document.getElementById('obj1').style.display = 'none';
		}

		function mostrar() {

			document.getElementById('obj1').style.display = 'block';
		}

		function guardar() {
			var validacion01 = document.getElementById('numero').value
			var validacion02 = document.getElementById('nombre').value
			if (validacion01.trim() != '' && validacion02.trim() != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.numero.focus();
				document.form2.numero.select();
			}
		}

		function agregardetalle() {
			if (document.getElementById('fecha1').value != '') {
				validacion01 = document.getElementById('cuenta').value
				validacion02 = document.getElementById('cc').value
				if (validacion01.trim() != '' && validacion02.trim() != '') {
					document.getElementById('oculto').value = '9';
					document.form2.agregadet.value = 1;
					document.form2.submit();
				} else {
					despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar Detalle de Modalidad');
				}
			} else {
				alert('Falta digitar la Fecha');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar el Detalle de Modalidad', '2');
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

		function funcionmensaje() {
			document.location.href = "contra-modalidadedita.php?idproceso=" + document.getElementById('codigo').value;
		}

		function respuestaconsulta(estado, pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
				case "2":
					document.getElementById('oculto').value = '9';
					document.form2.submit();
					break;
			}
			document.form2.submit();
		}

		function buscacta(e) {

			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.getElementById('oculto').value = '9';
				document.form2.submit();

			}
		}

		function validar() {
			document.getElementById('oculto').value = '9';
			document.form2.submit();
		}
	</script>
	<script>
		function adelante(scrtop, numpag, limreg, filtro, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('numero').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('numero').value = next;
				var idcta = document.getElementById('numero').value;
				document.form2.action = "cont-editagastosoperacioncomercial.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('numero').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('numero').value = prev;
				var idcta = document.getElementById('numero').value;
				document.form2.action = "cont-editagastosoperacioncomercial.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('numero').value;
			location.href = "cont-buscagastosoperacioncomercial.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function validar3(formulario) {
			document.form2.action = "cont-editagastosoperacioncomercial.php";
			document.form2.submit();
		}

		function despliegamodal2(_valor, v) {
			if (document.form2.fecha1.value != '') {
				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if (_valor == "hidden") {
					document.getElementById('ventana2').src = "";
					document.form2.submit();
				} else {
					if (v == 1) {
						document.getElementById('ventana2').src = "cuentasin-ventana1.php?fecha=" + document.form2.fecha1.value;
					} else if (v == 2) {
						document.getElementById('ventana2').src = "cuentas-ventana2.php?fecha=" + document.form2.fecha1.value;
					} else if (v == 3) {
						document.getElementById('ventana2').src = "cuentas-ventana3.php?fecha=" + document.form2.fecha1.value;
					} else if (v == 4) {
						document.getElementById('ventana2').src = "cuentas-ventana4.php?fecha=" + document.form2.fecha1.value;
					}
				}
			} else {
				alert("Falta digitar la fehca");
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-gastosoperacioncomercial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='cont-buscagastosoperacioncomercial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	$linkbd = conectar_bd();
	if ($_GET['is'] != "") {
		echo "<script>document.getElementById('codrec').value=$_GET[is];</script>";
	}
	$sqlr = "select MIN(CONVERT(codigo, SIGNED INTEGER)), MAX(CONVERT(codigo, SIGNED INTEGER)) from conceptoscontables where conceptoscontables.tipo='GO' and conceptoscontables.modulo='3' ORDER BY CONVERT(codigo, SIGNED INTEGER)";
	$res = mysql_query($sqlr, $linkbd);
	$r = mysql_fetch_row($res);
	$_POST['minimo'] = $r[0];
	$_POST['maximo'] = $r[1];
	if ($_POST['oculto'] == "") {
		if ($_POST['codrec'] != "" || $_GET['is'] != "") {
			if ($_POST['codrec'] != "") {
				$sqlr = "select *from conceptoscontables where codigo='$_POST[codrec]' and conceptoscontables.tipo='GO' and conceptoscontables.modulo='3'";
			} else {
				$sqlr = "select *from conceptoscontables where codigo ='$_GET[is]' and conceptoscontables.tipo='GO' and conceptoscontables.modulo='3'";
			}
		} else {
			$sqlr = "select * from  conceptoscontables where conceptoscontables.tipo='GO' and conceptoscontables.modulo='3' ORDER BY CONVERT(codigo, SIGNED INTEGER) DESC";
		}
		$res = mysql_query($sqlr, $linkbd);
		$row = mysql_fetch_row($res);
		$_POST['numero'] = $row[0];
		$_POST['almacen'] = $row[4];
	}

	if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "9")) {
		$sqlr = "select * from conceptoscontables where conceptoscontables.codigo=$_POST[numero] and conceptoscontables.tipo='GO' and conceptoscontables.modulo='3' ";
		$res = mysql_query($sqlr, $linkbd);
		$cont = 0;
		while ($row = mysql_fetch_row($res)) {
			$_POST['nombre'] = $row[1];
			$_POST['numero'] = $row[0];
			$_POST['almacen'] = $row[4];
			$cont = $cont + 1;
		}
	}

	if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "9")) {
		unset($_POST['dcuentas']);
		unset($_POST['dncuentas']);
		unset($_POST['dccs']);
		unset($_POST['dcreditos']);
		unset($_POST['ddebitos']);
		unset($_POST['fecha']);
		unset($_POST['fecha1']);
		unset($_POST['cuenta']);
		unset($_POST['ncuenta']);
		$sqlr = "select  * from conceptoscontables_det where conceptoscontables_det.codigo=$_POST[numero]  and conceptoscontables_det.tipo='GO' and conceptoscontables_det.cuenta<>'' and conceptoscontables_det.modulo='3' order by conceptoscontables_det.fechainicial desc";
		$res = mysql_query($sqlr, $linkbd);
		$cont = 0;
		while ($row = mysql_fetch_assoc($res)) {
			$_POST['dcuentas'][$cont] = $row["cuenta"];
			$_POST['dccs'][$cont] = $row["cc"];
			$_POST['dncuentas'][$cont] = buscacuenta($row["cuenta"]);
			$_POST['ddebitos'][$cont] = $row["debito"];
			$_POST['dcreditos'][$cont] = $row["credito"];
			$_POST['fecha'][$cont] = $row["fechainicial"];
			$cont = $cont + 1;
		}

		$_POST['tieneHijos'] = 0;
		$sqlr = "SELECT principal, asociado_a FROM conceptoscontableshermanos WHERE codigo = '$_POST[numero]' AND tipo='GO'";
		$res = mysqli_query($linkbd_v7, $sqlr);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

		if ($row[0] == 1) {
			$sqlrh = "SELECT asociado_a FROM  conceptoscontableshermanos WHERE asociado_a='$_POST[numero]' AND tipo='GO'";
			$resh = mysqli_query($linkbd_v7, $sqlrh);
			$rowh = $resh instanceof \mysqli_result ? mysqli_fetch_row($resh) : null;
			if ($rowh[0] != '') {
				$_POST['tieneHijos'] = 1;
			}

			unset($_POST['finaliza10']);
			$_POST['finaliza9'] = "checked";
		} else if ($row[1] != '') {
			unset($_POST['finaliza9']);
			$_POST['finaliza10'] = "checked";
			$_POST['conceptoContableHermano'] = $row[1];
		} else {
			unset($_POST['finaliza10']);
			unset($_POST['finaliza9']);
		}
	}

	//NEXT
	$sqln = "select *from conceptoscontables WHERE codigo > '$_POST[numero]' and conceptoscontables.tipo='GO' and conceptoscontables.modulo='3' ORDER BY codigo ASC LIMIT 1";
	$resn = mysql_query($sqln, $linkbd);
	$row = mysql_fetch_row($resn);
	$next = "'" . $row[0] . "'";
	//PREV
	$sqlp = "select *from conceptoscontables WHERE codigo < '$_POST[numero]' and conceptoscontables.tipo='GO' and conceptoscontables.modulo='3' ORDER BY codigo DESC LIMIT 1";
	$resp = mysql_query($sqlp, $linkbd);
	$row = mysql_fetch_row($resp);
	$prev = "'" . $row[0] . "'";

	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php //**** busca cuenta
		if ($_POST['bc'] == '1') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		//**** busca centro costo
		if ($_POST['bcc'] == '1') {
			$nresul = buscacentro($_POST['cc']);
			if ($nresul != '') {
				$_POST['ncc'] = $nresul;
			} else {
				$_POST['ncc'] = "";
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">.: Editar Gasto de Operaci&oacute;n Comercial </td>
				<td width="61" class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="119" class="saludo1">Codigo:</td>
				<td style="width:15%" valign="middle">
					<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
					<input type="text" id="numero" name="numero" style="width:60%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['numero'] ?>" onClick="document.getElementById('numero').focus();document.getElementById('numero').select();">
					<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" id="maximo">
					<input type="hidden" value="<?php echo $_POST['minimo'] ?>" name="minimo" id="minimo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
					<input type="hidden" value="<?php echo $_POST['defecto'] ?>" name="defecto" id="defecto">
					<input type="hidden" value="<?php echo $_POST['tieneHijos'] ?>" name="tieneHijos" id="tieneHijos">
				</td>
				<td width="119" class="saludo1">Nombre:</td>
				<td width="160" valign="middle"><input type="text" id="nombre" name="nombre" size="50"
						onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nombre'] ?>" onClick="document.getElementById('acuerdo').focus();document.getElementById('acuerdo').select();"></td>
				<td class="saludo1" width="110">Tipo:</td>
				<td style="width: 8%"><input name="tipo" value="Gasto" size="10" type="text"><input name="tipogo" value="GO" size="10" type="hidden"></td>
				<!-- <td class="saludo1" width="110" style="text-align: center">Almacen:</td>
		  <td><input name="almacen" id="almacen"  type="checkbox" style="max-height: 15px" <?php if (!empty($_POST['almacen'])) {
																								echo "checked ";
																							} ?> ></td> -->
			</tr>
			<tr>
				<td class="saludo1">Correlacion:</td>
				<td colspan="2" style="background-color: #97F0C2 !important;">

					<div style="display:inline-block; background-color: #97F0C2 !important;margin-left: 14%">
						<label style="background-color: #97F0C2 !important">Principal</label>
					</div>
					<div class="c9" style="display:inline-block; border-right: 1px solid gray">
						<input type="checkbox" id="finaliza9" name="finaliza9" <?php if (isset($_POST['finaliza9'])) {
																					echo "checked";
																				} ?> value="<?php echo $_POST['finaliza9'] ?>" onChange="validatipo(this)" /><label for="finaliza9" id="t9"></label>
					</div>

					<div style="display:inline-block; background-color: #97F0C2 !important;margin-right: 1% ">
						<label style="background-color: #97F0C2 !important">Asociado a:</label>
					</div>
					<div class="c10" style="display:inline-block; ">
						<input type="checkbox" id="finaliza10" name="finaliza10" <?php if (isset($_POST['finaliza10'])) {
																						echo "checked";
																					} ?> value="<?php echo $_POST['finaliza10'] ?>" onChange="validatipo(this)" /><label for="finaliza10" id="t10"></label>
					</div>

				</td>
				<td>
					<?php
					$noMuestra = "";
					if (isset($_POST['finaliza10'])) {
					?>
						<script>
							document.getElementById('obj1').style.display = 'block';
						</script>
					<?php
					} else {
					?>
						<script>
							document.getElementById('obj1').style.display = 'none';
						</script>
					<?php
						$noMuestra = "style='display:none'";
					}
					?>
					<div id='obj1' <?php echo $noMuestra; ?>>
						<select name="conceptoContableHermano" style="width:96%;" onChange="validar()" onKeyUp="return tabular(event,this)">
							<option value="">Seleccione ...</option>
							<?php
							$linkbd = conectar_bd();
							$sqlr = "SELECT C.codigo, C.nombre FROM conceptoscontables C, conceptoscontableshermanos CH WHERE C.modulo = '3' AND C.tipo='GO' AND C.codigo = CH.codigo  AND C.modulo = CH.modulo AND CH.tipo = C.tipo AND CH.principal='1'";
							$res = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($res)) {
								if ("$row[0]" == $_POST['conceptoContableHermano']) {
									echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
								} else {
									echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
								}
							}
							?>
						</select>
					</div>
				</td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td colspan="6" class="titulos2">Crear Detalle Gasto de Operaci&oacute;n Comercial</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">Fecha Inicial:</td>
				<td style="width:10%;">
					<input name="fecha1" type="text" id="fecha1" title="YYYY-MM-DD" style="width:75%;" value="<?php echo $_POST['fecha1']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="2" />&nbsp;<a href="#" onClick="displayCalendarFor('fecha1');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td>
				<td class="saludo1">Cuenta: </td>
				<td valign="middle">
					<input name="cuenta" id="cuenta" type="text" value="<?php echo $_POST['cuenta'] ?>" onKeyUp="return tabular(event,this) " style="width:75%;" onBlur="buscacta(event)"><input type="hidden" value="" name="bc" id="bc">
					<input name="cuenta_" type="hidden" value="<?php echo $_POST['cuenta_'] ?>">&nbsp;<img src="imagenes/find02.png" style="width:20px;" onClick="despliegamodal2('visible',1);" title="Buscar cuenta" class="icobut" />
				</td>
				<td><input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" size="85" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">Tipo:</td>
				<td><select style="width:90%;" name="debcred">
						<option value="1" <?php if ($_POST['debcred'] == '1') echo "SELECTED"; ?>>Debito</option>
					</select></td>
				<td class="saludo1">CC:</td>
				<td>
					<select name="cc" id="cc" style="width:85%;" onChange="validar()" onKeyUp="return tabular(event,this)">
						<?php
						$linkbd = conectar_bd();
						$sqlr = "select *from centrocosto where estado='S' ORDER BY ID_CC";
						$res = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($res)) {
							echo "<option value=$row[0] ";
							$i = $row[0];

							if ($i == $_POST['cc']) {
								echo "SELECTED";
							}
							echo ">" . $row[0] . " - " . $row[1] . "</option>";
						}
						?>
					</select>
				</td>
				<td><input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet">
					<?php
					if (!$_POST['oculto']) {
					?>
						<script>
							//document.form2.cc.focus();
						</script>
						<?php
					}

					if ($_POST['bc'] == '1') {
						$nresul = buscacuenta($_POST['cuenta']);
						if ($nresul != '') {
							$_POST['ncuenta'] = $nresul;
						?>
							<script>
								document.getElementById('debcred').focus();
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
					//*** centro  costo
					if ($_POST['bcc'] == '1') {
						$nresul = buscacentro($_POST['cc']);
						if ($nresul != '') {
							$_POST['ncc'] = $nresul;
						?>
							<script>
								document.getElementById('cuenta').focus();
								document.getElementById('cuenta').select();
							</script>
						<?php
						} else {
							$_POST['ncc'] = "";
						?>
							<script>
								alert("Centro de Costos Incorrecto");
								document.form2.cc.focus();
							</script>
					<?php
						}
					}

					?>
					<input type="hidden" value="0" name="oculto" id="oculto">
				</td>

			</tr>
			<tr>

			</tr>
			<tr>

			</tr>
		</table>
		<div class="subpantalla" style="height:52%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">Detalle Gasto de Operaci&oacute;n Comercial</td>
				</tr>
				<tr>
					<td class="titulos2">Fecha</td>
					<td class="titulos2">CC</td>
					<td class="titulos2">Cuenta</td>
					<td class="titulos2">Nombre Cuenta</td>
					<td class="titulos2">Debito</td>
					<td class="titulos2">Credito</td>
					<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
				</tr>
				<?php
				if ($_POST['elimina'] != '') {

					$posi = $_POST['elimina'];
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dccs'][$posi]);
					unset($_POST['fecha'][$posi]);
					unset($_POST['dcreditos'][$posi]);
					unset($_POST['ddebitos'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
					$_POST['fecha'] = is_array($_POST['fecha']) ? array_values($_POST['fecha']) : null;
					$_POST['dcreditos'] = is_array($_POST['dcreditos']) ? array_values($_POST['dcreditos']) : null;
					$_POST['ddebitos'] = is_array($_POST['ddebitos']) ? array_values($_POST['ddebitos']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$cuentacred = 0;
					$cuentadeb = 0;
					$diferencia = 0;
					$_POST['dcuentas'][] = $_POST['cuenta'];
					$_POST['dncuentas'][] = $_POST['ncuenta'];
					$_POST['dccs'][] = $_POST['cc'];
					$_POST['fecha'][] = $_POST['fecha1'];
					if ($_POST['debcred'] == 1) {
						$_POST['dcreditos'][] = 'N';
						$_POST['ddebitos'][] = "S";
					} else {
						$_POST['dcreditos'][] = 'S';
						$_POST['ddebitos'][] = "N";
					}
					$_POST['agregadet'] = 0;
				?>
					<script>
						//document.form2.cuenta.focus();	
						document.form2.cc.select();
						document.form2.cc.value = "";
					</script>
				<?php
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
		<td><input name='fecha[]' value='" . $_POST['fecha'][$x] . "' type='text' size='8' readonly class='inpnovisibles'></td>
		<td><input name='dccs[]' value='" . $_POST['dccs'][$x] . "' type='text' size='2' readonly class='inpnovisibles'></td>
		<td><input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' size='8' readonly class='inpnovisibles'></td>
		<td><input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text' size='70' readonly class='inpnovisibles'></td>
		<td><input name='ddebitos[]' value='" . $_POST['ddebitos'][$x] . "' type='text' size='3' onDblClick='llamarventanadeb(this,$x)' readonly class='inpnovisibles'></td>
		<td><input name='dcreditos[]' value='" . $_POST['dcreditos'][$x] . "' type='text' size='3' onDblClick='llamarventanacred(this,$x)' readonly class='inpnovisibles'></td>
		<td><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td></tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
				<tr></tr>
			</table>

			<?php
			//********** GUARDAR EL COMPROBANTE ***********
			if ($_POST['oculto'] == '2') {
				$almacen = "N";

				if (!empty($_POST['almacen'])) {
					$almacen = "S";
				} elseif ($_POST['almacen'] == '') {
					$almacen = "";
				}

				$sqlrDelete = "DELETE FROM conceptoscontableshermanos WHERE codigo='$_POST[numero]' AND tipo='$_POST[tipogo]'";
				mysqli_query($linkbd_v7, $sqlrDelete);
				if (isset($_POST['finaliza9'])) {
					$sql = "INSERT INTO conceptoscontableshermanos (codigo, modulo, tipo, principal,usuario) VALUES ('$_POST[numero]','3','$_POST[tipogo]', '1','" . $_SESSION['nickusu'] . "')";
					mysqli_query($linkbd_v7, $sql);
				} else if (isset($_POST['finaliza10'])) {
					$sql = "INSERT INTO conceptoscontableshermanos (codigo, modulo, tipo, asociado_a,usuario) VALUES ('$_POST[numero]','3','$_POST[tipogo]', '" . $_POST['conceptoContableHermano'] . "','" . $_SESSION['nickusu'] . "')";
					mysqli_query($linkbd_v7, $sql);
				}

				//**** crear el detalle del concepto
				$linkbd = conectar_bd();
				$sqlr = "delete from conceptoscontables_det where codigo='" . $_POST['numero'] . "' and tipo='$_POST[tipogo]' and modulo ='3'";
				mysql_query($sqlr, $linkbd);
				$sqlr = "delete from conceptoscontables where codigo='" . $_POST['numero'] . "' and tipo='$_POST[tipogo]' and modulo ='3'";
				mysql_query($sqlr, $linkbd);

				$sqlr = "insert into conceptoscontables (codigo,nombre,modulo,tipo,almacen) values ('$_POST[numero]','$_POST[nombre]',3,'$_POST[tipogo]','$almacen')";
				//echo $sqlr;
				if (!mysql_query($sqlr, $linkbd)) {
					echo "<table class='inicio'><tr><td class='saludo1'><center>No Se ha Almacenado con Exito El Gasto de Operaci&oacute;n Comercial, Error: $sqlr </center></td></tr></table>";
				} else {
					echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Almacenado con Exito El Gasto de Operaci&oacute;n Comercial</center></td></tr></table>";
				}
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'][$x], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$sqlr = "insert into conceptoscontables_det (codigo,tipo,tipocuenta,cuenta,cc,debito,credito,estado,modulo,fechainicial) values ('$_POST[numero]','$_POST[tipogo]','N','" . $_POST['dcuentas'][$x] . "','" . $_POST['dccs'][$x] . "','" . $_POST['ddebitos'][$x] . "','" . $_POST['dcreditos'][$x] . "','S','3','" . $_POST['fecha'][$x] . "')";
					$res = mysql_query($sqlr, $linkbd);
				}
			}
			?>
		</div>
	</form>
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
				var confirma = confirm('�Realmente desea cambiar la vigencia?');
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
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
			</IFRAME>
		</div>
	</div>
	</div>
	</div>
</body>

</html>