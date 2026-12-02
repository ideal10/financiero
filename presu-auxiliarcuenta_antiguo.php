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
	<title>IDEAL 10 SAS - Planeacion estrategica</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = 2;
				document.form2.submit();
			}
		}
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfauxiliargaspres.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'plan']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'plan']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="presu-auxiliarcuenta.php">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$_POST['vigencia'] = $vigusu;
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				$linkbd = conectar_bd();
				$sqlr = "select *from pptocuentaspptoinicial where cuenta=$_POST[cuenta] and vigencia=" . $vigusu;
				$res = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($res);
				$_POST['valor'] = $row[5];
				$_POST['valor2'] = $row[5];
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="10">.: Auxilar por Cuenta Gastos</td>
				<td width="70" class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="66" class="saludo1">Cuenta: </td>
				<td width="42" valign="middle"><input type="text" id="cuenta" name="cuenta" size="8" onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();"><input type="hidden" value="0" name="bc"><a href="#" onClick="mypop=window.open('cuentasppto-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
				<td width="381"><input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" size="70" readonly> <input name="oculto" type="hidden" value="1"> </td>
				<td width="90" class="saludo1">Fecha Inicial:</td>
				<td width="93"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
				<td width="83" class="saludo1">Fecha Final: </td>
				<td width="166"><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> <input type="button" name="generar" value="Generar" onClick="document.form2.submit()"> <input type="hidden" value="1" name="oculto"> </td>
			</tr>
		</table>
		<?php
		//**** busca cuenta
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				$linkbd = conectar_bd();
				$sqlr = "select *from pptocuentaspptoinicial where cuenta=$_POST[cuenta] and vigencia=" . $vigusu;
				$res = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($res);
				$_POST['valor'] = $row[5];
				$_POST['valor2'] = $row[5];
		?>
				<script>
					document.form2.fecha.focus();
					document.form2.fecha.select();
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
		?>
		<div class="subpantallap" style="height:65%; width:99.8%; overflow-x:hidden;">
			<?php
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$sumad = 0;
				$sumac = 0;
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$ti = substr($_POST['cuenta'], 0, 1);
				echo "<table class='inicio' ><tr><td colspan='6' class='titulos'>Auxiliar por Cuenta</td></tr>";
				//$nc=buscacuentap($_POST[cuenta]);
				$linkbd = conectar_bd();
				if ($ti >= '2') {
					$nt = buscacuentapres($_POST['cuenta'], 2);
					echo "<tr><td class='saludo3' width='8%'>Cuenta:</td><td class='saludo3'>$_POST[cuenta]</td><td class='saludo3' colspan='4'>$nt</td></tr>";
					echo "<tr><td class='titulos2'>Movimiento</td><td class='titulos2'>No</td><td class='titulos2'>FECHA</td><td class='titulos2'>TERCERO</td><td class='titulos2'>DESCRIPCION</td><td class='titulos2' >Valor</td></tr>";
					//*****PRESUPUESTO INICIAL **********  
					$sqlr = "Select cuenta, sum(valor)  from pptocuentaspptoinicial where Cuenta='$_POST[cuenta]' and pptocuentaspptoinicial.vigencia='" . $vigusu . "'";
					$resi = mysql_query($sqlr, $linkbd);
					//$rowi=mysql_fetch_row($resi);
					while ($rowi = mysql_fetch_row($resi)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='PRESUPUESTO INICIAL'>PRESUPUESTO INICIAL</td><td class='saludo3'><input type='hidden' name='nrec[]' value=''></td><td class='saludo3'><input type='hidden' name='fecrec[]' value=''></td><td class='saludo3'><input type='hidden' name='terrec[]' value=''></td><td class='saludo3'><input type='hidden' name='desc[]' value='PRESUPUESTO INCIAL'>PRESUPUESTO INCIAL</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$rowi[1]'>" . number_format((float) ($rowi[1] ?? 0), 2) . "</td></tr>";
					}
					//***** ADICIONES **********  
					if (!str_starts_with($_POST['cuenta'], 'R')) {
						$sqlr = "Select cuenta, fecha,VALOR  from pptoadiciones where pptoadiciones.Cuenta='$_POST[cuenta]'  and pptoadiciones.vigencia='" . $vigusu . "'";
						$resi = mysql_query($sqlr, $linkbd);
					}
					// echo $sqlr;
					//$rowi=mysql_fetch_row($resi);
					while ($rowi = mysql_fetch_row($resi)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='ADICION'>ADICIONES</td><td class='saludo3'><input type='hidden' name='nrec[]' value=''></td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$rowi[1]'>$rowi[1]</td><td class='saludo3'><input type='hidden' name='terrec[]' value=''></td><td class='saludo3'><input type='hidden' name='desc[]' value='ADICIONES'>ADICIONES</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$rowi[2]'>" . number_format((float) ($rowi[2] ?? 0), 2) . "</td></tr>";
					}

					//***** REDUCCIONES **********  
					$sqlr = "Select cuenta, fecha,VALOR  from pptoreducciones where pptoreducciones.Cuenta='$_POST[cuenta]'  and pptoreducciones.vigencia='" . $vigusu . "'";
					$resi = mysql_query($sqlr, $linkbd);
					// echo $sqlr;
					//$rowi=mysql_fetch_row($resi);
					while ($rowi = mysql_fetch_row($resi)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='REDUCCIONES'>REDUCCIONES</td><td class='saludo3'><input type='hidden' name='nrec[]' value=''></td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$rowi[1]'>$rowi[1]</td><td class='saludo3'><input type='hidden' name='terrec[]' value=''></td><td class='saludo3'><input type='hidden' name='desc[]' value='ADICIONES'>REDUCCIONES</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$rowi[2]'>" . number_format((float) ($rowi[2] ?? 0), 2) . "</td></tr>";
					}
					//***** CREDITOS **********  
					$sqlr = "Select cuenta, fecha,VALOR  from pptotraslados where pptotraslados.Cuenta='$_POST[cuenta]' AND tipo='C' and pptotraslados.vigencia='" . $vigusu . "'";
					$resi = mysql_query($sqlr, $linkbd);
					// echo $sqlr;
					//$rowi=mysql_fetch_row($resi);
					while ($rowi = mysql_fetch_row($resi)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='CREDITOS'>CREDITOS</td><td class='saludo3'><input type='hidden' name='nrec[]' value=''></td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$rowi[1]'>$rowi[1]</td><td class='saludo3'><input type='hidden' name='terrec[]' value=''></td><td class='saludo3'><input type='hidden' name='desc[]' value='CREDITOS'>CREDITOS</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$rowi[2]'>" . number_format((float) ($rowi[2] ?? 0), 2) . "</td></tr>";
					}
					//***** CONTRACREDITOS **********  
					$sqlr = "Select cuenta, fecha,VALOR  from pptotraslados where pptotraslados.Cuenta='$_POST[cuenta]' AND tipo='R'  and pptotraslados.vigencia='" . $vigusu . "'";
					$resi = mysql_query($sqlr, $linkbd);
					// echo $sqlr;
					//$rowi=mysql_fetch_row($resi);
					while ($rowi = mysql_fetch_row($resi)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='CONTRACREDITOS'>CONTRACREDITOS</td><td class='saludo3'><input type='hidden' name='nrec[]' value=''></td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$rowi[1]'>$rowi[1]</td><td class='saludo3'><input type='hidden' name='terrec[]' value=''></td><td class='saludo3'><input type='hidden' name='desc[]' value='CONTRACREDITOS'>CONTRACREDITOS</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$rowi[2]'>" . number_format((float) ($rowi[2] ?? 0), 2) . "</td></tr>";
					}
					//*****PRESUPUESTO DEFINITIVO **********  
					$sqlr = "Select cuenta, sum(pptodef)  from pptocuentaspptoinicial where Cuenta='$_POST[cuenta]' and pptocuentaspptoinicial.vigencia='" . $vigusu . "'";
					$resi = mysql_query($sqlr, $linkbd);
					//$rowi=mysql_fetch_row($resi);
					while ($rowi = mysql_fetch_row($resi)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='PRESUPUESTO DEFINITIVO'>PRESUPUESTO DEFINITIVO</td><td class='saludo3'><input type='hidden' name='nrec[]' value=''></td><td class='saludo3'><input type='hidden' name='fecrec[]' value=''></td><td class='saludo3'><input type='hidden' name='terrec[]' value=''></td><td class='saludo3'><input type='hidden' name='desc[]' value='PRESUPUESTO DEFINITIVO'>PRESUPUESTO DEFINITIVO</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$rowi[1]'>" . number_format((float) ($rowi[1] ?? 0), 2) . "</td></tr>";
					}

					//****CDP *********	
					$sqlr = "select * from pptocdp_detalle,pptocdp where pptocdp.estado!='N' and pptocdp.consvigencia=pptocdp_detalle.consvigencia and pptocdp_detalle.vigencia='" . $vigusu . "' and pptocdp.vigencia='" . $vigusu . "' and pptocdp.fecha between '$fechaf' and '$fechaf2' and  pptocdp_detalle.cuenta='$_POST[cuenta]' order by pptocdp.consvigencia";
					$sumad = 0;
					//echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='CDP'>CDP</td><td class='saludo3'><input type='hidden' name='nrec[]' value='$row[2]'>$row[2]</td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$row[11]'>$row[11]</td><td class='saludo3'><input type='hidden' name='terrec[]' value='$row[12]'>$row[12]</td><td class='saludo3'><input type='hidden' name='desc[]' value='$row[16]'>" . strtoupper($row[16]) . "</td><td class='saludo3'><input type='hidden' name='valrec[]' value='" . ($row[5] - $row[8]) . "'>" . number_format(($row[5] - $row[8]), 2) . "</td></tr>";
						$sumad += ($row[5] - $row[8]);
					}
					echo "<tr><td colspan='4'></td><td>Totales:</td><td class='saludo1'>$" . number_format((float) ($sumad ?? 0), 2) . "</td></tr>";
					$sumad = 0;
					//****RP *********	
					$sqlr = "select * from pptorp_detalle,pptorp where pptorp.estado!='N' and pptorp.consvigencia=pptorp_detalle.consvigencia and pptorp_detalle.vigencia='" . $vigusu . "' and pptorp.vigencia='" . $vigusu . "' and pptorp.fecha between '$fechaf' and '$fechaf2' and  pptorp_detalle.cuenta='$_POST[cuenta]' order by pptorp.consvigencia";
					//echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='RP'>RP</td><td class='saludo3'><input type='hidden' name='nrec[]' value='$row[2]'>$row[2]</td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$row[12]'>$row[12]</td><td class='saludo3'><input type='hidden' name='terrec[]' value='$row[13]'>$row[13]</td><td class='saludo3'><input type='hidden' name='desc[]' value='" . strtoupper(buscatercero($row[14])) . " - CDP No $row[11]'>" . strtoupper(buscatercero($row[14])) . " - CDP No $row[11]</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$row[5]-$row[8]'>" . number_format($row[5] - $row[8], 2) . "</td></tr>";
						$sumad += ($row[5] - $row[8]);
					}
					echo "<tr><td colspan='4'></td><td>Totales:</td><td class='saludo1'>$" . number_format((float) ($sumad ?? 0), 2) . "</td></tr>";
					//****CUENTAS X PAGAR *********	
					$sumad = 0;
					$cpn = 0;
					$sqlr = "select * from tesoegresosnomina_det,tesoegresosnomina where tesoegresosnomina.estado!='N' and tesoegresosnomina.id_egreso=tesoegresosnomina_det.id_egreso and tesoegresosnomina.vigencia='" . $vigusu . "' and tesoegresosnomina.fecha between '$fechaf' and '$fechaf2' and  tesoegresosnomina_det.cuentap='$_POST[cuenta]' order by tesoegresosnomina.id_egreso";
					//echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='LIQUIDACION NOMINA'>LIQUIDACION NOMINA</td><td class='saludo3'><input type='hidden' name='nrec[]' value='$row[2]'>$row[2]</td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$row[13]'>$row[13]</td><td class='saludo3'><input type='hidden' name='terrec[]' value='$row[22]'>$row[22]</td><td class='saludo3'><input type='hidden' name='desc[]' value='$row[5]'>" . strtoupper($row[5]) . "</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$row[8]'>" . number_format((float) ($row[8] ?? 0), 2) . "</td></tr>";
						$cpn += $row[8];
						$sumad += $row[8];
					}
					echo "<tr><td colspan='4'></td><td>Totales:</td><td class='saludo1'>$" . number_format((float) ($sumad ?? 0), 2) . "</td></tr>";
					$sumad = 0;
					$sqlr = "select * from tesoordenpago_det,tesoordenpago where tesoordenpago.estado!='N' and tesoordenpago.id_orden=tesoordenpago_det.id_orden and tesoordenpago.vigencia='" . $vigusu . "' and tesoordenpago.fecha between '$fechaf' and '$fechaf2' and  tesoordenpago_det.cuentap='$_POST[cuenta]' and tesoordenpago_det.valor>0 order by tesoordenpago.id_orden";
					//echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='Cuenta Por Pagar'>Cuenta Por Pagar</td><td class='saludo3'><input type='hidden' name='nrec[]' value='$row[1]'>$row[1]</td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$row[8]'>$row[8]</td><td class='saludo3'><input type='hidden' name='terrec[]' value='$row[12]'>$row[12]</td><td class='saludo3'><input type='hidden' name='desc[]' value='$row[13]'>" . strtoupper($row[13]) . "</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$row[4]'>" . number_format((float) ($row[4] ?? 0), 2) . "</td></tr>";
						$sumad += $row[4];
					}
					echo "<tr><td colspan='4'></td><td>Totales:</td><td class='saludo1'>$" . number_format((float) ($sumad ?? 0), 2) . "</td></tr>";
					//****EGRESOS *********	
					$sumad = 0;
					$sqlr = "select * from tesoordenpago_det,tesoordenpago,tesoegresos where tesoordenpago.estado!='N' and tesoordenpago.id_orden=tesoordenpago_det.id_orden and tesoordenpago.vigencia='" . $vigusu . "' and tesoordenpago.fecha between '$fechaf' and '$fechaf2' and  tesoordenpago_det.cuentap='$_POST[cuenta]' and tesoegresos.id_orden=tesoordenpago.id_orden and tesoordenpago_det.valor>0  order by tesoordenpago.id_orden";
					//echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='Egresos'>Egresos</td><td class='saludo3'><input type='hidden' name='nrec[]' value='$row[1]'>$row[1]</td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$row[25]'>$row[25]</td><td class='saludo3'><input type='hidden' name='terrec[]' value='$row[12]'>$row[12]</td><td class='saludo3'><input type='hidden' name='desc[]' value='$row[13]'>" . strtoupper($row[13]) . "</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$row[4]'>" . number_format((float) ($row[4] ?? 0), 2) . "</td></tr>";
						$sumad += $row[4];
					}
					echo "<tr><td colspan='4'></td><td>Totales:</td><td class='saludo1'>$" . number_format((float) ($sumad ?? 0), 2) . "</td></tr>";
					//****EGRESOS NOMINA*********	
					$sumad = 0;
					$sqlr = "select * from pptorecibopagoegresoppto,tesoegresosnomina where tesoegresosnomina.estado!='N' and tesoegresosnomina.id_egreso=pptorecibopagoegresoppto.idRECIBO and tesoegresosnomina.vigencia='" . $vigusu . "' and tesoegresosnomina.fecha between '$fechaf' and '$fechaf2' and  pptorecibopagoegresoppto.cuenta='$_POST[cuenta]' order by tesoegresosnomina.id_egreso";
					//echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='Egresos NOMINA'>Egresos NOMINA</td><td class='saludo3'><input type='hidden' name='nrec[]' value='$row[1]'>$row[1]</td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$row[13]'>$row[13]</td><td class='saludo3'><input type='hidden' name='terrec[]' value='$row[22]'>$row[22]</td><td class='saludo3'><input type='hidden' name='desc[]' value='$row[5]'>" . strtoupper($row[5]) . "</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$row[3]'>" . number_format((float) ($row[3] ?? 0), 2) . "</td></tr>";
						$sumad += $row[3];
					}
					echo "<tr><td colspan='4'></td><td>Totales:</td><td class='saludo1'>$" . number_format((float) ($sumad ?? 0), 2) . "</td></tr>";

					//**** NOTAS BANCARIAS ***
					$sumad = 0;
					$sqlr = "select distinct * from pptonotasbanppto, tesonotasbancarias_cab where pptonotasbanppto.cuenta='$_POST[cuenta]' AND tesonotasbancarias_cab.id_notaban=pptonotasbanppto.idrecibo and pptonotasbanppto.vigencia='" . $vigusu . "' and tesonotasbancarias_cab.fecha between '$fechaf' and '$fechaf2' ORDER BY pptonotasbanppto.idrecibo";
					$nt = buscacuentapres($_POST['cuenta'], 1);
					//	echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						// $sqlr="select *from tipo_comprobante where codigo=$row[2]";
						//echo $sqlr;
						//$res2=mysql_query($sqlr);
						// $row2=mysql_fetch_row($res2);
						$tipor = ['', 'Predial', 'Industria y Comercio', 'Otros Recaudos'];
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='NOTAS BANCARIAS'>NOTAS BANCARIAS</td><td class='saludo3'><input type='hidden' name='nrec[]' value='$row[2]'>$row[2]</td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$row[7]'>$row[7]</td><td class='saludo3'><input type='hidden' name='terrec[]' value='NOTAS BANCARIAS $row[2]'>NOTAS BANCARIAS $row[2]</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$row[3]'>" . number_format((float) ($row[3] ?? 0), 2) . "</td></tr>";
						$sumad += $row[3];
					}
					echo "<tr><td colspan='4'></td><td>Totales:</td><td class='saludo1'>$" . number_format((float) ($sumad ?? 0), 2) . "</td></tr>";
					//**** SSF ***
					$sumad = 0;
					$sqlr = "select distinct * from pptoegressf, tesossfegreso_cab where pptoegressf.cuenta='$_POST[cuenta]' AND tesossfegreso_cab.id_orden=pptoegressf.idrecibo and pptoegressf.vigencia='" . $vigusu . "' and tesossfegreso_cab.fecha between '$fechaf' and '$fechaf2' ORDER BY pptoegressf.idrecibo";
					$nt = buscacuentapres($_POST['cuenta'], 1);
					//	echo $sqlr;
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						// $sqlr="select *from tipo_comprobante where codigo=$row[2]";
						//echo $sqlr;
						//$res2=mysql_query($sqlr);
						// $row2=mysql_fetch_row($res2);
						$tipor = ['', 'Predial', 'Industria y Comercio', 'Otros Recaudos'];
						echo "<tr><td class='saludo3'><input type='hidden' name='tiporec[]' value='EGRESOS SSF'>EGRESOS SSF</td><td class='saludo3'><input type='hidden' name='nrec[]' value='$row[2]'>$row[2]</td><td class='saludo3'><input type='hidden' name='fecrec[]' value='$row[7]'>$row[7]</td><td class='saludo3'><input type='hidden' name='terrec[]' value='$row[11]" . buscatercero($row[11]) . "'>$row[11] " . buscatercero($row[11]) . "</td><td class='saludo3'><input type='hidden' name='name='desc[]' value='EGRESO SSF $row[2]'>EGRESO SSF $row[2]</td><td class='saludo3'><input type='hidden' name='valrec[]' value='$row[3]'>" . number_format((float) ($row[3] ?? 0), 2) . "</td></tr>";
						$sumad += $row[3];
					}
					echo "<tr><td colspan='4'></td><td>Totales:</td><td class='saludo1'>$" . number_format((float) ($sumad ?? 0), 2) . "</td></tr>";
				}
			}
			?>
		</div>
	</form>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>