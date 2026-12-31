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

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
ini_set('max_execution_time', 100000);
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<script>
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
			document.location.href = "teso-buscareportecobropredial.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.buscav.value = '';

					document.form2.submit();
					break;
			}
		}

		function pdf() {
			document.form2.action = "pdfcobropredial_masivo.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excel() {
			document.form2.action = "xlscobropredial_masivo.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscar() {
			document.form2.buscav.value = '1';
			document.form2.submit();
		}

		function buscavigencias(objeto) {
			document.form2.buscav.value = '1';
			document.form2.buscarvig.value = '1';
			vvigencias = document.getElementsByName('dselvigencias[]');
			vtotalpred = document.getElementsByName("dpredial[]");
			vtotaliqui = document.getElementsByName("dhavaluos[]");
			vtotalbomb = document.getElementsByName("dimpuesto1[]");
			vtotalmedio = document.getElementsByName("dimpuesto2[]");
			vtotalintp = document.getElementsByName("dipredial[]");
			vtotalintb = document.getElementsByName("dinteres1[]");
			vtotalintma = document.getElementsByName("dinteres2[]");
			vtotaldes = document.getElementsByName("ddescuentos[]");
			sumar = 0;
			sumarp = 0;
			sumarb = 0;
			sumarma = 0;
			sumarint = 0;
			sumarintp = 0;
			sumarintb = 0;
			sumarintma = 0;
			sumardes = 0;
			for (x = 0; x < vvigencias.length; x++) {
				if (vvigencias.item(x).checked) {
					sumar = sumar + parseFloat(vtotaliqui.item(x).value);
					sumarp = sumarp + parseFloat(vtotalpred.item(x).value);
					sumarb = sumarb + parseFloat(vtotalbomb.item(x).value);
					sumarma = sumarma + parseFloat(vtotalmedio.item(x).value);
					sumarint = sumarint + parseFloat(vtotalintp.item(x).value) + parseFloat(vtotalintb.item(x).value) + parseFloat(vtotalintma.item(x).value);
					sumarintp = sumarintp + parseFloat(vtotalintp.item(x).value);
					sumarintb = sumarintb + parseFloat(vtotalintb.item(x).value);
					sumarintma = sumarintma + parseFloat(vtotalintma.item(x).value);
					sumardes = sumardes + parseFloat(vtotaldes.item(x).value);
				}
			}

			document.form2.totliquida.value = sumar;
			document.form2.totliquida2.value = sumar;
			document.form2.totpredial.value = sumarp;
			document.form2.totbomb.value = sumarb;
			document.form2.totamb.value = sumarma;
			document.form2.totint.value = sumarint;
			document.form2.intpredial.value = sumarintp;
			document.form2.intbomb.value = sumarintb;
			document.form2.intamb.value = sumarintma;
			document.form2.totdesc.value = sumardes;
		}

		function refrescar() {
			document.form2.excel.value = "";
			document.form2.action = "";
			document.form2.target = "";
			//document.form2.submit();
		}

		function guardar() {
			if (document.form2.codcat.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm4('visible', '2', 'Falta informaci\xf3n para poder guardar')
				document.form2.nombre.focus();
				document.form2.nombre.select();
			}
		}
	</script>

	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />

	<script>
		var valordeuda = document.getElementById('valordeuda').value;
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
			<button type="button" onclick="location.href='teso-reportecobropredial_masivo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscareportecobropredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-gestioncobropredial'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	$vigencia = $vigusu;

	if (0 > diferenciamesesfechas_f2($_POST['fecha'], $_POST['fechaav'])) {
	?>
		<script>
			alert("LA FECHA DE PROYECCION DE LIQUIDACION NO PUEDE SER MENOR A LA FECHA ACTUAL");
		</script>
	<?php
		$_POST['fechaav'] = $_POST['fecha'];
	}
	//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
	if (!$_POST['oculto']) {
		$_POST['var1'] = 0;
		$_POST['var2'] = 0;
		$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='BASE_PREDIAL' ";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['basepredial'] = $row[0];
		}
		$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='BASE_PREDIALAMB' ";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['basepredialamb'] = $row[0];
		}
		$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='NORMA_PREDIAL' ";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['aplicapredial'] = $row[0];
		}
		$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='DESC_INTERESES' ";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['vigmaxdescint'] = $row[0];
			$_POST['porcdescint'] = $row[1];
			$_POST['aplicadescint'] = $row[2];
		}
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['fechaav'] = $_POST['fecha'];
		$_POST['vigencia'] = $vigusu;
		$check1 = "checked";
		$sqlr = "select *from tesotasainteres where vigencia='$vigusu'";
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$tasam = [];
		$errorcar = [];
		$errorvig = [];
		$tasam[0] = $r[14];
		$tasam[1] = $r[15];
		$tasam[2] = $r[16];
		$tasam[3] = $r[17];
		$tasamoratoria[0] = 0;
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);

		//$fechaactual=$fecha[3]."-".$fecha[2]."-".$fecha[1];
		//$fecha[2]=round($fecha[2],0);
		//echo "<br>ve:".round($fecha[2],0);
		if ($fecha[2] <= 3) {
			$tasamoratoria[0] = $tasam[0];
		} else {
			if ($fecha[2] <= 6) {
				$tasamoratoria[0] = $tasam[1];
			} else {
				if ($fecha[2] <= 9) {
					$tasamoratoria[0] = $tasam[2];
				} else {
					$tasamoratoria[0] = $tasam[3];
				}
			}
		}
		$_POST['tasamora'] = $tasamoratoria[0];
		if (\App\LegacyNumber::of($_POST['tasamora']) == 0) {
			echo "<script>despliegamodalm('visible','2','LA TASA DE INTERES DE MORA ES CERO (0) POR FAVOR ACTUALIZAR EL VALOR');</script>";
		}
		$_POST['tasa'] = 0;
		$_POST['predial'] = 0;
		$_POST['descuento'] = 0;
		$condes = 0;
		//***** BUSCAR FECHAS DE INCENTIVOS
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
		$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
		$sqlr = "select *from tesodescuentoincentivo where vigencia='$vigusu' and ingreso='01' and estado='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = ($res ? mysqli_fetch_row($res) : null)) {
			if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
				$_POST['descuento'] = $r[2];
				$condes = 1;
			} elseif ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
				$_POST['descuento'] = $r[3];
				$condes = 1;
			} elseif ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
				$_POST['descuento'] = $r[4];
				$condes = 1;
			} elseif ($fechaactual > $r[19] && $fechaactual <= $r[20]) {
				$_POST['descuento'] = $r[16];
				$condes = 1;
			} elseif ($fechaactual > $r[21] && $fechaactual <= $r[22]) {
				$_POST['descuento'] = $r[17];
				$condes = 1;
			} elseif ($fechaactual > $r[23] && $fechaactual <= $r[24]) {
				$_POST['descuento'] = $r[18];
				$condes = 1;
			} else {
				if ($r[24] != "0000-00-00") {
					$ulfedes = explode("-", $r[24]);
				} elseif ($r[22] != "0000-00-00") {
					$ulfedes = explode("-", $r[22]);
				} elseif ($r[20] != "0000-00-00") {
					$ulfedes = explode("-", $r[20]);
				} elseif ($r[12] != "0000-00-00") {
					$ulfedes = explode("-", $r[12]);
				} elseif ($r[10] != "0000-00-00") {
					$ulfedes = explode("-", $r[10]);
				} else {
					$ulfedes = explode("-", $r[8]);
				}
			}
		}
		//*************cuenta caja
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['cuentacaja'] = $row[0];
		}
		$sqlr = "select max(numerotipo) from comprobante_cab where tipo_comp='8' ";
		$res = mysqli_query($linkbd, $sqlr);
		$consec = 0;
		while ($r = ($res ? mysqli_fetch_row($res) : null)) {
			$consec = $r[0];
		}
		$consec += 1;
		$_POST['idcomp'] = $consec;
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['fechaav'] = $fec;
		$_POST['valor'] = 0;
	} else {
		$sqlr = "select *from tesotasainteres where vigencia=" . $vigusu;
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$tasam = [];
		$tasam[0] = $r[14];
		$tasam[1] = $r[15];
		$tasam[2] = $r[16];
		$tasam[3] = $r[17];
		$tasamoratoria[0] = 0;
		$sqlr = "select * from tesotasainteres where vigencia='$vigusu'";
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$tasam = [];
		$tasam[0] = $r[14];
		$tasam[1] = $r[15];
		$tasam[2] = $r[16];
		$tasam[3] = $r[17];
		$tasamoratoria[0] = 0;
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaav'], $fecha);

		//$fechaactual=$fecha[3]."-".$fecha[2]."-".$fecha[1];
		//echo $fecha[2];
		if ($fecha[2] <= 3) {
			$tasamoratoria[0] = $tasam[0];
		} else {
			if ($fecha[2] <= 6) {
				$tasamoratoria[0] = $tasam[1];
			} else {
				if ($fecha[2] <= 9) {
					$tasamoratoria[0] = $tasam[2];
				} else {
					$tasamoratoria[0] = $tasam[3];
				}
			}
		}
		$_POST['tasamora'] = $tasamoratoria[0];
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaav'], $fecha);
		$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
		$condes = 0;
		$sqlr = "select *from tesodescuentoincentivo where vigencia='$vigusu' and ingreso='01' and estado='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = ($res ? mysqli_fetch_row($res) : null)) {
			if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
				$_POST['descuento'] = $r[2];
				$condes = 1;
			} elseif ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
				$_POST['descuento'] = $r[3];
				$condes = 1;
			} elseif ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
				$_POST['descuento'] = $r[4];
				$condes = 1;
			} elseif ($fechaactual > $r[19] && $fechaactual <= $r[20]) {
				$_POST['descuento'] = $r[16];
				$condes = 1;
			} elseif ($fechaactual > $r[21] && $fechaactual <= $r[22]) {
				$_POST['descuento'] = $r[17];
				$condes = 1;
			} elseif ($fechaactual > $r[23] && $fechaactual <= $r[24]) {
				$_POST['descuento'] = $r[18];
				$condes = 1;
			} else {
				if ($r[24] != "0000-00-00") {
					$ulfedes = explode("-", $r[24]);
				} elseif ($r[22] != "0000-00-00") {
					$ulfedes = explode("-", $r[22]);
				} elseif ($r[20] != "0000-00-00") {
					$ulfedes = explode("-", $r[20]);
				} elseif ($r[12] != "0000-00-00") {
					$ulfedes = explode("-", $r[12]);
				} elseif ($r[10] != "0000-00-00") {
					$ulfedes = explode("-", $r[10]);
				} else {
					$ulfedes = explode("-", $r[8]);
				}
			}
		}
	}

	switch ($_POST['tabgroup1']) {
		case 1:
			$check1 = 'checked';
			break;
		case 2:
			$check2 = 'checked';
			break;
		case 3:
			$check3 = 'checked';
	}
	$sq = "select interespredial, cobro_ambiental, cobro_bomberil  from tesoparametros ";
	$result = mysqli_query($linkbd, $sq);
	$rw = ($result ? mysqli_fetch_row($result) : null);
	$interespredial = $rw[0];
	$_POST['cobro_ambiental'] = $rw[1];
	$_POST['cobro_bomberil'] = $rw[2];
	?>
	<form name="form2" method="post" action="teso-reportecobropredial_masivo.php">
		<?php
		$sqlr = "Select max(idconsulta) from tesocobroreporte";
		$res = mysqli_query($linkbd, $sqlr);
		$row = ($res ? mysqli_fetch_row($res) : null);
		$_POST['idconsul'] = $row[0] + 1;

		$sqlr = "select *from configbasica where estado='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$nit = $row[0];
			$rs = $row[1];
			$nalca = $row[6];
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="9">Liquidar Predial Masivo</td>
				<td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Busqueda No:</td>
				<td><input name="numpredial" type="text" value="<?php echo $_POST['idconsul'] ?>" size="8" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>

				<td class="saludo1">Fecha:</td>
				<td><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" style="width: 65%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>

				<td class="saludo1">Vigencia:</td>
				<td><input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="2" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>

				<td class="saludo1">Tasa Interes Mora:</td>
				<td><input name="tasamora" type="text" value="<?php echo $_POST['tasamora'] ?>" size="5" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>%</td>
			</tr>
			<tr>
				<td class="saludo1">Proy Liquidaci&oacuten:</td>
				<td><input name="fechaav" type="text" value="<?php echo $_POST['fechaav'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" readonly> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a></td>

				<td width="128" class="saludo1">Codigo Catastral Inicial:</td>
				<td><input id="codcat" type="text" name="codcat" size="20" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codcat'] ?>"><input type="hidden" value="0" name="bt"> <a href="#" onClick="	mypop=window.open('catastral-ventana2.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a><input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" name="oculto"></td>


				<td width="128" class="saludo1">Codigo Catastral Final:</td>
				<td><input id="codcat2" type="text" name="codcat2" size="20" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codcat2'] ?>"><a href="#" onClick="mypop=window.open('catastral-ventana3.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>
				<input type="hidden" name="chacuerdo" value="1" />
				<input type="hidden" name="bt" value="0" />
				<input type="hidden" name="basepredial" value="<?php echo  $_POST['basepredial'] ?>" />
				<input type="hidden" name="basepredialamb" value="<?php echo  $_POST['basepredialamb'] ?>" />
				<input type="hidden" name="aplicapredial" value="<?php echo  $_POST['aplicapredial'] ?>" />
				<input type="hidden" name="vigmaxdescint" value="<?php echo  $_POST['vigmaxdescint'] ?>" />
				<input type="hidden" name="porcdescint" value="<?php echo  $_POST['porcdescint'] ?>" />
				<input type="hidden" name="aplicadescint" value="<?php echo  $_POST['aplicadescint'] ?>" />
				<input name="cobro_ambiental" type="hidden" value="<?php echo @$_POST['cobro_ambiental'] ?> ">
				<input name="cobro_bomberil" type="hidden" value="<?php echo @$_POST['cobro_bomberil'] ?>">
				<td class="saludo1">Deuda superior a:</td>
				<td><input name="deudasuperior" id="deudasuperior" type="text" value="<?php echo "$_POST[deudasuperior]"; ?>" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"></td>

				<td>
					<input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav" id="buscav">
					<input type="button" name="buscarb" id="buscarb" value="   Buscar   " onclick="buscar()">
				</td>
			</tr>
			<tr>
				<td class="saludo1" style='width:10%'>Tipo:</td>
				<td>
					<select name="tipop">
						<option value="">Seleccione ...</option>
						<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano</option>
						<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural</option>
					</select>
				</td>
				<td class="saludo1" style='width:10%'>Cantidad vigencias Deuda:</td>
				<td>
					<select name="anosdeuda" style="width: 65%">
						<option value="">Seleccione ...</option>
						<option value="1" <?php if ($_POST['anosdeuda'] == '1') echo "SELECTED" ?>>1</option>
						<option value="2" <?php if ($_POST['anosdeuda'] == '2') echo "SELECTED" ?>>2</option>
						<option value="3" <?php if ($_POST['anosdeuda'] == '3') echo "SELECTED" ?>>3</option>
						<option value="4" <?php if ($_POST['anosdeuda'] == '4') echo "SELECTED" ?>>4</option>
						<option value="5" <?php if ($_POST['anosdeuda'] == '5') echo "SELECTED" ?>>5</option>
						<option value="6" <?php if ($_POST['anosdeuda'] == '6') echo "SELECTED" ?>>6</option>
						<option value="7" <?php if ($_POST['anosdeuda'] == '7') echo "SELECTED" ?>>7</option>
						<option value="8" <?php if ($_POST['anosdeuda'] == '8') echo "SELECTED" ?>>8</option>
						<option value="9" <?php if ($_POST['anosdeuda'] == '9') echo "SELECTED" ?>>9</option>
						<option value="11" <?php if ($_POST['anosdeuda'] == '11') echo "SELECTED" ?>>11</option>
						<option value="12" <?php if ($_POST['anosdeuda'] == '12') echo "SELECTED" ?>>12</option>
						<option value="13" <?php if ($_POST['anosdeuda'] == '13') echo "SELECTED" ?>>13</option>
						<option value="14" <?php if ($_POST['anosdeuda'] == '14') echo "SELECTED" ?>>14</option>
						<option value="15" <?php if ($_POST['anosdeuda'] == '15') echo "SELECTED" ?>>15</option>
						<option value="16" <?php if ($_POST['anosdeuda'] == '16') echo "SELECTED" ?>>16</option>
					</select>
				</td>
				<td class="saludo1" style='width:10%'>Vigencia Limite</td>
				<td>
					<select name="tipov">
						<option value="2023">2023</option>
						<option value="2022" <?php if ($_POST['tipov'] == '2022') echo "SELECTED" ?>>2022</option>
						<option value="2021" <?php if ($_POST['tipov'] == '2021') echo "SELECTED" ?>>2021</option>
						<option value="2020" <?php if ($_POST['tipov'] == '2020') echo "SELECTED" ?>>2020</option>
						<option value="2019" <?php if ($_POST['tipov'] == '2019') echo "SELECTED" ?>>2019</option>
						<option value="2018" <?php if ($_POST['tipov'] == '2018') echo "SELECTED" ?>>2018</option>
						<option value="2017" <?php if ($_POST['tipov'] == '2017') echo "SELECTED" ?>>2017</option>
						<option value="2016" <?php if ($_POST['tipov'] == '2016') echo "SELECTED" ?>>2016</option>
						<option value="2015" <?php if ($_POST['tipov'] == '2015') echo "SELECTED" ?>>2015</option>
					</select>
				</td>
			</tr>
		</table>

		<div class="subpantallac6">
			<table class="inicio">
				<tr>
					<td colspan="12" class="titulos">Periodos a Liquidar </td>
				</tr>
				<tr>
					<td class="titulos2">Vigencia</td>
					<td class="titulos2">Codigo Catastral</td>
					<td class="titulos2">Predial</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Sobretasa Bombe</td>
					<td class="titulos2">Intereses</td>
					<?php
					/* if($_POST['cobro_ambiental'] != 'S'){
								echo "<td class='titulos2'>Sobretasa Amb</td>
										<td class='titulos2'>Intereses</td>";
							}
							if($_POST['tcobroalumbrado']=='S' && $_POST['tipop']=='rural'){
								echo "<td class='titulos2'>Alumbrado Publico</td>";
							} */
					?>
					<td class="titulos2">Sobretasa Amb</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Descuentos</td>
					<td class="titulos2">Valor Total</td>
					<td class="titulos2">Dias Mora</td>
				</tr>
				<?php
				if ($_POST['buscav'] == '1') {
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$crit01 = '';
					if ($_POST['tipop'] != '') {
						$crit01 = "AND tesopredios.tipopredio='$_POST[tipop]'";
					}
					$cantidad = $_POST['anosdeuda'];

					if (!empty($cantidad)) {
						$sqlr = "select tesopredios.cedulacatastral, tesopredios.clasifica,tesopredios.tipopredio,tesopredios.nombrepropietario,tesopredios.vigencia from tesopredios where tesopredios.cedulacatastral between '$_POST[codcat]' and '$_POST[codcat2]' and tesopredios.estado='S' AND tesopredios.DOCUMENTO<>'$nit' AND tesopredios.nombrepropietario NOT LIKE '%NACION%' AND tesopredios.nombrepropietario NOT LIKE '%MUNICIPIO%' $crit01 GROUP BY tesopredios.cedulacatastral  ORDER BY tesopredios.cedulacatastral  ";
					} else {
						$sqlr = "select tesopredios.cedulacatastral, tesopredios.clasifica,tesopredios.tipopredio,tesopredios.nombrepropietario,tesopredios.vigencia from tesopredios where tesopredios.cedulacatastral between '$_POST[codcat]' and '$_POST[codcat2]' and tesopredios.estado='S' AND tesopredios.DOCUMENTO<>'$nit' AND tesopredios.nombrepropietario NOT LIKE '%NACION%' AND tesopredios.nombrepropietario NOT LIKE '%MUNICIPIO%' $crit01 GROUP BY tesopredios.cedulacatastral  ORDER BY tesopredios.cedulacatastral  ";
					}

					//echo $sqlr;
					$resp = mysqli_query($linkbd, $sqlr);
					$cv = 0;
					$xpm = 0;
					$sq = "select interespredial from tesoparametros ";
					$result = mysqli_query($linkbd, $sq);
					$rw = ($result ? mysqli_fetch_row($result) : null);
					$interespredial = $rw[0];
					$sq = "SELECT idacuerdo FROM tesoacuerdopredial WHERE codcatastral='$_POST[codcat]'";
					$rs = mysqli_query($linkbd, $sq);
					$idacuerdopre = ($rs ? mysqli_fetch_row($rs) : null);
					while ($rp = ($resp ? mysqli_fetch_row($resp) : null)) {
						$sql = "SELECT * FROM tesoacuerdopredial_det WHERE idacuerdo='$idacuerdopre[0]' and vigencia='$r[0]'";
						$rst = mysqli_query($linkbd, $sql);
						if (!($rst ? mysqli_fetch_row($rst) : null)) {
							//echo "$rp[0] <br>";
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaav'], $fecha);

							$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
							//$tasaintdiaria=(pow((1+$_POST[tasamora]/100),(1/365))-1); Compuesta
							$tasaintdiaria = (\App\LegacyNumber::divide($_POST['tasamora'], 100));
							$cuentavigencias = 0;
							$tdescuentos = 0;
							$totalpagar = 0;
							$npredialant = 0;
							$otros = 0;
							$valoringresos = 0;
							//echo $rp[0]."</br>";
							$sqlr2 = "select *from tesotarifaspredial where vigencia='$r[0]' and tipo='$r[5]' and estratos='$r[6]'";
							//echo $sqlr2;
							$res2 = mysqli_query($linkbd, $sqlr2);
							$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
							$base = $r[2];
							$tasaxmil = $r[8];
							//$_POST[vavaluo]=$row[2];
							$valorperiodo = $base * ($tasaxmil / 1000) - $base * ($tasaxmil / 1000) * (\App\LegacyNumber::divide($_POST['deduccion'], 100));
							//echo "$valorperiodo=$base*($row2[5]/1000)-$base*($row2[5]/1000)*($_POST[deduccion]/100) </br>";
							$tasav = $row2[5];
							$predial = round($base * ($tasaxmil / 1000) - $base * ($tasaxmil / 1000) * (\App\LegacyNumber::divide($_POST['deduccion'], 100)), 2);

							$sqlr1 = "
									SELECT DISTINCT TB1.vigencia,TB1.codigocatastral,TB1.avaluo,TB1.pago,TB1.estado,TB1.tipopredio,TB1.estratos,TB1.areacon, TB1.tasa_bomberil
									FROM tesoprediosavaluos TB1
									WHERE TB1.codigocatastral = '$rp[0]'
									AND TB1.estado = 'S'
									AND (TB1.pago = 'N')
									ORDER BY TB1.vigencia ASC ";

							$res1 = mysqli_query($linkbd, $sqlr1);
							$cuentavigencias = ($res1 ? mysqli_num_rows($res1) : 0);
							$cv = 0;
							$inicioCobro1 = 0;
							$inicioCobro2 = 0;
							$inicioCobro3 = 0;
							$valoringresos = 0;
							$sidescuentos = 0;
							//****buscar en el concepto del ingreso *******
							$intereses = [];
							$valoringreso = [];
							$in = 0;

							$intereses[0] = 0;
							$intereses[1] = 0;
							$tdescuentos = 0;
							//echo $cuentavigencias;
							if ($cuentavigencias > 0) {
								while ($r = ($res1 ? mysqli_fetch_row($res1) : null)) {
									$sqlr2 = "select IF(tasa='-1',0,tasa) from tesoprediosavaluos where vigencia='$r[0]' and codigocatastral='$r[1]' ";
									$res2 = mysqli_query($linkbd, $sqlr2);
									$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
									$base = $r[2];
									$valorperiodo = $base * ($row2[0] / 1000) - $base * ($row2[0] / 1000) * (\App\LegacyNumber::divide($_POST['deduccion'], 100));
									$tasav = $row2[0];
									$predial = round($base * ($row2[0] / 1000) - $base * ($row2[0] / 1000) * (\App\LegacyNumber::divide($_POST['deduccion'], 100)), 2);
									if ($_POST['aplicapredial'] == 'S') {
										$sqlrp = "select distinct * from tesoprediosavaluos where tesoprediosavaluos.codigocatastral='$r[1]' and vigencia=" . ($r[0] - 1) . " ";
										//echo $sqlrp;
										$respr = mysqli_query($linkbd, $sqlrp);
										$rowpr = ($respr ? mysqli_fetch_row($respr) : null);
										$baseant = 0;
										$estant = $rowpr[3];
										$baseant = $rowpr[2] + 0;
										$predialant = $baseant * ($rowpr[10] / 1000);
										$areaanterior = $rowpr[9];
										if ($estant == 'S') {
											$sqlrav = "select distinct tesoliquidapredial_det.predial,tesoliquidapredial_det.avaluo from tesoliquidapredial_det,tesoliquidapredial where tesoliquidapredial_det.idpredial=tesoliquidapredial.idpredial and tesoliquidapredial.codigocatastral='$r[1]' and tesoliquidapredial.estado='P' AND tesoliquidapredial_det.vigliquidada='" . ($r[0] - 1) . "'";
											$resav = mysqli_query($linkbd, $sqlrav);
											while ($rowav = ($resav ? mysqli_fetch_row($resav) : null)) {
												if ($predialant < ($rowav[0] * 2)) {
													$baseant = $rowav[1] + 0;
													$predialant = $rowav[0] + 0;
												}
											}
										} else {
											$baseant = $rowpr[2] + 0;
											$predialant = $baseant * ($rowpr[10] / 1000);
										}
										if ($baseant <= 0) {
										} else {

											if (($predialant > ($npredialant * 2)) && ($npredialant > 0)) {
												$predialant = $npredialant;
											}
											if ($predial > ($predialant * 2) && $r[7] == $areaanterior) {
												$predial = $predialant * 2;
											}
										}
										$npredialant = $predial;
									}
									$valoringresos = 0;
									$sidescuentos = 0;
									//****buscar en el concepto del ingreso *******
									$intereses = [];
									$valoringreso = [];
									$in = 0;

									if ($cuentavigencias > 1) {
										$diasd = 0;
										$totalintereses = 0;
										$tdescuentos = 0;
										$sidescuentos = 1;
										if ($vigusu == $r[0] && (\App\LegacyNumber::of($_POST['descuento']) > 0 or $condes == 1)) {
											$pdescuento = \App\LegacyNumber::divide($_POST['descuento'], 100);
											$tdescuentos += round(($predial) * $pdescuento, 0);
										} elseif ($interespredial == 'inicioanio') //Si se cuentan los dias desde el principio del a�o 
										{
											$fechaini = mktime(0, 0, 0, 1, 1, $r[0]);
											$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
											$difecha = $fechafin - $fechaini;
											$vigenciacobro = $fecha[3];
											$diasd = $difecha / (24 * 60 * 60);
											$diasd = floor($diasd);
											$totalintereses = 0;
										} else //Si se cuentan los dias desde el principio del a�o 
										{
											$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
											$resfd = mysqli_query($linkbd, $sqlrfd);
											$rowfd = ($resfd ? mysqli_fetch_row($resfd) : null);
											if ($rowfd[24] != "0000-00-00") {
												$ulfedes01 = $rowfd[24];
											} elseif ($rowfd[22] != "0000-00-00") {
												$ulfedes01 = $rowfd[22];
											} elseif ($rowfd[20] != "0000-00-00") {
												$ulfedes01 = $rowfd[20];
											} elseif ($rowfd[12] != "0000-00-00") {
												$ulfedes01 = $rowfd[12];
											} elseif ($rowfd[10] != "0000-00-00") {
												$ulfedes01 = $rowfd[10];
											} else {
												$ulfedes01 = $rowfd[8];
											}
											preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y', strtotime($ulfedes01)), $fechafd);

											$fechainiciocobro = $fecha[2];
											$vigenciacobro = $fecha[3];
											$diascobro = $fecha[1];
											$fechaini = mktime(0, 0, 0, $fechafd[2], $fechafd[1], $fechafd[3]);
											$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
											$difecha = $fechafin - $fechaini;
											$diasd = $difecha / (24 * 60 * 60);
											$diasd = floor($diasd);
											$totalintereses = 0;
										}
									} else //********* si solo debe la actual vigencia
									{
										$diasd = 0;
										$totalintereses = 0;
										$tdescuentos = 0;
										$sidescuentos = 1;
										if ($vigusu == $r[0] && (\App\LegacyNumber::of($_POST['descuento']) > 0 or $condes == 1)) {
											$pdescuento = \App\LegacyNumber::divide($_POST['descuento'], 100);
											$tdescuentos += round(($predial) * $pdescuento, 0);
										} elseif ($interespredial == 'inicioanio') //Si se cuentan los dias desde el principio del a�o 
										{
											$fechaini = mktime(0, 0, 0, 1, 1, $r[0]);
											$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
											$difecha = $fechafin - $fechaini;
											$vigenciacobro = $fecha[3];
											$diasd = $difecha / (24 * 60 * 60);
											$diasd = floor($diasd);
											$totalintereses = 0;
										} else //Si se cuentan los dias desde el principio del a�o 
										{
											$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
											$resfd = mysqli_query($linkbd, $sqlrfd);
											$rowfd = ($resfd ? mysqli_fetch_row($resfd) : null);
											if ($rowfd[24] != "0000-00-00") {
												$ulfedes01 = $rowfd[24];
											} elseif ($rowfd[22] != "0000-00-00") {
												$ulfedes01 = $rowfd[22];
											} elseif ($rowfd[20] != "0000-00-00") {
												$ulfedes01 = $rowfd[20];
											} elseif ($rowfd[12] != "0000-00-00") {
												$ulfedes01 = $rowfd[12];
											} elseif ($rowfd[10] != "0000-00-00") {
												$ulfedes01 = $rowfd[10];
											} else {
												$ulfedes01 = $rowfd[8];
											}

											preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y', strtotime($ulfedes01)), $fechafd);
											$fechainiciocobro = $fecha[2];
											$vigenciacobro = $fecha[3];
											$diascobro = $fecha[1];
											$fechaini = mktime(0, 0, 0, $fechafd[2], $fechafd[1], $fechafd[3]);
											$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
											$difecha = $fechafin - $fechaini;
											$diasd = $difecha / (24 * 60 * 60);
											$diasd = floor($diasd);
											$totalintereses = 0;
										}
									}
									/* $y1=12;
											$diascobro1=0;
											if($vigenciacobro==$r[0])
											{
												$y1=$fechainiciocobro;
												$diascobro1=$diascobro;
											} */

									$y1 = 12;
									$diascobro1 = 0;
									if ($vigenciacobro == $r[0]) {
										$y1 = $fechainiciocobro;
									}
									$diascobro1 = $diascobro;
									/* $sqlr2="select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and vigencia=$vigusu"; */
									$sqlr2 = "select *from tesoingresos_predial_det where codigo='01' and modulo='4' and  estado='S' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = '01' and modulo='4' and  estado='S')";
									$res3 = mysqli_query($linkbd, $sqlr2);
									while ($r3 = ($res3 ? mysqli_fetch_row($res3) : null)) {

										if ($r3[5] > 0 && $r3[5] < 100) {
											if ($r3[2] == '26') {
												if ($r[0] >= $_POST['cobro_bomberil']) {
													$tasa_bomberil = 0;
													if (intVal($r[8]) >= 1) {
														$tasa_bomberil = $r[8];
													} else {
														$tasa_bomberil = $r3[5];
													}

													if (\App\LegacyNumber::of($_POST['basepredial']) == 1) {
														/* $valoringreso[0]=round($base*($r3[5]/1000),0)-($base*($r3[5]/1000)*($_POST['deduccion']/100)); */
														$valoringreso[0] = round($base * ($tasa_bomberil / 1000), 0);
														/* $valoringresos+=round($base*($r3[5]/1000),0)-($base*($r3[5]/1000)*($_POST['deduccion']/100)); */
														$valoringresos += round($base * ($tasa_bomberil / 1000), 0);
													}
													if (\App\LegacyNumber::of($_POST['basepredial']) == 2) {
														$baseParaBomberilAmbiental = 0;
														$baseParaBomberilAmbiental = $predial;
														$valoringreso[0] = round($baseParaBomberilAmbiental * ($tasa_bomberil / 100), 0);
														$valoringresos += round($baseParaBomberilAmbiental * ($tasa_bomberil / 100), 0);
														/* $valoringreso[0]=round($predial*($r3[5]/100),0);
																$valoringresos+=round($predial*($r3[5]/100),0); */
													}

													$totdiastri = 0;
													//Antes del 2017 se cobran intereses trimestrales
													$vig = $vigenciacobro - $r[0];
													$vigcal = $r[0];
													for ($j = 0; $j <= $vig; $j++) {
														//Se consultan los interes de la vigencia por mes
														$sqlintereses = "SELECT inmopri,inmoseg,inmoter,inmocua,inmoquin,inmosex,inmosep,inmooct,inmonov,inmodec,inmoonc,inmodoc from tesotasainteres WHERE vigencia = '" . $vigcal . "'";
														$resinteres = mysqli_query($linkbd, $sqlintereses);
														$rowinteres = ($resinteres ? mysqli_fetch_row($resinteres) : null);
														$x1 = 3;
														for ($i = 1; $i <= $y1; $i++) {
															if ($interespredial != 'inicioanio') {
																$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
																$resfd = mysqli_query($linkbd, $sqlrfd);
																$rowfd = ($resfd ? mysqli_fetch_row($resfd) : null);
																/* if($rowfd[24]!="0000-00-00"){$ulfedes01=$rowfd[24];}
																		elseif($rowfd[22]!="0000-00-00"){$ulfedes01=$rowfd[22];}
																		elseif($rowfd[20]!="0000-00-00"){$ulfedes01=$rowfd[20];}
																		elseif($rowfd[12]!="0000-00-00"){$ulfedes01=$rowfd[12];}
																		elseif($rowfd[10]!="0000-00-00"){$ulfedes01=$rowfd[10];}
																		else {$ulfedes01=$rowfd[8];} */
																if ($rowfd[24] != "0000-00-00") {
																	$ulfedes01 = $rowfd[24];
																} elseif ($rowfd[23] != "0000-00-00") {
																	$ulfedes01 = $rowfd[23];
																} elseif ($rowfd[22] != "0000-00-00") {
																	$ulfedes01 = $rowfd[22];
																} elseif ($rowfd[21] != "0000-00-00") {
																	$ulfedes01 = $rowfd[21];
																} elseif ($rowfd[20] != "0000-00-00") {
																	$ulfedes01 = $rowfd[20];
																} elseif ($rowfd[19] != "0000-00-00") {
																	$ulfedes01 = $rowfd[19];
																} elseif ($rowfd[12] != "0000-00-00") {
																	$ulfedes01 = $rowfd[12];
																} elseif ($rowfd[11] != "0000-00-00") {
																	$ulfedes01 = $rowfd[11];
																} elseif ($rowfd[10] != "0000-00-00") {
																	$ulfedes01 = $rowfd[10];
																} elseif ($rowfd[9] != "0000-00-00") {
																	$ulfedes01 = $rowfd[9];
																} elseif ($rowfd[8] != "0000-00-00") {
																	$ulfedes01 = $rowfd[8];
																} else {
																	$ulfedes01 = $rowfd[7];
																}

																preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y', strtotime($ulfedes01)), $fechafd);
																$fechainiciocobro = $fecha[2];
																$vigenciacobro = $fecha[3];
																$diascobro = $fecha[1];
																$fechaini = mktime(0, 0, 0, $fechafd[2], $fechafd[1], $fechafd[3]);
																$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
																$difecha = $fechafin - $fechaini;
																if ($difecha < '0') {
																	$rowinteres[$i - 1] = 0;
																}
															}
															if ($interespredial != 'inicioanio') {
																$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
																$resfd = mysqli_query($linkbd, $sqlrfd);
																$rowfd = ($resfd ? mysqli_fetch_assoc($resfd) : null);
																if ($rowfd['fechafin4'] != "0000-00-00") {
																	$ulfedes01 = $rowfd['fechafin4'];
																} elseif ($rowfd['fechafin5'] != "0000-00-00") {
																	$ulfedes01 = $rowfd['fechafin5'];
																} elseif ($rowfd['fechafin6'] != "0000-00-00") {
																	$ulfedes01 = $rowfd['fechafin6'];
																} elseif ($rowfd['fechafin3'] != "0000-00-00") {
																	$ulfedes01 = $rowfd['fechafin3'];
																} elseif ($rowfd['fechafin2'] != "0000-00-00") {
																	$ulfedes01 = $rowfd['fechafin2'];
																} else {
																	$ulfedes01 = $rowfd['fechafin1'];
																}

																$mesesIntereses = explode('-', $ulfedes01);
																if ($i <= $mesesIntereses[1])
																	continue;
															}

															$numdias = cal_days_in_month(CAL_GREGORIAN, $i, $vigcal);
															$totdiastri += $numdias;


															if ($i == $fechainiciocobro && $vigcal == $fecha[3])
																$numdias = $diascobro1;

															if ($vigcal > '2006' && $vigcal < '2017') {
																if ($i % 3 == 0) {
																	$intereses[0] += round(($valoringreso[0] * $totdiastri * ($rowinteres[$i - $x1] / 100)) / 365, 0);
																	$totdiastri = 0;
																	$x1 += 2;
																}
															} elseif ($vigcal == '2017') {
																if ($i <= 7) {
																	if ($i % 3 == 0) {
																		$intereses[0] += round(($valoringreso[0] * $totdiastri * ($rowinteres[$i - $x1] / 100)) / 365, 0);
																		$totdiastri = 0;
																		$x1 += 2;
																	}
																} else {
																	$totdiastri = $numdias;
																	$intereses[0] += round(($valoringreso[0] * $totdiastri * ($rowinteres[$i - 1] / 100)) / 365, 0);
																}
															} else {
																$totdiastri = $numdias;
																$intereses[0] += round(($valoringreso[0] * $totdiastri * ($rowinteres[$i - 1] / 100)) / 365, 0);
															}
															$inicioCobro1 = 1;
														}
														$vigcal += 1;
													}
													$totalintereses += $intereses[0];
												}
											}
											if ($r3[2] == '24') {
												if (\App\LegacyNumber::of($_POST['basepredialamb']) == 1) {
													$valoringreso[1] = round($base * ($r3[5] / 1000), 0) - ($base * ($r3[5] / 1000) * (\App\LegacyNumber::divide($_POST['deduccion'], 100)));
													if ($_POST['cobro_ambiental'] != 'S') {
														$valoringresos += round($base * ($r3[5] / 1000), 0) - ($base * ($r3[5] / 1000) * (\App\LegacyNumber::divide($_POST['deduccion'], 100)));
													}
												}
												if (\App\LegacyNumber::of($_POST['basepredialamb']) == 2) {
													$baseParaBomberilAmbiental = 0;
													$baseParaBomberilAmbiental = $predial - $tdescuentos;
													$valoringreso[1] = round($baseParaBomberilAmbiental * ($r3[5] / 100), 0);
													if ($_POST['cobro_ambiental'] != 'S') {
														$valoringresos += round($baseParaBomberilAmbiental * ($r3[5] / 100), 0);
													}
													/* $valoringreso[1]=round($predial*($r3[5]/100),0);
															$valoringresos+=round($predial*($r3[5]/100),0); */
												}
												$totdiastri = 0;
												//Antes del 2017 se cobran intereses trimestrales
												$vig = $vigenciacobro - $r[0];
												$vigcal = $r[0];
												for ($j = 0; $j <= $vig; $j++) {
													$sqlintereses = "SELECT inmopri,inmoseg,inmoter,inmocua,inmoquin,inmosex,inmosep,inmooct,inmonov,inmodec,inmoonc,inmodoc from tesotasainteres WHERE vigencia = '" . $vigcal . "'";
													$resinteres = mysqli_query($linkbd, $sqlintereses);
													$rowinteres = ($resinteres ? mysqli_fetch_row($resinteres) : null);
													$x1 = 3;
													for ($i = 1; $i <= $y1; $i++) {
														if ($interespredial != 'inicioanio') {
															$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
															$resfd = mysqli_query($linkbd, $sqlrfd);
															$rowfd = ($resfd ? mysqli_fetch_row($resfd) : null);
															/* if($rowfd[24]!="0000-00-00"){$ulfedes01=$rowfd[24];}
																	elseif($rowfd[22]!="0000-00-00"){$ulfedes01=$rowfd[22];}
																	elseif($rowfd[20]!="0000-00-00"){$ulfedes01=$rowfd[20];}
																	elseif($rowfd[12]!="0000-00-00"){$ulfedes01=$rowfd[12];}
																	elseif($rowfd[10]!="0000-00-00"){$ulfedes01=$rowfd[10];}
																	else {$ulfedes01=$rowfd[8];} */

															if ($rowfd[24] != "0000-00-00") {
																$ulfedes01 = $rowfd[24];
															} elseif ($rowfd[23] != "0000-00-00") {
																$ulfedes01 = $rowfd[23];
															} elseif ($rowfd[22] != "0000-00-00") {
																$ulfedes01 = $rowfd[22];
															} elseif ($rowfd[21] != "0000-00-00") {
																$ulfedes01 = $rowfd[21];
															} elseif ($rowfd[20] != "0000-00-00") {
																$ulfedes01 = $rowfd[20];
															} elseif ($rowfd[19] != "0000-00-00") {
																$ulfedes01 = $rowfd[19];
															} elseif ($rowfd[12] != "0000-00-00") {
																$ulfedes01 = $rowfd[12];
															} elseif ($rowfd[11] != "0000-00-00") {
																$ulfedes01 = $rowfd[11];
															} elseif ($rowfd[10] != "0000-00-00") {
																$ulfedes01 = $rowfd[10];
															} elseif ($rowfd[9] != "0000-00-00") {
																$ulfedes01 = $rowfd[9];
															} elseif ($rowfd[8] != "0000-00-00") {
																$ulfedes01 = $rowfd[8];
															} else {
																$ulfedes01 = $rowfd[7];
															}

															preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y', strtotime($ulfedes01)), $fechafd);
															$fechainiciocobro = $fecha[2];
															$vigenciacobro = $fecha[3];
															$diascobro = $fecha[1];
															$fechaini = mktime(0, 0, 0, $fechafd[2], $fechafd[1], $fechafd[3]);
															$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
															$difecha = $fechafin - $fechaini;
															if ($difecha < '0') {
																$rowinteres[$i - 1] = 0;
															}
														}
														if ($interespredial != 'inicioanio') {
															$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
															$resfd = mysqli_query($linkbd, $sqlrfd);
															$rowfd = ($resfd ? mysqli_fetch_assoc($resfd) : null);
															if ($rowfd['fechafin4'] != "0000-00-00") {
																$ulfedes01 = $rowfd['fechafin4'];
															} elseif ($rowfd['fechafin5'] != "0000-00-00") {
																$ulfedes01 = $rowfd['fechafin5'];
															} elseif ($rowfd['fechafin6'] != "0000-00-00") {
																$ulfedes01 = $rowfd['fechafin6'];
															} elseif ($rowfd['fechafin3'] != "0000-00-00") {
																$ulfedes01 = $rowfd['fechafin3'];
															} elseif ($rowfd['fechafin2'] != "0000-00-00") {
																$ulfedes01 = $rowfd['fechafin2'];
															} else {
																$ulfedes01 = $rowfd['fechafin1'];
															}
															$mesesIntereses = explode('-', $ulfedes01);
															if ($i <= $mesesIntereses[1]) {
																continue;
															}
														}
														$numdias = cal_days_in_month(CAL_GREGORIAN, $i, $vigcal);
														$totdiastri += $numdias;
														if ($i == $fechainiciocobro && $vigcal == $fecha[3])
															$numdias = $diascobro1;
														if ($vigcal < '2017') {
															if ($i % 3 == 0) {
																if ($_POST['cobro_ambiental'] != 'S') {
																	$intereses[1] += round(($valoringreso[1] * $totdiastri * ($rowinteres[$i - $x1] / 100)) / 365, 0);
																}

																$totdiastri = 0;
																$x1 += 2;
															}
														} elseif ($vigcal == '2017') {
															if ($i <= 7) {
																if ($i % 3 == 0) {
																	if ($_POST['cobro_ambiental'] != 'S') {
																		$intereses[1] += round(($valoringreso[1] * $totdiastri * ($rowinteres[$i - $x1] / 100)) / 365, 0);
																	}

																	$totdiastri = 0;
																	$x1 += 2;
																}
															} else {
																$totdiastri = $numdias;
																if ($_POST['cobro_ambiental'] != 'S') {
																	$intereses[1] += round(($valoringreso[1] * $totdiastri * ($rowinteres[$i - 1] / 100)) / 365, 0);
																}
															}
														} else {
															$totdiastri = $numdias;
															if ($_POST['cobro_ambiental'] != 'S') {
																$intereses[1] += round(($valoringreso[1] * $totdiastri * ($rowinteres[$i - 1] / 100)) / 365, 0);
															}
														}
														$inicioCobro2 = 1;
													}
													$vigcal += 1;
												}
												if ($_POST['cobro_ambiental'] != 'S') {
													$totalintereses += $intereses[1];
												}
											}
										}
									}
									if ($_POST['tcobroalumbrado'] == 'S' && $_POST['tipop'] == 'rural') {
										$alumbrado = 1;
										if ($r[0] > '2016') {
											$valorAlumbrado = round($base * (\App\LegacyNumber::divide($_POST['vcobroalumbrado'], 1000)), 0);
											$valoringresos += round($base * (\App\LegacyNumber::divide($_POST['vcobroalumbrado'], 1000)), 0);
										}
									}
									$otros += $valoringresos;
									$ipredial = 0;
									$totdiastri = 0;
									//Antes del 2017 se cobran intereses trimestrales
									$vig = $vigenciacobro - $r[0];
									$vigcal = $r[0];
									for ($j = 0; $j <= $vig; $j++) {
										$sqlintereses = "SELECT inmopri,inmoseg,inmoter,inmocua,inmoquin,inmosex,inmosep,inmooct,inmonov,inmodec,inmoonc,inmodoc from tesotasainteres WHERE vigencia = '" . $vigcal . "'";
										$resinteres = mysqli_query($linkbd, $sqlintereses);
										$rowinteres = ($resinteres ? mysqli_fetch_row($resinteres) : null);
										$x1 = 3;
										for ($i = 1; $i <= $y1; $i++) {
											if ($interespredial != 'inicioanio') {
												$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
												$resfd = mysqli_query($linkbd, $sqlrfd);
												$rowfd = ($resfd ? mysqli_fetch_row($resfd) : null);
												/* if($rowfd[24]!="0000-00-00"){$ulfedes01=$rowfd[24];}
														elseif($rowfd[22]!="0000-00-00"){$ulfedes01=$rowfd[22];}
														elseif($rowfd[20]!="0000-00-00"){$ulfedes01=$rowfd[20];}
														elseif($rowfd[12]!="0000-00-00"){$ulfedes01=$rowfd[12];}
														elseif($rowfd[10]!="0000-00-00"){$ulfedes01=$rowfd[10];}
														else {$ulfedes01=$rowfd[8];} */

												if ($rowfd[24] != "0000-00-00") {
													$ulfedes01 = $rowfd[24];
												} elseif ($rowfd[23] != "0000-00-00") {
													$ulfedes01 = $rowfd[23];
												} elseif ($rowfd[22] != "0000-00-00") {
													$ulfedes01 = $rowfd[22];
												} elseif ($rowfd[21] != "0000-00-00") {
													$ulfedes01 = $rowfd[21];
												} elseif ($rowfd[20] != "0000-00-00") {
													$ulfedes01 = $rowfd[20];
												} elseif ($rowfd[19] != "0000-00-00") {
													$ulfedes01 = $rowfd[19];
												} elseif ($rowfd[12] != "0000-00-00") {
													$ulfedes01 = $rowfd[12];
												} elseif ($rowfd[11] != "0000-00-00") {
													$ulfedes01 = $rowfd[11];
												} elseif ($rowfd[10] != "0000-00-00") {
													$ulfedes01 = $rowfd[10];
												} elseif ($rowfd[9] != "0000-00-00") {
													$ulfedes01 = $rowfd[9];
												} elseif ($rowfd[8] != "0000-00-00") {
													$ulfedes01 = $rowfd[8];
												} else {
													$ulfedes01 = $rowfd[7];
												}
												preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y', strtotime($ulfedes01)), $fechafd);
												$fechainiciocobro = $fecha[2];
												$vigenciacobro = $fecha[3];
												$diascobro = $fecha[1];
												$fechaini = mktime(0, 0, 0, $fechafd[2], $fechafd[1], $fechafd[3]);
												$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
												$difecha = $fechafin - $fechaini;
												if ($difecha < '0') {
													$rowinteres[$i - 1] = 0;
												}
											}
											if ($interespredial != 'inicioanio') {
												$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
												$resfd = mysqli_query($linkbd, $sqlrfd);
												$rowfd = ($resfd ? mysqli_fetch_assoc($resfd) : null);
												if ($rowfd['fechafin4'] != "0000-00-00") {
													$ulfedes01 = $rowfd['fechafin4'];
												} elseif ($rowfd['fechafin5'] != "0000-00-00") {
													$ulfedes01 = $rowfd['fechafin5'];
												} elseif ($rowfd['fechafin6'] != "0000-00-00") {
													$ulfedes01 = $rowfd['fechafin6'];
												} elseif ($rowfd['fechafin3'] != "0000-00-00") {
													$ulfedes01 = $rowfd['fechafin3'];
												} elseif ($rowfd['fechafin2'] != "0000-00-00") {
													$ulfedes01 = $rowfd['fechafin2'];
												} else {
													$ulfedes01 = $rowfd['fechafin1'];
												}
												$mesesIntereses = explode('-', $ulfedes01);
												if ($i <= $mesesIntereses[1]) {
													continue;
												}
											}
											/* $numdias = cal_days_in_month(CAL_GREGORIAN, $i, $vigcal);
													$totdiastri += $numdias;
													if($i==$fechainiciocobro && $vigcal==$fechafd[3])
														$numdias=$diascobro1; */

											$numdias = cal_days_in_month(CAL_GREGORIAN, $i, $vigcal);
											$totdiastri += $numdias;
											if ($i == $fechainiciocobro && $vigcal == $fecha[3]) {
												//echo $i." --> ".$fechainiciocobro." --> ".$vigcal." --> ".$fecha[3]."----------------><br>";
												$numdias = $diascobro1;
											}
											if ($vigcal < '2017') {
												if ($i % 3 == 0) {
													$ipredial += round(($predial * $totdiastri * ($rowinteres[$i - $x1] / 100)) / 365, 0);
													$totdiastri = 0;
													$x1 += 2;
												}
											} elseif ($vigcal == '2017') {
												if ($i <= 7) {
													if ($i % 3 == 0) {
														$iipredial += round(($predial * $totdiastri * ($rowinteres[$i - $x1] / 100)) / 365, 0);
														$totdiastri = 0;
														$x1 += 2;
													}
												} else {
													$totdiastri = $numdias;
													$ipredial += round(($predial * $totdiastri * ($rowinteres[$i - 1] / 100)) / 365, 0);
												}
											} else {
												$totdiastri = $numdias;
												$ipredial += round(($predial * $totdiastri * ($rowinteres[$i - 1] / 100)) / 365, 0);
											}
											$inicioCobro3 = 1;
										}
										$vigcal += 1;
									}
									$descipred = 0;
									if ($r[0] <= $_POST['vigmaxdescint'] && $_POST['aplicadescint'] == 'S') {
										$descipred = $ipredial * (\App\LegacyNumber::divide($_POST['porcdescint'], 100)) + $intereses[0] * (\App\LegacyNumber::divide($_POST['porcdescint'], 100)) + $intereses[1] * (\App\LegacyNumber::divide($_POST['porcdescint'], 100));
										//$descipred=$ipredial*($_POST[porcdescint]/100)+$intereses[0]*($_POST[porcdescint]/100)+$intereses[1]*($_POST[porcdescint]/100);
									}
									$totalpredial = round($predial + $otros + $totalintereses - $descipred + $ipredial, 0);
									//$totalpagar=round($totalpredial,0);
									$totalpagar = round($totalpredial - round($tdescuentos, 0), 0);
									//echo "total predial: $r[0] $r[1] - $totalpredial=round($predial+$otros+$totalintereses-$descipred+$ipredial,0);"."::::";
									$otros = 0;
									$ch = esta_en_array($_POST['dselvigencias'], $r[0]);
									if ($ch == 1)
										//{
										$chk = "checked";

									# code...

									// }
									//*************	
									$_POST['nompropietario'][] = $rp[3];
									$_POST['dvigencias'][] = $r[0];
									$_POST['dcodcatas'][] = $r[1];
									$_POST['dvaloravaluo'][] = $base;
									$_POST['dtasavig'][] = $tasav;
									$_POST['dpredial'][] = $predial;
									$_POST['dipredial'][] = $ipredial;
									$_POST['dimpuesto1'][] = $valoringreso[0];
									$_POST['dinteres1'][] = $intereses[0];
									$_POST['dimpuesto2'][] = $valoringreso[1];
									$_POST['dinteres2'][] = $intereses[1];
									$_POST['ddescuentos'][] = $tdescuentos;
									$_POST['davaluos'][] = number_format((float) ($totalpagar ?? 0), 2);
									$_POST['dhavaluos'][] = $totalpagar;
									$_POST['dias'][] = $diasd;
									$_POST['dselvigencias'][] = $r[0];
									$_POST['varcheck'][] = $chk;

									if ($alumbrado > 0) {
										$_POST['dvalorAlumbrado'][] = $valorAlumbrado;
									}

									//$_POST[totalc]=$_POST[totalc]+$_POST[dhavaluos][$x];
									//$_POST[totalcf]=number_format($_POST[totalc],2,".",",");
									//$ageliqui=$ageliqui." ".$_POST[dselvigencias][$x];
								}
								//$resultado = convertir($_POST[totliquida]);
								//$_POST[letras]=$resultado." PESOS M/CTE";	
								//			$_POST[valmax]=$cn;	
							} //***fin condicion de total vigencias
						} //****fin del while principal		
					}
					$xx = 0;
					$varconta = count((array) $_POST['dvigencias']);
					// echo "varc-".$varconta;
					$xy = 0;
					$zz = 0;
					//echo $varconta."<br>";
					while ($xx < $varconta) {
						$sumatotal = 0;
						$conta = 0;
						for ($xy = 0; $xy < $varconta; $xy++) {
							if ($_POST['dcodcatas'][$xy] == $_POST['dcodcatas'][$xx]) {
								$sumatotal = $sumatotal + \App\LegacyNumber::of($_POST['dhavaluos'][$xy]);
								$conta += 1;
							}
						}
						$sumafinal = $sumatotal;
						if ($sumafinal >= $_POST['deudasuperior']  && $_POST['dvigencias'][$xx] > \App\LegacyNumber::of($_POST['tipov']) - \App\LegacyNumber::of($cantidad) && $_POST['dvigencias'][$xx] <= $_POST['tipov']) {
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
							$zz += 1;
							echo "
									 <tr class='$iter'>
										<td >" . $_POST['dvigencias'][$xx] . "</td>
										<td >" . $_POST['dcodcatas'][$xx] . "</td>
										<td >$ " . number_format((float) ($_POST['dpredial'][$xx] ?? 0), 2) . "</td>
										<td >$ " . number_format((float) ($_POST['dipredial'][$xx] ?? 0), 2) . "</td>
										<td >$ " . number_format((float) ($_POST['dimpuesto1'][$xx] ?? 0), 2) . "</td>
										<td >$ " . number_format((float) ($_POST['dinteres1'][$xx] ?? 0), 2) . "</td>
										<td >$ " . number_format((float) ($_POST['dimpuesto2'][$xx] ?? 0), 2) . "</td>
										<td >$ " . number_format((float) ($_POST['dinteres2'][$xx] ?? 0), 2) . "</td>
										<td >$ " . number_format((float) ($_POST['ddescuentos'][$xx] ?? 0), 2) . "</td>
										<td >$ " . $_POST['davaluos'][$xx] . "</td>
										<td >" . $_POST['dias'][$xx] . "</td>
									</tr>";


							echo "
										 <input type='hidden' name='dvigencias1[]' value='" . $_POST['dvigencias'][$xx] . "'/>
										 <input type='hidden' name='dcodcatas1[]' value='" . $_POST['dcodcatas'][$xx] . "' />
										 <input type='hidden' name='dpredial1[]' value='" . $_POST['dpredial'][$xx] . "' />
										 <input type='hidden' name='dipredial1[]' value='" . $_POST['dipredial'][$xx] . "' />
										 <input type='hidden' name='dimpuesto11[]' value='" . $_POST['dimpuesto1'][$xx] . "' />
										 <input type='hidden' name='dinteres11[]' value='" . $_POST['dinteres1'][$xx] . "' />
										 <input type='hidden' name='dimpuesto21[]' value='" . $_POST['dimpuesto2'][$xx] . "' />
										 <input type='hidden' name='dinteres21[]' value='" . $_POST['dinteres2'][$xx] . "' />
										 <input type='hidden' name='ddescuentos1[]'value='" . $_POST['ddescuentos'][$xx] . "' >
										 <input type='hidden' name='davaluos1[]' value='" . $_POST['davaluos'][$xx] . "'>
										 <input type='hidden' name='dias1[]' value='" . $_POST['dias'][$xx] . "'>
										 <input type='hidden' name='dtasavig1[]' value='" . $_POST['dtasavig'][$xx] . "'>
										 <input type='hidden' name='dvaloravaluo1[]' value='" . $_POST['dvaloravaluo'][$xx] . "'>
										 ";
						}
						$xx++;
					}

				?>
			</table>
		<?php
				}
		?>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			$valconta = 0;
			$query = mysqli_query($linkbd, "SELECT MAX(idconsulta) AS id FROM tesocobroreporte");
			if ($row = ($query ? mysqli_fetch_row($query) : null)) {
				$id = trim($row[0]);
			}
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			$xy = 0;
			$disc = count((array) $_POST['dcodcatas1']);
			$nuevo = "";
			$actual = "";
			$id = $id + 1;
			$ric = 0;
			$nr = selconsecutivo('tesocobroreporte', 'numresolucion ');
			$conta = $nr;
			$error = 0;
			echo $disc;
			for ($v = 0; $v < $disc; $v++) {
				$query = mysqli_query($linkbd, "SELECT vigencia, codcatastral FROM tesocobroreporte where vigencia=" . $_POST['dvigencias1'][$v] . " AND codcatastral=" . $_POST['dcodcatas1'][$v]);
				$row = ($query ? mysqli_fetch_row($query) : null);
				if ($row != "") {
					$errorcar[count(is_array($errorcar ?? null) ? $errorcar : [])] = $_POST['dcodcatas1'][$v];
					$errorvig[count(is_array($errorvig ?? null) ? $errorvig : [])] = $_POST['dvigencias1'][$v];
					$valconta++;
					$nr = $nr + 1;
					$error = $error + 1;
				} else {
					if ($_POST['dcodcatas1'][$v] == $_POST['dcodcatas1'][$v + 1]) {
						$conta = $conta;
						$res = quitarcomas($_POST['davaluos1'][$v]);
						$sqlr = "INSERT INTO tesocobroreporte (idconsulta,vigencia,codcatastral,predial,intereses1,sobretasabombe,intereses2,sobretasamb,intereses3,descuentos,totalinteres,valortotal,diasmora,tasavig, avaluo,numresolucion,fecha) VALUES ('$id','" . $_POST['dvigencias1'][$v] . "','" . $_POST['dcodcatas1'][$v] . "','" . $_POST['dpredial1'][$v] . "','" . $_POST['dipredial1'][$v] . "','" . $_POST['dimpuesto11'][$v] . "','" . $_POST['dinteres11'][$v] . "','" . $_POST['dimpuesto21'][$v] . "','" . $_POST['dinteres21'][$v] . "','" . $_POST['ddescuentos1'][$v] . "','$totalint','$res','" . $_POST['dias1'][$v] . "','" . $_POST['dtasavig1'][$v] . "','" . $_POST['dvaloravaluo1'][$v] . "','$conta','$fechaf')";
						mysqli_query($linkbd, $sqlr);
						$valconta++;
						$nr = $nr + 1;
					} else {
						$conta = $conta;
						$res = quitarcomas($_POST['davaluos1'][$v]);
						$sqlr = "INSERT INTO tesocobroreporte (idconsulta,vigencia,codcatastral,predial,intereses1,sobretasabombe,intereses2,sobretasamb,intereses3,descuentos,totalinteres,valortotal,diasmora,tasavig, avaluo,numresolucion,fecha) VALUES ('$id','" . $_POST['dvigencias1'][$v] . "','" . $_POST['dcodcatas1'][$v] . "','" . $_POST['dpredial1'][$v] . "','" . $_POST['dipredial1'][$v] . "','" . $_POST['dimpuesto11'][$v] . "','" . $_POST['dinteres11'][$v] . "','" . $_POST['dimpuesto21'][$v] . "','" . $_POST['dinteres21'][$v] . "','" . $_POST['ddescuentos1'][$v] . "','$totalint','$res','" . $_POST['dias1'][$v] . "','" . $_POST['dtasavig1'][$v] . "','" . $_POST['dvaloravaluo1'][$v] . "','$conta','$fechaf')";
						mysqli_query($linkbd, $sqlr);
						$valconta++;
						$nr = $nr + 1;
						$conta = $conta + 1;
					}
				}
			}
			if ($error == 0) {
				if ($valconta == 0) {
					echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petici�n');</script>";
				} else {
					echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
				}
			} else {
				echo "<script>despliegamodalm('visible','2','Por favor verifique la busqueda, No se pueden almacenar algunos registros repetidos');</script>";
			}
		}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>