<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
ini_set('max_execution_time', 3600);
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
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function buscatercero(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar El Egreso No " + idr)) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

		function guardar() {
			var validacion01 = document.getElementById('concepto').value
			if (document.form2.fecha.value != '' && validacion01.trim() != '' && document.getElementById('vigencias').value != '') {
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
			var _cons = document.getElementById('idexo').value;
			document.location.href = "teso-verexogena1001.php?idexo=" + _cons;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
				case "2":
					document.getElementById('btguardar').value = "";
					document.getElementById('btexcell').value = "1";
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function excell() {
			if (document.getElementById('vigencias').value != '') {
				document.form2.action = "teso-exogena1001excel.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}
		}

		function actgenerar() {
			var validacion01 = document.getElementById('concepto').value
			if (document.form2.fecha.value != '' && validacion01.trim() != '' && document.getElementById('vigencias').value != '') {
				document.getElementById('btgenerar').value = "hidden";
				document.getElementById('btguardar').value = "1";
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para generar el reporte');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}
	</script>
	<?php
	if ($_POST['btexcell'] == "") {
		$mtrexcell = "<a class='mgbt1'><img src='imagenes/excelb.png' ></a>";
	} else {
		$mtrexcell = "<a class='mgbt' onClick='excell();'><img src='imagenes/excel.png' title='Exogena 1001'></a>";
	}
	if ($_POST['btguardar'] == "1") {
		$mtrguardar = "<a onClick='guardar()' class='mgbt'><img src='imagenes/guarda.png' title='Guardar' style='width:24px;height:24px;'/></a>";
	} else {
		$mtrguardar = "<a class='mgbt1'><img src='imagenes/guardad.png' style='width:24px;height:24px;'/></a>";
	}
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-exogena1001.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<?php echo $mtrguardar; ?>
			<button type="button" onclick="location.href='teso-buscaexogena1001.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('info-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='<?php echo "archivos/" . $_SESSION['usuario'] . "-reporteegresosexogena.csv"; ?>'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<?php echo $mtrexcell; ?>
			<button type="button" onClick="location.href='teso-formatoexogena.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="teso-exogena1001.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['btgenerar'] = "visible";
			$_POST['btexcell'] = "";
			$_POST['btguardar'] = "";
		}
		$sqlr = "select max(id_exo) from exogena_cab";
		$resp = mysqli_query($linkbd, $sqlr);
		$row = ($resp ? mysqli_fetch_row($resp) : null);
		$_POST['idexo'] = $row[0] + 1;
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vigencia = $vigusu;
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
				<td class="titulos" colspan="9">:. Formato Exogena 1001</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='info-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm;">No Exogena:</td>
				<td style="width:8%"><input type="text" id="idexo" name="idexo" value="<?php echo $_POST['idexo'] ?>" style="width:100%" readonly></td>
				<td class="saludo1" style="width:2cm;">Fecha:</td>
				<td style="width:10%"><input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onchange="" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;">&nbsp;<a onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px; cursor:pointer"></a></td>
				<td class="saludo1" style="width:2cm;">Concepto:</td>
				<td style="width:30%"><input type="text" name="concepto" id="concepto" value="<?php echo $_POST['concepto'] ?>" style="width:100%" /></td>
				<td class="saludo1" style="width:3.5cm;">Vigencia Exogena:</td>
				<td style="width:7%">
					<select name="vigencias" id="vigencias" style="width:100%;">
						<option value="">Sel..</option>
						<?php
						$sqlr = "SELECT anio FROM admbloqueoanio WHERE bloqueado='N'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							if ($row[0] == $_POST['vigencias']) {
								echo "<option value='$row[0]' SELECTED>$row[0]</option>";
							} else {
								echo "<option value='$row[0]'>$row[0]</option>";
							}
						}

						?>
					</select>
				</td>
				<td> &nbsp;
					<input type="button" name="generar" value="Generar" onClick="actgenerar()" style="visibility:<?php echo $_POST['btgenerar']; ?>" />
					<input type="hidden" name="oculto" id="oculto" value="1">
					<input type="hidden" name="btgenerar" id="btgenerar" value="<?php echo $_POST['btgenerar']; ?>" />
					<input type="hidden" name="btexcell" id="btexcell" value="<?php echo $_POST['btexcell']; ?>" />
					<input type="hidden" name="btguardar" id="btguardar" value="<?php echo $_POST['btguardar']; ?>" />
				</td>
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
			if ($_POST['oculto']) {
				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha2'],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$crit1 = " ";
				$crit2 = " ";
				if ($_POST['tercero'] != "") {
					$crit3 = "AND tesoegresos.tercero LIKE '%$_POST[tercero]%' ";
					$crit4 = "AND tesoegresosnomina.tercero LIKE '%$_POST[tercero]%' ";
					$crit5 = "AND tesopagoterceros.tercero LIKE '%$_POST[tercero]%' ";
					$crit6 = "AND tesopagotercerosvigant.tercero LIKE '%$_POST[tercero]%' ";
				}
				if ($_POST['numero'] != "") {
					$crit1 = "AND tesoegresos.id_egreso LIKE '%$_POST[numero]%' ";
					$crit7 = "AND tesoegresosnomina.id_egreso LIKE '%$_POST[numero]%' ";
					$crit8 = "AND tesopagoterceros.id_PAGO LIKE '%$_POST[numero]%' ";
					$crit9 = "AND tesopagotercerosvigant.id_PAGO LIKE '%$_POST[numero]%' ";
				}
				if ($_POST['nombre'] != "") {
					$crit2 = "AND tesoegresos.concepto LIKE '%$_POST[nombre]%'  ";
					$crit10 = "AND tesoegresosnomina.concepto LIKE '%$_POST[nombre]%'  ";
					$crit11 = "AND tesopagoterceros.concepto LIKE '%$_POST[nombre]%'  ";
					$crit12 = "AND tesopagotercerosvigant.concepto LIKE '%$_POST[nombre]%'  ";
				}
				//sacar el consecutivo
				//$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
				$query = "SELECT conta_pago FROM tesoparametros";
				$resultado = mysqli_query($linkbd, $query);
				$arreglo = ($resultado ? mysqli_fetch_row($resultado) : null);
				$opcion = $arreglo[0];
				if ($opcion == '1') {
					$sqlr = "SELECT * FROM tesoordenpago WHERE tesoordenpago.id_orden>-1 $crit1 $crit2 $crit3 AND YEAR(tesoordenpago.fecha) = '$_POST[vigencias]' AND tesoordenpago.estado!='R' AND tesoordenpago.estado!='N' ORDER BY tesoordenpago.id_orden DESC";
				} else {
					$sqlr = "SELECT * FROM tesoegresos WHERE tesoegresos.id_egreso>-1 $crit1 $crit2 $crit3 AND YEAR(tesoegresos.fecha) = '$_POST[vigencias]' AND estado='S' ORDER BY tesoegresos.id_egreso DESC";
				}
				//$sqlr2="SELECT * FROM tesoegresosnomina,tesoegresosnomina_det WHERE tesoegresosnomina.id_egreso=tesoegresosnomina_det.id_egreso and tesoegresosnomina.id_egreso>-1 $crit4 $crit7 $crit10  AND YEAR(tesoegresosnomina.fecha) = '$_POST[vigencias]' and tesoegresosnomina.estado='S' and tesoegresosnomina_det.tipo NOT IN ('01','02','03', '04', '05', '06', '07', '08', '09', '10', '11', '12','13','14','15','16','17','18','19','20', 'DS') group by tesoegresosnomina.id_egreso order by tesoegresosnomina.id_egreso DESC";

				//$sqlr3="SELECT * FROM tesopagoterceros WHERE tesopagoterceros.id_PAGO>-1 $crit5 $crit8 $crit11 AND YEAR(tesopagoterceros.fecha)='$_POST[vigencias]' and estado='S' order by tesopagoterceros.id_PAGO DESC";

				$sqlr4 = "select *from tesopagotercerosvigant where tesopagotercerosvigant.id_PAGO>-1 $crit6 $crit9 $crit12 AND YEAR(tesopagotercerosvigant.fecha)='$_POST[vigencias]' AND and estado='S' order by tesopagotercerosvigant.id_PAGO DESC";
				//echo "<div><div>sqlr:".$sqlr."</div></div>"; //sistem@s2014
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = ($resp ? mysqli_num_rows($resp) : 0);
				//$resp2 = mysql_query($sqlr2,$linkbd);
				//$ntr2 = mysql_num_rows($resp2);
				//$resp3 = mysql_query($sqlr3,$linkbd);
				//$ntr3 = mysql_num_rows($resp3);
				$resp4 = mysqli_query($linkbd, $sqlr4);
				$ntr4 = ($resp4 ? mysqli_num_rows($resp4) : 0);
				$con = 0;
				$namearch = "archivos/" . $_SESSION['usuario'] . "-reporteegresosexogena.csv";
				$namearch2 = "archivos/fmt1001_" . $_POST['vigencias'] . ".csv";
				$Descriptor1 = fopen($namearch, "w+");
				$Descriptor2 = fopen($namearch2, "w+");
				fputs($Descriptor1, "CONCEPTO;TIPODOC;Doc Tercero;DV;FECHA;CHEQUE;VALOR;RETENCION EN LA FUENTE;RETE IVA;VALOR PAGO;CONCEPTO;ESTADO\r\n");
				//fputs($Descriptor2,"CONCEPTO;TIPODOC;Doc Tercero;DV;FECHA;CHEQUE;VALOR;VALOR PAGO;CONCEPTO;ESTADO\r\n");
				fputs($Descriptor2, "Concepto;Tipo de documento;N�mero identificaci�n del informado;DV;Primer apellido del informado;Segundo apellido del informado;Primer nombre del informado;Otros nombres del informado;Raz�n social informado;Direcci�n;C�digo dpto;C�digo mcp;Pa�s de residencia o domicilio;Pago o abono en cuenta deducible;Pago o abono en cuenta no deducible;Iva mayor valor del costo o gasto deducible;Iva mayor valor del costo o gasto no deducible;Retenci�n en la fuente practicada en renta;Retenci�n en la fuente asumida en renta;Retenci�n en la fuente practicada IVA r�gimen com�n;Retenci�n en la fuente asumida  IVA r�gimen simplificado;Retenci�n en la fuente practicada IVA no domiciliados;Retenci�n en la fuente practicadas CREE;Retenci�n en la fuente asumidas CREE\r\n");
				echo "
					<table class='inicio' align='center' >
						<tr><td colspan='11' class='titulos'>.: Resultados Busqueda:</td></tr>
						<tr><td colspan='11' class='saludo3'>Pagos Encontrados: " . ($ntr + $ntr2 + $ntr3 + $ntr4) . "</td></tr>
						<tr>
							<td  class='titulos2'>CONCEPTO</td>
							<td  class='titulos2'>EGRESO</td>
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
				//echo "nr:".$nr;
				$iter = 'zebra11';
				$iter2 = 'zebra22';
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					if ($opcion == 1) {
						$ntr = buscatercero($row[6]);
						//**busca retenciones en la fuente ***
						$sqlr = "select sum(valor) from tesoordenpago_retenciones,tesoretenciones, tesoretenciones_det where tesoretenciones_det.destino='N' and iva<>1 and tesoordenpago_retenciones.id_orden=$row[0] and tesoordenpago_retenciones.id_retencion=tesoretenciones.id and tesoretenciones.codigo=tesoretenciones_det.codigo";
						$respret = mysqli_query($linkbd, $sqlr);
						$rowret = ($respret ? mysqli_fetch_row($respret) : null);
						$valret = 0;
						$valret += $rowret[0];
						$sqlr = "select sum(valor) from tesoordenpago_retenciones,tesoretenciones, tesoretenciones_det where tesoretenciones_det.destino='N' and iva=1 and tesoordenpago_retenciones.id_orden=$row[0] and tesoordenpago_retenciones.id_retencion=tesoretenciones.id and tesoretenciones.codigo=tesoretenciones_det.codigo";
						$respret = mysqli_query($linkbd, $sqlr);
						$rowret = ($respret ? mysqli_fetch_row($respret) : null);
						$valretiva = 0;
						$valretiva += $rowret[0];
						//***
						echo "
							<tr class='$iter'>
								<td ><input type='text' name='conexogena[]' value='' size='4' onDblClick='despliegamodal3(\"visible\",$con)'></td>
								<td ><input type='hidden' name='egresos[]' value='$row[0]'>0</td>
								<td ><input type='hidden' name='ordenes[]' value='$row[0]'>$row[0]</td>
								<td ><input type='hidden' name='terceros[]' value='$row[6]'>$row[6]</td>
								<td ><input type='hidden' name='nterceros[]' value='$ntr'>$ntr</td>
								<td ><input type='hidden' name='fechas[]' value='$row[2]'>$row[2]</td>
								<td ><input type='hidden' name='valoresb[]' value='$row[10]'>" . number_format((float) ($row[10] ?? 0), 2) . "</td>
								<td ><input type='hidden' name='valores[]' value='$valret'>" . number_format((float) ($valret ?? 0), 2) . "</td>
								<td ><input type='hidden' name='valoresiv[]' value='$valretiva'>" . number_format((float) ($valretiva ?? 0), 2) . "</td>
								<td ><input type='hidden' name='conceptos[]' value='EGRESOS $row[7]'>" . strtoupper("CXP " . $row[7]) . "</td>
								<td ><input type='hidden' name='estados[]' value='EG'>" . strtoupper($row[13]) . "</td>
							</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						fputs($Descriptor1, "0;" . $row[0] . ";" . $row[6] . ";" . $ntr . ";" . $row[3] . ";" . $row[10] . ";" . number_format((float) ($row[5] ?? 0), 2, ".", "") . ";" . $valret . ";" . $valretiva . ";" . number_format((float) ($row[7] ?? 0), 2, ".", "") . ";" . strtoupper("EGRESO " . $row[8]) . ";" . strtoupper($row[13]) . "\r\n");
					} else {

						$ntr = buscatercero($row[11]);
						//**busca retenciones en la fuente ***
						$sqlr = "select sum(valor) from tesoordenpago_retenciones,tesoretenciones, tesoretenciones_det where tesoretenciones_det.destino='N' and iva<>1 and tesoordenpago_retenciones.id_orden=$row[2] and tesoordenpago_retenciones.id_retencion=tesoretenciones.id and tesoretenciones.codigo=tesoretenciones_det.codigo";
						$respret = mysqli_query($linkbd, $sqlr);
						$rowret = ($respret ? mysqli_fetch_row($respret) : null);
						$valret = 0;
						$valret += $rowret[0];
						$sqlr = "select sum(valor) from tesoordenpago_retenciones,tesoretenciones, tesoretenciones_det where tesoretenciones_det.destino='N' and iva=1 and tesoordenpago_retenciones.id_orden=$row[2] and tesoordenpago_retenciones.id_retencion=tesoretenciones.id and tesoretenciones.codigo=tesoretenciones_det.codigo";
						$respret = mysqli_query($linkbd, $sqlr);
						$rowret = ($respret ? mysqli_fetch_row($respret) : null);
						$valretiva = 0;
						$valretiva += $rowret[0];
						//***
						echo "
							<tr class='$iter'>
								<td ><input type='text' name='conexogena[]' value='' size='4' onDblClick='despliegamodal3(\"visible\",$con)'></td>
								<td ><input type='hidden' name='egresos[]' value='$row[0]'>$row[0]</td>
								<td ><input type='hidden' name='ordenes[]' value='$row[2]'>$row[2]</td>
								<td ><input type='hidden' name='terceros[]' value='$row[11]'>$row[11]</td>
								<td ><input type='hidden' name='nterceros[]' value='$ntr'>$ntr</td>
								<td ><input type='hidden' name='fechas[]' value='$row[3]'>$row[3]</td>
								<td ><input type='hidden' name='valoresb[]' value='$row[5]'>" . number_format((float) ($row[5] ?? 0), 2) . "</td>
								<td ><input type='hidden' name='valores[]' value='$valret'>" . number_format((float) ($valret ?? 0), 2) . "</td>
								<td ><input type='hidden' name='valoresiv[]' value='$valretiva'>" . number_format((float) ($valretiva ?? 0), 2) . "</td>
								<td ><input type='hidden' name='conceptos[]' value='EGRESOS $row[8]'>" . strtoupper("EGRESOS " . $row[8]) . "</td>
								<td ><input type='hidden' name='estados[]' value='EG'>" . strtoupper($row[13]) . "</td>
							</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						fputs($Descriptor1, $row[0] . ";" . $row[2] . ";" . $row[11] . ";" . $ntr . ";" . $row[3] . ";" . $row[10] . ";" . number_format((float) ($row[5] ?? 0), 2, ".", "") . ";" . $valret . ";" . $valretiva . ";" . number_format((float) ($row[7] ?? 0), 2, ".", "") . ";" . strtoupper("EGRESO " . $row[8]) . ";" . strtoupper($row[13]) . "\r\n");
					}
				}
				/* while ($row2 =mysql_fetch_row($resp2))
 					{
						$valorExogena = '';
						$sqlrCod = "SELECT C.codigo FROM contcodigosinternos AS C, contcodigosinternos_det AS CT WHERE CT.codigo='$row2[18]' AND CT.idnum = C.idnum ";
						$respCod = mysql_query($sqlrCod,$linkbd);
						$rowCod =mysql_fetch_row($respCod);

						$valorExogena = $rowCod[0];

						 if($row2[18]=='01' || $row2[18]=='N')
						 {
							$ntr=buscatercero($row2[11]);
							echo "
							<tr class='$iter'>
							<td ><input type='text' name='conexogena[]' value='$valorExogena' size='4' ></td>
							<td ><input type='hidden' name='egresos[]' value='$row2[0]'>$row2[0]</td>
							<td ><input type='hidden' name='ordenes[]' value='$row2[2]'>$row2[18]</td>
							<td ><input type='hidden' name='terceros[]' value='$row2[11]'>$row2[11]</td>
							<td ><input type='hidden' name='nterceros[]' value='$ntr'>$ntr</td>
							<td ><input type='hidden' name='fechas[]' value='$row2[3]'>$row2[3]</td>
							<td ><input type='hidden' name='valoresb[]' value='$row2[5]'>".number_format(calculavalordevengado($row2[0]),2)."</td>
							<td ><input type='hidden' name='valores[]' value='$row2[6]'>".number_format($row2[6],2)."</td>
							<td ><input type='hidden' name='valoresiv[]' value='$valretiva'>".number_format($valretiva,2)."</td>
							<td ><input type='hidden' name='conceptos[]' value='EGRESO NOMINA $row2[8]'>".strtoupper("EGRESO NOMINA ".$row2[8])."</td>
							<td ><input type='hidden' name='estados[]' value='EN'>".strtoupper($row2[13])."</td>
							</tr>";
							$con+=1;
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
							fputs($Descriptor1,$row2[0].";".$row2[2].";".$row2[11].";".$ntr.";".$row2[3].";".$row2[10].";".number_format(calculavalordevengado($row2[0]),2,".","").";".$row2[6].";".$valretiva.";".number_format($row2[7],2,".","").";".strtoupper("EGRESO NOMINA".$row2[8]).";".strtoupper($row2[13])."\r\n");
						 }
						 else
						 {
							$ntr=buscatercero($row2[11]);
							echo "
							  <tr class='$iter'>
							 <td ><input type='text' name='conexogena[]' value='$valorExogena' size='4' ></td>
							 <td ><input type='hidden' name='egresos[]' value='$row2[0]'>$row2[0]</td>
							 <td ><input type='hidden' name='ordenes[]' value='$row2[2]'>$row2[18]</td>
							 <td ><input type='hidden' name='terceros[]' value='$row2[11]'>$row2[11]</td>
							 <td ><input type='hidden' name='nterceros[]' value='$ntr'>$ntr</td>
							 <td ><input type='hidden' name='fechas[]' value='$row2[3]'>$row2[3]</td>
							 <td ><input type='hidden' name='valoresb[]' value='$row2[5]'>".number_format($row2[5],2)."</td>
							 <td ><input type='hidden' name='valores[]' value='$row2[6]'>".number_format($row2[6],2)."</td>
							 <td ><input type='hidden' name='valoresiv[]' value='$valretiva'>".number_format($valretiva,2)."</td>
							 <td ><input type='hidden' name='conceptos[]' value='EGRESO NOMINA $row2[8]'>".strtoupper("EGRESO NOMINA ".$row2[8])."</td>
							 <td ><input type='hidden' name='estados[]' value='EN'>".strtoupper($row2[13])."</td>
							 </tr>";
						   $con+=1;
						   $aux=$iter;
						   $iter=$iter2;
						   $iter2=$aux;
						fputs($Descriptor1,$row2[0].";".$row2[2].";".$row2[11].";".$ntr.";".$row2[3].";".$row2[10].";".number_format($row2[5],2,".","").";".$row2[6].";".$valretiva.";".number_format($row2[7],2,".","").";".strtoupper("EGRESO NOMINA".$row2[8]).";".strtoupper($row2[13])."\r\n");
						 }
					} */
				/*while ($row3 =mysql_fetch_row($resp3))
					{
	 					$ntr=buscatercero($row3[1]);
	 					echo "
						<tr class='$iter'>
							<td ><input type='text' name='conexogena[]' value='' size='4'></td>
							<td ><input type='hidden' name='egresos[]' value='$row3[0]'>$row3[0]</td>
							<td ><input type='hidden' name='ordenes[]' value='$row3[0]'>$row3[0]</td>
							<td ><input type='hidden' name='terceros[]' value='$row3[1]'>$row3[1]</td>
							<td ><input type='hidden' name='nterceros[]' value='$ntr'>$ntr</td>
							<td ><input type='hidden' name='fechas[]' value='$row3[10]'>$row3[10]</td>
							<td ><input type='hidden' name='valoresb[]' value='$row3[5]'>".number_format($row3[5],2)."</td>
							<td ><input type='hidden' name='valores[]' value='0'>".number_format(0,2)."</td>
							<td ><input type='hidden' name='valoresiv[]' value='$valretiva'>".number_format($valretiva,2)."</td>
							<td ><input type='hidden' name='conceptos[]' value='PAGO TERCEROS $row3[7]'>".strtoupper("PAGO TERCEROS".$row3[7])."</td>
							<td ><input type='hidden' name='estados[]' value='PT'>".strtoupper($row3[9])."</td>
						</tr>";
	 					$con+=1;
						$aux=$iter;
						$iter=$iter2;
						$iter2=$aux;
  						fputs($Descriptor1,$row3[0].";".$row3[0].";".$row3[1].";".$ntr.";".$row3[10].";".$row3[3].";".number_format($row[5],2,".","").";".$valret.";".$valretiva.";".number_format($row3[5],2,".","").";".strtoupper("PAGO TERCEROS".$row3[7]).";".strtoupper($row3[9])."\r\n");
					}*/
				$valreteiva = 0;
				while ($row4 = ($resp4 ? mysqli_fetch_row($resp4) : null)) {
					$ntr = buscatercero($row4[1]);
					echo "
						<tr class='$iter'>
							<td ><input type='text' name='conexogena[]' value='' size='4' onDblClick='despliegamodal3(\"visible\",$con)'></td>
							<td ><input type='hidden' name='egresos[]' value='$row4[0]'>$row4[0]</td>
							<td ><input type='hidden' name='ordenes[]' value='$row4[0]'>$row4[0]</td>
							<td ><input type='hidden' name='terceros[]' value='$row4[1]'>$row4[1]</td>
							<td ><input type='hidden' name='nterceros[]' value='$ntr'>$ntr</td>
							<td ><input type='hidden' name='fechas[]' value='$row4[10]'>$row4[10]</td>
							<td ><input type='hidden' name='valoresb[]' value='$row4[5]'>" . number_format((float) ($row4[5] ?? 0), 2) . "</td>
							<td ><input type='hidden' name='valores[]' value='0'>" . number_format(0, 2) . "</td>
							<td ><input type='hidden' name='valoresiv[]' value='$valretiva'>" . number_format((float) ($valretiva ?? 0), 2) . "</td>
							<td ><input type='hidden' name='conceptos[]' value='PAGO VIG ANTERIOR $row4[7]'>" . strtoupper("PAGO VIG ANTERIOR" . $row4[7]) . "</td>
							<td ><input type='hidden' name='estados[]' value='PV'>" . strtoupper($row4[9]) . "</td>
						</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					fputs($Descriptor1, $row4[0] . ";" . $row4[0] . ";" . $row4[1] . ";" . $ntr . ";" . $row4[10] . ";" . $row4[3] . ";" . number_format((float) ($row4[5] ?? 0), 2, ".", "") . ";" . $valret . ";" . $valretiva . ";" . number_format((float) ($row4[5] ?? 0), 2, ".", "") . ";" . strtoupper("PAGO VIG ANTERIOR" . $row4[7]) . ";" . strtoupper($row4[9]) . "\r\n");
				}
				fclose($Descriptor1);
				echo "</table>";
			}
			if (\App\LegacyNumber::of($_POST['oculto']) == 2 || \App\LegacyNumber::of($_POST['oculto']) == 3) {
				//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$idtabla = selconsecutivo('exogena_cab', 'id_exo');
				$sqlr = "insert into exogena_cab (id_exo,fecha,vigencia,descripcion,estado) values ('$idtabla','$fechaf','$_POST[vigencias]', '$_POST[concepto]','S')";
				if (mysqli_query($linkbd, $sqlr)) {
					//$id=mysql_insert_id($linkbd);
					$id = $idtabla;
					echo "<script>despliegamodalm('visible','1','Se ha almacenado La Exogena con Exito');</script>";
					$conta = count((array) $_POST['conexogena']);
					for ($x = 0; $x < $conta; $x++) {
						$sqlr = "insert into exogena_det (id_exo, concepto, id_egre, id_cxp, fecha, tercero, detalle, valor, retefte,reteiva, tipoegre) values ($id,'" . $_POST['conexogena'][$x] . "','" . $_POST['egresos'][$x] . "','" . $_POST['ordenes'][$x] . "','" . $_POST['fechas'][$x] . "','" . $_POST['terceros'][$x] . "','" . $_POST['conceptos'][$x] . "','" . $_POST['valoresb'][$x] . "','" . $_POST['valores'][$x] . "','" . $_POST['valoresiv'][$x] . "','" . $_POST['estados'][$x] . "')";
						mysqli_query($linkbd, $sqlr);
						//  echo "<br>".$sqlr;
					}
					if (\App\LegacyNumber::of($_POST['oculto']) == 3) {
						// $sqlr="select distinct * from exogena_det where id_exo=$id group by concepto,tercero order by concepto,tercero";
						$sqlr = "select distinct concepto,tercero,sum(valor),sum(retefte),sum(reteiva) from exogena_det where id_exo=$_POST[idexo] group by concepto,tercero order by concepto,tercero";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
							$sqlrt = "select *from terceros where cedulanit=$row[1]";
							$rest = mysqli_query($linkbd, $sqlrt);
							$rowt = ($rest ? mysqli_fetch_row($rest) : null);
							fputs($Descriptor2, $row[0] . ";" . $rowt[11] . ";" . $rowt[12] . ";" . $rowt[13] . ";" . $rowt[3] . ";" . $rowt[4] . ";" . $rowt[1] . ";" . $rowt[2] . ";" . $rowt[5] . ";" . $rowt[6] . ";" . $rowt[14] . ";" . $rowt[15] . ";169;0;" . $row[2] . ";0;0;" . $row[3] . ";0;" . $row[4] . ";0;0;0;0\r\n");
							//fputs($Descriptor2,$row[1].";".$rowt[11].";".$rowt[12].";".$rowt[13].";".$rowt[3].";".$rowt[4].";".$rowt[1].";".$rowt[2].";".$rowt[5]."; ".$rowt[6].";".$rowt[14]."; ".$rowt[15].";169;0;".$row[7].";0;0;".$row[8].";0;".$row[9].";0;0;0;0\r\n");
							//***Concepto	Tipo de documento	N�mero identificaci�n del informado	DV	Primer apellido del informado	Segundo apellido del informado	Primer nombre del informado	Otros nombres del informado	Raz�n social informado	Direcci�n	C�digo dpto.	C�digo mcp	Pa�s de residencia o domicilio	Pago o abono en cuenta deducible	 Pago o abono en cuenta no deducible 	 Iva mayor valor del costo o gasto deducible 	 Iva mayor valor del costo o gasto no deducible 	 Retenci�n en la fuente practicada en renta 	 Retenci�n en la fuente asumida en renta 	 Retenci�n en la fuente practicada IVA r�gimen com�n 	 Retenci�n en la fuente asumida  IVA r�gimen simplificado 	 Retenci�n en la fuente practicada IVA no domiciliados 	" Retenci�n en la fuente practicadas CREE "	" Retenci�n en la fuente asumidas CREE "
						}
					}
				} else {
					echo "<script>despliegamodalm('visible','2','Ya Se ha almacenado un documento con ese consecutivo');</script>";
				}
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