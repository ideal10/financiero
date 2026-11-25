<?php //V 1000 12/12/16 
?>
<!--V 1.0 24/02/2015-->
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
	<title>IDEAL 10 SAS - Contabilidad</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function pdf() {
			document.form2.action = "pdfbalance.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "cont-balancepruebaexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function checkcierre() {
			cierre = document.getElementById('cierre');
			if (cierre.checked == true) {
				//document.getElementById('consolidado').checked= true ;
				//document.getElementById('cc').value= "" ;
			}
			if (document.getElementById('consolidado').checked == true) {
				//document.getElementById('cc').value= "" ;
			}
		}

		function despliegamodal2(_valor, _nomcu) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuentasgral-ventana01.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=" + _nomcu + "&nobjeto=000";
			}
		}

		function direccionaCuentaGastos(row) {
			var cell = row.getElementsByTagName("td")[0];
			var id = cell.innerHTML;
			var fech = document.getElementById("fecha").value;
			var fech1 = document.getElementById("fecha2").value;
			window.open("cont-auxiliarcuenta.php?cod=" + id + "&fec=" + fech + "&fec1=" + fech1);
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
			<button type="button" onclick="location.href='cont-balancepruebaconsolidar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='cont-agregarbalances.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="cont-balancepruebaconsolidar.php">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if ($_POST['consolidado'] == '') {
			$chkcomp = ' ';
		} else {
			$chkcomp = ' checked ';
		}
		if ($_POST['cierre'] == '') {
			$chkcierre = ' ';
		} else {
			$chkcierre = ' checked ';
		}
		$_POST['tipocc'] = "";
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="7">.: Balance de Prueba</td>
				<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">Nivel:</td>
				<td style="width:12%;">
					<select name="nivel" id="nivel" style="width:80%;">
						<?php
						$niveles = [];
						$sqlr = "Select * from nivelesctas  where estado='S' order by id_nivel";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							$niveles[] = $row[4];
							if ($row[0] == $_POST['nivel']) {
								echo "<option value=$row[0] SELECTED>$row[0]</option>";
							} else {
								echo "<option value=$row[0]>$row[0]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:10%;">Mes Inicial:</td>
				<td style="width:11%;">
					<select name="periodo" id="periodo" onChange="validar()" style="width:80%;">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "Select * from meses where estado='S' ";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ($row[0] == $_POST['periodo']) {
								echo "<option value=$row[0] SELECTED>$row[1]</option>";
								$_POST['periodonom'] = $row[1];
								$_POST['periodonom'] = $row[2];
							} else {
								echo "<option value=$row[0]>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:10%;">Vigencia:</td>
				<td>
					<select name="ages" style="width:30%;">
						<option value="">Seleccione...</option>
						<?php
						for ($x = ($vigusu - 2); $x <= ($vigusu); $x++) {
							if ($x == $_POST['ages']) {
								echo "<option value='$x' SELECTED>$x</option>";
							} else {
								echo "<option value='$x'>$x</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Cuenta Inicial:</td>
				<td><input name="cuenta1" type="text" id="cuenta1" style="width:80%;" value="<?php echo $_POST['cuenta1']; ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" />&nbsp;<a href="#" onClick="despliegamodal2('visible','cuenta1')"><img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a></td>
				<td class="saludo1">Cuenta Final: </td>
				<td><input name="cuenta2" type="text" id="cuenta2" style="width:80%;" value="<?php echo $_POST['cuenta2']; ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" />&nbsp;<a href="#" onClick="despliegamodal2('visible','cuenta2')"><img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a></td>
				<td class="saludo1">Centro Costo:</td>
				<td>
					<select id='cc' name="cc" onKeyUp="return tabular(event,this)">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "select *from centrocosto where estado='S'";
						$res = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($res)) {
							if ($row[0] == $_POST['cc']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
								$_POST['tipocc'] = $row[3];
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
					<input type="button" name="generar" value="Generar" onClick="document.form2.submit()">
				</td>
			</tr>
		</table>
		<input name="oculto" type="hidden" value="1" />
		<input type="hidden" name="tipocc" value='<?php echo $_POST['tipocc'] ?>'>

		<div class="subpantallap" style="height:62%; width:99.6%; overflow-x:hidden;">
			<?php
			// echo "tipo :  ".$_POST[tipocc];
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				if ($_POST['consolidado'] == '1') {
					$critcons = " ";
					$_POST['cc'] = "";
				}
				if ($_POST['consolidado'] != '1') {
					$critcons = "";
					if ($_POST['tipocc'] == 'N') {
						$critcons = "";
					} else {
						$sqlrcc = "select id_cc from centrocosto where entidad='N'";
						$rescc = mysql_query($sqlrcc, $linkbd);
						while ($rowcc = mysql_fetch_row($rescc)) {
							$critcons .= " and comprobante_det.centrocosto <> '" . $rowcc[0] . "' ";
						}
					}
				}

				if ($_POST['cierre'] == '1') {
					$critconscierre = " ";
				} else {
					$critconscierre = " and comprobante_det.tipo_comp <> 13 ";
				}
				//echo $critcons;
				$_POST['periodo'] = "0" . $_POST['periodo'];
				$_POST['periodo'] = substr($_POST['periodo'], strlen($_POST['periodo']) - 2, 2);
				$ultimod = ultimodia($_POST['ages'], $_POST['periodo']);
				$_POST['fecha'] = "01/$_POST[periodo]/$_POST[ages]";
				$_POST['fecha2'] = "$ultimod/$_POST[periodo]/$_POST[ages]";
			?>
				<input name="fecha" type="hidden" id="fecha" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" />
				<input name="fecha2" type="hidden" id="fecha2" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" />
			<?php
				//echo $_POST[fecha2];
				$horaini = date('h:i:s');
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
				$fechafa = $vigusu . "-01-01";
				$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
				//Borrar el balance de prueba anterior
				$sqlr2 = "select distinct digitos, posiciones from nivelesctas where estado='S' ORDER BY id_nivel DESC ";
				$resn = mysql_query($sqlr2, $linkbd);
				$rown = mysql_fetch_row($resn);
				$nivmax = $rown[0];
				$dignivmax = $rown[1];
				//continuar**** creacion balance de prueba
				//$namearch="archivos/".$_SESSION[usuario]."balanceprueba.csv";
				//$Descriptor1 = fopen($namearch,"w+"); 
				//fputs($Descriptor1,"CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");

				echo "<table class='inicio' ><tr><td colspan='6' class='titulos'>Balance de Prueba</td></tr>";
				echo "<tr><td class='titulos2'>Codigo</td><td class='titulos2'>Cuenta</td><td class='titulos2'>Saldo Anterior</td><td class='titulos2'>Debito</td><td class='titulos2'>Credito</td><td class='titulos2'>Saldo Final</td></tr>";
				$tam = $niveles[$_POST['nivel'] - 1];
				$crit1 = " and left(cuenta,$tam)>='$_POST[cuenta1]' and left(cuenta,$tam)<='$_POST[cuenta2]' ";
				$sqlr2 = "select distinct cuenta,tipo from cuentasnicsp where estado ='S'  and length(cuenta)=$tam " . $crit1 . " group by cuenta,tipo order by cuenta ";
				$rescta = mysql_query($sqlr2, $linkbd);
				$i = 0;
				//echo $sqlr2;
				$pctas = [];
				$pctasb[] = [];
				while ($row = mysql_fetch_row($rescta)) {
					$pctas[] = $row[0];
					$pctasb["$row[0]"][0] = $row[0];
					$pctasb["$row[0]"][1] = 0;
					$pctasb["$row[0]"][2] = 0;
					$pctasb["$row[0]"][3] = 0;
				}
				mysql_free_result($rescta);
				$tam = $niveles[$_POST['nivel'] - 1];
				//echo "tc:".count($pctas);

				//******MOVIMIENTOS PERIODO
				$sqlr3 = "SELECT DISTINCT
          SUBSTR(comprobante_det.cuenta,1,$tam),
          sum(comprobante_det.valdebito),
          sum(comprobante_det.valcredito)
     FROM comprobante_det, comprobante_cab
    WHERE     comprobante_cab.tipo_comp = comprobante_det.tipo_comp
          AND comprobante_det.numerotipo = comprobante_cab.numerotipo
          AND comprobante_cab.estado = 1
          AND (   comprobante_det.valdebito > 0
               OR comprobante_det.valcredito > 0)
		    AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2'
          AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 " . $critcons . " " . $critconscierre . "
          AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
		 	  AND comprobante_det.centrocosto like '%$_POST[cc]%'
		  GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
   ORDER BY comprobante_det.cuenta";
				$res = mysql_query($sqlr3, $linkbd);
				// echo $sqlr3;
				while ($row = mysql_fetch_row($res)) {
					$pctasb["$row[0]"][0] = $row[0];
					$pctasb["$row[0]"][2] = $row[1];
					$pctasb["$row[0]"][3] = $row[2];
				}


				//**** SALDO INICIAL ***
				$sqlr3 = "SELECT DISTINCT
				SUBSTR(comprobante_det.cuenta,1,$tam),
				sum(comprobante_det.valdebito)-
				sum(comprobante_det.valcredito)
				FROM comprobante_det, comprobante_cab
				WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
				AND comprobante_det.numerotipo = comprobante_cab.numerotipo
				AND comprobante_cab.estado = 1
				AND (comprobante_det.valdebito > 0
				OR comprobante_det.valcredito > 0)         
				AND comprobante_det.tipo_comp = 102 
				AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'   
				AND comprobante_det.centrocosto like '%$_POST[cc]%' " . $critcons . "
				GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
				ORDER BY comprobante_det.cuenta";
				$res = mysql_query($sqlr3, $linkbd);
				//echo $sqlr3;
				while ($row = mysql_fetch_row($res)) {
					$pctasb["$row[0]"][0] = $row[0];
					$pctasb["$row[0]"][1] = $row[1];
				}
				//*******MOVIMIENTOS PREVIOS PERIODO
				if ($fechafa2 >= '2018-01-01') {
					$fecini = '2018-01-01';
					$sqlr3 = "SELECT DISTINCT
					SUBSTR(comprobante_det.cuenta,1,$tam),
					sum(comprobante_det.valdebito)-
					sum(comprobante_det.valcredito)
					FROM comprobante_det, comprobante_cab
					WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
					AND comprobante_det.numerotipo = comprobante_cab.numerotipo
					AND comprobante_cab.estado = 1
					AND (comprobante_det.valdebito > 0
					OR comprobante_det.valcredito > 0)
					AND comprobante_det.tipo_comp <> 100
					AND comprobante_det.tipo_comp <> 101
					AND comprobante_det.tipo_comp <> 103
					AND comprobante_det.tipo_comp <> 102
					AND comprobante_det.tipo_comp <> 7  " . $critcons . "  
					AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechafa2'
					AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'		 
					AND comprobante_det.centrocosto like '%$_POST[cc]%'
					GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
					ORDER BY comprobante_det.cuenta";
					//echo $sqlr3;
					$res = mysql_query($sqlr3, $linkbd);
					//  sort($pctasb[]);
					while ($row = mysql_fetch_row($res)) {
						$pctasb["$row[0]"][0] = $row[0];
						$pctasb["$row[0]"][1] += $row[1];
					}
				}
				//*******MOVIMIENTOS PREVIOS PERIODO
				/*
$sqlr3="SELECT DISTINCT
          SUBSTR(comprobante_det.cuenta,1,$tam),
          sum(comprobante_det.valdebito)-
          sum(comprobante_det.valcredito)
     FROM comprobante_det, comprobante_cab
    WHERE     comprobante_cab.tipo_comp = comprobante_det.tipo_comp
          AND comprobante_det.numerotipo = comprobante_cab.numerotipo
          AND comprobante_cab.estado = 1
          AND (   comprobante_det.valdebito > 0
               OR comprobante_det.valcredito > 0)
          AND comprobante_det.tipo_comp <> 7 ".$critcons."  
		   AND comprobante_cab.fecha BETWEEN '' AND '$fechafa2'
          AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'		 
		  AND comprobante_det.centrocosto like '%$_POST[cc]%'
		  GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
   ORDER BY comprobante_det.cuenta";
   $res=mysql_query($sqlr3,$linkbd);
   //echo $sqlr3;
 //  sort($pctasb[]);
while ($row =mysql_fetch_row($res)) 
 {
  $pctasb["$row[0]"][0]=$row[0];
  $pctasb["$row[0]"][1]+=$row[1]; 
 } */
				for ($y = 0; $y < $_POST['nivel']; $y++) {
					$lonc = count($pctasb);
					//foreach($pctasb as $k => $valores )
					$k = 0;
					// echo "lonc:".$lonc;
					//   while($k<$lonc)
					foreach ($pctasb as $k => $valores) {
						if (strlen($pctasb[$k][0]) >= $niveles[$y - 1]) {
							$ncuenta = substr($pctasb[$k][0], 0, $niveles[$y - 1]);
							if ($ncuenta != '') {
								$pctasb["$ncuenta"][0] = $ncuenta;
								$pctasb["$ncuenta"][1] += $pctasb[$k][1];
								$pctasb["$ncuenta"][2] += $pctasb[$k][2];
								$pctasb["$ncuenta"][3] += $pctasb[$k][3];
								//echo "<br>N:".$niveles[$y-1]." : cuenta:".$k." NC:".$ncuenta."  ".$pctasb["$ncuenta"][1]."  ".$pctasb["$ncuenta"][2]."  ".$pctasb["$ncuenta"][3];	
							}
						}
						$k++;
					}
				}
				$sqlr = "create  temporary table usr_session (id int(11),cuenta varchar(20),nombrecuenta varchar(100),saldoinicial double,debito double,credito double,saldofinal double)";
				mysql_query($sqlr, $linkbd);
				$i = 1;
				foreach ($pctasb as $k => $valores) {
					if (($pctasb[$k][1] < 0 || $pctasb[$k][1] > 0) || ($pctasb[$k][2] < 0 || $pctasb[$k][2] > 0) || ($pctasb[$k][3] < 0 || $pctasb[$k][3] > 0)) {
						$saldofinal = $pctasb[$k][1] + $pctasb[$k][2] - $pctasb[$k][3];
						$nomc = existecuentanicsp($pctasb[$k][0]);
						$sqlr = "insert into usr_session (id,cuenta,nombrecuenta,saldoinicial,debito,credito,saldofinal) values($i,'" . $pctasb[$k][0] . "','" . $nomc . "'," . $pctasb[$k][1] . "," . $pctasb[$k][2] . "," . $pctasb[$k][3] . "," . $saldofinal . ")";
						mysql_query($sqlr, $linkbd);
						//echo "<br>".$sqlr;
						$i += 1;
					}
					//echo "<br>cuenta:".$k."  ".$pctasb[$k][1]."  ".$pctasb[$k][2]."  ".$pctasb[$k][3];	
				}
				$sqlr = "select *from usr_session order by cuenta";
				$res = mysql_query($sqlr, $linkbd);
				$_POST['tsaldoant'] = 0;
				$_POST['tdebito'] = 0;
				$_POST['tcredito'] = 0;
				$_POST['tsaldofinal'] = 0;

				$namearch = "archivos/" . $_SESSION['usuario'] . "balanceprueba-nivel$_POST[nivel].csv";
				$Descriptor1 = fopen($namearch, "w+");
				fputs($Descriptor1, "CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");
				$co = 'zebra1';
				$co2 = 'zebra2';
				while ($row = mysql_fetch_row($res)) {
					$negrilla = "style='font-weight:bold'";
					$puntero = "";
					$dobleclick = "";
					if (strlen($row[1]) == ($dignivmax)) {
						// $negrilla=" "; 
						//$_POST[tsaldoant]+=$row[3];
						//$_POST[tdebito]+=$row[4];
						//$_POST[tcredito]+=$row[5];
					}

					if ($niveles[$_POST['nivel'] - 1] == strlen($row[1])) {
						$negrilla = " ";
						$puntero = "style=\"cursor: hand\" ";
						$dobleclick = "ondblclick='direccionaCuentaGastos(this)'";
						$_POST['tsaldoant'] += $row[3];
						$_POST['tdebito'] += $row[4];
						$_POST['tcredito'] += $row[5];
						$_POST['tsaldofinal'] += $row[6];
					}
					echo "<tr class='$co' $puntero $dobleclick>
	<td $negrilla>$row[1]</td>
	<td $negrilla>$row[2]</td>
	<td $negrilla align='right'>" . number_format((float) ($row[3] ?? 0), 2, ".", ",") . "</td>
	<td $negrilla align='right'>" . number_format((float) ($row[4] ?? 0), 2, ".", ",") . "</td>
	<td $negrilla align='right'>" . number_format((float) ($row[5] ?? 0), 2, ".", ",") . "</td>
	<td $negrilla align='right'>" . number_format((float) ($row[6] ?? 0), 2, ".", ",") . "";
					echo "<input type='hidden' name='dcuentas[]' value= '" . $row[1] . "'> <input type='hidden' name='dncuentas[]' value= '" . $row[2] . "'><input type='hidden' name='dsaldoant[]' value= '" . number_format((float) ($row[3] ?? 0), 2, ",", ".") . "'> <input type='hidden' name='ddebitos[]' value= '" . number_format((float) ($row[4] ?? 0), 2, ",", ".") . "'> <input type='hidden' name='dcreditos[]' value= '" . number_format((float) ($row[5] ?? 0), 2, ",", ".") . "'><input type='hidden' name='dsaldo[]' value= '" . number_format((float) ($row[6] ?? 0), 2, ",", ".") . "'></td></tr>";

					fputs($Descriptor1, $row[1] . ";" . $row[2] . ";" . number_format((float) ($row[3] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[4] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[5] ?? 0), 3, ",", "") . ";" . number_format((float) ($row[6] ?? 0), 3, ",", "") . "\r\n");
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
					$i = 1 + $i;
				}
				fclose($Descriptor1);
				echo "<tr class='$co'><td colspan='2'></td><td class='$co' align='right'>" . number_format((float) ($_POST['tsaldoant'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldoant' value= '$_POST[tsaldoant]'></td><td class='$co' align='right'>" . number_format((float) ($_POST['tdebito'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tdebito' value= '$_POST[tdebito]'></td><td class='$co' align='right'>" . number_format((float) ($_POST['tcredito'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tcredito' value= '$_POST[tcredito]'></td><td class='$co' align='right'>" . number_format((float) ($_POST['tsaldofinal'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldofinal' value= '$_POST[tsaldofinal]'></td></tr>";
				$horafin = date('h:i:s');
				echo "<DIV class='ejemplo'>INICIO:$horaini FINALIZO: $horafin</DIV>";
			}
			?>
		</div>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>