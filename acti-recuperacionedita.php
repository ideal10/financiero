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
	<title>IDEAL 10 SAS - Activos fijos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="JQuery/jquery-2.1.4.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		function despliegamodal2(_valor, _pag, cod01, cod02) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else if (_pag == "1") {
				document.getElementById('ventana2').src = "inve-greservas-articulos.php";
			} else if (_pag == "2") {
				var nompag = "tercerosalm-ventana01.php?objeto=" + cod01 + "&nobjeto=" + cod02;
				document.getElementById('ventana2').src = nompag;
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('articulo').focus();
						document.getElementById('articulo').select();
						break;
					case "2":
						document.getElementById('cuenta').focus();
						document.getElementById('cuenta').select();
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
				}
			}
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.getElementById('tipoelimina').value = "1";
					document.form2.submit();
					break;
				case "3":
					document.getElementById('tipoelimina').value = "2";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			var codig = document.form2.codigo.value;
			document.location.href = "acti-recuperacionedita.php?codi=" + codig;
		}

		function buscater(tipo) {
			switch (tipo) {
				case '01':
					if (document.form2.tercero.value != "") {
						document.form2.bt.value = '1';
						document.form2.submit();
					}
					break;
				case '02':
					if (document.form2.tercerop.value != "") {
						document.form2.bt.value = '2';
						document.form2.submit();
					}
					break;
			}
		}

		function guardar() {
			if (document.form2.estadogn.value == "A") {
				valg01 = document.form2.codigo.value;
				valg02 = document.form2.fecha.value;
				valg03 = document.form2.ntercero.value;
				valg04 = document.form2.valort.value;
				valg05 = document.form2.ciudad.value;
				valg06 = document.form2.lugarfi.value;
				valg07 = document.form2.motivo.value;
				if (valg01 != '' && valg02 != '' && valg03 != '' && valg04 != '' && valg05 != '' && valg06 != '' && valg07 != '') {
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				} else {
					despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				}
			} else {
				despliegamodalm('visible', '2', 'Este Acto Administrativo ya tiene un proceso o fue anulada; así que no se puede editar');
			}
		}

		function agregardetalle(tipo) {
			switch (tipo) {
				case '01':
					val01 = document.getElementById('tercerop').value;
					val02 = document.getElementById('ntercerop').value;
					val03 = document.getElementById('cargop').value;
					if (val01 != "" && val02 != "" && val03 != "") {
						document.form2.agregadet.value = '01';
						document.form2.submit();
					} else {
						despliegamodalm('visible', '2', 'Falta información para poder Agregar Participante');
					}
					break;
				case '02':
					val01 = document.getElementById('descripcion').value;
					val02 = document.getElementById('unimedida').value;
					val03 = document.getElementById('cantidad').value;
					val04 = document.getElementById('valor').value;
					val05 = document.getElementById('estado').value;
					if (val01 != "" && val02 != "" && val03 != "" && val04 != "" && val05 != "") {
						document.form2.agregadet.value = '02';
						document.form2.submit();
					} else {
						despliegamodalm('visible', '2', 'Falta información para poder Agregar Activo');
					}
					break;
			}
		}

		function eliminar(posi, tipo) {
			document.form2.elimina.value = posi;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '2');
		}

		function validar(_opc) {
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "acti-recuperacionpdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
		jQuery(function($) {
			$('#nreservav').autoNumeric('init', {
				mDec: '0'
			});
		});
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='acti-recuperacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='acti-recuperacionbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("acti"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='acti-recuperacionbuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="acti-recuperacionedita.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php
		if ($_POST['oculto'] == "" && $_GET['codi'] != "") {
			$sqlr = "SELECT * FROM actiactorecuperacion WHERE id='$_GET[codi]'";
			$resp = mysql_query($sqlr, $linkbd);
			$row = mysql_fetch_row($resp);
			$_POST['codigo'] = $_GET['codi'];
			$_POST['fecha'] = date('d/m/Y', strtotime($row[1]));
			$_POST['tercero'] = $row[2];
			$_POST['ntercero'] = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[3]);
			$_POST['valort'] = $row[4];
			$_POST['ciudad'] = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[5]);
			$_POST['lugarfi'] = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[6]);
			$_POST['motivo'] = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[7]);
			$_POST['otdetalles'] = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[8]);
			$_POST['estadogn'] = $row[9];
			$sqlr = "SELECT id,documento,nombre,cargo FROM actiactorecuperacionpartici WHERE idacto='$_GET[codi]' AND estado='S'";
			$resp = mysql_query($sqlr, $linkbd);
			while ($row = mysql_fetch_row($resp)) {
				$_POST['agcodigo'][] = $row[0];
				$_POST['agtercerop'][] = $row[1];
				$_POST['agntercerop'][] = $row[2];
				$_POST['agcargop'][] = $row[3];
			}
			$sqlr = "SELECT id,descripcion,unumedida,cantidad,valor,estadou FROM actiactorecuperacionarticu WHERE idacto='$_GET[codi]' AND estado='S'";
			$resp = mysql_query($sqlr, $linkbd);
			while ($row = mysql_fetch_row($resp)) {
				$_POST['agcodigoart'][] = $row[0];
				$_POST['agdescripcion'][] = $row[1];
				$_POST['agunimedida'][] = $row[2];
				$_POST['agcantidad'][] = $row[3];
				$_POST['agvalor'][] = $row[4];
				$_POST['agestado'][] = $row[5];
			}
			$_POST['partielimina'] = "";
			$_POST['articelimina'] = "";
			$_POST['tabgroup1'] = 1;
		}
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		if ($_POST['bt'] == '2') {
			$nresul = buscatercero($_POST['tercerop']);
			if ($nresul != '') {
				$_POST['ntercerop'] = $nresul;
			} else {
				$_POST['ntercerop'] = "";
			}
		}
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;
			case 2:
				$check2 = 'checked';
				break;
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="7">.: Acto Administrativo de Acuerdo de Recuperaci&oacute;n </td>
				<td class="cerrar" style="width:7%" onClick="location.href='acti-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%;">.: Consecutivo:</td>
				<td style="width:10%;"><input type="text" id="codigo" name="codigo" style="width:100%; text-align:center" value="<?php echo $_POST['codigo'] ?>" readonly /></td>
				<td class="saludo1" style="width:9%;">.: Fecha Registro:</td>
				<td style="width:13%"><input type="text" name="fecha" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width: 80%">&nbsp;<img src="imagenes/calendario04.png" title="Calendario" onClick="displayCalendarFor('fc_1198971545');" class="icobut" /></td>
				<td class="saludo1" style="width:10%;">.: Tercero:</td>
				<td style="width:12%;"><input type="text" id="tercero" name="tercero" style="width:100%; text-align:center" value="<?php echo $_POST['tercero'] ?>" onKeyUp="return tabular(event,this)" readonly /></td>
				<td><input type="text" id="ntercero" name="ntercero" style="width:100%; text-align:center" value="<?php echo $_POST['ntercero'] ?>" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">.: Valor Total:</td>
				<td><input type="text" id="valort" name="valort" style="width:100%;" value="<?php echo $_POST['valort'] ?>" /></td>
				<td class="saludo1">.: Ciudad:</td>
				<td><input type="text" id="ciudad" name="ciudad" style="width:100%;" value="<?php echo $_POST['ciudad'] ?>" /></td>
				<td class="saludo1">.: Lugar f&iacute;sico:</td>
				<td colspan="2"><input type="text" id="lugarfi" name="lugarfi" style="width:100%;" value="<?php echo $_POST['lugarfi'] ?>" /></td>
			</tr>
			<tr>
				<td class="saludo1">.: Motivo:</td>
				<td colspan="6"><input type="text" id="motivo" name="motivo" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['motivo'] ?>" /></td>
			</tr>
			<tr>
				<td class="saludo1">.: Otros Detalles:</td>
				<td colspan="6"><input type="text" id="otdetalles" name="otdetalles" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['otdetalles'] ?>" /></td>
			</tr>
		</table>
		<div class="tabscontra" style="height:54%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?> />
				<label for="tab-1">Participantes</label>
				<div class="content" style="overflow:hidden">
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td class="saludo1" style="width:10%;">.: Terceros:</td>
							<td style="width:12%;"><input type="text" id="tercerop" name="tercerop" style="width:80%; text-align:center;" value="<?php echo $_POST['tercerop'] ?>" onKeyUp="return tabular(event,this)" onBlur="buscater('02')" />&nbsp;<img src="imagenes/find02.png" onClick="despliegamodal2('visible','2','tercerop','ntercerop'); " class="icobut" title="Lista de Terceros" /></td>
							<td style="width:40%;"><input type="text" id="ntercerop" name="ntercerop" style="width:100%; text-align:center;" value="<?php echo $_POST['ntercerop'] ?>" readonly /></td>
							<td><em class="botonflecha" onClick="agregardetalle('01')">Agregar</em></td>
						</tr>
						<tr>
							<td class="saludo1">.: Cargo</td>
							<td colspan="2"><input type="text" id="cargop" name="cargop" style="width:100%;" value="<?php echo $_POST['cargop'] ?>" /></td>
						</tr>
					</table>
					<div class="subpantalla" style="height:79%; width:99.5%;overflow-x:hidden;">
						<table class='inicio' align='center' width='99%'>
							<tr>
								<td class="titulos" colspan="5">Participantes Inscritos</td>
							</tr>
							<tr>
								<td class="titulos2" style="width:5%;">N°</td>
								<td class="titulos2" style="width:10%;">Documento</td>
								<td class="titulos2" style="width:35%;">Nombre</td>
								<td class="titulos2">Cargo</td>
								<td class="titulos2" style="width:5%;">Eliminar</td>
							</tr>
							<?php
							if ($_POST['tipoelimina'] == '1') {
								$posi = $_POST['elimina'];
								if ($_POST['partielimina'] == "") {
									$_POST['partielimina'] = $_POST['agcodigo'][$posi];
								} else {
									$_POST['partielimina'] = "<->" . $_POST['agcodigo'][$posi];
								}
								unset($_POST['agcodigo'][$posi]);
								unset($_POST['agtercerop'][$posi]);
								unset($_POST['agntercerop'][$posi]);
								unset($_POST['agcargop'][$posi]);
								$_POST['agcodigo'] = is_array($_POST['agcodigo']) ? array_values($_POST['agcodigo']) : null;
								$_POST['agtercerop'] = is_array($_POST['agtercerop']) ? array_values($_POST['agtercerop']) : null;
								$_POST['agntercerop'] = is_array($_POST['agntercerop']) ? array_values($_POST['agntercerop']) : null;
								$_POST['agcargop'] = is_array($_POST['agcargop']) ? array_values($_POST['agcargop']) : null;
								$_POST['elimina'] = '';
								$_POST['tipoelimina'] = '';
							}
							if ($_POST['agregadet'] == '01') {
								$_POST['agcodigo'][] = "N";
								$_POST['agtercerop'][] = $_POST['tercerop'];
								$_POST['agntercerop'][] = $_POST['ntercerop'];
								$_POST['agcargop'][] = $_POST['cargop'];
								$_POST['agregadet'] = 0;
								echo "
										<script>
											document.getElementById('tercerop').value='';
											document.getElementById('ntercerop').value='';
											document.getElementById('cargop').value='';
										</script>";
							}
							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							$conparti = count((array) $_POST['agtercerop']);
							for ($x = 0; $x < $conparti; $x++) {
								echo "
										<input type='hidden' name='agcodigo[]' value='" . $_POST['agcodigo'][$x] . "'/>
										<input type='hidden' name='agtercerop[]' value='" . $_POST['agtercerop'][$x] . "'/>
										<input type='hidden' name='agntercerop[]' value='" . $_POST['agntercerop'][$x] . "'/>
										<input type='hidden' name='agcargop[]' value='" . $_POST['agcargop'][$x] . "'/>
										<tr class='$iter'>
											<td>" . ($x + 1) . "</td>
											<td>" . $_POST['agtercerop'][$x] . "</td>
											<td>" . $_POST['agntercerop'][$x] . "</td>
											<td >" . $_POST['agcargop'][$x] . "</td>
											<td style='text-align:center;' onclick=\"eliminar($x,'2')\"><img src='imagenes/del.png' class='icoop'></td>
										</tr>";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							?>
						</table>
					</div>
				</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?> />
				<label for="tab-2">Activos</label>
				<div class="content" style="overflow:hidden">
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td class="saludo1" style="width:8%;">.: Descripci&oacute;n:</td>
							<td style="width:30%;" colspan="3"><input type="text" id="descripcion" name="descripcion" style="width:100%;" value="<?php echo $_POST['descripcion'] ?>" /></td>
							<td class="saludo1" style="width:10%;">.: Unidad de Medida:</td>
							<td style="width:20%;"><input type="text" id="unimedida" name="unimedida" style="width:100%;" value="<?php echo $_POST['unimedida']; ?>" /></td>
							<td><em class="botonflecha" onClick="agregardetalle('02')">Agregar</em></td>
						</tr>
						<tr>
							<td class="saludo1">.: Cantidad:</td>
							<td style="width:10%;"><input type="text" id="cantidad" name="cantidad" style="width:100%;" value="<?php echo $_POST['cantidad']; ?>" onKeyPress="javascript:return solonumeros(event)" /></td>
							<td class="saludo1" style="width:7%;">.: Valor:</td>
							<td><input type="text" id="valor" name="valor" style="width:100%;" value="<?php echo $_POST['valor']; ?>" onKeyPress="javascript:return solonumeros(event)" /></td>
							<td class="saludo1">.: Estado:</td>
							<td>
								<select name="estado" id="estado" style="width:100%;">
									<option value="">Seleccione ....</option>
									<option value="N" <?php if ($_POST['estado'] == 'N') {
															echo "SELECTED";
														} ?>>NUEVO</option>
									<option value="U" <?php if ($_POST['estado'] == 'U') {
															echo "SELECTED";
														} ?>>USADO</option>
								</select>
							</td>
						</tr>
					</table>
					<div class="subpantalla" style="height:79%; width:99.5%;overflow-x:hidden;">
						<table class='inicio' align='center' width='99%'>
							<tr>
								<td class="titulos" colspan="7">Articulos Contenidos en el Acta</td>
							</tr>
							<tr>
								<td class="titulos2" style="width:5%;">N°</td>
								<td class="titulos2">Descripci&oacute;n</td>
								<td class="titulos2" style="width:15%;">Unidad de Medida</td>
								<td class="titulos2" style="width:10%;">Catidad</td>
								<td class="titulos2" style="width:10%;">Valor</td>
								<td class="titulos2" style="width:10%;">Estado</td>
								<td class="titulos2" style="width:5%;">Eliminar</td>
							</tr>
							<?php
							if ($_POST['tipoelimina'] == '2') {
								$posi = $_POST['elimina'];
								if ($_POST['articelimina'] == "") {
									$_POST['articelimina'] = $_POST['agcodigoart'][$posi];
								} else {
									$_POST['articelimina'] = "<->" . $_POST['agcodigoart'][$posi];
								}
								unset($_POST['agdescripcion'][$posi]);
								unset($_POST['agunimedida'][$posi]);
								unset($_POST['agcantidad'][$posi]);
								unset($_POST['agvalor'][$posi]);
								unset($_POST['agestado'][$posi]);
								$_POST['agdescripcion'] = is_array($_POST['agdescripcion']) ? array_values($_POST['agdescripcion']) : null;
								$_POST['agunimedida'] = is_array($_POST['agunimedida']) ? array_values($_POST['agunimedida']) : null;
								$_POST['agcantidad'] = is_array($_POST['agcantidad']) ? array_values($_POST['agcantidad']) : null;
								$_POST['agvalor'] = is_array($_POST['agvalor']) ? array_values($_POST['agvalor']) : null;
								$_POST['agestado'] = is_array($_POST['agestado']) ? array_values($_POST['agestado']) : null;
								$_POST['elimina'] = '';
								$_POST['tipoelimina'] = '';
							}
							if ($_POST['agregadet'] == '02') {
								$_POST['agcodigoart'][] = "N";
								$_POST['agdescripcion'][] = $_POST['descripcion'];
								$_POST['agunimedida'][] = $_POST['unimedida'];
								$_POST['agcantidad'][] = $_POST['cantidad'];
								$_POST['agvalor'][] = $_POST['valor'];
								$_POST['agestado'][] = $_POST['estado'];
								$_POST['agregadet'] = 0;
								echo "
										<script>
											document.getElementById('descripcion').value='';
											document.getElementById('unimedida').value='';
											document.getElementById('cantidad').value='';
											document.getElementById('valor').value='';
											document.getElementById('estado').value='';
										</script>";
							}
							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							$conparti2 = count((array) $_POST['agdescripcion']);
							for ($x = 0; $x < $conparti2; $x++) {
								echo "
										<input type='hidden' name='agcodigoart[]' value='" . $_POST['agcodigoart'][$x] . "'/>
										<input type='hidden' name='agdescripcion[]' value='" . $_POST['agdescripcion'][$x] . "'/>
										<input type='hidden' name='agunimedida[]' value='" . $_POST['agunimedida'][$x] . "'/>
										<input type='hidden' name='agcantidad[]' value='" . $_POST['agcantidad'][$x] . "'/>
										<input type='hidden' name='agvalor[]' value='" . $_POST['agvalor'][$x] . "'/>
										<input type='hidden' name='agestado[]' value='" . $_POST['agestado'][$x] . "'/>";
								if ($_POST['agestado'][$x] == 'U') {
									$mdestado = "Usado";
								} else {
									$mdestado = "Nuevo";
								}
								echo "
										<tr class='$iter'>
											<td>" . ($x + 1) . "</td>
											<td>" . $_POST['agdescripcion'][$x] . "</td>
											<td>" . $_POST['agunimedida'][$x] . "</td>
											<td>" . $_POST['agcantidad'][$x] . "</td>
											<td>" . $_POST['agvalor'][$x] . "</td>
											<td>$mdestado</td>
											<td style='text-align:center;' onclick=\"eliminar($x,'3')\"><img src='imagenes/del.png' class='icoop'></td>
										</tr>";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							?>
						</table>
					</div>
				</div>
			</div>
		</div>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="agregadet" id="agregadet" value="0" />
		<input type='hidden' name='elimina' id='elimina' value="" />
		<input type='hidden' name='tipoelimina' id='tipoelimina' value="" />
		<input type='hidden' name='partielimina' id='partielimina' value="<?php echo $_POST['partielimina']; ?>" />
		<input type='hidden' name='articelimina' id='articelimina' value="<?php echo $_POST['articelimina']; ?>" />
		<input type='hidden' name='estadogn' id='estadogn' value="<?php echo $_POST['estadogn']; ?>" />
		<input type='hidden' name='bt' id='bt' value="" />
		<?php
		if ($_POST['oculto'] == "2") {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			$sqlr = "UPDATE actiactorecuperacion SET fecha='$fechaf',docdonante='$_POST[tercero]',nomdonante='$_POST[ntercero]', valortotal='$_POST[valort]',ciudad='$_POST[ciudad]',lugarfisico='$_POST[lugarfi]',motivo='$_POST[motivo]',otrosdetalles='$_POST[otdetalles]' WHERE id='$_POST[codigo]'";
			if (!mysql_query($sqlr, $linkbd)) {
				echo "<script>despliegamodalm('visible','2','Error al almacenar');</script>";
			} else {
				$cont = 0;
				$contx = count((array) $_POST['agtercerop']);
				for ($x = 0; $x < $contx; $x++) {
					if ($_POST['agcodigo'][$x] == "N") {
						$consp = selconsecutivo('almactodonacionesentpartici', 'id');
						$sqlr = "INSERT INTO almactodonacionesentpartici (id,idacto,documento,nombre,cargo,estado) VALUES ('$consp','$_POST[codigo]','" . $_POST['agtercerop'][$x] . "','" . $_POST['agntercerop'][$x] . "','" . $_POST['agcargop'][$x] . "','S')";
						if (!mysql_query($sqlr, $linkbd)) {
							$cont = $cont + 1;
						}
					}
				}
				if ($_POST['partielimina'] != "") {
					$nuparti = explode('<->', $_POST['partielimina']);
					for ($x = 0; $x < count($nuparti); $x++) {
						echo "si";
						$sqlr = "UPDATE actiactorecuperacionpartici SET estado='N' WHERE id='$nuparti[$x]'";
						if (!mysql_query($sqlr, $linkbd)) {
							$cont2 = $cont2 + 1;
						}
					}
				}
				$cont2 = 0;
				$contx = count((array) $_POST['agdescripcion']);
				for ($x = 0; $x < $contx; $x++) {
					if ($_POST['agcodigoart'][$x] == "N") {
						$consa = selconsecutivo('actiactorecuperacionarticu', 'id');
						$sqlr = "INSERT INTO actiactorecuperacionarticu (id,idacto,descripcion,unumedida,cantidad,valor,estadou,estado) VALUES ('$consa','$_POST[codigo]','" . $_POST['agdescripcion'][$x] . "','" . $_POST['agunimedida'][$x] . "','" . $_POST['agcantidad'][$x] . "','" . $_POST['agvalor'][$x] . "','" . $_POST['agestado'][$x] . "','S')";
						if (!mysql_query($sqlr, $linkbd)) {
							$cont2 = $cont2 + 1;
						}
					}
				}
				if ($_POST['articelimina'] != "") {
					$nuarti = explode('<->', $_POST['articelimina']);
					for ($x = 0; $x < count($nuarti); $x++) {
						$sqlr = "UPDATE actiactorecuperacionarticu SET estado='N' WHERE id='$nuarti[$x]'";
						if (!mysql_query($sqlr, $linkbd)) {
							$cont2 = $cont2 + 1;
						}
					}
				}
				if ($cont != 0) {
					echo "<script>despliegamodalm('visible','2','Error al almacenar Participantes');</script>";
				} elseif ($cont2 != 0) {
					echo "<script>despliegamodalm('visible','2','Error al almacenar Articulos');</script>";
				} else {
					echo "<script>despliegamodalm('visible','1','Acta de Recuperacion N° $_POST[codigo] editada con Exito');</script>";
				}
			}
		}
		?>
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