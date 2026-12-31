<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
ini_set('max_execution_time', 5000);
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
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

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				vvend = document.getElementById('elimina');
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function guardar() {
			if (document.form2.fecha.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function pdf() {
			document.form2.action = "pdfcobropredial.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscar() {
			var buscavId = document.form2.buscav.value;
			document.form2.buscav.value = '1';
			document.form2.submit();
			document.form2.buscav.value = buscavId;
		}

		function buscar1() {
			document.form2.buscav.value = '1';
			document.form2.submit();
		}

		function buscavigencias(objeto) {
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

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function excell() {
			document.form2.action = "teso-reporteprediosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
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
			<button type="button" onClick="pdff();" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo htmlspecialchars(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "reportepredial.csv", download: true)); ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-informespredios.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="">
		<?php
		//$vigencia=date(Y);
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
		//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
		// if(!$_POST[oculto])
		// {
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
		$sqlr = "select *from tesotasainteres where vigencia=" . $vigusu;
		$res = mysqli_query($linkbd, $sqlr);
		$r = ($res ? mysqli_fetch_row($res) : null);
		$tasam = [];
		$tasam[0] = $r[14];
		$tasam[1] = $r[15];
		$tasam[2] = $r[16];
		$tasam[3] = $r[17];
		$tasamoratoria[0] = 0;

		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);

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
			echo "<script>alert('LA TASA DE INTERES DE MORA ES CERO (0) POR FAVOR ACTUALIZAR EL VALOR')</script>";
		}
		$_POST['tasa'] = 0;
		$_POST['predial'] = 0;
		$_POST['descuento'] = 0;

		$sq = "select interespredial, cobro_ambiental, cobro_bomberil  from tesoparametros ";
		$result = mysqli_query($linkbd, $sq);
		$rw = ($result ? mysqli_fetch_row($result) : null);
		$interespredial = $rw[0];
		$_POST['cobro_ambiental'] = $rw[1];
		$_POST['cobro_bomberil'] = $rw[2];
		//***** BUSCAR FECHAS DE INCENTIVOS
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
		$fechaactual = "$fecha[3]-$fecha[2]-$fecha[1]";
		$sqlr = "select *from tesodescuentoincentivo where vigencia=" . $vigusu . " and ingreso='01' and estado='S'";
		$res = mysqli_query($linkbd, $sqlr);
		while ($r = ($res ? mysqli_fetch_row($res) : null)) {
			if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[2];
			} elseif ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[3];
			} elseif ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
				$fdescuento = $r[2];
				$_POST['descuento'] = $r[4];
			} else {
				$ulfedes = explode("-", $r[12]);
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
		$sqlr = "Select max(idpredial) from tesoliquidapredial";
		$res = mysqli_query($linkbd, $sqlr);
		$row = ($res ? mysqli_fetch_row($res) : null);
		$_POST['numpredial'] = $row[0] + 1;
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="11">Reporte de Estado Predial</td>
				<td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">Fecha:</td>
				<td style="width:5%;">
					<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>
				</td>
				<td class="saludo1" style="width:8%;">Vigencia:</td>
				<td style="width:7%;">
					<input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:100%;" readonly>
				</td>
				<td class="saludo1" style="width:10%;">Tasa Interes Mora:</td>
				<td style="width:10%;">
					<input name="tasamora" type="text" value="<?php echo $_POST['tasamora'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:80%;" readonly>%
				</td>
				<td class="saludo1" style="width:10%;">Descuento:</td>
				<td style="width:7%;">
					<input name="descuento" type="text" value="<?php echo $_POST['descuento'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:70%;" readonly>%
				</td>
				<td class="saludo1" style="width:7%;">Tasa Predial :</td>
				<td><input name="tasa" value="<?php echo $_POST['tasa'] ?>" type="text" style="width:50%;" readonly>x mil</td>
			</tr>
			<tr>
				<td class="saludo1">Documento: </td>
				<td><input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" onKeyUp="return tabular(event,this)" style="width:80%;" onBlur="buscater(event)"> <a href="#" onClick="mypop=window.open('terceros-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a></td>
				<td class="saludo1">Contribuyente:</td>
				<td colspan="3"><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" onKeyUp="return tabular(event,this) " style="width:100%" readonly><input type="hidden" value="0" id="bt" name="bt"></td>
				<td class="saludo1">Deduccion Ajuste:</td>
				<td colspan="2"><input type="text" name="deduccion" value="<?php echo $_POST['deduccion'] ?>" style="width:100%;" onBlur="document.form2.submit()"></td>
				<td><input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav"></td>
			</tr>
			<tr>
				<td width="128" class="saludo1">C&oacute;digo Catastral:</td>
				<td>
					<input id="codcat" type="text" name="codcat" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" style="width:80%;"> <a href="#" onClick="mypop=window.open('catastral-ventana4.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a>
					<input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" name="oculto" id="oculto">
					<input type="hidden" name="basepredial" value="<?php echo  $_POST['basepredial'] ?>" />
					<input type="hidden" name="basepredialamb" value="<?php echo  $_POST['basepredialamb'] ?>" />
					<input type="hidden" name="aplicapredial" value="<?php echo  $_POST['aplicapredial'] ?>" />
					<input type="hidden" name="vigmaxdescint" value="<?php echo  $_POST['vigmaxdescint'] ?>" />
					<input type="hidden" name="porcdescint" value="<?php echo  $_POST['porcdescint'] ?>" />
					<input type="hidden" name="aplicadescint" value="<?php echo  $_POST['aplicadescint'] ?>" />
					<input name="cobro_ambiental" type="hidden" value="<?php echo @$_POST['cobro_ambiental'] ?>">
					<input name="cobro_bomberil" type="hidden" value="<?php echo @$_POST['cobro_bomberil'] ?>">
				</td>
				<td class="saludo1" style="width:9%;">Avaluo Vigente:</td>
				<td>
					<input name="avaluo2" value="<?php echo $_POST['avaluo2'] ?>" type="text" readonly>
					<input type="hidden" name="vavaluo" value="<?php echo $_POST['vavaluo'] ?>">
				</td>
				<td class="saludo1">Estado Vigencias:</td>
				<td>
					<select name="tipov" onChange="document.form2.submit()">
						<option value="" <?php if ($_POST['tipov'] == '') echo "SELECTED" ?>>Todos</option>
						<option value="S" <?php if ($_POST['tipov'] == 'S') echo "SELECTED" ?>>Pagos</option>
						<option value="N" <?php if ($_POST['tipov'] == 'N') echo "SELECTED" ?>>Deuda</option>
					</select>
				</td>
				<td><input type="button" name="buscarb" id="buscarb" value="   Buscar   " onClick="buscar1()"><input name="predial" value="<?php echo $_POST['predial'] ?>" type="hidden" readonly></td>
			</tr>
			<?php
			if ($_POST['tipov'] == 'N') {
				echo "
							<td class='saludo1'>Deuda superior a:</td>
							<td><input type='text' name='dsuperior' id='dsuperior' value='$_POST[dsuperior]'></td>";
			}
			if ($_POST['bt'] == '1') {
				$nresul = buscatercero($_POST['tercero']);
				if ($nresul != '') {
					$_POST['ntercero'] = $nresul;
				} else {
					$_POST['ntercero'] = "";
					echo "
								<script>
									alert('Tercero Incorrecto o no Existe')				   		  	
									document.form2.tercero.focus();	
								</script>";
				}
			}
			?>
		</table>
		<div class="subpantallac" style='height: 55%;'>
			<table class="inicio">
				<tr>
					<td colspan="15" class="titulos"> .:Informe Predial</td>
					<input type="hidden" name="tot" id="tot" value="<?php echo $_POST['tot']; ?>" />
					<input type="hidden" name="ord" id="ord" value="<?php echo $_POST['ord']; ?>" />
					<input type="hidden" name="tipop" id="tipop" value="<?php echo $_POST['tipop']; ?>">
					<input type="hidden" name="estrato" id="estrato" value="<?php echo $_POST['estrato']; ?>">
					<input type="hidden" name="rangos" id="rangos" value="<?php echo $_POST['rangos']; ?>">
					<input type="hidden" name="predial" value="<?php echo $_POST['predial']; ?>">
				</tr>
				<tr>
					<td class="titulos2">C&oacute;digo Catastral</td>
					<td class="titulos2">Avaluo actual</td>
					<td class="titulos2" style="width:10%">Vigencias</td>
					<td class="titulos2" colspan="2" style="text-align: center;">Tercero</td>
					<td class="titulos2">Predial</td>
					<td class="titulos2">Intereses Predial</td>
					<td class="titulos2">Desc. Intereses</td>
					<td class="titulos2">Sobretasa Bombe</td>
					<td class="titulos2">Intereses</td>
					<td class='titulos2'>Sobretasa Amb</td>
					<td class='titulos2'>Intereses</td>
					<td class="titulos2">Descuentos</td>
					<td class="titulos2">Valor Total</td>
				</tr>
				<?php
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaactual = "$fecha[3]-$fecha[2]-$fecha[1]";
				$estadoPago = '';
				if ($_POST['buscav'] == '1') {
					$_POST['totliquida2'] = 0;
					if ($_POST['codcat'] != "") {
						$criterio = " and cedulacatastral='$_POST[codcat]'";
					}
					if ($_POST['tercero'] != "") {
						$criterio2 = " and documento='$_POST[tercero]'";
					}
					if ($_POST['tipov'] != "") {
						$criterio3 = " and tesoprediosavaluos.pago='$_POST[tipov]' ";
					}
					$_POST['dcuentas'] = [];
					$_POST['dncuentas'] = [];
					$_POST['dtcuentas'] = [];
					$_POST['dvalores'] = [];
					$sqlr = "SELECT * FROM tesoparametros ";
					$res = mysqli_query($linkbd, $sqlr);
					$row = ($res ? mysqli_fetch_row($res) : null);
					$presc = $row[2];
					$catastralactual = "";
					$namearch = "archivos/" . $_SESSION['usuario'] . "reportepredial.csv"; // @storage-path
					$Descriptor1 = fopen('php://temp', 'w+');
					fputs($Descriptor1, "COD CATASTRAL;VIGENCIA;TERCERO;NOMBRE TERCERO;DIRECCION TERCERO;AVALUO;PREDIAL;INTERESES PREDIAL;DESC. INTERESES;SOBRETASA BOMBERIL;INTERESES;SOBRETASA AMBIENTAL;INTERESES;VALOR TOTAL;PAGO\r\n");
					$sqlr = "SELECT tesopredios.cedulacatastral,tesopredios.ord,tesopredios.tot,tesopredios.e,tesopredios.d,tesopredios.documento,tesopredios.nombrepropietario,tesopredios.direccion,tesopredios.ha,tesopredios.met2,tesopredios.areacon,tesopredios.avaluo,tesopredios.vigencia,tesopredios.estado,tesopredios.tipopredio,tesopredios.estratos,tesoprediosavaluos.vigencia,tesoprediosavaluos.codigocatastral,tesoprediosavaluos.avaluo,tesoprediosavaluos.pago,tesoprediosavaluos.estado,tesoprediosavaluos.tot,tesoprediosavaluos.ord,tesoprediosavaluos.ha,tesoprediosavaluos.met2,tesoprediosavaluos.areacon,tesoprediosavaluos.tipopredio,tesoprediosavaluos.estratos from tesopredios,tesoprediosavaluos where tesopredios.cedulacatastral=tesoprediosavaluos.codigocatastral and tesoprediosavaluos.estado='S' AND tesoprediosavaluos.vigencia = ( SELECT MAX( tp.vigencia ) FROM tesoprediosavaluos tp WHERE tp.codigocatastral = tesopredios.cedulacatastral ) " . $criterio2 . " " . $criterio . " " . $criterio3 . " group by tesopredios.cedulacatastral order by tesopredios.cedulacatastral";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$resto = mysqli_query($linkbd, $sqlr);
					$sq = "select interespredial from tesoparametros ";
					$result = mysqli_query($linkbd, $sq);
					$rw = ($result ? mysqli_fetch_row($result) : null);
					$interespredial = $rw[0];
					while ($rowto = ($resto ? mysqli_fetch_row($resto) : null)) {
						$estadoPago = $rowto[19];
						$_POST['codcat'] = $rowto[0];
						if ($_POST['tipov'] == 'S') {
							if ($estadoPago == 'S') {
								generaReportePagos($rowto[0], $rowto[18], $rowto[5], $rowto[6], $rowto[16], $rowto[7]);
							}
						} else if ($_POST['tipov'] == 'N') {
							if ($estadoPago != 'S') {
								generaReporteSinPagos1($rowto[0], $vigusu, $rowto[7]);
								//verificaExistePredio($rowto[0],$rowto[18],$rowto[5],$rowto[6],$rowto[16],$rowto[7]);
							}
						} else {
							if ($estadoPago == 'S') {
								generaReportePagos($rowto[0], $rowto[18], $rowto[5], $rowto[6], $rowto[16], $rowto[7]);
							} else {
								generaReporteSinPagos1($rowto[0], $vigusu, $rowto[7]);
								verificaExistePredio($rowto[0], $rowto[18], $rowto[5], $rowto[6], $rowto[16], $rowto[7]);
							}
						}
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
					$resultado = convertir($_POST['totliquida']);
					$_POST['letras'] = $resultado . " PESOS M/CTE";
					App\Storage::uploads()->writeStream($namearch, $Descriptor1);
					fclose($Descriptor1);
					$_POST['buscav'] = '';
				}
				function verificaExistePredio($codcatastral, $avaluo, $idtercero, $ntercero, $vigencia, $direccion)
				{
					global $linkbd, $Descriptor1;
					$consulta = "SELECT tesoliquidapredial_det.predial,tesoliquidapredial_det.intpredial,tesoliquidapredial_det.bomberil,tesoliquidapredial_det.intbomb,tesoliquidapredial_det.medioambiente,tesoliquidapredial_det.intmedioambiente,tesoliquidapredial_det.descuentos,tesoliquidapredial_det.vigliquidada FROM tesoliquidapredial,tesoliquidapredial_det WHERE tesoliquidapredial.codigocatastral='$codcatastral' AND tesoliquidapredial.idpredial=tesoliquidapredial_det.idpredial AND tesoliquidapredial.estado<>'N' ";
					$result = mysqli_query($linkbd, $consulta);
					$num = ($result ? mysqli_num_rows($result) : 0);
					if ($num > 0) {
						while ($rowcon = ($result ? mysqli_fetch_array($result) : null)) {
							$pagosnp = "PAGO";
							$sumapredial = $rowcon[0];
							$sumapredialint = $rowcon[1];
							$sumabomb = $rowcon[2];
							$sumabombint = $rowcon[3];
							$sumaamb = $rowcon[4];
							$sumaambint = $rowcon[5];
							$sumadesc = $rowcon[6];
							if ($_POST['cobro_ambiental'] == 'S') {
								$sumaamb = 0;
								$sumaambint = 0;
							}
							$valtotal = $sumapredial + $sumapredialint + $sumabomb + $sumabombint + $sumaamb + $sumaambint - $sumadesc;
							$varcol = 'resaltar01';
							$clihis = $titvig = '';
							echo "
									<tr class='$varcol' $clihis $titvig>
										<td>$codcatastral</td>
										<td>$ " . number_format((float) ($avaluo ?? 0), 2) . "</td>
										<td>" . $rowcon[7] . "</td>
										<td>$idtercero</td>
										<td>$ntercero</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumapredial ?? 0), 2) . "</td>  
										<td style='text-align:right;'>$ " . number_format((float) ($sumapredialint ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format(0, 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumabomb ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumabombint ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumaamb ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumaambint ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumadesc ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($valtotal ?? 0), 2) . "</td>
									</tr>
									<input type='hidden' name='codCatastral[]' id='codCatastral[]' value='" . $codcatastral . "'>
									<input type='hidden' name='avaluo[]' id='avaluo[]' value='" . $avaluo . "'>
									<input type='hidden' name='vigencia[]' id='vigencia[]' value='" . $rowcon[7] . "'>
									<input type='hidden' name='tercero[]' id='tercero[]' value='" . $idtercero . "'>
									<input type='hidden' name='nomTercero[]' id='nomTercero[]' value='" . $ntercero . "'>
									<input type='hidden' name='predial[]' id='predial[]' value='" . $sumapredial . "'>
									<input type='hidden' name='intPredial[]' id='intPredial[]' value='" . $sumapredialint . "'>
									<input type='hidden' name='descInteresPredial[]' id='descInteresPredial[]' value='0'>
									<input type='hidden' name='bomberil[]' id='bomberil[]' value='" . $sumabomb . "'>
									<input type='hidden' name='intBomberil[]' id='intBomberil[]' value='" . $sumabombint . "'>
									<input type='hidden' name='ambiental[]' id='ambiental[]' value='" . $sumaamb . "'>
									<input type='hidden' name='intAmbiental[]' id='intAmbiental[]' value='" . $sumaambint . "'>
									<input type='hidden' name='descuento[]' id='descuento[]' value='" . $sumadesc . "'>
									<input type='hidden' name='totalAPagar[]' id='totalAPagar[]' value='" . $valtotal . "'>
									<input type='hidden' name='estado[]' id='estado[]' value='" . $pagosnp . "'>";
							fputs($Descriptor1, "Cod: " . $codcatastral . ";" . $rowcon[7] . ";" . $idtercero . ";" . $ntercero . ";" . $direccion . ";" . $avaluo . ";" . $sumapredial . ";" . $sumapredialint . ";0;" . $sumabomb . ";" . $sumabombint . ";" . $sumaamb . ";" . $sumaambint . ";" . $valtotal . ";" . $pagosnp . "\r\n");
						}
					}
				}
				function generaReportePagos($codcatastral, $avaluo, $idtercero, $ntercero, $vigencia, $direccion)
				{
					global $linkbd, $Descriptor1;
					$consulta = "SELECT tesoliquidapredial_det.predial,tesoliquidapredial_det.intpredial,tesoliquidapredial_det.bomberil,tesoliquidapredial_det.intbomb,tesoliquidapredial_det.medioambiente,tesoliquidapredial_det.intmedioambiente,tesoliquidapredial_det.descuentos,tesoliquidapredial_det.vigliquidada FROM tesoliquidapredial,tesoliquidapredial_det WHERE tesoliquidapredial.codigocatastral='$codcatastral' AND tesoliquidapredial.idpredial=tesoliquidapredial_det.idpredial AND tesoliquidapredial.estado<>'N' ";
					$respuesta = mysqli_query($linkbd, $consulta);
					$num = ($respuesta ? mysqli_num_rows($respuesta) : 0);
					if ($num > 0) {
						while ($rowcon = ($respuesta ? mysqli_fetch_row($respuesta) : null)) {
							$pagosnp = "PAGO";
							$sumapredial = $rowcon[0];
							$sumapredialint = $rowcon[1];
							$sumabomb = $rowcon[2];
							$sumabombint = $rowcon[3];
							$sumaamb = $rowcon[4];
							$sumaambint = $rowcon[5];
							if ($_POST['cobro_ambiental'] == 'S') {
								$sumaamb = 0;
								$sumaambint = 0;
							}
							$sumadesc = $rowcon[6];
							$valtotal = $sumapredial + $sumapredialint + $sumabomb + $sumabombint + $sumaamb + $sumaambint - $sumadesc;
							$clihis = $titvig = '';
							$varcol = 'resaltar01';
							echo "
									<tr class='$varcol' $clihis $titvig>
										<td>$codcatastral</td>
										<td>$ " . number_format((float) ($avaluo ?? 0), 2) . "</td>
										<td>" . $rowcon[7] . "</td>
										<td>$idtercero</td>
										<td>$ntercero</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumapredial ?? 0), 2) . "</td>  
										<td style='text-align:right;'>$ " . number_format((float) ($sumapredialint ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format(0, 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumabomb ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumabombint ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumaamb ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumaambint ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($sumadesc ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($valtotal ?? 0), 2) . "</td>
									</tr>
									<input type='hidden' name='codCatastral[]' id='codCatastral[]' value='" . $codcatastral . "'>
									<input type='hidden' name='avaluo[]' id='avaluo[]' value='" . $avaluo . "'>
									<input type='hidden' name='vigencia[]' id='vigencia[]' value='" . $rowcon[7] . "'>
									<input type='hidden' name='tercero[]' id='tercero[]' value='" . $idtercero . "'>
									<input type='hidden' name='nomTercero[]' id='nomTercero[]' value='" . $ntercero . "'>
									<input type='hidden' name='predial[]' id='predial[]' value='" . $sumapredial . "'>
									<input type='hidden' name='intPredial[]' id='intPredial[]' value='" . $sumapredialint . "'>
									<input type='hidden' name='descInteresPredial[]' id='descInteresPredial[]' value='0'>
									<input type='hidden' name='bomberil[]' id='bomberil[]' value='" . $sumabomb . "'>
									<input type='hidden' name='intBomberil[]' id='intBomberil[]' value='" . $sumabombint . "'>
									<input type='hidden' name='ambiental[]' id='ambiental[]' value='" . $sumaamb . "'>
									<input type='hidden' name='intAmbiental[]' id='intAmbiental[]' value='" . $sumaambint . "'>
									<input type='hidden' name='descuento[]' id='descuento[]' value='" . $sumadesc . "'>
									<input type='hidden' name='totalAPagar[]' id='totalAPagar[]' value='" . $valtotal . "'>
									<input type='hidden' name='estado[]' id='estado[]' value='" . $pagosnp . "'>";
							fputs($Descriptor1, "Cod: " . $codcatastral . ";" . $rowcon[7] . ";" . $idtercero . ";" . $ntercero . ";" . $direccion . ";" . $avaluo . ";" . $sumapredial . ";" . $sumapredialint . ";0;" . $sumabomb . ";" . $sumabombint . ";" . $sumaamb . ";" . $sumaambint . ";" . $valtotal . ";" . $pagosnp . "\r\n");
						}
					}
				}
				function generaReporteSinPagos1($codcatastral, $vigusu, $direccion)
				{
					global $linkbd, $Descriptor1;
					$sqlr = "select * from tesotasainteres where vigencia=" . $vigusu;
					$res = mysqli_query($linkbd, $sqlr);
					$r = ($res ? mysqli_fetch_row($res) : null);
					$tasam = [];
					$tasam[0] = $r[14];
					$tasam[1] = $r[15];
					$tasam[2] = $r[16];
					$tasam[3] = $r[17];
					$tasamoratoria[0] = 0;
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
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
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$condes = 0;
					$sqlr = "select *from tesodescuentoincentivo where vigencia='$vigusu' and ingreso='01' and estado='S'";
					$res = mysqli_query($linkbd, $sqlr);
					while ($r = ($res ? mysqli_fetch_row($res) : null)) {
						if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
							$fdescuento = $r[2];
							$_POST['descuento'] = $r[2];
							$condes = 1;
						} elseif ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
							$fdescuento = $r[2];
							$_POST['descuento'] = $r[3];
							$condes = 1;
						} elseif ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
							$fdescuento = $r[2];
							$_POST['descuento'] = $r[4];
							$condes = 1;
						} else {
							$ulfedes = explode("-", $r[12]);
						}
					}
					if ($codcatastral != '') {
						$sqlr = "SELECT ord,tot FROM tesoprediosavaluos WHERE codigocatastral='$codcatastral'";
						//echo $sqlr;
						$rowot = (($__q = mysqli_query($linkbd, $sqlr)) ? mysqli_fetch_row($__q) : null);
						$_POST['ord'] = $rowot[0];
						$_POST['tot'] = $rowot[1];
						echo "<script>document.form2.ord.value=$rowot[0];document.form2.tot.value=$rowot[1];</script>";

						$_POST['dcuentas'] = [];
						$_POST['dncuentas'] = [];
						$_POST['dtcuentas'] = [];
						$_POST['dvalores'] = [];
						$sqlr = "select * from tesopredios where cedulacatastral='$codcatastral' and ord='$_POST[ord]' and tot='$_POST[tot]'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							$_POST['catastral'] = $row[0];
							$_POST['ntercero'] = $row[6];
							$_POST['tercero'] = $row[5];
							$_POST['direccion'] = $row[7];
							$_POST['avaluo2'] = number_format((float) ($row[11] ?? 0), 2);
							$_POST['vavaluo'] = $row[11];
							$_POST['tipop'] = $row[14];
							if ($_POST['tipop'] == 'urbano') {
								$_POST['estrato'] = $row[15];
								$tipopp = $row[15];
							} else {
								$_POST['rangos'] = $row[15];
								$tipopp = $row[15];
							}

							$_POST['dtcuentas'][] = $row[1];
							$_POST['dvalores'][] = $row[5];
							$_POST['buscav'] = "";
							$sqlr2 = "select *from tesotarifaspredial where vigencia='$vigusu' and tipo='$_POST[tipop]' and estratos='$tipopp'";
							$res2 = mysqli_query($linkbd, $sqlr2);
							while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
								$_POST['tasa'] = $row2[5];
								$_POST['predial'] = ($row2[5] / 1000) * \App\LegacyNumber::of($_POST['vavaluo']);
								$_POST['predial'] = number_format((float) ($_POST['predial'] ?? 0), 2);
							}
						}
					}
					///******* aparicion campos
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$tasaintdiaria = (\App\LegacyNumber::divide($_POST['tasamora'], 100));
					$valoringreso[0] = 0;
					$valoringreso[1] = 0;
					$intereses[1] = 0;
					$intereses[0] = 0;
					$valoringresos = 0;
					$cuentavigencias = 0;
					$tdescuentos = 0;
					$baseant = 0;
					$npredialant = 0;
					$banderapre = 0;
					$co = "zebra1";
					$co2 = "zebra2";
					$sqlrxx = "
							SELECT DISTINCT TB1.vigencia,TB1.codigocatastral,TB1.avaluo,TB1.pago,TB1.estado,TB1.tipopredio,TB1.estratos,TB1.areacon, TB1.tasa_bomberil
							FROM tesoprediosavaluos TB1
							WHERE TB1.codigocatastral = '$codcatastral'
							AND TB1.estado = 'S'
							AND TB1.pago = 'N'
							ORDER BY TB1.vigencia ASC ";
					$resxx = mysqli_query($linkbd, $sqlrxx);
					$cuentavigencias = ($resxx ? mysqli_num_rows($resxx) : 0);
					$sqlr = "
							SELECT DISTINCT TB1.vigencia,TB1.codigocatastral,TB1.avaluo,TB1.pago,TB1.estado,TB1.tipopredio,TB1.estratos,TB1.areacon, TB1.tasa_bomberil
							FROM tesoprediosavaluos TB1
							WHERE TB1.codigocatastral = '$codcatastral'
							AND TB1.estado = 'S'
							AND (TB1.pago = 'N' OR TB1.pago = 'P')
							ORDER BY TB1.vigencia ASC ";
					$res = mysqli_query($linkbd, $sqlr);

					$cv = 0;
					$xpm = 0;
					$inicioCobro1 = 0;
					$inicioCobro2 = 0;
					$inicioCobro3 = 0;
					$sq = "select interespredial from tesoparametros ";
					$result = mysqli_query($linkbd, $sq);
					$rw = ($result ? mysqli_fetch_row($result) : null);
					$interespredial = $rw[0];

					while ($r = ($res ? mysqli_fetch_row($res) : null)) {
						$banderapre++;
						$otros = 0;
						$sqlr2 = "select IF(tasa='-1',0,tasa) from tesoprediosavaluos where vigencia='$r[0]' and codigocatastral='$r[1]' ";
						$res2 = mysqli_query($linkbd, $sqlr2);
						$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
						$base = $r[2];
						$valorperiodo = $base * ($row2[5] / 1000) - $base * ($row2[5] / 1000) * (\App\LegacyNumber::divide($_POST['deduccion'], 100));
						$tasav = $row2[5];
						$predial = round($base * ($row2[0] / 1000), 2);
						//**validacion normatividad predial *****
						if ($_POST['aplicapredial'] == 'S') {
							$sqlrp = "select distinct * from tesoprediosavaluos where tesoprediosavaluos.codigocatastral='$_POST[codcat]' and vigencia=" . ($r[0] - 1) . " ";
							$respr = mysqli_query($linkbd, $sqlrp);
							$rowpr = ($respr ? mysqli_fetch_row($respr) : null);
							$baseant = 0;
							$estant = $rowpr[3];
							$baseant = $rowpr[2] + 0;
							$predialant = $baseant * ($rowpr[10] / 1000);
							$areaanterior = $rowpr[9];
							if ($estant == 'S') {
								$sqlrav = "select distinct tesoliquidapredial_det.predial,tesoliquidapredial_det.avaluo from tesoliquidapredial_det,tesoliquidapredial where tesoliquidapredial_det.idpredial=tesoliquidapredial.idpredial and tesoliquidapredial.codigocatastral='$_POST[codcat]' and tesoliquidapredial.estado='P' AND tesoliquidapredial_det.vigliquidada='" . ($r[0] - 1) . "'";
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
								//echo "<br>bas ".$baseant;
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
						//*******
						$valoringresos = 0;
						$sidescuentos = 0;
						//****buscar en el concepto del ingreso *******
						$intereses = [];
						$valoringreso = [];
						//Inicializando intereses a cero
						$intereses[0] = 0;
						$intereses[1] = 0;
						$totalintereses = 0;
						$in = 0;
						if ($cuentavigencias > 1) {
							$diasd = 0;
							if ((\App\LegacyNumber::of($_POST['descuento']) > 0 or $condes == 1) && $vigusu == $r[0]) {
								$pdescuento = \App\LegacyNumber::divide($_POST['descuento'], 100);

								if ($_POST['descuentoConDeuda'] == 'S') {
									$tdescuentos = round(($predial) * $pdescuento, 0);
								}
							} elseif ($interespredial == 'inicioanio') //Si se cuentan los dias desde el principio del año 
							{
								$fechaini = mktime(0, 0, 0, 1, 1, $r[0]);
								$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
								$difecha = $fechafin - $fechaini;
								$fechainiciocobro = $fecha[2];
								$vigenciacobro = $fecha[3];
								$diascobro = $fecha[1];
								$diasd = $difecha / (24 * 60 * 60);
								$diasd = floor($diasd);
								$totalintereses = 0;
							} else //Si se cuentan los dias desde el principio del año 
							{
								$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
								$resfd = mysqli_query($linkbd, $sqlrfd);
								$rowfd = ($resfd ? mysqli_fetch_row($resfd) : null);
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
									$ulfedes01 = $rowfd[7];
									preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y', strtotime($ulfedes01)), $fechafd);
									$fechainiciocobro = $fecha[2];
									$vigenciacobro = $fecha[3];
									$diascobro = $fecha[1];
									$fechaini = mktime(0, 0, 0, $fechafd[2], $fechafd[1], $fechafd[3]);
									$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
									$difecha = $fechafin - $fechaini;
								}
								$diasd = $difecha / (24 * 60 * 60);
								$diasd = floor($diasd);
								$totalintereses = 0;
							}
						} else {
							//********* si solo debe la actual vigencia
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
								$fechainiciocobro = $fecha[2];
								$vigenciacobro = $fecha[3];
								$diascobro = $fecha[1];
								$diasd = $difecha / (24 * 60 * 60);
								$diasd = floor($diasd);
								$totalintereses = 0;
							} else //Si se cuentan los dias desde el principio del a�o 
							{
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
									$ulfedes01 = $rowfd[7];
									preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y', strtotime($ulfedes01)), $fechafd);
									$fechainiciocobro = $fecha[2];
									$vigenciacobro = $fecha[3];
									$diascobro = $fecha[1];
									$fechaini = mktime(0, 0, 0, $fechafd[2], $fechafd[1], $fechafd[3]);
									$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
									$difecha = $fechafin - $fechaini;
								}
								$diasd = $difecha / (24 * 60 * 60);
								$diasd = floor($diasd);
								$totalintereses = 0;
							}
						}
						$y1 = 12;
						$diascobro1 = 0;
						if ($vigenciacobro == $r[0]) {
							$y1 = $fechainiciocobro;
						}
						$diascobro1 = $diascobro;
						$sqlr2 = "select *from tesoingresos_predial_det where codigo='01' and modulo='4' and  estado='S' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = '01' and modulo='4' and  estado='S')";
						//echo $sqlr2;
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
											$valoringreso[0] = round($base * ($tasa_bomberil / 1000), 0);
											//$valoringresos+=round($base*($r3[5]/1000),0)-($base*($r3[5]/1000)*($_POST[deduccion]/100));
											$valoringresos += round($base * ($tasa_bomberil / 1000), 0);
										}
										if (\App\LegacyNumber::of($_POST['basepredial']) == 2) {
											$valoringreso[0] = round($predial * ($tasa_bomberil / 100), 0);
											$valoringresos += round($predial * ($tasa_bomberil / 100), 0);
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
									if ($_POST['cobro_ambiental'] == 'S') {
										$intereses[1] = 0;
									}
									$totalintereses += $intereses[1];
								}
							}
						}
						if ($_POST['tcobroalumbrado'] == 'S' && $_POST['tipop'] == 'rural' && $r[0] != 2016) {
							$valorAlumbrado = round($base * (\App\LegacyNumber::divide($_POST['vcobroalumbrado'], 1000)), 0);
							$valoringresos += round($base * (\App\LegacyNumber::divide($_POST['vcobroalumbrado'], 1000)), 0);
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
											//echo "$predial  ---> $totdiastri <br>";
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
									//echo " $vigcal  ---> $predial -> $totdiastri ->$i ".$rowinteres[$i-1]." <br>";
								}
								$inicioCobro3 = 1;
							}
							$vigcal += 1;
						}
						//$otros+=$valoringresos;		
						//$ipredial=round(($predial*$tasaintdiaria*$diasd)/365,0);
						$chk = '';
						$ch = esta_en_array($_POST['dselvigencias'], $r[0]);
						if ($ch == 1) {
							$chk = " checked";
						}
						$descipred = 0;
						if ($r[0] <= $_POST['vigmaxdescint'] && $_POST['aplicadescint'] == 'S') {
							$descipred = $ipredial * (\App\LegacyNumber::divide($_POST['porcdescint'], 100)) + $intereses[0] * (\App\LegacyNumber::divide($_POST['porcdescint'], 100)) + $intereses[1] * (\App\LegacyNumber::divide($_POST['porcdescint'], 100));
						}
						$totalpredial = round($predial + $otros + $totalintereses - $descipred + $ipredial, 0);
						$totalpagar = round($totalpredial - round($tdescuentos, 0), 0);
						$sqlrat = "SELECT TB1.idpredial FROM tesoliquidapredial_det TB1, tesoliquidapredial TB2 WHERE TB1.idpredial=TB2.idpredial AND TB2.codigocatastral='$r[1]' AND TB1.vigliquidada='$r[0]' AND TB2.estado='S'";
						$resat = (($__q = mysqli_query($linkbd, $sqlrat)) ? mysqli_fetch_row($__q) : null);
						if ($resat[0] != "") {
							$varcol = 'resaltar01';
							$clihis = "onDblClick='hisliquidacion(\"$resat[0]\");'";
							$titvig = "title='Periodo con Liquidación vigente N° $resat[0]'";
							$_POST['var1'] = $resat[0];
						} else {
							$sqlrat2 = "SELECT TB1.id_auto FROM tesoautorizapredial_det TB1, tesoautorizapredial TB2 WHERE TB1.id_auto=TB2.id_auto AND TB2.codcatastral='$r[1]' AND TB1.vigencia='$r[0]' AND TB2.estado='S'";
							$resat2 = (($__q = mysqli_query($linkbd, $sqlrat2)) ? mysqli_fetch_row($__q) : null);
							if ($resat2[0] != "") {
								$varcol = 'resaltar01';
								$clihis = "onDblClick='hisautorizacion(\"$resat2[0]\");'";
								$titvig = "title='Periodo con Autorización de Liquidación vigente N° $resat2[0]'";
								$_POST['var2'] = $resat2[0];
							} else {
								$varcol = $co;
								$clihis = "";
								$titvig = "";
							}
						}
						if ($r[3] == "N") {
							$pagosnp = "NO PAGO";
							echo "
									<tr class='$varcol'  $clihis $titvig>
										<td>$r[1]</td>
										<td>$ " . number_format((float) ($r[2] ?? 0), 2) . "</td>
										<td>$r[0]</td>
										<td>$_POST[tercero]</td>
										<td>$_POST[ntercero]</td>
										<td style='text-align:right;'>$ " . number_format((float) ($predial ?? 0), 2) . "</td>  
										<td style='text-align:right;'>$ " . number_format((float) ($ipredial ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($descipred ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format(((float) ($valoringreso[0] + 0)), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format(((float) ($intereses[0] + 0)), 2) . "</td>

										<td style='text-align:right;'>$ " . number_format(((float) ($valoringreso[1] + 0)), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format(((float) ($intereses[1] + 0)), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($tdescuentos ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($totalpagar ?? 0), 2) . "</td>
									</tr>
									<input type='hidden' name='codCatastral[]' id='codCatastral[]' value='" . $r[1] . "'>
									<input type='hidden' name='avaluo[]' id='avaluo[]' value='" . $r[2] . "'>
									<input type='hidden' name='vigencia[]' id='vigencia[]' value='" . $r[0] . "'>
									<input type='hidden' name='tercero[]' id='tercero[]' value='" . $_POST['tercero'] . "'>
									<input type='hidden' name='nomTercero[]' id='nomTercero[]' value='" . $_POST['ntercero'] . "'>
									<input type='hidden' name='predial[]' id='predial[]' value='" . $predial . "'>
									<input type='hidden' name='intPredial[]' id='intPredial[]' value='" . $ipredial . "'>
									<input type='hidden' name='descInteresPredial[]' id='descInteresPredial[]' value='" . $descipred . "'>
									<input type='hidden' name='bomberil[]' id='bomberil[]' value='" . ($valoringreso[0] + 0) . "'>
									<input type='hidden' name='intBomberil[]' id='intBomberil[]' value='" . ($intereses[0] + 0) . "'>
									<input type='hidden' name='ambiental[]' id='ambiental[]' value='" . ($valoringreso[1] + 0) . "'>
									<input type='hidden' name='intAmbiental[]' id='intAmbiental[]' value='" . ($intereses[1] + 0) . "'>
									<input type='hidden' name='descuento[]' id='descuento[]' value='" . $tdescuentos . "'>
									<input type='hidden' name='totalAPagar[]' id='totalAPagar[]' value='" . $totalpagar . "'>
									<input type='hidden' name='estado[]' id='estado[]' value='" . $pagosnp . "'>";
							fputs($Descriptor1, "Cod: " . $r[1] . ";" . $r[0] . ";" . $_POST['tercero'] . ";" . $_POST['ntercero'] . ";" . $direccion . ";" . $r[2] . ";" . $predial . ";" . $ipredial . ";" . str_replace(".", ",", $descipred) . ";" . ($valoringreso[0] + 0) . ";" . ($intereses[0] + 0) . ";" . ($valoringreso[1] + 0) . ";" . ($intereses[1] + 0) . ";" . $totalpagar . ";" . $pagosnp . "\r\n");
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
							$xpm = $xpm + 1;
						}
					}
				} //***terminacion campos
				?>
			</table>
		</div>
		<table class="inicio">
			<tr>
				<td class="saludo1">Total Liquidaci&oacute;n:</td>
				<td><input type="text" name="totliquida2" value="<?php echo number_format((float) ($_POST['totliquida2'] ?? 0), 2) ?>" size="12" readonly>
					<input type="hidden" name="totliquida" value="<?php echo $_POST['totliquida'] ?>" size="12" readonly>
				</td>
				<td class="saludo1">Total Predial:</td>
				<td>
					<input type="hidden" name="intpredial" value="<?php echo $_POST['intpredial'] ?>">
					<input type="text" name="totpredial" value="<?php echo $_POST['totpredial'] ?>" size="9" readonly>
				</td>
				<td class="saludo1">Total Sobret Bomberil:</td>
				<td>
					<input type="hidden" name="intbomb" value="<?php echo $_POST['intbomb'] ?>">
					<input type="text" name="totbomb" value="<?php echo $_POST['totbomb'] ?>" size="9" readonly>
				</td>
				<td class="saludo1">Total Sobret Ambiental:</td>
				<td>
					<input type="hidden" name="intamb" value="<?php echo $_POST['intamb'] ?>">
					<input type="text" name="totamb" value="<?php echo $_POST['totamb'] ?>" size="9" readonly>
				</td>
				<td class="saludo1">Total Intereses:</td>
				<td>
					<input type="text" name="totint" value="<?php echo $_POST['totint'] ?>" size="9" readonly>
				</td>
				<td class="saludo1">Total Descuentos:</td>
				<td>
					<input type="text" name="totdesc" value="<?php echo $_POST['totdesc'] ?>" size="9" readonly>
				</td>
			</tr>
		</table>
	</form>
	</div>
	</div>
</body>

</html>