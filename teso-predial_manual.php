<?php
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Facturas (teso-ams-facturapredials.php).
 * Kept in place because menu options are not moved; writes are blocked by
 * App\Treasury\PropertyTax\RetiredScreen. Do not extend or reuse.
 */
//V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
setlocale(LC_ALL, "es_ES");
sesion();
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
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function validar() {
			document.form2.submit();
		}
	</script>
	<script>
		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script>
		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
	</script>
	<script>
		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('elimina');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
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
	</script>
	<script>
		function pdf() {
			document.form2.action = "pdfpredial.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script>
		function buscar() {
			// alert("dsdd");
			document.form2.buscav.value = '1';
			document.form2.submit();
		}
	</script>
	<script>
		function buscavigencias(objeto) {

			//document.form2.buscarvig.value='1';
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
	</script>
	<script>
		function totalesvig() {
			vvigencias = document.getElementsByName('dselvigencias[]');
			vtotalpred = document.getElementsByName("dpredial[]");
			vtotaliqui = document.getElementsByName("dhavaluos[]");
			vtotaliqui2 = document.getElementsByName("davaluos[]");
			vtotalbomb = document.getElementsByName("dimpuesto1[]");
			vtotalmedio = document.getElementsByName("dimpuesto2[]");
			vtotalintp = document.getElementsByName("dipredial[]");
			vtotalintb = document.getElementsByName("dinteres1[]");
			vtotalintma = document.getElementsByName("dinteres2[]");
			vtotaldes = document.getElementsByName("ddescuentos[]");
			sumar = 0;
			for (x = 0; x < vvigencias.length; x++) {
				sumar = 0;
				if (vvigencias.item(x).checked) {
					sumar = parseFloat(vtotalpred.item(x).value) + parseFloat(vtotalbomb.item(x).value) + parseFloat(vtotalmedio.item(x).value) + parseFloat(vtotalintp.item(x).value) + parseFloat(vtotalintb.item(x).value) + parseFloat(vtotalintma.item(x).value) - parseFloat(vtotaldes.item(x).value);
					vtotaliqui.item(x).value = sumar;
					vtotaliqui2.item(x).value = sumar;
					//alert("entro"+vtotaliqui.item(x).value);
				}
			}

		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='teso-predial_manual.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" <?php if ($_POST['oculto'] == 2) { ?> onClick="pdf()" <?php } ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			?>
			<?php
			/*if(0>diferenciamesesfechas_f2($_POST[fecha],$_POST[fechaav]))
{
 ?>
 <script>alert("LA FECHA DE PROYECCION DE LIQUIDACION NO PUEDE SER MENOR A LA FECHA ACTUAL")</script>
 <?php
 $_POST[fechaav]=$_POST[fecha];
}*/
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if (!$_POST['oculto']) {
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['fechaav'] = $_POST['fecha'];
				$_POST['vigencia'] = $vigusu;
				$check1 = "checked";
				$sqlr = "select *from tesotasainteres where vigencia='$vigusu'";
				//echo $sqlr;
				$res = mysqli_query($linkbd, $sqlr);
				$r = ($res ? mysqli_fetch_row($res) : null);
				$tasam = [];
				$tasam[0] = $r[6];
				$tasam[1] = $r[7];
				$tasam[2] = $r[8];
				$tasam[3] = $r[9];
				$tasamoratoria[0] = 0;

				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				//			$fechaactual=$fecha[3]."-".$fecha[2]."-".$fecha[1];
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
				if ($_POST['tasamora'] == 0) {
			?>
					<script>
						alert("LA TASA DE INTERES DE MORA ES CERO (0) POR FAVOR ACTUALIZAR EL VALOR")
					</script>
			<?php
				}
				$_POST['tasa'] = 0;
				$_POST['predial'] = 0;
				$_POST['descuento'] = 0;
				$condes = 0;
				//***** BUSCAR FECHAS DE INCENTIVOS
				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$sqlr = "select *from tesodescuentoincentivo where vigencia='$vigusu' and ingreso='01' and estado='S'";
				$res = mysqli_query($linkbd, $sqlr);
				//echo $sqlr;
				while ($r = ($res ? mysqli_fetch_row($res) : null)) {

					if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
						$fdescuento = $r[2];
						$_POST['descuento'] = $r[2];
						$condes = 1;
					}
					if ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
						$fdescuento = $r[2];
						$_POST['descuento'] = $r[3];
						$condes = 1;
					}
					if ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
						$fdescuento = $r[2];
						$_POST['descuento'] = $r[4];
						$condes = 1;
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
				$linkbd = conectar_bd();
				$sqlr = "select *from tesotasainteres where vigencia=" . $vigusu;
				//		echo $sqlr;
				$res = mysqli_query($linkbd, $sqlr);
				$r = ($res ? mysqli_fetch_row($res) : null);
				$tasam = [];
				$tasam[0] = $r[6];
				$tasam[1] = $r[7];
				$tasam[2] = $r[8];
				$tasam[3] = $r[9];
				$tasamoratoria[0] = 0;
				$sqlr = "select *from tesotasainteres where vigencia=" . $vigusu;
				//echo $sqlr;
				$res = mysqli_query($linkbd, $sqlr);
				$r = ($res ? mysqli_fetch_row($res) : null);
				$tasam = [];
				$tasam[0] = $r[6];
				$tasam[1] = $r[7];
				$tasam[2] = $r[8];
				$tasam[3] = $r[9];
				$tasamoratoria[0] = 0;

				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fechaav'],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaav'], $fecha);
				//			$fechaactual=$fecha[3]."-".$fecha[2]."-".$fecha[1];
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
				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fechaav'],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaav'], $fecha);
				$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$condes = 0;
				$sqlr = "select *from tesodescuentoincentivo where vigencia=" . $vigusu . " and ingreso='01' and estado='S'";
				$res = mysqli_query($linkbd, $sqlr);
				//echo $sqlr;
				while ($r = ($res ? mysqli_fetch_row($res) : null)) {

					if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
						$fdescuento = $r[2];
						$_POST['descuento'] = $r[2];
						$condes = 1;
					}
					if ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
						$fdescuento = $r[2];
						$_POST['descuento'] = $r[3];
						$condes = 1;
					}
					if ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
						$fdescuento = $r[2];
						$_POST['descuento'] = $r[4];
						$condes = 1;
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

			?>
			<form name="form2" method="post" action="">
				<?php
				$linkbd = conectar_bd();
				$sqlr = "Select max(idpredial) from tesoliquidapredial";
				$res = mysqli_query($linkbd, $sqlr);
				$row = ($res ? mysqli_fetch_row($res) : null);
				$_POST['numpredial'] = $row[0] + 1;

				if ($_POST['buscav'] == '1') {
					$_POST['dcuentas'] = [];
					$_POST['dncuentas'] = [];
					$_POST['dtcuentas'] = [];
					$_POST['dvalores'] = [];

					$linkbd = conectar_bd();
					$sqlr = "SELECT * FROM tesopredios T1 WHERE T1.cedulacatastral='$_POST[codcat]' AND T1.ord='$_POST[ord]' AND T1.tot='$_POST[tot]'";

					//echo "s:$sqlr";
					$res = mysqli_query($linkbd, $sqlr);
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						//$_POST[vigencia]=$row[0];
						$_POST['catastral'] = $row[0];
						$_POST['ntercero'] = $row[6];
						$_POST['tercero'] = $row[5];
						$_POST['direccion'] = $row[7];
						$_POST['ha'] = $row[8];
						$_POST['mt2'] = $row[9];
						$_POST['areac'] = $row[10];
						$_POST['avaluo'] = number_format($row[11], 2);
						$_POST['avaluo2'] = number_format($row[11], 2);
						$_POST['vavaluo'] = $row[11];
						$_POST['tipop'] = $row[14];
						if ($_POST['tipop'] == 'urbano') {
							$_POST['estrato'] = $row[15];
							$tipopp = $row[15];
						} else {
							$_POST['rangos'] = $row[15];
							$tipopp = $row[15];
						}
						// $_POST[dcuentas][]=$_POST[estrato];		
						$_POST['dtcuentas'][] = $row[1];
						$_POST['dvalores'][] = $row[5];
						$_POST['buscav'] = "";
						$sqlr2 = "select *from tesotarifaspredial where vigencia='" . $vigusu . "' and tipo='$_POST[tipop]' and estratos=$tipopp";
						//echo $sqlr2;
						$res2 = mysqli_query($linkbd, $sqlr2);
						while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
							$_POST['tasa'] = $row2[5];
							$_POST['predial'] = ($row2[5] / 1000) * $_POST['vavaluo'];
							$_POST['predial'] = number_format($_POST['predial'], 2);
						}
					}
					// echo "dc:".$_POST[dcuentas];
				}
				?>
				<div class="tabspre">
					<div class="tab">
						<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
						<label for="tab-1">Liquidacion Predial</label>
						<div class="content">
							<table class="inicio" align="center">
								<tr>
									<td class="titulos" colspan="9">Liquidar Predial</td>
									<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
								</tr>
								<tr>
									<td class="saludo1">No Liquidacion:</td>
									<td><input name="numpredial" type="text" value="<?php echo $_POST['numpredial'] ?>" size="8" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
									<td class="saludo1">Fecha:</td>
									<td><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
									<td class="saludo1">Vigencia:</td>
									<td><input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="2" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
									<td class="saludo1">Tasa Interes Mora:</td>
									<td><input name="tasamora" type="text" value="<?php echo $_POST['tasamora'] ?>" size="5" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>%</td>
									<td class="saludo1">Descuento:</td>
									<td><input name="descuento" type="text" value="<?php echo $_POST['descuento'] ?>" size="5" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>%</td>
								</tr>
								<tr>
									<td class="saludo1">Proy Liquidacion:</td>
									<td><input name="fechaav" type="text" value="<?php echo $_POST['fechaav'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
									<td width="128" class="saludo1">Codigo Catastral:</td>
									<td colspan="3"><input id="codcat" type="text" name="codcat" size="20" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>"><input id="ord" type="text" name="ord" size="3" value="<?php echo $_POST['ord'] ?>" readonly><input id="tot" type="text" name="tot" size="3" value="<?php echo $_POST['tot'] ?>" readonly><input type="hidden" value="0" name="bt"> <a href="#" onClick="mypop=window.open('catastral-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a><input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" name="oculto"></td>
									<td> <input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav"><input type="button" name="buscarb" id="buscarb" value="   Buscar   " onClick="buscar()"></td>
								</tr>
								<tr>
									<td class="saludo1">Avaluo Vigente:</td>
									<td><input name="avaluo2" value="<?php echo $_POST['avaluo2'] ?>" type="text" size="20" readonly><input type="hidden" name="vavaluo" value="<?php echo $_POST['vavaluo'] ?>"> </td>
									<td class="saludo1">Tasa Predial :</td>
									<td><input name="tasa" value="<?php echo $_POST['tasa'] ?>" type="text" size="4" readonly>xmil</td>
									<td></td>
									<td><input name="predial" value="<?php echo $_POST['predial'] ?>" type="hidden" readonly></td>
									<td class="saludo1">Deduccion Ajuste:</td>
									<td><input name="deduccion" value="<?php echo $_POST['deduccion'] ?>" type="text" size="10" onBlur="document.form2.submit()"></td>
								</tr>
							</table>
						</div>
					</div>
					<div class="tab">
						<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
						<label for="tab-2">Informacion Predio</label>
						<div class="content">
							<table class="inicio">
								<tr>
									<td class="titulos" colspan="8">Informacion Predio</td>
								</tr>
								<tr>
									<td width="119" class="saludo1">Codigo Catastral:</td>
									<td width="202"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="catastral" type="text" id="catastral" onBlur="buscater(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" size="20" readonly></td>

									<td width="82" class="saludo1">Avaluo:</td>
									<td colspan="5"><input name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['avaluo'] ?>" size="20" readonly>
									</td>
								</tr>
								<tr>
									<td width="82" class="saludo1">Documento:</td>
									<td><input name="tercero" type="text" id="tercero" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['tercero'] ?>" size="20" readonly>
									</td>
									<td width="119" class="saludo1">Propietario:</td>
									<td width="202" colspan="5"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="ntercero" type="text" id="propietario" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ntercero'] ?>" size="76" readonly></td>

								</tr>
								<tr>
									<td width="119" class="saludo1">Direccion:</td>
									<td width="202"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['direccion'] ?>" size="40" readonly></td>

									<td width="82" class="saludo1">Ha:</td>
									<td width="124"><input name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ha'] ?>" size="6" readonly>
									</td>
									<td width="72" class="saludo1">Mt2:</td>
									<td width="144"><input name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['mt2'] ?>" size="6" readonly></td>
									<td width="76" class="saludo1">Area Cons:</td>
									<td width="206"><input name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['areac'] ?>" size="6" readonly></td>
								</tr>
								<tr>
									<td width="119" class="saludo1">Tipo:</td>
									<td width="202"><select name="tipop" onChange="validar();" disabled>
											<option value="">Seleccione ...</option>
											<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano</option>
											<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural</option>
										</select>
									</td>
									<?php
									if ($_POST['tipop'] == 'urbano') {
									?>
										<td class="saludo1">Estratos:</td>
										<td><select name="estrato" disabled>
												<option value="">Seleccione ...</option>
												<?php
												$linkbd = conectar_bd();
												$sqlr = "select *from estratos where estado='S'";
												$res = mysqli_query($linkbd, $sqlr);
												while ($row = ($res ? mysqli_fetch_row($res) : null)) {
													echo "<option value=$row[0] ";
													$i = $row[0];

													if ($i == $_POST['estrato']) {
														echo "SELECTED";
														$_POST['nestrato'] = $row[1];
													}
													echo ">" . $row[1] . "</option>";
												}
												?>
											</select> <input type="hidden" value="<?php echo $_POST['nestrato'] ?>" name="nestrato">
										</td>
									<?php
									} else {
									?>
										<td class="saludo1">Rango Avaluo:</td>
										<td>
											<select name="rangos">
												<option value="">Seleccione ...</option>
												<?php
												$linkbd = conectar_bd();
												$sqlr = "select *from rangoavaluos where estado='S'";
												$res = mysqli_query($linkbd, $sqlr);
												while ($row = ($res ? mysqli_fetch_row($res) : null)) {
													echo "<option value=$row[0] ";
													$i = $row[0];

													if ($i == $_POST['rangos']) {
														echo "SELECTED";
														$_POST['nrango'] = $row[1] . " - " . $row[2] . " SMMLV";
													}
													echo ">Entre " . $row[1] . " - " . $row[2] . " SMMLV</option>";
												}
												?>
											</select>
											<input type="hidden" value="<?php echo $_POST['nrango'] ?>" name="nrango"> <input type="hidden" value="0" name="agregadet">
										</td>
									<?php
									}
									?>
								</tr>
							</table>
						</div>
					</div>
				</div>
				<div class="subpantallac">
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
							<td class="titulos2">Sobretasa Amb</td>
							<td class="titulos2">Intereses</td>
							<td class="titulos2">Descuentos</td>
							<td class="titulos2">Valor Total</td>
							<td class="titulos2">Dias Mora</td>
							<td width="3%" class="titulos2">Sel
								<input type='hidden' name='buscarvig' id='buscarvig'>
							</td>
						</tr>
						<?php
						//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fechaav'],$fecha);
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaav'], $fecha);
						$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						//$tasaintdiaria=(pow((1+$_POST[tasamora]/100),(1/365))-1); Compuesta
						$tasaintdiaria = ($_POST['tasamora'] / 100);
						$cuentavigencias = 0;
						$tdescuentos = 0;
						$co = "zebra1";
						$co2 = "zebra2";
						$sqlr = "SELECT * FROM tesoprediosavaluos T1,tesopredios T2  WHERE T1.codigocatastral='$_POST[catastral]' AND T1.estado='S' AND T1.pago='N' AND T1.codigocatastral=T2.cedulacatastral AND T2.ord='$_POST[ord]' AND T2.tot='$_POST[tot]' ORDER BY T1.vigencia ASC";
						$res = mysqli_query($linkbd, $sqlr);
						//echo $sqlr;
						$cuentavigencias = ($res ? mysqli_num_rows($res) : 0);
						$cv = 0;
						$cont = 0;
						while ($r = ($res ? mysqli_fetch_row($res) : null)) {
							$totalpagar = 0;
							$base = 0;
							$tasav = 0;
							//$sqlr2="select *from tesotarifaspredial where vigencia='".$vigusu."' and tipo='$r[19]' and estratos=$r[20]";
							//*************	
							echo "<tr class='$co'><td ><input name='dvigencias[]' value='" . $r[0] . "' type='text' size='4' readonly></td><td><input name='dcodcatas[]' value='" . $r[1] . "' type='text' size='16' readonly><input name='dvaloravaluo[]' value='" . $base . "' type='hidden' ><input name='dtasavig[]' value='" . $tasav . "' type='hidden' ></td><td ><input name='dpredial[]' value='" . $_POST['dpredial'][$cont] . "' type='text' size='12' onBlur='totalesvig()' ></td><td ><input name='dipredial[]' value='" . $_POST['dipredial'][$cont] . "' type='text' size='7'  onBlur='totalesvig()'  ></td><td ><input name='dimpuesto1[]' value='" . $_POST['dimpuesto1'][$cont] . "' type='text'  size='12'  onBlur='totalesvig()' ></td><td ><input name='dinteres1[]' value='" . $_POST['dinteres1'][$cont] . "' type='text' size='7'  onBlur='totalesvig()' ></td><td ><input name='dimpuesto2[]' value='" . $_POST['dimpuesto2'][$cont] . "' type='text'  size='12' onBlur='totalesvig()'  ></td><td ><input name='dinteres2[]' value='" . $_POST['dinteres2'][$cont] . "' type='text' size='7'  onBlur='totalesvig()' ></td><td><input type='text' name='ddescuentos[]' value='" . $_POST['ddescuentos'][$cont] . "' size='6'  onBlur='totalesvig()' ></td><td ><input name='davaluos[]' value='" . $_POST['davaluos'][$cont] . "' type='text' size='10' ><input name='dhavaluos[]' value='" . $_POST['davaluos'][$cont] . "' type='hidden' ></td><td ><input type='text' name='dias[]' value='$diasd' size='4' ></td><td><input type='checkbox' name='dselvigencias[]' value='$r[0]' onClick='buscavigencias(this)' $chk></td></tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['davaluos'][$x];
							$_POST['totalcf'] = number_format($_POST['totalc'], 2, ".", ",");
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
							$cont += 1;
							//$ageliqui=$ageliqui." ".$_POST[dselvigencias][$x];
						}
						$resultado = convertir($_POST['totliquida']);
						$_POST['letras'] = $resultado . " PESOS M/CTE";
						?>
					</table>
				</div>
				<table class="inicio">
					<tr>
						<td class="saludo1">Total Liquidacion:</td>
						<td><input type="text" name="totliquida2" value="<?php echo number_format($_POST['totliquida2'], 2) ?>" size="12" readonly><input type="hidden" name="totliquida" value="<?php echo $_POST['totliquida'] ?>" size="12" readonly></td>
						<td class="saludo1">Total Predial:</td>
						<td><input type="hidden" name="intpredial" value="<?php echo $_POST['intpredial'] ?>"><input type="text" name="totpredial" value="<?php echo $_POST['totpredial'] ?>" size="9" readonly></td>
						<td class="saludo1">Total Sobret Bomberil:</td>
						<td><input type="hidden" name="intbomb" value="<?php echo $_POST['intbomb'] ?>"><input type="text" name="totbomb" value="<?php echo $_POST['totbomb'] ?>" size="9" readonly></td>
						<td class="saludo1">Total Sobret Ambiental:</td>
						<td><input type="hidden" name="intamb" value="<?php echo $_POST['intamb'] ?>"><input type="text" name="totamb" value="<?php echo $_POST['totamb'] ?>" size="9" readonly></td>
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
				<?php
				if ($_POST['oculto'] == '2') {
					require_once __DIR__ . '/vendor/autoload.php';
					\App\Treasury\PropertyTax\RetiredScreen::blockPage('AMS Predial > Facturas (teso-ams-facturapredials.php)');
					//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$linkbd = conectar_bd();
					$sqlr = "insert into tesoliquidapredial ( `codigocatastral`, `fecha`, `vigencia`, tercero,`tasamora`, `descuento`, `tasapredial`, `totaliquida`, `totalpredial`, `totalbomb`, `totalmedio`, `totalinteres`, `intpredial`, `intbomb`, `intmedio`, `totaldescuentos`, concepto,`estado`,ord,tot) values ('$_POST[catastral]','$fechaf','" . $vigusu . "','$_POST[tercero]',$_POST[tasamora],$_POST[descuento],$_POST[tasa],$_POST[totliquida],$_POST[totpredial], $_POST[totbomb],$_POST[totamb] ,$_POST[totint],$_POST[intpredial],$_POST[intbomb],$_POST[intamb],$_POST[totdesc],'" . mb_convert_encoding("A�os Liquidados:" . $ageliqui, 'ISO-8859-1') . "','S','$_POST[ord]','$_POST[tot]')";

					if (!mysqli_query($linkbd, $sqlr)) {
						echo "<table class='inicio'><tr><td class='saludo1'>No Se ha podido Liquidar el Predial " . mysqli_error($linkbd) . "<img src='imagenes\alert.png'></td></tr></table>";
					} else {
						$idp = mysqli_insert_id($linkbd);
						echo "<input name='idpredial' value='$idp' type='hidden' >";
						echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Liquidado el Predial <img src='imagenes\confirm.png'></center></td></tr></table>";
						for ($y = 0; $y < count((array) $_POST['dselvigencias']); $y++) {
							for ($x = 0; $x < count((array) $_POST['dvigencias']); $x++) {
								if ($_POST['dvigencias'][$x] == $_POST['dselvigencias'][$y]) {
									$sqlr = "insert into tesoliquidapredial_det (`idpredial`, `vigliquidada`, avaluo,tasav,`predial`, `intpredial`, `bomberil`, `intbomb`, `medioambiente`, `intmedioambiente`, `descuentos`, `totaliquidavig`, `estado`) values ($idp,'" . $_POST['dvigencias'][$x] . "'," . $_POST['dvaloravaluo'][$x] . "," . $_POST['dtasavig'][$x] . "," . $_POST['dpredial'][$x] . "," . $_POST['dipredial'][$x] . "," . $_POST['dimpuesto1'][$x] . "," . $_POST['dinteres1'][$x] . "," . $_POST['dimpuesto2'][$x] . "," . $_POST['dinteres2'][$x] . "," . $_POST['ddescuentos'][$x] . "," . $_POST['dhavaluos'][$x] . ",'S')";
									mysqli_query($linkbd, $sqlr);
									$ageliqui = $ageliqui . " " . $_POST['dselvigencias'][$y];
									//echo "<br>".$sqlr;
								}
							}
						}
						echo "<table class='inicio'><tr><td class='saludo1'><center>" . mb_convert_encoding("A�os Liquidados:", 'ISO-8859-1') . " $ageliqui <img src='imagenes\confirm.png'> </center></td></tr></table>";
					}
				}
				?>
			</form>

		</td>
	</tr>
	</table>
</body>

</html>