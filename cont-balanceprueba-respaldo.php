<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Contabilidad</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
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
			document.form2.action = "pdfbalance.php";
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-tipodoc.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('cont-balancepruebaexcel.php','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo "archivos/" . $_SESSION['usuario'] . "balanceprueba-nivel$_POST[nivel].csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="cont-balanceprueba.php">
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="6">.: Balance de Prueba</td>
				<td class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Nivel:</td>
				<td><select name="nivel" id="nivel">
						<?php
						$niveles = [];
						$link = conectar_bd();
						$sqlr = "Select * from nivelesctas  where estado='S' order by id_nivel";
						// echo $sqlr;
						$resp = mysql_query($sqlr, $link);
						while ($row = mysql_fetch_row($resp)) {
							$i = $row[0];
							$niveles[] = $row[4];
							echo "<option value=$row[0] ";
							if ($i == $_POST['nivel']) {
								echo "SELECTED";
							}
							echo " >" . $row[0] . "</option>";
						}
						?>
					</select> <input name="oculto" type="hidden" value="1"> </td>
				<td class="saludo1">Mes Inicial:</td>
				<td><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
				<td class="saludo1">Mes Final: </td>
				<td><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
			</tr>
			<tr>
				<td class="saludo1">Cuenta Inicial: </td>
				<td><input name="cuenta1" type="text" id="cuenta1" size="8" value="<?php echo $_POST['cuenta1']; ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this) "> <a href="#" onClick="mypop=window.open('cuentas-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>
				<td class="saludo1">Cuenta Final: </td>
				<td><input name="cuenta2" type="text" id="cuenta2" size="8" value="<?php echo $_POST['cuenta2']; ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this) "> <a href="#" onClick="mypop=window.open('cuentas-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>
				<td><input type="button" name="generar" value="Generar" onClick="document.form2.submit()"></td>
			</tr>
			<tr>
				<td></td>
			</tr>
		</table>

		<div class="subpantallap">
			<?php

			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$linkbd = conectar_bd();
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
				$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
				$f1 = $fechafa2;
				$f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);

				$fechafa = $_SESSION['vigencia'] . "-01-01";
				$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));

				//Borrar el balance de prueba anterior
				$sqlr2 = "select distinct digitos, posiciones from nivelesctas where estado='S' ORDER BY id_nivel DESC ";
				$resn = mysql_query($sqlr2, $linkbd);
				$rown = mysql_fetch_row($resn);
				$nivmax = $rown[0];
				$dignivmax = $rown[1];

				$sqlr = "Delete from balancepre";
				mysql_query($sqlr, $linkbd);

				$sqlr = "Delete from balanceprueba";
				mysql_query($sqlr, $linkbd);
				//continuar**** creacion balance de prueba
				//$namearch="archivos/".$_SESSION[usuario]."balanceprueba.csv";
				//$Descriptor1 = fopen($namearch,"w+"); 
				//fputs($Descriptor1,"CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");

				echo "<table class='inicio' ><tr><td colspan='6' class='titulos'>Balance de Prueba</td></tr>";
				echo "<tr><td class='titulos2'>Codigo</td><td class='titulos2'>Cuenta</td><td class='titulos2'>Saldo Anterior</td><td class='titulos2'>Debito</td><td class='titulos2'>Credito</td><td class='titulos2'>Saldo Final</td></tr>";
				$tam = $niveles[$_POST['nivel'] - 1];
				$crit1 = " and left(cuenta,$tam)>='$_POST[cuenta1]' and left(cuenta,$tam)<='$_POST[cuenta2]' ";
				$sqlr2 = "select distinct left(cuenta,$tam),tipo from cuentas where estado ='S' and tipo='Auxiliar' " . $crit1 . " group by left(cuenta,$tam) order by cuenta ";
				$rescta = mysql_query($sqlr2, $linkbd);
				$i = 0;
				//echo $sqlr2;
				while ($row = mysql_fetch_row($rescta)) {
					$si = 0;
					$saldoperant = 0;
					$tam = $niveles[$_POST['nivel'] - 1];
					$sqlr = "select distinct left(comprobante_det.cuenta,$tam),(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where left(comprobante_det.cuenta,$tam)=left($row[0],$tam) and  comprobante_det.id_comp=CONCAT(comprobante_cab.tipo_comp,' ',comprobante_cab.numerotipo) and  comprobante_det.vigencia='" . $_SESSION['vigencia'] . "' and comprobante_cab.estado='1' and comprobante_cab.tipo_comp='7' group by left(comprobante_det.cuenta,$tam) order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det ";
					$res2 = mysql_query($sqlr, $linkbd);
					$row2 = mysql_fetch_row($res2);
					$si = $row2[1];
					$res2 instanceof \mysqli_result ? mysqli_free_result($res2) : null;
					//****periodo anterior
					$sqlr = "select distinct left(comprobante_det.cuenta,$tam),(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where left(comprobante_det.cuenta,$tam)=left($row[0],$tam) and  comprobante_cab.fecha between '$fechafa' and '$fechafa2' and comprobante_det.id_comp=CONCAT(comprobante_cab.tipo_comp,' ',comprobante_cab.numerotipo) and  comprobante_det.vigencia='" . $_SESSION['vigencia'] . "' and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7' group by left(comprobante_det.cuenta,$tam) ";
					$res4 = mysql_query($sqlr, $linkbd);
					//	 echo "<br>".$sqlr;
					while ($row4 = mysql_fetch_row($res4)) {
						$saldoperant = $row4[1];
					}
					$res4 instanceof \mysqli_result ? mysqli_free_result($res4) : null;
					$si += $saldoperant;
					//*************
					$nomc = buscacuenta($row[0]);
					if ($_POST['cuenta1'] != '' && $_POST['cuenta2'] != '')
						$crit1 = " and $row[0]>='$_POST[cuenta1]' and $row[0]<='$_POST[cuenta2]' ";
					$cuent = $row[0];
					$sqlr = "select distinct left(comprobante_det.cuenta," . $niveles[$_POST['nivel'] - 1] . "),sum(comprobante_det.valdebito),sum(comprobante_det.valcredito) from comprobante_cab inner join comprobante_det on comprobante_det.id_comp=CONCAT(comprobante_cab.tipo_comp,' ',comprobante_cab.numerotipo)  where  left(comprobante_det.cuenta," . $niveles[$_POST['nivel'] - 1] . ")=left($cuent," . $niveles[$_POST['nivel'] - 1] . ") and  comprobante_cab.fecha between '$fechaf1' and '$fechaf2' and  comprobante_det.vigencia='" . $_SESSION['vigencia'] . "' and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7' group by left(comprobante_det.cuenta," . $niveles[$_POST['nivel'] - 1] . ") ";
					$res = mysql_query($sqlr, $linkbd);
					// echo "<br>".$sqlr;
					$debs = 0;
					$creds = 0;
					$saldos = 0;
					if ($res) {
						$debs = 0;
						$creds = 0;
						$saldos = 0;
						while ($row2 = mysql_fetch_row($res)) {

							$debs = $row2[1];
							$creds = $row2[2];
							$saldos = $si + $debs - $creds;
						}
						//*********************
						//*************
						$nomc = buscacuenta($row[0]);
						//  echo "<tr class='saludo1'><td>$row[0]</td><td>$row[3]</td><td>$row[1]</td><td>$row[2]</td></tr>";
						if (($si < 0 || $si > 0) || ($debs < 0 || $debs > 0) || ($creds < 0 || $creds > 0)) {
							$i += 1;
							$sqlr2 = "insert into balancepre (id,cuenta,nombre,saldo_anterior,debito,credito,saldo_final,tipo) values($i,$row[0],'$nomc',$si,$debs,$creds,$saldos,'$row[5]') ";
							mysql_query($sqlr2, $linkbd);
							//echo "<br>	Sql: ".$sqlr2;
							$si = 0;
							$debs = 0;
							$creds = 0;
							$saldos = 0;
						}
						$si = 0;
						$debs = 0;
						$creds = 0;
						$saldos = 0;
						$res instanceof \mysqli_result ? mysqli_free_result($res) : null;
					}
				}
				//   fputs($Descriptor1,$row[0].";".$row[3].";".$row[1].";".$row[2]."\r\n");
				//  echo "<br>".$sqlr2;

				//******* lectura archivo *****
				$i = 0;
				for ($x = 0; $x < $_POST['nivel']; $x++) {
					$sqlr = "select distinct left(cuenta,$niveles[$x]),sum(debito),sum(credito), nombre,sum(saldo_final),tipo,sum(saldo_anterior) from balancepre group by left(cuenta,$niveles[$x])";
					//echo "<br>$sqlr";
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						$i += 1;
						$saldofinal = $row[6] + $row[1] - $row[2];
						$nomc = existecuenta($row[0]);
						$sqlr2 = "insert into balanceprueba (id,cuenta,nombre,saldo_anterior,debito,credito,saldo_final,tipo)    	values($i,$row[0],'$nomc'," . round($row[6], 2) . "," . round($row[1], 2) . "," . round($row[2], 2) . "," . round($saldofinal, 2) . ",'$row[5]') ";
						mysql_query($sqlr2, $linkbd);
					}
				}
				//*******************
				$sqlr = "select *from balanceprueba order by cuenta";
				$res = mysql_query($sqlr, $linkbd);
				$_POST['tsaldoant'] = 0;
				$_POST['tdebito'] = 0;
				$_POST['tcredito'] = 0;
				$_POST['tsaldofinal'] = 0;

				$namearch = "archivos/" . $_SESSION['usuario'] . "balanceprueba-nivel$_POST[nivel].csv";
				$Descriptor1 = fopen($namearch, "w+");
				fputs($Descriptor1, "CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");
				$co = 'saludo1';
				$co2 = 'saludo2';
				while ($row = mysql_fetch_row($res)) {
					$negrilla = "style='font-weight:bold'";
					if (strlen($row[1]) == ($dignivmax)) {
						// $negrilla=" "; 
						//$_POST[tsaldoant]+=$row[3];
						//$_POST[tdebito]+=$row[4];
						//$_POST[tcredito]+=$row[5];
					}
					if ($niveles[$_POST['nivel'] - 1] == strlen($row[1])) {
						$negrilla = " ";
						$_POST['tsaldoant'] += $row[3];
						$_POST['tdebito'] += $row[4];
						$_POST['tcredito'] += $row[5];
						$_POST['tsaldofinal'] += $row[6];
					}
					echo "<tr class='$co'><td $negrilla>$row[1]</td><td $negrilla>$row[2]</td><td $negrilla align='right'>" . number_format((float) ($row[3] ?? 0), 2, ".", ",") . "</td><td $negrilla align='right'>" . number_format((float) ($row[4] ?? 0), 2, ".", ",") . "</td><td $negrilla align='right'>" . number_format((float) ($row[5] ?? 0), 2, ".", ",") . "</td><td $negrilla align='right'>" . number_format((float) ($row[6] ?? 0), 2, ".", ",") . "</td></tr>";
					echo "<input type='hidden' name='dcuentas[]' value= '$row[1]'> <input type='hidden' name='dncuentas[]' value= '$row[2]'><input type='hidden' name='dsaldoant[]' value= '$row[3]'> <input type='hidden' name='ddebitos[]' value= '$row[4]'> <input type='hidden' name='dcreditos[]' value= '$row[5]'><input type='hidden' name='dsaldo[]' value= '$row[6]'></tr>";

					fputs($Descriptor1, $row[1] . ";" . $row[2] . ";" . number_format((float) ($row[3] ?? 0), 2, ",", "") . ";" . number_format((float) ($row[4] ?? 0), 2, ",", "") . ";" . number_format((float) ($row[5] ?? 0), 2, ",", "") . ";" . number_format((float) ($row[6] ?? 0), 2, ",", "") . "\r\n");
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
					$i = 1 + $i;
				}
				$rescta instanceof \mysqli_result ? mysqli_free_result($rescta) : null;
				//  $_POST[tsaldofinal]= $_POST[tsaldoant]+$_POST[tdebito]-$_POST[tcredito];
				echo "<tr class='$co'><td colspan='2'></td><td class='$co' align='right'>" . number_format((float) ($_POST['tsaldoant'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldoant' value= '$_POST[tsaldoant]'></td><td class='$co' align='right'>" . number_format((float) ($_POST['tdebito'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tdebito' value= '$_POST[tdebito]'></td><td class='$co' align='right'>" . number_format((float) ($_POST['tcredito'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tcredito' value= '$_POST[tcredito]'></td><td class='$co' align='right'>" . number_format((float) ($_POST['tsaldofinal'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldofinal' value= '$_POST[tsaldofinal]'></td></tr>";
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