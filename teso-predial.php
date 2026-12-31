<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Facturas (ams-treasury/invoices).
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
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
setlocale(LC_ALL, "es_ES");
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
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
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

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function guardar() {
			vvigencias = document.getElementsByName('dselvigencias[]');
			var banche = 0;
			for (x = 0; x < vvigencias.length; x++) {
				if (vvigencias.item(x).checked) {
					banche = 1;
				}
			}
			if (banche != 0) {
				if (document.form2.fecha.value != '' && document.form2.fechaav.value != '' && document.form2.vigencia
					.value != '') {
					if (document.form2.tasa.value > 0) {
						despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
					} else {
						despliegamodalm('visible', '2', 'Falta la tasa por mil');
					}
				} else {
					despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				}
			} else {
				despliegamodalm('visible', '2', 'Faltan elegir un periodo a liquidar');
			}
		}

		function pdf() {
			document.form2.action = "pdfpredial.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscar() {
			document.form2.var1.value = 0;
			document.form2.var2.value = 0;
			document.form2.buscav.value = '1';
			document.form2.submit();
		}

		function buscavigencias(objeto, posicion) {
			vvigencias = document.getElementsByName('dselvigencias[]');
			vtotalpred = document.getElementsByName("dpredial[]");
			vtotaliqui = document.getElementsByName("dhavaluos[]");
			vtotalbomb = document.getElementsByName("dimpuesto1[]");
			vtotalmedio = document.getElementsByName("dimpuesto2[]");
			vtotalintp = document.getElementsByName("ditpredial[]");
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
			totalceldas = vvigencias.length;
			// if(objeto.checked){for(x=0;x<posicion;x++){vvigencias.item(x).checked=true;}}
			// else {for(x=posicion;x<totalceldas;x++){vvigencias.item(x).checked=false;}}

			for (x = 0; x < vvigencias.length; x++) {
				if (vvigencias.item(x).checked) {
					sumar = sumar + parseFloat(vtotaliqui.item(x).value);
					sumarp = sumarp + parseFloat(vtotalpred.item(x).value);
					sumarb = sumarb + parseFloat(vtotalbomb.item(x).value);
					sumarma = sumarma + parseFloat(vtotalmedio.item(x).value);
					sumarint = sumarint + parseFloat(vtotalintp.item(x).value) + parseFloat(vtotalintb.item(x).value) +
						parseFloat(vtotalintma.item(x).value);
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
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" +
							pregunta;
						break;
				}
			}
		}

		function funcionmensaje() {
			document.location.href = "teso-predialver.php?idpredial=" + document.form2.numpredial.value;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "catastral-ventana01.php";
			}
		}

		function hisliquidacion(nliqi) {
			paginas = "../spid.php?pagina=teso-predialver.php?idpredial=" + nliqi;
			mypop = window.open(paginas, '', '');
			mypop.focus();
		}

		function hisautorizacion(nliqi) {
			paginas = "../spid.php?pagina=teso-autorizapredialmirar.php?idauto=" + nliqi;
			mypop = window.open(paginas, '', '');
			mypop.focus();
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
			<button type="button" onClick="location.href='teso-predial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-buscapredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("teso"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" style="width:29px;height:25px;" <?php if (\App\LegacyNumber::of($_POST['oculto']) == 2) { ?> onClick="pdf()" <?php } ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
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
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0
				style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;

		$sq = "select interespredial, cobro_ambiental, cobro_bomberil  from tesoparametros ";
		$result = mysqli_query($linkbd, $sq);
		$rw = ($result ? mysqli_fetch_row($result) : null);
		$interespredial = $rw[0];
		$_POST['cobro_ambiental'] = $rw[1];
		$_POST['cobro_bomberil'] = $rw[2];

		if (0 > diferenciamesesfechas_f2($_POST['fecha'], $_POST['fechaav'])) {
			echo "<script>despliegamodalm('visible','2','La fecha de proyección de liquidación no puede ser menor a la fecha actual');</script>";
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
			$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='DESCUENTO_CON_DEUDA' ";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['descuentoConDeuda'] = $row[0];
			}
			$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='DESC_INTERESES' ";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['vigmaxdescint'] = $row[0];
				$_POST['porcdescint'] = $row[1];
				$_POST['aplicadescint'] = $row[2];
			}
			$sqlr = "SELECT valor_inicial,valor_final,tipo FROM dominios WHERE nombre_dominio='COBRO_ALUMBRADO' AND  tipo='S'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['cobroalumbrado'] = $row[0];
				$_POST['vcobroalumbrado'] = $row[1];
				$_POST['tcobroalumbrado'] = $row[2];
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
		$sqlr = "Select max(idpredial) from tesoliquidapredial";
		$res = mysqli_query($linkbd, $sqlr);
		$row = ($res ? mysqli_fetch_row($res) : null);
		$_POST['numpredial'] = $row[0] + 1;
		if ($_POST['codcat'] != '') {
			if ($_POST['ord'] == '' && $_POST['tot'] == '') {
				$sqlr = "SELECT ord,tot FROM tesoprediosavaluos WHERE codigocatastral='$_POST[codcat]'";
				$rowot = (($__q = mysqli_query($linkbd, $sqlr)) ? mysqli_fetch_row($__q) : null);
				$_POST['ord'] = $rowot[0];
				$_POST['tot'] = $rowot[1];
				echo "<script>document.form2.ord.value=$rowot[0];document.form2.tot.value=$rowot[1];</script>";
			}
			$_POST['dcuentas'] = [];
			$_POST['dncuentas'] = [];
			$_POST['dtcuentas'] = [];
			$_POST['dvalores'] = [];
			$sqlr = "select *from tesopredios where cedulacatastral='$_POST[codcat]' and ord='$_POST[ord]'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['catastral'] = $row[0];
				$_POST['ntercero'] = $row[6];
				$_POST['tercero'] = $row[5];
				$_POST['direccion'] = $row[7];
				$_POST['ha'] = $row[8];
				$_POST['mt2'] = $row[9];
				$_POST['areac'] = $row[10];
				$_POST['avaluo'] = number_format((float) ($row[11] ?? 0), 2);
				$_POST['avaluo2'] = number_format((float) ($row[11] ?? 0), 2);
				$_POST['vavaluo'] = $row[11];
				$_POST['tipop'] = $row[14];
				$_POST['rangos'] = $row[16];
				$tipopp = $row[14];

				// $_POST[dcuentas][]=$_POST[estrato];		
				$_POST['dtcuentas'][] = $row[1];
				$_POST['dvalores'][] = $row[5];
				$_POST['buscav'] = "";
				$sqlr2 = "select tasa from tesoprediosavaluos where vigencia=(SELECT MAX(vigencia) FROM tesoprediosavaluos WHERE codigocatastral='$row[0]') AND codigocatastral='$row[0]'";
				$res2 = mysqli_query($linkbd, $sqlr2);
				while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
					$_POST['tasa'] = $row2[0];
					$_POST['predial'] = ($row2[0] / 1000) * \App\LegacyNumber::of($_POST['vavaluo']);
					$_POST['predial'] = number_format((float) ($_POST['predial'] ?? 0), 2);
				}
			}
		}
		?>
		<div class="tabspre">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Liquidaci&oacute;n Predial</label>
				<div class="content">
					<table class="inicio" align="center">
						<tr>
							<td class="titulos" colspan="10">Liquidar Predial</td>
							<td class="cerrar" style="width:7%;"><a
									onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
						</tr>
						<tr>
							<td class="saludo1" style="width:9%;">No Liquidaci&oacute;n:</td>
							<td style="width:9%;">
								<input type="text" name="numpredial" value="<?php echo $_POST['numpredial'] ?>"
									readonly />
							</td>
							<td class="saludo1" style="width:9%;">Fecha:</td>
							<td style="width:8%;">
								<input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" style="width:100%;"
									readonly />
							</td>
							<td class="saludo1" style="width:8%;">Vigencia:</td>
							<td style="width:7%;"><input type="text" name="vigencia"
									value="<?php echo $_POST['vigencia'] ?>" style="width:100%;" readonly /></td>
							<td class="saludo1" style="width:10%;">Tasa Interes Mora:</td>
							<td style="width:7%;"><input type="text" name="tasamora"
									value="<?php echo $_POST['tasamora'] ?>" style="width:75%;" readonly />%</td>
							<td class="saludo1" style="width:7%;">Descuento:</td>
							<td style="width:8%;"><input name="descuento" type="text" style="width:80%;"
									value="<?php echo $_POST['descuento'] ?>" readonly />%</td>
							<td style="width:12%;"></td>
						</tr>
						<tr>
							<td class="saludo1">Proy Liquidaci&oacute;n:</td>
							<td style="width:8%;"><input name="fechaav" type="text"
									value="<?php echo $_POST['fechaav'] ?>" id="fc_1198971545" title="DD/MM/YYYY"
									style="width:80%;" onchange="" readonly />&nbsp;<a style="cursor:pointer;"
									onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png"
										style="width:20px;" /></a></td>
							<td class="saludo1">C&oacute;digo Catastral:</td>
							<td colspan="3">
								<input id="codcat" type="text" name="codcat" onKeyUp="return tabular(event,this)"
									onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" />
								<input id="ord" type="text" name="ord" value="<?php echo $_POST['ord'] ?>"
									style="width:18%;" readonly>
								<input id="tot" type="text" name="tot" value="<?php echo $_POST['tot'] ?>"
									style="width:18%;" readonly>&nbsp;<a title="Listado de Predios"
									onClick="despliegamodal2('visible');" style="cursor:pointer;"><img
										src="imagenes/find02.png" style="width:20px;" /></a>
							</td>
							<input type="hidden" name="chacuerdo" value="1" />
							<input type="hidden" name="bt" value="0" />
							<input type="hidden" name="oculto" id="oculto" value="1" />
							<input type="hidden" name="basepredial" value="<?php echo  $_POST['basepredial'] ?>" />
							<input type="hidden" name="basepredialamb"
								value="<?php echo  $_POST['basepredialamb'] ?>" />
							<input type="hidden" name="aplicapredial" value="<?php echo  $_POST['aplicapredial'] ?>" />
							<input type="hidden" name="vigmaxdescint" value="<?php echo  $_POST['vigmaxdescint'] ?>" />
							<input type="hidden" name="porcdescint" value="<?php echo  $_POST['porcdescint'] ?>" />
							<input type="hidden" name="aplicadescint" value="<?php echo  $_POST['aplicadescint'] ?>" />
							<input type="hidden" name="cobroalumbrado"
								value="<?php echo  $_POST['cobroalumbrado'] ?>" />
							<input type="hidden" name="vcobroalumbrado"
								value="<?php echo  $_POST['vcobroalumbrado'] ?>" />
							<input type="hidden" name="tcobroalumbrado"
								value="<?php echo  $_POST['tcobroalumbrado'] ?>" />
							<input type="hidden" name="descuentoConDeuda"
								value="<?php echo  $_POST['descuentoConDeuda'] ?>" />
							<input type="hidden" name="buscav" value="<?php echo $_POST['buscav'] ?>" />
							<input name="cobro_ambiental" type="hidden"
								value="<?php echo @$_POST['cobro_ambiental'] ?>">
							<input name="cobro_bomberil" type="hidden" value="<?php echo @$_POST['cobro_bomberil'] ?>">
							<td><input type="button" name="buscarb" id="buscarb" value=" Calcular " onClick="buscar()">
							</td>
						</tr>
						<tr>
							<td class="saludo1">Avaluo Vigente:</td>
							<td>
								<input type="text" name="avaluo2" value="<?php echo $_POST['avaluo2'] ?>" readonly />
								<input type="hidden" name="vavaluo" value="<?php echo $_POST['vavaluo'] ?>" />
							</td>
							<td class="saludo1">Tasa Predial:</td>
							<td colspan="3"><input type="text" name="tasa" value="<?php echo $_POST['tasa'] ?>"
									style="width:35%;" readonly>xmil</td>
							<input type="hidden" name="predial" value="<?php echo $_POST['predial'] ?>" readonly>
						</tr>
					</table>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Informaci&oacute;n Predio</label>
				<div class="content">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="8">Informac&oacute;n Predio</td>
						</tr>
						<tr>
							<td width="119" class="saludo1">C&oacute;digo Catastral:</td>
							<td width="202">
								<input type="hidden" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" />
								<input type="text" name="catastral" id="catastral"
									value="<?php echo $_POST['catastral'] ?>" size="20" readonly />
							</td>
							<td width="82" class="saludo1">Avaluo:</td>
							<td><input type="text" name="avaluo" id="avaluo" value="<?php echo $_POST['avaluo'] ?>"
									size="20" readonly /></td>
							<td width="119" class="saludo1">Tipo:</td>
							<td width="202">
								<select name="tipop" onChange="validar();" disabled>
									<option value="">Seleccione ...</option>
									<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano
									</option>
									<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural
									</option>
								</select>
							</td>
							<?php
							if ($_POST['tipop'] == 'urbano') {
								echo "
										<td class='saludo1'>Estratos:</td>
										<td>
											<select name='estrato' disabled>
												<option value=''>Seleccione ...</option>";
								$sqlr = "select *from estratos where estado='S'";
								$res = mysqli_query($linkbd, $sqlr);
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									if ("$row[0]" == $_POST['estrato']) {
										echo "<option value='$row[0]' SELECTED>$row[1]</option>";
										$_POST['nestrato'] = $row[1];
									}
								}
								echo "
											</select>  
											<input type='hidden' name='nestrato' value='$_POST[nestrato]'/>
										</td>";
							} else {
								echo "  
										<td class='saludo1'>Rango Avaluo:</td>
										<td>
											<select name='rangos'>";
								$sqlr = "select *from rangoavaluos where estado='S'";
								$res = mysqli_query($linkbd, $sqlr);
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									if ("$row[0]" == $_POST['rangos']) {
										echo "<option value='$row[0]' SELECTED >Entre $row[1] - $row[2] SMMLV</option>";
										$_POST['nrango'] = "$row[1] - $row[2] SMMLV";
									}
								}
								echo "            
											</select>
											<input type='hidden' name='nrango' value='$_POST[nrango]'/>            
											<input type='hidden' value='0' name='agregadet'>
										</td>";
							}
							?>
						</tr>
						<tr>
							<td width="82" class="saludo1">Documento:</td>
							<td><input type="text" name="tercero" id="tercero" value="<?php echo $_POST['tercero'] ?>"
									size="20" readonly /></td>
							<td width="119" class="saludo1">Propietario:</td>
							<td width="202" colspan="4">
								<input type="hidden" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" />
								<input type="text" name="ntercero" id="propietario"
									value="<?php echo $_POST['ntercero'] ?>" style="width:66.5%;" readonly />
							</td>
						</tr>
						<tr>
							<td class="saludo1">Direccion:</td>
							<td><input type="text" name="direccion" id="direccion"
									value="<?php echo $_POST['direccion'] ?>" readonly /></td>
							<td class="saludo1">Ha:</td>
							<td><input type="text" name="ha" id="ha" value="<?php echo $_POST['ha'] ?>" readonly /></td>
							<td class="saludo1">Mt2:</td>
							<td><input type="text" name="mt2" id="mt2" value="<?php echo $_POST['mt2'] ?>"
									style="width:50%;" readonly /></td>
							<td class="saludo1">Area Cons:</td>
							<td><input name="areac" type="text" id="areac" value="<?php echo $_POST['areac'] ?>"
									style="width:50%;" readonly /></td>
						</tr>

					</table>
				</div>
			</div>
		</div>
		<div class="subpantallac4">
			<table class="inicio">
				<tr>
					<td colspan="15" class="titulos">Periodos a Liquidar</td>
				</tr>
				<tr>
					<td class="titulos2">Vigencia</td>
					<td class="titulos2">Codigo Catastral</td>
					<td class="titulos2">Predial</td>
					<td class="titulos2">Intereses Predial</td>
					<td class="titulos2">Desc. Intereses</td>
					<td class="titulos2">Tot. Int Predial</td>
					<td class="titulos2">Sobretasa Bombe</td>
					<td class="titulos2">Intereses</td>
					<?php
					if ($_POST['cobro_ambiental'] != 'S') {
						echo "<td class='titulos2'>Sobretasa Amb</td>
										<td class='titulos2'>Intereses</td>";
					}
					if ($_POST['tcobroalumbrado'] == 'S' && $_POST['tipop'] == 'rural') {
						echo "<td class='titulos2'>Alumbrado Publico</td>";
					}
					?>
					<td class="titulos2">Descuentos</td>
					<td class="titulos2">Valor Total</td>
					<td class="titulos2">Dias Mora</td>
					<td class="titulos2" width="3%">Sel</td>
				</tr>
				<input type='hidden' name='buscarvig' id='buscarvig'>
				<?php
				ini_set('max_execution_time', 7200);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaav'], $fecha);
				$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				//$tasaintdiaria=(pow((1+$_POST[tasamora]/100),(1/365))-1); Compuesta
				$tasaintdiaria = (\App\LegacyNumber::divide($_POST['tasamora'], 100));
				$valoringreso[0] = 0;
				$valoringreso[1] = 0;
				$intereses[1] = 0;
				$intereses[0] = 0;
				$valoringresos = 0;
				$valorAlumbrado = 0;
				$alumbrado = 0;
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
						WHERE TB1.codigocatastral = '$_POST[codcat]'
						AND TB1.estado = 'S'
						AND TB1.pago = 'N'
						ORDER BY TB1.vigencia ASC ";
				$resxx = mysqli_query($linkbd, $sqlrxx);
				$cuentavigencias = ($resxx ? mysqli_num_rows($resxx) : 0);
				$sqlr = "
						SELECT DISTINCT TB1.vigencia,TB1.codigocatastral,TB1.avaluo,TB1.pago,TB1.estado,TB1.tipopredio,TB1.estratos,TB1.areacon, TB1.tasa_bomberil
						FROM tesoprediosavaluos TB1
						WHERE TB1.codigocatastral = '$_POST[codcat]'
						AND TB1.estado = 'S'
						AND TB1.pago = 'N' ORDER BY TB1.vigencia ASC";
				$res = mysqli_query($linkbd, $sqlr);
				$cv = 0;
				$xpm = 0;
				$inicioCobro1 = 0;
				$inicioCobro2 = 0;
				$inicioCobro3 = 0;


				$sq = "SELECT idacuerdo FROM tesoacuerdopredial WHERE codcatastral='$_POST[codcat]' and estado='S'";
				$rs = mysqli_query($linkbd, $sq);
				$idacuerdopre = ($rs ? mysqli_fetch_row($rs) : null);
				if ($idacuerdopre[0] != '') {
					//$cuentavigencias=1;
				}
				while ($r = ($res ? mysqli_fetch_row($res) : null)) {
					$totalintereses = 0;
					$sql = "SELECT * FROM tesoacuerdopredial_det WHERE idacuerdo='$idacuerdopre[0]' and vigencia='$r[0]' and estado='S'";
					$rst = mysqli_query($linkbd, $sql);
					if (!($rst ? mysqli_fetch_row($rst) : null)) {
						$banderapre++;
						$otros = 0;
						$sqlr2 = "select IF(tasa='-1',0,tasa) from tesoprediosavaluos where vigencia='$r[0]' and codigocatastral='$r[1]' ";
						$res2 = mysqli_query($linkbd, $sqlr2);
						$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
						$base = $r[2];
						//$valorperiodo=$base*($row2[0]/1000)-$base*($row2[0]/1000)*($_POST[deduccion]/100);
						$valorperiodo = $base * ($row2[0] / 1000);
						$tasav = $row2[0];
						//$predial=round($base*($row2[0]/1000)-$base*($row2[0]/1000)*($_POST[deduccion]/100),2);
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
									//echo "<br> PA:".$npredialant;
									$predialant = $npredialant;
								}
								//echo "if($predial>($predialant*2) && $r[7]==$areaanterior) <br>";	
								if ($predial > ($predialant * 2) && $r[7] == $areaanterior) {
									//echo "<br>PPP ".$predialant." ".$predial;
									$predial = $predialant * 2;
								}
							}
							$npredialant = $predial;
						}
						//echo "NP:".$npredialant;
						//*******
						$valoringresos = 0;
						//echo "vp:".$valorperiodo.' - Pr:'.$predial;
						$sidescuentos = 0;
						//****buscar en el concepto del ingreso *******
						$intereses = [];
						$valoringreso = [];
						//Inicializando intereses a cero
						$intereses[0] = 0;
						$intereses[1] = 0;
						$tdescuentos = 0;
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

											//$valoringreso[0]=round($base*($r3[5]/1000),0)-($base*($r3[5]/1000)*($_POST[deduccion]/100));
											$valoringreso[0] = round($base * ($tasa_bomberil / 1000), 0);
											//$valoringresos+=round($base*($r3[5]/1000),0)-($base*($r3[5]/1000)*($_POST[deduccion]/100));
											$valoringresos += round($base * ($tasa_bomberil / 1000), 0);
										}
										if (\App\LegacyNumber::of($_POST['basepredial']) == 2) {
											$baseParaBomberilAmbiental = 0;
											$baseParaBomberilAmbiental = $predial;
											$valoringreso[0] = round($baseParaBomberilAmbiental * ($tasa_bomberil / 100), 0);
											$valoringresos += round($baseParaBomberilAmbiental * ($tasa_bomberil / 100), 0);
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

												//echo $fecha[3]."<br>";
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
								//echo $i." Hola ".$vigcal."<br>";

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
						$chk = '';
						if (isset($_POST['dselvigencias'])) {
							$ch = esta_en_array($_POST['dselvigencias'], $r[0]);
							if ($ch == 1) {
								$chk = " checked";
							}
						}

						$descipred = 0;
						$descintpredial = 0;
						$descintbomberil = 0;
						$descintambiental = 0;
						if ($r[0] <= $_POST['vigmaxdescint'] && $_POST['aplicadescint'] == 'S') {
							$descipred = $ipredial * (\App\LegacyNumber::divide($_POST['porcdescint'], 100)) + $intereses[0] * (\App\LegacyNumber::divide($_POST['porcdescint'], 100)) + $intereses[1] * (\App\LegacyNumber::divide($_POST['porcdescint'], 100));
							$descintpredial = $ipredial * (\App\LegacyNumber::divide($_POST['porcdescint'], 100));
							$descintbomberil = $intereses[0] * (\App\LegacyNumber::divide($_POST['porcdescint'], 100));
							$descintambiental = $intereses[1] * (\App\LegacyNumber::divide($_POST['porcdescint'], 100));
						}
						$totalpredial = round($predial + $otros + $totalintereses - $descipred + $ipredial, 0);
						//echo "$predial+$otros+$totalintereses-$descipred+$ipredial <br>";
						$totalpagar = round($totalpredial - round($tdescuentos, 0), 0);
						$sqlrat = "SELECT TB1.idpredial FROM tesoliquidapredial_det TB1, tesoliquidapredial TB2 WHERE TB1.idpredial=TB2.idpredial AND TB2.codigocatastral='$r[1]' AND TB1.vigliquidada='$r[0]' AND TB2.estado='S'";
						$resat = (($__q = mysqli_query($linkbd, $sqlrat)) ? mysqli_fetch_row($__q) : null);
						if ($resat[0] != "") {
							$varcol = 'resaltar01';
							$clihis = "onDblClick='hisliquidacion(\"$resat[0]\");'";
							$titvig = "title='Periodo con Liquidación vigente N° $resat[0]'";
							$_POST['var1'] = $resat[0];
						} else {
							$sqlrat2 = "SELECT TB2.id_auto FROM tesoautorizapredial_det TB1, tesoautorizapredial TB2 WHERE TB1.idpredial=TB2.id_auto AND TB2.codcatastral='$r[1]' AND TB1.vigliquidada='$r[0]' AND TB2.estado='S'";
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
							echo "
									<input type='hidden' name='dvigencias[]' value='$r[0]' />
									<input type='hidden' name='dcodcatas[]' value='$r[1]'/>
									<input type='hidden' name='dvaloravaluo[]' value='$base'/>
									<input type='hidden' name='dtasavig[]' value='$tasav'/>
									<input type='hidden' name='dpredial[]' value='$predial'/>
									<input type='hidden' name='dipredial[]' value='$ipredial'/>
									<input type='hidden' name='ddescintpredial[]' value='$descintpredial'/>
									<input type='hidden' name='ddescintbomberil[]' value='$descintbomberil'/>
									<input type='hidden' name='ddescintambiental[]' value='$descintambiental'/>
									<input type='hidden' name='ddescipredial[]' value='$descipred'/>
									<input type='hidden' name='ditpredial[]' value='" . ($ipredial - $descipred) . "'/>
									<input type='hidden' name='dimpuesto1[]' value='" . ($valoringreso[0] + 0) . "'/>
									<input type='hidden' name='dinteres1[]' value='" . ($intereses[0] + 0) . "'/>
									<input type='hidden' name='dimpuesto2[]' value='" . ($valoringreso[1] + 0) . "'/>
									<input type='hidden' name='dinteres2[]' value='" . ($intereses[1] + 0) . "'/>";
							if ($alumbrado > 0) {
								echo "<input type='hidden' name='dvalorAlumbrado[]' value='$valorAlumbrado'/>";
							}
							echo "
									<input type='hidden' name='ddescuentos[]' value='$tdescuentos'/>
									<input type='hidden' name='davaluos[]' value='" . number_format((float) ($totalpagar ?? 0), 2) . "'/>
									<input type='hidden' name='dhavaluos[]' value='$totalpagar'/>
									<input type='hidden' name='dias[]' value='$diasd'/>
									<tr class='$varcol' $clihis $titvig>
										<td>$r[0]</td>
										<td>$r[1]</td>
										<td style='text-align:right;'>$ " . number_format((float) ($predial ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($ipredial ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($descipred ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format(($ipredial - $descipred), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format(((float) ($valoringreso[0] + 0)), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format(((float) ($intereses[0] + 0)), 2) . "</td>";
							if ($_POST['cobro_ambiental'] != 'S') {
								echo "<td style='text-align:right;'>$ " . number_format(((float) ($valoringreso[1] + 0)), 2) . "</td>
													<td style='text-align:right;'>$ " . number_format(((float) ($intereses[1] + 0)), 2) . "</td>";
							}
							if ($alumbrado > 0) {
								echo "<td style='text-align:right;'>$ " . number_format((float) ($valorAlumbrado ?? 0), 2) . "</td>";
							}
							echo "
										<td style='text-align:right;'>$ " . number_format((float) ($tdescuentos ?? 0), 2) . "</td>
										<td style='text-align:right;'>$ " . number_format((float) ($totalpagar ?? 0), 2) . "</td>
										<td style='text-align:right;'>" . number_format((float) ($diasd ?? 0), 0) . "</td>
										<td><input type='checkbox' name='dselvigencias[]' value='$r[0]' onClick='buscavigencias(this,$xpm)' $chk></td>
									</tr>";
							$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + \App\LegacyNumber::of($_POST['davaluos'][$x]);
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2, ".", ",");
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
							$xpm = $xpm + 1;
						}
					}
				}
				$resultado = convertir($_POST['totliquida']);
				$_POST['letras'] = $resultado . " PESOS M/CTE";
				?>
			</table>
		</div>
		<table class="inicio">
			<tr>
				<td class="saludo1">Total Liquidacion:</td>
				<td><input type="text" name="totliquida2"
						value="<?php echo number_format(intVal($_POST['totliquida2']), 2) ?>" size="12" readonly><input
						type="hidden" name="totliquida" value="<?php echo $_POST['totliquida'] ?>" size="12" readonly>
				</td>
				<td class="saludo1">Total Predial:</td>
				<td><input type="hidden" name="intpredial" value="<?php echo $_POST['intpredial'] ?>"><input type="text"
						name="totpredial" value="<?php echo $_POST['totpredial'] ?>" size="9" readonly></td>
				<td class="saludo1">Total Sobret Bomberil:</td>
				<td><input type="hidden" name="intbomb" value="<?php echo $_POST['intbomb'] ?>"><input type="text"
						name="totbomb" value="<?php echo $_POST['totbomb'] ?>" size="9" readonly></td>
				<td class="saludo1">Total Sobret Ambiental:</td>
				<td><input type="hidden" name="intamb" value="<?php echo $_POST['intamb'] ?>"><input type="text"
						name="totamb" value="<?php echo $_POST['totamb'] ?>" size="9" readonly></td>
				<td class="saludo1">Total Intereses:</td>
				<td><input type="text" name="totint" value="<?php echo $_POST['totint'] ?>" size="9" readonly></td>
				<td class="saludo1">Total Descuentos:</td>
				<td><input type="text" name="totdesc" value="<?php echo $_POST['totdesc'] ?>" size="9" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">Son:</td>
				<td colspan="8"><input type="text" name="letras" value="<?php echo $_POST['letras'] ?>" size="155"></td>
			</tr>
		</table>
		<input type="hidden" name="var1" id="var1" value="<?php echo $_POST['var1']; ?>" />
		<input type="hidden" name="var2" id="var2" value="<?php echo $_POST['var2']; ?>" />
		<?php
		if ($_POST['oculto'] == '2') {
			require_once __DIR__ . '/vendor/autoload.php';
			\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Facturas (ams-treasury/invoices)');
			$user = $_SESSION['cedulausu'];
			if (\App\LegacyNumber::of($_POST['var1']) != 0) {
				for ($y = 0; $y < count((array) $_POST['dselvigencias']); $y++) {
					for ($x = 0; $x < count((array) $_POST['dvigencias']); $x++) {
						if ($_POST['dvigencias'][$x] == $_POST['dselvigencias'][$y]) {
							$sqlrat = "SELECT TB1.idpredial FROM tesoliquidapredial_det TB1, tesoliquidapredial TB2 WHERE TB1.idpredial=TB2.idpredial AND TB2.codigocatastral=" . $_POST['dcodcatas'][$x] . " AND TB1.vigliquidada=" . $_POST['dselvigencias'][$x] . " AND TB2.estado='S'";
							$res = mysqli_query($linkbd, $sqlrat);
							while ($row = ($res ? mysqli_fetch_row($res) : null)) {

								$sqlr = "UPDATE tesoliquidapredial_det SET estado='N' WHERE idpredial='$row[0]' AND vigliquidada = " . $_POST['dselvigencias'][$x] . "";
								mysqli_query($linkbd, $sqlr);

								$queryVal = "SELECT * FROM tesoliquidapredial_det WHERE idpredial='$row[0]' AND estado = 'S'";
								$resp = (($__q = mysqli_query($linkbd, $queryVal)) ? mysqli_num_rows($__q) : 0);

								if ($resp == 0) {
									$sqlr = "UPDATE tesoliquidapredial SET estado='N' WHERE idpredial='$_POST[var1]'";
									mysqli_query($linkbd, $sqlr);
								}
							}
						}
					}
				}
			}
			if (\App\LegacyNumber::of($_POST['var2']) != 0) {
				$sqlr = "UPDATE tesoautorizapredial SET estado='N' WHERE id_auto='$_POST[var2]'";
				//mysqli_query($linkbd,$sqlr);
				$sqlr = "UPDATE tesoautorizapredial_det SET estado='N' WHERE idpredial='$_POST[var2]'";
				//mysqli_query($linkbd,$sqlr);
			}
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			$_POST['numpredial'] = selconsecutivo('tesoliquidapredial', 'idpredial');
			$sqlr = "insert into tesoliquidapredial (idpredial,codigocatastral,fecha,vigencia,tercero,tasamora,descuento,tasapredial,totaliquida,totalpredial,totalbomb,totalmedio,totalinteres, intpredial, intbomb,intmedio,totaldescuentos,concepto,estado,ord,tot) values ('$_POST[numpredial]','$_POST[catastral]','$fechaf','$vigusu', '$_POST[tercero]','$_POST[tasamora]','$_POST[descuento]','$_POST[tasa]','$_POST[totliquida]','$_POST[totpredial]', '$_POST[totbomb]','$_POST[totamb]' ,'$_POST[totint]','$_POST[intpredial]','$_POST[intbomb]','$_POST[intamb]','$_POST[totdesc]','" . mb_convert_encoding("Años Liquidados:" . $ageliqui, 'ISO-8859-1') . "','S','$_POST[ord]','$_POST[tot]')";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','No Se ha podido Liquidar el Predial');</script>";
			} else {
				$idp = $_POST['numpredial'];
				echo "<input name='idpredial' value='$idp' type='hidden' >";
				for ($y = 0; $y < count((array) $_POST['dselvigencias']); $y++) {
					for ($x = 0; $x < count((array) $_POST['dvigencias']); $x++) {
						if ($_POST['dvigencias'][$x] == $_POST['dselvigencias'][$y]) {
							$sqlr = "insert into tesoliquidapredial_det (idpredial,vigliquidada,avaluo,tasav,predial,intpredial,bomberil, intbomb,medioambiente,intmedioambiente,descuentos,totaliquidavig,estado) values ('$idp','" . $_POST['dvigencias'][$x] . "','" . $_POST['dvaloravaluo'][$x] . "','" . $_POST['dtasavig'][$x] . "','" . $_POST['dpredial'][$x] . "','" . $_POST['ditpredial'][$x] . "','" . $_POST['dimpuesto1'][$x] . "','" . $_POST['dinteres1'][$x] . "','" . $_POST['dimpuesto2'][$x] . "','" . $_POST['dinteres2'][$x] . "','" . $_POST['ddescuentos'][$x] . "','" . $_POST['dhavaluos'][$x] . "','S')";
							mysqli_query($linkbd, $sqlr);
							$ageliqui = $ageliqui . " " . $_POST['dselvigencias'][$y];

							$sql = "INSERT INTO tesoliquidapredial_desc (id_predial, cod_catastral, vigencia, descuentointpredial, descuentointbomberil, descuentointambiental, val_alumbrado, estado, user) VALUES ($idp,'$_POST[catastral]','" . $_POST['dvigencias'][$x] . "','" . $_POST['ddescintpredial'][$x] . "','" . $_POST['ddescintbomberil'][$x] . "','" . $_POST['ddescintambiental'][$x] . "','" . $_POST['dvalorAlumbrado'][$x] . "','S',$user)";
							mysqli_query($linkbd, $sql);
						}
					}
				}
				echo "
						<script>
							document.form2.numpredial.value='$_POST[numpredial]';
							despliegamodalm('visible','1','Se ha Liquidado el Predial de los años: $ageliqui');
						</script>";
			}
		}
		ini_set('max_execution_time', 180);
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0
					style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>