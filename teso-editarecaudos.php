<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
titlepag();
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro1 = "'" . $_GET['filtro1'] . "'";
$filtro2 = "'" . $_GET['filtro2'] . "'";
$filtro3 = "'" . $_GET['filtro3'] . "'";
$filtro4 = "'" . $_GET['filtro4'] . "'";
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Tesoreria</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script type="text/javascript" src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		function pdf() {
			document.form2.action = "teso-pdfrecaudos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function factura() {
			document.form2.action = "facverpdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				var idcta = document.form2.idcomp.value;
				document.form2.action = "";
				location.href = "teso-editarecaudos.php?idrecaudo=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro1=" + $filtro1 + "&filtro2=" + $filtro2 + "&filtro3=" + $filtro3 + "&filtro4=" + $filtro4;
			}
		}

		function atrasc() {
			if (document.form2.idcomp.value > 1) {
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				var idcta = document.form2.idcomp.value;
				location.href = "teso-editarecaudos.php?idrecaudo=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro1=" + filtro1 + "&filtro2=" + filtro2 + "&filtro3=" + filtro3 + "&filtro4=" + filtro4;
			}
		}

		function iratras(scrtop, numpag, limreg, filtro1, filtro2, filtro3, filtro4) {
			var idcta = document.getElementById('idcomp').value;
			location.href = "teso-buscarecaudos.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro1=" + filtro1 + "&filtro2=" + filtro2 + "&filtro3=" + filtro3 + "&filtro4=" + filtro4;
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
			<button type="button" onClick="location.href='teso-recaudos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-buscarecaudos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="factura()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Imprimir factura</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M240-80q-50 0-85-35t-35-85v-120h120v-560l60 60 60-60 60 60 60-60 60 60 60-60 60 60 60-60 60 60 60-60v680q0 50-35 85t-85 35H240Zm480-80q17 0 28.5-11.5T760-200v-560H320v440h360v120q0 17 11.5 28.5T720-160ZM360-600v-80h240v80H360Zm0 120v-80h240v80H360Zm320-120q-17 0-28.5-11.5T640-640q0-17 11.5-28.5T680-680q17 0 28.5 11.5T720-640q0 17-11.5 28.5T680-600Zm0 120q-17 0-28.5-11.5T640-520q0-17 11.5-28.5T680-560q17 0 28.5 11.5T720-520q0 17-11.5 28.5T680-480ZM240-160h360v-80H200v40q0 17 11.5 28.5T240-160Zm-40 0v-80 80Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro1; ?>, <?php echo $filtro2; ?>, <?php echo $filtro3; ?>, <?php echo $filtro4; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
		$vigencia = date('Y');
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
		if (!$_POST['oculto']) {
			$check1 = "checked";
			$fec = date("d/m/Y");
			$sqlr = "select *from cuentacaja where estado='S' and vigencia=" . $vigusu;
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['cuentacaja'] = $row[1];
			}
			$sqlr = "select * from tesorecaudos ORDER BY id_recaudo DESC";
			$res = mysqli_query($linkbd, $sqlr);
			$r = ($res ? mysqli_fetch_row($res) : null);
			$_POST['maximo'] = $r[0];
			$_POST['ncomp'] = $_GET['idrecaudo'];
			$check1 = "checked";
			$fec = date("d/m/Y");
			//$_POST[fecha]=$fec;
			//$_POST[valor]=0;
			//$_POST[valorcheque]=0;
			//$_POST[valorretencion]=0;
			//$_POST[valoregreso]=0;
			//$_POST[totaldes]=0;
			$sqlr = "select * from tesorecaudos where id_recaudo=" . $_POST['ncomp'];
			$res = mysqli_query($linkbd, $sqlr);
			$consec = 0;
			while ($r = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['fecha'] = $r[2];
				$_POST['compcont'] = $r[1];
				$consec = $r[0];
				$_POST['rp'] = $r[4];
				$_POST['vigencia'] = $r[3];
			}
			$_POST['idcomp'] = $consec;
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
			$_POST['fecha'] = $fechaf;

			$sqlrS = "SELECT factura_electronica FROM tesorecaudo_factura_elec WHERE id_tesorecaudo = '" . $_POST['ncomp'] . "'";
			$respS = mysqli_query($linkbd, $sqlrS);
			$rowS = ($respS ? mysqli_fetch_row($respS) : null);
			$_POST['facturaElectronica'] = $rowS[0];
		}
		$sqlr = "select *from tesorecaudos where tesorecaudos.id_recaudo=$_POST[idcomp] ";
		$_POST['encontro'] = "";
		$res = mysqli_query($linkbd, $sqlr);
		//echo $sqlr;
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$_POST['concepto'] = $row[6];
			$_POST['valorecaudo'] = $row[5];
			$_POST['totalc'] = $row[5];
			$_POST['tercero'] = $row[4];
			$_POST['ntercero'] = buscatercero($row[4]);
			//$_POST[idcomp]=$row[0];
			$_POST['fecha'] = $row[2];
			$_POST['valor'] = 0;
			$_POST['encontro'] = 1;
			$_POST['numerocomp'] = $row[1];
			if ($row[7] == 'S') {
				$valuees = "ACTIVO";
				$stylest = "width:65%; background-color:#0CD02A; color:white; text-align:center;";
			}
			if ($row[7] == 'P') {
				$valuees = "PAGO";
				$stylest = "width:65%; background-color:#00472D; color:white; text-align:center;";
			}
			if ($row[7] == 'N') {
				$valuees = "ANULADO";
				$stylest = "width:65%; background-color:#FF0000; color:white; text-align:center;";
			}
		}
		/*$sqlr="select max(numerotipo) from comprobante_cab where tipo_comp='2' and EXTRACT(YEAR FROM fecha)=".$vigusu;
				$res=mysql_query($sqlr,$linkbd);
				$consec=0;
				while($r=mysql_fetch_row($res)){$consec=$r[0];}
	 			$consec+=1;*/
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
		<table class="inicio" style="width:99.7%">
			<tr>
				<td class="titulos" colspan="7">Liquidar Recaudos</td>
				<td class="cerrar" style="width:7%"><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">N&uacute;mero Liquidaci&oacute;n:</td>
				<td style="width:10%;">
					<a href="#" onClick="atrasc()"><img src="imagenes/back.png" title="Anterior" style="cursor:pointer;"></a>
					<input type="hidden" id="numerocomp" name="numerocomp" value="<?php echo $_POST['numerocomp'] ?>" />
					<input type="text" id="idcomp" name="idcomp" value="<?php echo $_POST['idcomp'] ?>" onBlur="validar2()" style="width:70%;" readonly />
					<input type="hidden" id="ncomp" name="ncomp" value="<?php echo $_POST['ncomp'] ?>" />
					<input type="hidden" name="compcont" value="<?php echo $_POST['compcont'] ?>" />
					<a href="#" onClick="adelante()"><img src="imagenes/next.png" title="Siguiente" style="cursor:pointer;"></a>
					<input type="hidden" value="a" name="atras" />
					<input type="hidden" value="s" name="siguiente" />
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" />
				</td>
				<td class="saludo1" style="width:8%;">Fecha:</td>
				<td style="width:10%;">
					<input type="date" name="fecha" value="<?php echo $_POST['fecha']; ?>" readonly />
				</td>
				<td class="saludo1" style="width:12%;">Factura electronica:</td>
				<td style="width:50%;">
					<input type="text" id="facturaElectronica" name="facturaElectronica" value="<?php echo $_POST['facturaElectronica']; ?>">
					<input type="hidden" id="vigencia" name="vigencia" value="<?php echo $_POST['vigencia']; ?>" style="width:33%;" readonly />
					<?php echo "<input name='estadoc' type='text' id='estadoc' value='$valuees' style='$stylest' readonly/>" ?>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Concepto Liquidaci&oacute;n:</td>
				<td colspan="5"><input type="text" name="concepto" value="<?php echo $_POST['concepto'] ?>" style="width:100%;" readonly /></td>
			</tr>
			<tr>
				<td class="saludo1">CC/NIT: </td>
				<td><input type="text" name="tercero" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['tercero'] ?>" readonly /></td>
				<td class="saludo1">Contribuyente:</td>
				<td colspan="3"><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly /></td>
			</tr>

		</table>
		<input type="hidden" value="1" name="oculto">
		<div class="subpantallac7" style="height:57.3%; width:99.5%; overflow-x:hidden;">
			<?php
			$sqlr = "SELECT * FROM tesorecaudos_det WHERE tesorecaudos_det.id_recaudo = '$_POST[idcomp]'";

			$_POST['dcoding'] = [];
			$_POST['dncoding'] = [];
			$_POST['dvalores'] = [];
			$_POST['dfuente'] = [];
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['dcoding'][] = $row[2];
				$_POST['dncoding'][] = buscaingreso($row[2]);
				$_POST['dvalores'][] = $row[3];
				$_POST['dfuente'][] = $row[5];
			}
			?>
			<table class="inicio">
				<tr>
					<td colspan="4" class="titulos">Detalle Liquidacion Recaudos</td>
				</tr>
				<tr>
					<td class="titulos2">Codigo</td>
					<td class="titulos2">Ingreso</td>
					<td class="titulos2">Fuente</td>
					<td class="titulos2">Valor</td>
				</tr>
				<?php
				$_POST['totalc'] = 0;
				$co = "saludo1a";
				$co2 = "saludo2";
				for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
					echo "
                            <input type='hidden' name='dcoding[]' value='" . $_POST['dcoding'][$x] . "'/>
                            <input type='hidden' name='dncoding[]' value='" . $_POST['dncoding'][$x] . "'/>
							<input type='hidden' name='dfuente[]' value='" . $_POST['dfuente'][$x] . "'/>
                            <input type='hidden' name='dvalores[]' value='" . $_POST['dvalores'][$x] . "'/>
                            <tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
                                <td>" . $_POST['dcoding'][$x] . "</td>
                                <td>" . $_POST['dncoding'][$x] . "</td>
								<td>" . $_POST['dfuente'][$x] . "</td>
                                <td style='text-align:right;'>$ " . number_format((float) ($_POST['dvalores'][$x] ?? 0), 2) . "</td>
                            </tr>";
					$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + \App\LegacyNumber::of($_POST['dvalores'][$x]);
					$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
					$totalg = number_format((float) ($_POST['totalc'] ?? 0), 2, '.', '');
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				if ($_POST['totalc'] != '' && \App\LegacyNumber::of($_POST['totalc']) != 0) {
					$_POST['letras'] = convertirdecimal($totalg, '.');
				} else {
					$_POST['letras'] = '';
					$_POST['totalcf'] = 0;
				}
				echo "
                        <input type='hidden' name='totalcf' value='$_POST[totalcf]'/>
                        <input type='hidden' name='totalc' value='$_POST[totalc]'/>
                        <input type='hidden' name='letras' value='$_POST[letras]'/'>
                        <tr class='$co' style='text-align:right;'>
                            <td colspan='3'>Total:</td>
                            <td>$ $_POST[totalcf]</td>
                        </tr>
                        <tr class='titulos2'>
                            <td >Son:</td>
                            <td colspan='3' >$_POST[letras]</td></tr>";
				?>
			</table>
		</div>
	</form>
	</div>
	</div>
</body>

</html>