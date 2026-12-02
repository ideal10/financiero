<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function pdf() {
			document.form2.action = "pdfejecuciongastos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
		/*
		function excell()
		{
			document.form2.action="presu-ejecuciongastosexcel.php";
			document.form2.target="_BLANK";
			document.form2.submit(); 
			document.form2.action="";
			document.form2.target="";
		}*/
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
	<table>
		<?php
			$informes = [];
			$informes[1] = "538";
			$informes[2] = "539";
			$informes[3] = "540";
			$informes[4] = "541";
			$informes[5] = "543";
			$informes[6] = "544";
			?>
	</table>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='presu-reportesfut.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onclick="<?php echo paginasnuevas("presu"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='descargartxt.php?id=informefutingresos.txt&dire=archivos'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Exportar FUT</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M288 248v28c0 6.6-5.4 12-12 12H108c-6.6 0-12-5.4-12-12v-28c0-6.6 5.4-12 12-12h168c6.6 0 12 5.4 12 12zm-12 72H108c-6.6 0-12 5.4-12 12v28c0 6.6 5.4 12 12 12h168c6.6 0 12-5.4 12-12v-28c0-6.6-5.4-12-12-12zm108-188.1V464c0 26.5-21.5 48-48 48H48c-26.5 0-48-21.5-48-48V48C0 21.5 21.5 0 48 0h204.1C264.8 0 277 5.1 286 14.1L369.9 98c9 8.9 14.1 21.2 14.1 33.9zm-128-80V128h76.1L256 51.9zM336 464V176H232c-13.3 0-24-10.7-24-24V48H48v416h288z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo 'archivos/' . $_SESSION['usuario'] . 'informefutingresos' . $fec . '.csv'; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-reportesfut.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="presu-reportesfut14.php">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				$sqlr = "select *from pptocuentaspptoinicial where cuenta='$_POST[cuenta]' and vigencia='$vigusu'";
				$res = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($res);
				$_POST['valor'] = $row[5];
				$_POST['valor2'] = $row[5];
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		$sqlr = "select *from configbasica where estado='S'";
		$res = mysql_query($sqlr, $linkbd);
		while ($row = mysql_fetch_row($res)) {
			$_POST['nitentidad'] = $row[0];
			$_POST['entidad'] = $row[1];
			$_POST['codent'] = $row[8];
		}
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="6">.: FUT INGRESOS</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='presu-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class='saludo1'>Periodos</td>
				<td>
					<select name="periodos" id="periodos" onChange="validar()" style="width:45%;">
						<option value="">Sel..</option>
						<?php
						$sqlr = "Select * from chip_periodos  where estado='S' order by id";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ($row[0] == $_POST['periodos']) {
								echo "<option value='$row[0]' SELECTED>$row[2]</option>";
								$_POST['periodo'] = $row[1];
								$_POST['cperiodo'] = $row[2];
							} else {
								echo "<option value='$row[0]'>$row[2]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="periodo" value="<?php echo $_POST['periodo'] ?>">
					<input type="text" name="cperiodo" value="<?php echo $_POST['cperiodo'] ?>" style="width:45%;" readonly>
				</td>
				<td class="saludo3" style="width:11%;">Codigo Entidad</td>
				<td>
					<input name="codent" type="text" value="<?php echo $_POST['codent'] ?>">
					<input type="button" name="generar" value="Generar" onClick="document.form2.submit()">
					<input type="hidden" value="1" name="oculto">
				</td>
			</tr>
		</table>
		<div class="subpantallap" style="height:66.5%; width:99.6%;">
			<?php
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$iter = "zebra1";
				$iter2 = "zebra2";
				$sumacdp = 0;
				$sumarp = 0;
				$sumaop = 0;
				$sumap = 0;
				$sumai = 0;
				$sumapi = 0;
				$sumapad = 0;
				$sumapred = 0;
				$sumapcr = 0;
				$sumapccr = 0;
				$sumasaldo = 0;
				$acumula = 0;
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				echo "<table class='inicio' ><tr><td colspan='17' class='titulos'>Ejecucion Cuentas $_POST[fecha] - $_POST[fecha2]</td></tr>";
				//$nc=buscacuentap($_POST[cuenta]);
				$linkbd = conectar_bd();
				$cuentanp = [];
				$namearch = "archivos/" . $_SESSION['usuario'] . "informefutingresos" . $fec . ".csv";
				$Descriptor1 = fopen($namearch, "w+");
				$namearch2 = "archivos/informefutingresos.txt";
				$Descriptor2 = fopen($namearch2, "w+");
				echo "<table class='inicio' align='center' '>
			<tr>
				<td colspan='16' class='titulos'>.: F50.2  EJECUCI&Oacute;N DE INGRESOS:</td>
			</tr>
			<tr>
				<td colspan='5'>Resultados Encontrados: $ntr</td>
			</tr>
			<tr>
				<td class='titulos2' >Codigo</td>
				<td class='titulos2' >PRESUPUESTO INICIAL</td>
				<td class='titulos2' >PRESUPUESTO DEFINITIVO</td>
				<td class='titulos2' >RECAUDO</td>
				<td class='titulos2' >SITUACION FONDOS</td>
				<td class='titulos2' >TOTAL INGRESOS</td>
				<td class='titulos2' >TIENE DOC</td>
				<td class='titulos2' >NUMERO DOC</td>
				<td class='titulos2' >PORC DESTINACION</td>
				<td class='titulos2' >VALOR DESTINACION</td>
			</tr>";


				$mes1 = substr($_POST['periodo'], 1, 2);
				$mes2 = substr($_POST['periodo'], 3, 2);
				$_POST['fecha'] = '01/01/' . $vigusu;
				$_POST['fecha2'] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $vigusu;

				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
				$fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha2'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$linkbd = conectar_bd();
				$sqlr1 = "select codcontaduria from configbasica";
				$res1 = mysql_query($sqlr1, $linkbd);
				$rowr = mysql_fetch_row($res1);
				$res1 = $rowr[0];

				$sqlr = "create  temporary table usr_session (id int(11),codigo varchar(100), futcoding varchar(100), presuinicial double, presudef double,recaudo double, situacion varchar(4), totingresos double, tienedoc varchar(10), numdoc varchar(10), porcdest double, valdest double)";


				mysql_query($sqlr, $linkbd);
				$sqlr2 = "Select distinct cuenta, tipo, vigencia, vigenciaf from pptocuentas 
	where clasificacion LIKE '%ingresos%'  and  (vigencia='$vigusu' or vigenciaf='$vigusu') and (tipo='Auxiliar' OR tipo='auxiliar') order by cuenta";
				$pctas = [];
				$tpctas = [];
				$pctasvig1 = [];
				$pctasvig2 = [];
				$i = 0;
				$rescta = mysql_query($sqlr2, $linkbd);
				while ($row = mysql_fetch_row($rescta)) {
					$pctas[] = $row[0];
					$tpctas[$row[0]] = $row[1];
					$pctasvig1[$row[0]] = $row[2];
					$pctasvig2[$row[0]] = $row[3];
				}
				mysql_free_result($rescta);

				$i = 0;
				$fechaenv = date('d-m-Y');
				$fechaenv = str_replace("-", "", $fechaenv);
				fputs($Descriptor1, "S;" . $_POST['codent'] . ";" . $_POST['periodo'] . ";" . $vigusu . ";REPORTE_INFORMACION;$fechaenv\r\n");
				fputs($Descriptor1, "S;CODIGO;INICIAL;DEFINITIVO;RECAUDO;SITUACION FONDOS; TOTAL INGRESOS;TIENE DOC;NUMERO DOC; PORC DESTINACION; PORC DESTINACION\r\n");

				fputs($Descriptor2, "S\t" . $_POST['codent'] . "\t" . $_POST['periodo'] . "\t" . $vigusu . "\tREPORTE_INFORMACION\t$fechaenv\r\n");

				for ($x = 0; $x < count($pctas); $x++) {
					$crit1 = " ";
					$crit2 = " ";
					$crit3 = " ";
					$crit4 = " ";
					$crit5 = " ";
					$adicion = 0;
					$pi = 0;
					$reduccion = 0;
					$cuentas = $row[0];


					//**** codigo
					$sqlr = "Select distinct cuenta,nombre, futcoding,futsituacion,futdest  from pptocuentas where cuenta='" . $pctas[$x] . "' and (vigencia='$vigusu' or vigenciaf='$vigusu') and (tipo='Auxiliar' OR tipo='auxiliar')";
					$resi = mysql_query($sqlr, $linkbd);
					$rowi = mysql_fetch_row($resi);
					$cuenta = $rowi[0];
					$nomcuenta = $rowi[1];
					$codigo = $rowi[2];
					$situacion = $rowi[3];
					$destino = $rowi[4];
					if ($destino == '-1') {
						$destino = 'TRUE';
					}
					if ($destino == 'TRUE') {
						$ndoc = '1';
						$porcdest = 100;
						$valdest = 0;
					} else {
						$ndoc = 'NA';
						$porcdest = 0;
						$valdest = 0;
					}
					$acto = 1;

					if ($codigo == '' || $codigo == '-1') {
						$cuentanp[] = $cuenta;
						//echo $sqlr;
					}
					//*****ppto inicial ********
					//*** todos los ingresos ***
					$pini = 0;
					$adicion = 0;
					$pdef = 0;
					$reduccion = 0;
					$arregloIngresos = generaReporteIngresos($pctas[$x], $vigusu, $fechai, $fechaf, "S");

					$pini = $arregloIngresos[0];
					$adicion = $arregloIngresos[1];
					$reduccion = $arregloIngresos[2];
					$pdef = $pini + $adicion - $reduccion;
					$totrec = generaRecaudo($pctas[$x], $vigusu, $vigusu, $fechai, $fechaf);
					$vitot = generaRecaudo($pctas[$x], $vigusu, $vigusu, $fechai, $fechaf);
					$i += 1;
					$acumula += $pdef;
					$totrec = 0;
					if (empty($pini) || is_null($pini)) {
						$pini = 0;
					}
					if (empty($pdef) || is_null($pdef)) {
						$pdef = 0;
					}
					if (empty($totrec) || is_null($totrec)) {
						$totrec = 0;
					}
					if (empty($vitot) || is_null($vitot)) {
						$vitot = 0;
					}
					$sqlr = "insert into usr_session (id,codigo,futcoding,presuinicial,presudef,recaudo,situacion,totingresos,tienedoc,numdoc,porcdest,valdest) values($i,'" . $cuenta . "','" . $codigo . "',$pini,$pdef,$vitot,'$situacion',$totrec,'$destino','$ndoc','$porcdest',$valdest)";
					mysql_query($sqlr, $linkbd);
				}
				$sqlr = "select DISTINCT futcoding ,situacion ,tienedoc,numdoc,porcdest, sum(presuinicial), sum(presudef), sum(recaudo),sum(totingresos),sum(valdest) from usr_session group by futcoding,situacion,tienedoc order by futcoding ";
				$rest = mysql_query($sqlr, $linkbd);
				while ($rowt = mysql_fetch_row($rest)) {
					$codigo = $rowt[0];
					$situacion = $rowt[1];
					$acto = 1;
					$presuini = $rowt[5];
					$predef = $rowt[6];
					$vitot = $rowt[7];
					$destino = $rowt[2];
					$ndoc = $rowt[3];
					$porcdest = $rowt[4];
					$totrec = 0;
					$vsitu = 0;
					if ($situacion == 'S') {
						$vsitu = $vitot;
						$vitot = 0;
					}
					$totrec = $vitot + $vsitu;
					if (!empty($codigo) && !($presuini == 0 && $predef == 0 && $vitot == 0) && $codigo != '-1') {
						echo "<tr class='$iter'><td >$codigo</td><td >" . number_format((float) ($presuini ?? 0), 2, ",", ".") . "</td><td >" . number_format((float) ($predef ?? 0), 2, ",", ".") . "</td><td >" . number_format((float) ($vitot ?? 0), 2, ",", ".") . "</td><td>" . number_format((float) ($vsitu ?? 0), 2, ",", ".") . "</td><td >" . number_format((float) ($totrec ?? 0), 2, ",", ".") . "</td><td >" . strtolower($destino) . "</td><td >$ndoc</td><td >0</td><td >$valdest</td></tr>";
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;

						fputs($Descriptor1, "D;" . $codigo . ";" . round($presuini, 2) . ";" . round($predef, 2) . ";" . round($vitot, 2) . ";" . round($vsitu, 2) . ";" . round($totrec, 2) . ";" . strtolower($destino) . ";$ndoc;" . $porcdesti . ";$valdest\r\n");
						fputs($Descriptor2, "D\t" . $codigo . "\t" . round($presuini, 2) . "\t" . round($predef, 2) . "\t" . round($vitot, 2) . "\t" . $vsitu . "\t" . round($totrec, 2) . "\t" . strtolower($destino) . "\t$ndoc\t$porcdest\t$valdest\r\n");
					}


					//echo "nr:".$nr;
				}
				echo "</table>";
				for ($d = 0; $d < count($cuentanp); $d++) {
					echo "<div class='saludo1'>No Parametrizada: $cuentanp[$d]</div>";
				}
				fclose($Descriptor1);
				fclose($Descriptor2);
			}
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>