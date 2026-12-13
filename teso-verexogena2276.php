<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Informes</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function buscatercero(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function guardar() {
			if (document.form2.fecha.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '2');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function pdf() {
			document.form2.action = "pdfreporegresos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=cc";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1": //document.getElementById('valfocus').value='';
						document.getElementById('vigencias').focus();
						//document.getElementById('tercero').select();
						break;
					case "2": //document.getElementById('banco').value='';
						document.getElementById('vigencias').focus();
						//document.getElementById('banco').select();
				}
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

		function despliegamodal3(_valor, pos) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cont-codigosinternosexogena-ventana.php?pos=" + pos;
			}
		}

		function funcionmensaje() {
			//var numdocar=document.getElementById('idcomp').value;
			//document.location.href = "teso-exogena1001.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function excell() {
			document.form2.action = "teso-exogena1001excel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell2276() {
			document.form2.action = "teso-exogena2276excel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-exogena2276.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='teso-buscaexogena2276.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('info-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='<?php echo htmlspecialchars(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "-reporteegresosexogena.csv", download: true)); ?>'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell2276();" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscaexogena2276.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="">
		<input type="hidden" name="ordestados" id="ordestados" value="<?php echo $_POST['ordestados']; ?>" />
		<?php
		if ($_POST['oculto'] == "") {

			$sqlr = "select * from exogena_cab_2276 where id_exo='$_GET[idexo]'";
			$resp = mysqli_query($linkbd, $sqlr);
			$row = ($resp ? mysqli_fetch_row($resp) : null);
			$_POST['idexo'] = $row[0];
			$_POST['fecha'] = $row[1];
			$_POST['vigencias'] = $row[2];
			$_POST['concepto'] = $row[3];
			$sqlr = "select * from exogena_det_2276 where id_exo=$_GET[idexo] ORDER BY tercero";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
				$_POST['conexogena'][] = $row[1];
				$_POST['egresos'][] = $row[2];
				$_POST['ordenes'][] = $row[3];
				$_POST['fechas'][] = $row[4];
				$_POST['terceros'][] = $row[5];
				$_POST['nterceros'][] = buscatercero($row[5]);
				$_POST['conceptos'][] = $row[6];
				$_POST['valoresb'][] = $row[7];
				$_POST['valores'][] = $row[8];
				$_POST['valoresiv'][] = $row[9];
				$_POST['estados'][] = $row[10];
				$_POST['tipo'][] = $row[11];
			}
		}
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vact = $vigusu;
		//echo "vig:".$_POST[vigencias];
		if ($_POST['bc'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">:. Formato Exogena 2276</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='info-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm;">No Exogena:</td>
				<td style="width:8%"><input type="text" id="idexo" name="idexo" value="<?php echo $_POST['idexo'] ?>" style="width:100%" readonly></td>
				<td class="saludo1" style="width:2cm;">Fecha:</td>
				<td style="width:10%"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onchange="" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:100%;" readonly></td>
				<td class="saludo1" style="width:2cm;">Concepto:</td>
				<td style="width:30%"><input type="text" id="concepto" name="concepto" value="<?php echo $_POST['concepto'] ?>" style="width:100%" readonly /></td>
				<td class="saludo1" style="width:3.5cm;">Vigencia Exogena:</td>
				<td><input type="text" name="vigencias" id="vigencias" value="<?php echo $_POST['vigencias']; ?>" style="width:50%;" readonly /></td>
				<input type="hidden" name="oculto" id="oculto" value="1">
			</tr>
			<?php
			if ($_POST['bc'] == '1') {
				$nresul = buscatercero($_POST['tercero']);
				if ($nresul != '') {
					$_POST['ntercero'] = $nresul;
					echo "<script>document.form2.fecha.focus();document.form2.fecha.select();</script>";
				} else {
					$_POST['ntercero'] = "";
					echo "<script>alert('Tercero Incorrecta');document.form2.tercero.focus();</script>";
				}
			}
			?>
		</table>
		<div class="subpantallap" style="height:68%;overflow-x:hidden;">
			<?php
			$oculto = $_POST['oculto'];
			$con = 1;
			$namearch = "archivos/" . $_SESSION['usuario'] . "-reporteegresosexogena.csv"; // @storage-path
			$namearch2 = "archivos/fmt1001_" . $_POST['vigencias'] . ".csv"; // @storage-path
			$Descriptor1 = fopen('php://temp', 'w+');
			$Descriptor2 = fopen('php://temp', 'w+');
			fputs($Descriptor1, "CONCEPTO;TIPODOC;Doc Tercero;DV;FECHA;CHEQUE;VALOR;VALOR PAGO;CONCEPTO;ESTADO\r\n");
			//fputs($Descriptor2,"CONCEPTO;TIPODOC;Doc Tercero;DV;FECHA;CHEQUE;VALOR;VALOR PAGO;CONCEPTO;ESTADO\r\n");
			fputs($Descriptor2, "Concepto;Tipo de documento;N�mero identificaci�n del informado;DV;Primer apellido del informado;Segundo apellido del informado;Primer nombre del informado;Otros nombres del informado;Raz�n social informado;Direcci�n;C�digo dpto;C�digo mcp;Pa�s de residencia o domicilio;Pago o abono en cuenta deducible;Pago o abono en cuenta no deducible;Iva mayor valor del costo o gasto deducible;Iva mayor valor del costo o gasto no deducible;Retenci�n en la fuente practicada en renta;Retenci�n en la fuente asumida en renta;Retenci�n en la fuente practicada IVA r�gimen com�n;Retenci�n en la fuente asumida  IVA r�gimen simplificado;Retenci�n en la fuente practicada IVA no domiciliados;Retenci�n en la fuente practicadas CREE;Retenci�n en la fuente asumidas CREE\r\n");
			echo "
					<table class='inicio' align='center' >
					<tr><td colspan='12' class='titulos'>.: Resultados Busqueda:</td></tr>
					<tr><td colspan='12' class='saludo3'>Pagos Encontrados: " . ($ntr + $ntr2 + $ntr3 + $ntr4) . "</td></tr>
					<tr>
						<td  class='titulos2'>CONCEPTO</td>
						<td  class='titulos2'>EGRESO</td>
						<td  class='titulos2'>TIPO</td>
						<td  class='titulos2'>ORDEN</td>
						<td class='titulos2'>DOC TERCERO</td>
						<td class='titulos2'>TERCERO</td>
						<td class='titulos2'>FECHA</td>
						<td class='titulos2'>VALOR</td>
						<td class='titulos2'>Retencion en la Fuente</td>
						<td class='titulos2'>Rete IVA</td>
						<td class='titulos2'>Descripcion</td>
						<td class='titulos2' width='3%'><center>Estado</td>
					</tr>";
			$iter = 'zebra11';
			$iter2 = 'zebra22';
			//echo "t:".count(is_array($_POST[conexogena] ?? null) ? $_POST[conexogena] : []);
			for ($x = 0; $x < count((array) $_POST['conexogena']); $x++) {
				//$ntr=buscatercero($row[11]);
				echo "
						<tr class='$iter'>
							<td ><input type='text' name='conexogena[]' value='" . $_POST['conexogena'][$x] . "' size='4' onDblClick='despliegamodal3(\"visible\",$x)'></td>
							<td ><input type='hidden' name='egresos[]' value='" . $_POST['egresos'][$x] . "'>" . $_POST['egresos'][$x] . "</td>
							<td ><input type='hidden' name='tipo[]' value='" . $_POST['tipo'][$x] . "'>" . $_POST['tipo'][$x] . "</td>
							<td ><input type='hidden' name='ordenes[]' value='" . $_POST['ordenes'][$x] . "'>" . $_POST['ordenes'][$x] . "</td>
							<td ><input type='hidden' name='terceros[]' value='" . $_POST['terceros'][$x] . "'>" . $_POST['terceros'][$x] . "</td>
							<td ><input type='hidden' name='nterceros[]' value='" . $_POST['nterceros'][$x] . "'>" . $_POST['nterceros'][$x] . "</td>
							<td ><input type='hidden' name='fechas[]' value='" . $_POST['fechas'][$x] . "'>" . $_POST['fechas'][$x] . "</td>
							<td ><input type='hidden' name='valoresb[]' value='" . $_POST['valoresb'][$x] . "'>" . number_format((float) ($_POST['valoresb'][$x] ?? 0), 2) . "</td>
							<td ><input type='hidden' name='valores[]' value='" . $_POST['valores'][$x] . "'>" . number_format((float) ($_POST['valores'][$x] ?? 0), 2) . "</td>
							<td ><input type='hidden' name='valoresiv[]' value='" . $_POST['valoresiv'][$x] . "'>" . number_format((float) ($_POST['valoresiv'][$x] ?? 0), 2) . "</td>
							<td ><input type='hidden' name='conceptos[]' value='" . $_POST['conceptos'][$x] . "'>" . strtoupper($_POST['conceptos'][$x]) . "</td>
							<td ><input type='hidden' name='estados[]' value='" . $_POST['estados'][$x] . "'>" . strtoupper($_POST['estados'][$x]) . "</td>
						</tr>";
				//fputs($Descriptor1,$row4[0].";".$row4[0].";".$row4[1].";".$ntr.";".$row4[10].";".$row4[3]."; ".number_format($row4[5],2,".","")."; ".number_format($row4[5],2,".","").";".strtoupper("PAGO VIG ANTERIOR".$row4[7]).";".strtoupper($row4[9])."\r\n");
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			App\Storage::uploads()->writeStream($namearch, $Descriptor1);
			fclose($Descriptor1);
			echo "</table>";
			if (\App\LegacyNumber::of($_POST['oculto']) == 2 || \App\LegacyNumber::of($_POST['oculto']) == 3) {
				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				//$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
				$fechaf = $_POST['fecha'];
				$sqlr = "delete from exogena_cab_2276 where id_exo=$_POST[idexo]";
				mysqli_query($linkbd, $sqlr);
				$sqlr = "insert into exogena_cab_2276 (id_exo,fecha,vigencia,descripcion,estado) values ($_POST[idexo],'$fechaf', '$_POST[vigencias]','$_POST[concepto]','S')";
				if (mysqli_query($linkbd, $sqlr)) {
					//$id=mysql_insert_id($linkbd);
					$sqlr = "delete from exogena_det_2276 where id_exo=$_POST[idexo]";
					mysqli_query($linkbd, $sqlr);
					echo "<script>despliegamodalm('visible','3','Se ha almacenado La Exogena con Exito');</script>";
					$conta = count((array) $_POST['conexogena']);
					for ($x = 0; $x < $conta; $x++) {
						$sqlr = "insert into exogena_det_2276 (id_exo, concepto, id_egre, id_cxp, fecha, tercero, detalle, valor, retefte,reteiva, tipoegre, tipo) values ($_POST[idexo],'" . $_POST['conexogena'][$x] . "','" . $_POST['egresos'][$x] . "','" . $_POST['ordenes'][$x] . "','" . $_POST['fechas'][$x] . "','" . $_POST['terceros'][$x] . "','" . $_POST['conceptos'][$x] . "','" . $_POST['valoresb'][$x] . "','" . $_POST['valores'][$x] . "','" . $_POST['valoresiv'][$x] . "','" . $_POST['estados'][$x] . "','" . $_POST['tipo'][$x] . "')";
						mysqli_query($linkbd, $sqlr);
					}
					if (\App\LegacyNumber::of($_POST['oculto']) == 3) {
						$sqlr = "select distinct concepto,tercero,sum(valor),sum(retefte),sum(reteiva) from exogena_det_2276 where id_exo=$_POST[idexo] group by concepto,tercero order by concepto,tercero";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
							$sqlrt = "select *from terceros where cedulanit=$row[1]";
							$rest = mysqli_query($linkbd, $sqlrt);
							$rowt = ($rest ? mysqli_fetch_row($rest) : null);
							fputs($Descriptor2, $row[0] . ";" . $rowt[11] . ";" . $rowt[12] . ";" . $rowt[13] . ";" . $rowt[3] . ";" . $rowt[4] . ";" . $rowt[1] . ";" . $rowt[2] . ";" . $rowt[5] . ";" . $rowt[6] . ";" . $rowt[14] . ";" . $rowt[15] . ";169;0;" . $row[2] . ";0;0;" . $row[3] . ";0;" . $row[4] . ";0;0;0;0\r\n");
							//***Concepto	Tipo de documento	N�mero identificaci�n del informado	DV	Primer apellido del informado	Segundo apellido del informado	Primer nombre del informado	Otros nombres del informado	Raz�n social informado	Direcci�n	C�digo dpto.	C�digo mcp	Pa�s de residencia o domicilio	Pago o abono en cuenta deducible	 Pago o abono en cuenta no deducible 	 Iva mayor valor del costo o gasto deducible 	 Iva mayor valor del costo o gasto no deducible 	 Retenci�n en la fuente practicada en renta 	 Retenci�n en la fuente asumida en renta 	 Retenci�n en la fuente practicada IVA r�gimen com�n 	 Retenci�n en la fuente asumida  IVA r�gimen simplificado 	 Retenci�n en la fuente practicada IVA no domiciliados 	" Retenci�n en la fuente practicadas CREE "	" Retenci�n en la fuente asumidas CREE "
						}
					}
				} else {
					echo "<script>despliegamodalm('visible','2','Ya Se ha almacenado un documento con ese consecutivo');</script>";
				}
			}
			if (isset($Descriptor2)) {
				App\Storage::uploads()->writeStream($namearch2, $Descriptor2);
				fclose($Descriptor2);
			}
			?>
			<div id="bgventanamodal2">
				<div id="ventanamodal2">
					<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
					</IFRAME>
				</div>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>