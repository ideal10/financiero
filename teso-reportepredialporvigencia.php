<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
ini_set('max_execution_time', 36000);
require "comun.inc";
require "funciones.inc";
require "conversor.php";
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
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function validar() {
			document.form2.oculto.value = '1';
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfpredial.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
		$(window).load(function() {
			$('#cargando').hide();
		});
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
			<button type="button" onclick="location.href='teso-reportepredios.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-reportepredios.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" <?php if (\App\LegacyNumber::of($_POST['oculto']) == 2) { ?> onClick="pdf()" <?php } ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo htmlspecialchars(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "reportepredios.csv", download: true)); ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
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
	<?php
	$vigencia = date('Y');
	$vact = $_SESSION['vigencia'];
	?>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>
	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="7">Reporte Acumulado</td>
				<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo3" style="width: 10%">Codigo Catastral Inicial:</td>
				<td style="width: 30%">
					<input id="codcat" type="text" name="codcat" size="20" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>">
					<input id="ord" type="text" name="ord" size="3" value="<?php echo $_POST['ord'] ?>" readonly><input id="tot" type="text" name="tot" size="3" value="<?php echo $_POST['tot'] ?>" readonly>
					<a href="#" onClick="mypop=window.open('catastral-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a>
				</td>
				<td class="saludo3" style="width: 10%">Codigo Catastral Final:</td>
				<td style="width: 30%">
					<input id="codcatf" type="text" name="codcatf" size="20" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcatf'] ?>">
					<input id="ordf" type="text" name="ordf" size="3" value="<?php echo $_POST['ordf'] ?>" readonly><input id="totf" type="text" name="totf" size="3" value="<?php echo $_POST['totf'] ?>" readonly>
					<a href="#" onClick="mypop=window.open('catastral-ventanaf.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png"></a>
					<input name="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>">
				</td>
				<td>
					<input type="button" name="buscar" value="  Buscar  " onClick="validar()" style="margin-left: 10%">
				</td>
			</tr>
		</table>
		<div class="subpantallac" style="height:65%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="16">Predios Encontrados</td>
				</tr>
				<tr>
					<td class='titulos2'><img src='imagenes/plus.gif'></td>
					<td class="titulos2">No</td>
					<td class="titulos2">Vigencias</td>
					<td class="titulos2">Cod Catastral</td>
					<td class="titulos2">ID. Tercero</td>
					<td class="titulos2">Tercero</td>
					<td class="titulos2">Tipo</td>
					<td class="titulos2">Predial</td>
					<td class="titulos2">Interes Predial</td>
					<td class="titulos2">Desc.Interes Predial</td>
					<td class="titulos2">Sobretasa Bomberial</td>
					<td class="titulos2">Interes Bomberial</td>
					<td class="titulos2">Sobretasa Ambiental</td>
					<td class="titulos2">Interes Ambiental</td>
					<td class="titulos2">Descuentos</td>
					<td class="titulos2">Valor Total</td>
				</tr>

				<input type="hidden" name="basepredial" id="basepredial" value="<?php echo $_POST['basepredial']; ?>" />
				<input type="hidden" name="basepredialamb" id="basepredialamb" value="<?php echo $_POST['basepredialamb']; ?>" />
				<input type="hidden" name="aplicapredial" id="aplicapredial" value="<?php echo $_POST['aplicapredial']; ?>" />
				<input type="hidden" name="vigmaxdescint" id="vigmaxdescint" value="<?php echo $_POST['vigmaxdescint']; ?>" />
				<input type="hidden" name="porcdescint" id="porcdescint" value="<?php echo $_POST['porcdescint']; ?>" />
				<input type="hidden" name="aplicadescint" id="aplicadescint" value="<?php echo $_POST['aplicadescint']; ?>" />
				<input type="hidden" name="fecha" id="fecha" value="<?php echo $_POST['fecha']; ?>" />
				<input type="hidden" name="fechaav" id="fechaav" value="<?php echo $_POST['fechaav']; ?>" />
				<input type="hidden" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia']; ?>" />
				<input type="hidden" name="tasamora" id="tasamora" value="<?php echo $_POST['tasamora']; ?>" />
				<input type="hidden" name="tasa" id="tasa" value="<?php echo $_POST['tasa']; ?>" />

				<input type="hidden" name="predial" id="predial" value="<?php echo $_POST['predial']; ?>" />
				<input type="hidden" name="descuento" id="descuento" value="<?php echo $_POST['descuento']; ?>" />
				<input type="hidden" name="catastral" id="catastral" value="<?php echo $_POST['catastral']; ?>" />
				<input type="hidden" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero']; ?>" />
				<input type="hidden" name="tercero" id="tercero" value="<?php echo $_POST['tercero']; ?>" />
				<input type="hidden" name="direccion" id="direccion" value="<?php echo $_POST['direccion']; ?>" />
				<input type="hidden" name="avaluo2" id="avaluo2" value="<?php echo $_POST['avaluo2']; ?>" />
				<input type="hidden" name="vavaluo" id="vavaluo" value="<?php echo $_POST['vavaluo']; ?>" />
				<input type="hidden" name="tipop" id="tipop" value="<?php echo $_POST['tipop']; ?>" />
				<input type="hidden" name="rangos" id="rangos" value="<?php echo $_POST['rangos']; ?>" />
				<input type="hidden" name="estrato" id="estrato" value="<?php echo $_POST['estrato']; ?>" />
				<input type="hidden" name="var1" id="var1" value="<?php echo $_POST['var1']; ?>" />
				<input type="hidden" name="var2" id="var2" value="<?php echo $_POST['var2']; ?>" />
				<?php
				//print_r(generaReporteSinPagos("000100010007000","2017"));
				function limpiaNumero($numero)
				{
					$num = 0;
					$conca = "";
					for ($i = 0; $i < strlen($numero); $i++) {
						if ($numero[$i] != 0) {
							break;
						} else {
							$num++;
						}
					}
					return substr($numero, $num) . "-" . $num;
				}
				if (\App\LegacyNumber::of($_POST['oculto']) == 1) {
					if (empty($_POST['codcat']) || empty($_POST['codcatf'])) {
						$sqlr = "select tesopredios.cedulacatastral, tesopredios.direccion from tesopredios where !(tesopredios.estado='N') GROUP BY tesopredios.cedulacatastral";
					} else {
						$sqlr = "select tesopredios.cedulacatastral, tesopredios.direccion  from tesopredios where tesopredios.cedulacatastral between  '$_POST[codcat]' AND '$_POST[codcatf]' AND !(tesopredios.estado='N') GROUP BY tesopredios.cedulacatastral";
					}
					$res = mysqli_query($linkbd, $sqlr);
					$np = 1;
					$codcat = "'" . $row[0] . "'";
					$namearch = "archivos/" . $_SESSION['usuario'] . "reportepredios.csv"; // @storage-path
					$Descriptor1 = fopen('php://temp', 'w+');
					fputs($Descriptor1, "Vigencia; cedula_catastral; Id.Tercero ; Tercero; Direccion; Tipo; Predial; Interes Predial; Desc. Interes Predial; Sobretasa Bomberil; Int. Sobretasa Bomberil; Sobretasa Ambiental; Int. Sobretasa Ambiental; Descuentos; Valor total\r\n");
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						$arregloFinal = generaReporteSinPagos($row[0], $vigencia);
						$predial = 0;
						$ipredial = 0;
						$descipred = 0;
						$bomberil = 0;
						$ibomberil = 0;
						$ambiental = 0;
						$iambiental = 0;
						$descuentos = 0;
						$total = 0;
						$tercero = "";
						$ntercero = "";
						$tipo = "";
						foreach ($arregloFinal as $key => $value) {
							$predial += $value["predial"];
							$ipredial += $value["ipredial"];
							$descipred += $value["descipred"];
							$bomberil += $value["bomberil"];
							$ibomberil += $value["ibomberil"];
							$ambiental += $value["ambiental"];
							$iambiental += $value["iambiental"];
							$descuentos += $value["descuentos"];
							$total += $value["total"];
							$tercero = $value["tercero"];
							$ntercero = $value["ntercero"];
							$tipo = $value["tipopredio"];
						}
						$codcasarr = explode("-", limpiaNumero($row[0]));
						$codcas = $codcasarr[0];
						$numceros = $codcasarr[1];

						if ($total > 0) {
							$sqlvig = "SELECT CONCAT(MIN(vigencia),'-',MAX(vigencia)) FROM tesoprediosavaluos WHERE codigocatastral='$row[0]' AND pago='N'";
							$resvig = mysqli_query($linkbd, $sqlvig);
							$rangovigencia = ($resvig ? mysqli_fetch_row($resvig) : null);
							echo "<tr class='saludo3'>
									<td class='titulos2'>
										<a onClick='verDetallePredialAcumulado($np, $codcas,$numceros," . json_encode($arregloFinal) . ")' style='cursor:pointer;'>
											<img id='img" . $np . "' src='imagenes/plus.gif'>
										</a>
									</td>
									<td>$np</td>
									<td>" . $rangovigencia[0] . "</td>
									<td>$row[0]</td>
									<td>$tercero</td>
									<td>$ntercero</td>
									<td>$tipo</td>
									<td>$" . number_format((float) ($predial ?? 0), 2, ',', '.') . "</td>
									<td>$" . number_format((float) ($ipredial ?? 0), 2, ',', '.') . "</td>
									<td>$" . number_format((float) ($descipred ?? 0), 2, ',', '.') . "</td>
									<td>$" . number_format((float) ($bomberil ?? 0), 2, ',', '.') . "</td>
									<td>$" . number_format((float) ($ibomberil ?? 0), 2, ',', '.') . "</td>
									<td>$" . number_format((float) ($ambiental ?? 0), 2, ',', '.') . "</td>
									<td>$" . number_format((float) ($iambiental ?? 0), 2, ',', '.') . "</td>
									<td>$" . number_format((float) ($descuentos ?? 0), 2, ',', '.') . "</td>
									<td>$" . number_format((float) ($total ?? 0), 2, ',', '.') . "</td>
								</tr>
								<tr>
									<td align='center'></td>
									<td colspan='13' align='right'>
										<div id='detalle" . $np . "' style='display:none;padding-left: 10%'></div>
									</td>
								</tr>";
							fputs($Descriptor1, "" . $rangovigencia[0] . ";'" . $row[0] . "';" . $tercero . ";" . $ntercero . ";" . $row[1] . ";" . $tipo . ";" . $predial . ";" . $ipredial . ";" . $descipred . ";" . $bomberil . ";" . $ibomberil . ";" . $ambiental . ";" . $iambiental . ";" . $descuentos . ";" . $total . "\r\n");
							$np += 1;
						}
					}
					App\Storage::uploads()->writeStream($namearch, $Descriptor1);
					fclose($Descriptor1);
				}
				?>
			</table>
		</div>
	</form>
	</div>
	</div>
</body>

</html>