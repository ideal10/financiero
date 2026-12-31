<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require 'funcionesnomima.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<title>IDEAL 10 - Gestion humana</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('docum').focus();
						document.getElementById('docum').select();
						break;
				}
				document.getElementById('valfocus').value = '0';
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
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function despliegamodal2(_valor, _pag) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else if (_pag == "1") {
				document.getElementById('ventana2').src = "cargafuncionarios-ventana03.php?objeto=tercero&vcodfun=idusuario";
			}
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.elimina.value = variable;
					vvend = document.getElementById('elimina');
					vvend.value = variable;
					document.form2.sw.value = document.getElementById('tipomov').value;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}

		function validar() {
			document.form2.oculto.value = 2;
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			} else {
				document.form2.ntercero.value = "";
			}
		}

		function pdf2() {
			document.form2.action = "hum-desprendibleglobalpdf.php";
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'hum']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'hum']); ?>
	<div id="cargando" style="position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<span id="todastablas2"></span>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
		<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span class="group-hover:text-white">Agenda</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
			</svg>
		</button>
		<button type="button" onclick="mypop=window.open('hum-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Nueva ventana</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
			</svg>
		</button>
		<button type="button" onclick="pdf2()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
			<span>Exportar PDF</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. -->
				<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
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
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$vact = $vigusu;
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td colspan="10" class="titulos">Detalle desprendible de nomina</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.2cm;">Fecha inicial:</td>
				<td style="width:9%;"><input type="text" name="fecha" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly class="colordobleclik" autocomplete="off" onChange="" onDblClick="displayCalendarFor('fc_1198971545');" onchange='' /></td>

				<td class="saludo1" style="width:2.2cm;">Fecha final:</td>
				<td style="width:9%;"><input type="text" name="fecha2" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fecha2'] ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly onKeyPress="javascript:return solonumeros(event)" class="colordobleclik" autocomplete="off" onChange="" onDblClick="displayCalendarFor('fc_1198971546');" onchange='' /></td>

				<td class="saludo1" style='width:5%'>Tercero:</td>
				<td style="width:10%"><input type="text" name="tercero" id="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" class="colordobleclik" onDblClick="despliegamodal2('visible','1');" onKeyPress="javascript:return solonumeros(event)" autocomplete="off" /></td>
				<input type="hidden" value="0" name="bt" />
				<td style='width:30%'><input type="text" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" readonly style='width:95%' /></td>
				<input type="hidden" name="idusuario" id="idusuario" value="<?php echo $_POST['idusuario'] ?>" />

				<td style="padding-bottom:0px"><em class="botonflechaverde" onClick="validar()">Buscar</em></td>
			</tr>
			<input type="hidden" name="oculto" id="oculto" value="1" />
		</table>
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			//***** busca tercero
			if ($_POST['bt'] == '1') {
				$nresul = buscatercero($_POST['tercero']);
				if ($nresul != '') {
					$_POST['ntercero'] = $nresul;
					echo "
							<script>
								document.getElementById('retencion').focus();
								document.getElementById('retencion').select();
							</script>";
				} else {
					$_POST['ntercero'] = "";
					echo
					"<script>
								alert('Tercero incorrecto o no existe');
								
							</script>";
				}
			}
			if ($_POST['oculto'] == 2 && ($_POST['tercero'] != '')) {
				echo "<table class='inicio'>
						<tr><td colspan='12' class='titulos'>Nominas liquidadas</td></tr>
						<tr>
							<td class='titulos2'>No N&oacute;mina</td>
							<td class='titulos2'>Mes</td>
							<td class='titulos2'>Vigencia</td>
							<td class='titulos2'>Empleado</td>
							<td class='titulos2'>D&iacute;as lab</td>
							<td class='titulos2'>Devengado</td>
							<td class='titulos2'>Aux alimentaci&oacute;n</td>
							<td class='titulos2'>Aux transporte</td>
							<td class='titulos2'>Salud funcionario</td>
							<td class='titulos2'>Pension funcionario</td>
							<td class='titulos2'>Total deducciones</td>
							<td class='titulos2' style='text-align:right;'>Total Pago</td>
						</tr>";
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
				$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
				$sqlr = "SELECT hm.id_nom,hm.mes,hm.vigencia,SUM(ht.netopagar),ht.diaslab,SUM(ht.devendias),ht.auxalim,ht.auxtran, SUM(ht.totaldeduc),ht.salbas,SUM(ht.salud),SUM(ht.pension),SUM(ht.fondosolid),ht.retefte 
						FROM humnomina AS hm, humnomina_det AS ht 
						WHERE hm.id_nom=ht.id_nom AND hm.fecha BETWEEN CAST('$fechai' AS DATE) AND CAST('$fechaf' AS DATE) AND ht.cedulanit = '" . $_POST['tercero'] . "' AND hm.estado = 'P' AND hm.cc = '00' GROUP BY ht.idfuncionario, ht.id_nom ORDER BY hm.id_nom DESC";
				$resp = mysqli_query($linkbd, $sqlr);
				$co = "saludo1a";
				$co2 = "saludo2";
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					$auxalimen = $salabasico = 0;
					$vmes = mesletras($row[1]);

					if ($row[6] > 0) {
						$auxalimen = $row[6];
						$salabasico = $row[5];
					} else {
						$sqlax = "SELECT netopagar FROM humnomina_det WHERE id_nom='$row[0]' AND cedulanit = '" . $_POST['tercero'] . "' AND tipopago='07'";
						$resax = mysqli_query($linkbd, $sqlax);
						while ($rowax = $resax instanceof \mysqli_result ? mysqli_fetch_row($resax) : null) {
							$auxalimen = $rowax[0];
							$salabasico = $row[5] - $rowax[0];
						}
					}
					echo "
							<input type='hidden' name='pdfidnom[]' value='$row[0]'/>
							<input type='hidden' name='pdfmes[]' value='$row[1]'/>
							<input type='hidden' name='pdfvigen[]' value='$row[2]'/>
							<input type='hidden' name='pdftotalpago[]' value='$row[3]'/>
							<input type='hidden' name='pdfdiaslab[]' value='$row[4]'/>
							<input type='hidden' name='pdfdeveng[]' value='$salabasico'/>
							<input type='hidden' name='pdfauxali[]' value='$row[6]'/>
							<input type='hidden' name='pdfauxtran[]' value='$row[7]'/>
							<input type='hidden' name='pddeducci[]' value='$row[8]'/>
							<input type='hidden' name='pdfsalbasico[]' value='$row[9]'/>
							<input type='hidden' name='pdfsalud[]' value='$row[10]'/>
							<input type='hidden' name='pdfpension[]' value='$row[11]'/>
							<input type='hidden' name='pdffondos[]' value='$row[12]'/>
							<input type='hidden' name='pdfrete[]' value='$row[13]'/>
							<tr class='$co' style='text-transform:uppercase'>
								<td>$row[0]</td>
								<td>$vmes</td>
								<td>$row[2]</td>
								<td>" . $_POST['ntercero'] . "</rd>
								<td>$row[4]</td>
								<td style='text-align:right;'>" . number_format((float) ($salabasico ?? 0), 2, ",", ".") . "</td>
								<td style='text-align:right;'>" . number_format((float) ($auxalimen ?? 0), 2, ",", ".") . "</td>
								<td style='text-align:right;'>" . number_format((float) ($row[7] ?? 0), 2, ",", ".") . "</td>
								<td style='text-align:right;'>" . number_format((float) ($row[10] ?? 0), 2, ",", ".") . "</td>
								<td style='text-align:right;'>" . number_format((float) ($row[11] ?? 0), 2, ",", ".") . "</td>
								<td style='text-align:right;'>" . number_format((float) ($row[8] ?? 0), 2, ",", ".") . "</td>
								<td style='text-align:right;'>" . number_format((float) ($row[3] ?? 0), 2, ",", ".") . "</td>
							</tr>";
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				echo "</table>";
			}
			?>
		</div>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>