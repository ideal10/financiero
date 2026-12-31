<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<?php require "head.php"; ?>
	<title>IDEAL 10 - Almacen</title>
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
			} else if (_pag == "3") {
				var nompag = "inve-ventana-articulos.php";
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
					document.getElementById("contadorParticipantes").value = parseInt(document.getElementById("contadorParticipantes").value) - 1;
					document.form2.submit();
					break;
				case "3":
					document.getElementById('tipoelimina').value = "2";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			var codig = document.form2.idv.value;
			document.location.href = "inve-ajusteentradaedita.php?codi=" + codig;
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
			valg01 = document.form2.codigo.value;
			valg02 = document.form2.fecha.value;
			valg03 = document.form2.ntercero.value;
			valg04 = document.form2.valort.value;
			valg05 = document.form2.ciudad.value;
			valg06 = document.form2.lugarfi.value;
			valg07 = document.form2.motivo.value;
			valg08 = parseInt(document.getElementById("contadorParticipantes").value);
			total = document.getElementById("valortotal").value;

			if (valg01 != '' && valg02 != '' && valg03 != '' && valg04 != '' && valg05 != '' && valg06 != '' && valg07 != '') {
				if (valg08 == 0) {
					despliegamodalm('visible', '2', 'Faltan registrar participantes');
				} else {
					/* if(total!=valg04){
						despliegamodalm('visible','2','El valor total no coincide con el valor total de los articulos');
					}else{ */
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
					/* } */

				}

			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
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
						document.getElementById("contadorParticipantes").value = parseInt(document.getElementById("contadorParticipantes").value) + 1;
						document.form2.submit();
					} else {
						despliegamodalm('visible', '2', 'Falta información para poder Agregar Participante');
					}
					break;
				case '02':
					val01 = document.getElementById('articulo').value;
					val02 = document.getElementById('unimedida').value;
					val03 = document.getElementById('cantidad').value;
					val04 = document.getElementById('valor').value;
					val05 = document.getElementById('estado').value;
					if (val01 != "" && val02 != "" && val03 != "" && val04 != "" && val05 != "") {
						document.form2.agregadet.value = '02';
						document.form2.submit();
					} else {
						despliegamodalm('visible', '2', 'Falta información para poder Agregar Articulo');
					}
					break;
			}
		}

		function eliminar(posi, tipo) {
			document.form2.elimina.value = posi;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', tipo);
		}

		function validar(_opc) {
			document.form2.submit();
		}
		jQuery(function($) {
			$('#nreservav').autoNumeric('init', {
				mDec: '0'
			});
		});
	</script>
	<?php titlepag(); ?>
<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.js'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='inve-ajusteentrada.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='inve-ajusteentradabuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("inve"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='inve-menuactos.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" method="post" action="inve-ajusteentrada.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php

		$_POST['contadorParticipantes'] ??= 0;
		if ($_POST['oculto'] == "") {
			$_POST['fecha'] = date("d/m/Y");
			$_POST['tabgroup1'] = 1;
			$total = 0;
		}
		if ($_POST['tipoentra'] != '-1') {
			$_POST['codigo'] = selconsecutivo1('almactoajusteent', 'consecutivo', "$_POST[tipoentra]");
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
		<input type="hidden" id="contadorParticipantes" name="contadorParticipantes" value="<?php echo $_POST['contadorParticipantes']; ?>" />
		<input type="hidden" id="contadorArticulos" name="contadorArticulos" value="0" />
		<input type="hidden" id="valortotal" name="valortotal" value="<?php echo $_POST['valortotal']; ?>" />
		<table class="inicio ancho" align="center">
			<tr>
				<td class="titulos" colspan="7" width='100%'>.: Acto Administrativo </td>
				<td class="boton02" onClick="location.href='inve-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class='saludo1' style='width:7%'>Tipo Entrada</td>
				<td style='width:7%'>
					<select name='tipoentra' id='tipoentra' onChange='validar()'>
						<option value='-1'>Seleccione ....</option>
						<?php
						$sqlr = "SELECT * FROM almtipomov WHERE requiereacto='2' AND estado='S' ORDER BY tipom, codigo";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							if ("$row[1]$row[0]" == $_POST['tipoentra']) {
								$_POST['tipoentra'] = "$row[1]$row[0]";
								$_POST['ntipoentra'] = $row[2];
								echo "<option value='$row[1]$row[0]' SELECTED>$row[1]$row[0] - $row[2]</option>";
							} else {
								echo "<option value='$row[1]$row[0]'>$row[1]$row[0] - $row[2]</option>";
							}
						}
						?>
					</select>
				</td>
				<td class="saludo1" style="width:8%;">.: Consecutivo:</td>
				<td style="width:10%;"><input type="text" id="codigo" name="codigo" style="width:100%; text-align:center" value="<?php echo $_POST['codigo'] ?>" readonly /></td>
				<td class="saludo1" style="width:9%;">.: Fecha Registro:</td>
				<td style="width:13%"><input type="text" name="fecha" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width: 80%">&nbsp;<img src="imagenes/calendario04.png" title="Calendario" onClick="displayCalendarFor('fc_1198971545');" class="icobut" /></td>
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
				<td colspan="3"><input type="text" id="motivo" name="motivo" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['motivo'] ?>" /></td>
				<td class="saludo1" style="width:10%;">.: Tercero:</td>
				<td style="width:12%;"><input type="text" id="tercero" name="tercero" style="width:80%; text-align:center" value="<?php echo $_POST['tercero'] ?>" onKeyUp="return tabular(event,this)" onBlur="buscater('01')" />&nbsp;<img src="imagenes/find02.png" onClick="despliegamodal2('visible','2','tercero','ntercero'); " class="icobut" title="Lista de Terceros" /></td>
				<td><input type="text" id="ntercero" name="ntercero" style="width:100%; text-align:center" value="<?php echo $_POST['ntercero'] ?>" readonly></td>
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
					<table class='inicio ancho' align='center' width='99%'>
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
					<div class="subpantalla" style="height:66%; width:99.5%;overflow-x:hidden;">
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
								unset($_POST['agtercerop'][$posi]);
								unset($_POST['agntercerop'][$posi]);
								unset($_POST['agcargop'][$posi]);
								$_POST['agtercerop'] = is_array($_POST['agtercerop']) ? array_values($_POST['agtercerop']) : null;
								$_POST['agntercerop'] = is_array($_POST['agntercerop']) ? array_values($_POST['agntercerop']) : null;
								$_POST['agcargop'] = is_array($_POST['agcargop']) ? array_values($_POST['agcargop']) : null;
								$_POST['elimina'] = '';
								$_POST['tipoelimina'] = '';
							}
							if ($_POST['agregadet'] == '01') {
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
				<label for="tab-2">Articulos</label>
				<div class="content" style="overflow:hidden">
					<table class='inicio ancho' align='center' width='99%'>
						<tr>
							<td class="saludo1" style="width:8%;">
								Articulo:
							</td>
							<td style="width:10%;">
								<input type="text" name="articulo" id="articulo" value="<?php echo $_POST['articulo'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="guiabuscar1('1');" style="width:70%" />&nbsp;<img class="icobut" src="imagenes/find02.png" title="Lista de Articulos" onClick="despliegamodal2('visible','3')" />
								<input type="hidden" name="unsart" id="unsart" value="<?php echo $_POST['unsart'] ?>" />
							</td>
							<td colspan="2">
								<input type="text" name="narticulo" id="narticulo" value="<?php echo $_POST['narticulo'] ?>" style="width:100%;text-transform:uppercase" readonly />
							</td>
							<td class="saludo1" style="width:10%;">.: Unidad de Medida:</td>
							<?php
							$sqlr = "SELECT unidad FROM almarticulos_det WHERE articulo='$_POST[articulo]' ORDER BY principal DESC, id_det ASC LIMIT 1";
							$resp = view($sqlr);

							?>
							<td style="width:20%;"><input type="text" id="unimedida" name="unimedida" style="width:100%;" value="<?php echo  $resp[0]['unidad']; ?>" readonly /></td>
							<td><em class="botonflecha" onClick="agregardetalle('02')">Agregar</em></td>
						</tr>
						<tr>
							<td class="saludo1">.: Cantidad:</td>
							<td style="width:10%;"><input type="text" id="cantidad" name="cantidad" style="width:100%;" value="<?php echo $_POST['cantidad']; ?>" onKeyPress="javascript:return solonumerossinpuntos(event)" /></td>
							<td class="saludo1" style="width:8%;">.: Valor Unitario:</td>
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
					<div class="subpantalla" style="height:66%; width:99.5%;overflow-x:hidden;">
						<table class='inicio' align='center' width='99%'>
							<tr>
								<td class="titulos" colspan="9">Articulos Contenidos en el Acta</td>
							</tr>
							<tr>
								<td class="titulos2" style="width:5%;">N°</td>
								<td class="titulos2" style="width:10%;">C&oacute;digo</td>
								<td class="titulos2">Descripci&oacute;n</td>
								<td class="titulos2" style="width:15%;">Unidad de Medida</td>
								<td class="titulos2" style="width:10%;">Catidad</td>
								<td class="titulos2" style="width:10%;">Valor</td>
								<td class="titulos2" style="width:10%;">Total</td>
								<td class="titulos2" style="width:10%;">Estado</td>
								<td class="titulos2" style="width:5%;">Eliminar</td>
							</tr>
							<?php
							if ($_POST['tipoelimina'] == '2') {
								$posi = $_POST['elimina'];
								unset($_POST['agcodigo'][$posi]);
								unset($_POST['agdescripcion'][$posi]);
								unset($_POST['agunimedida'][$posi]);
								unset($_POST['agcantidad'][$posi]);
								unset($_POST['agvalor'][$posi]);
								unset($_POST['agvalortotal'][$posi]);
								unset($_POST['agestado'][$posi]);
								$_POST['agcodigo'] = is_array($_POST['agcodigo']) ? array_values($_POST['agcodigo']) : null;
								$_POST['agdescripcion'] = is_array($_POST['agdescripcion']) ? array_values($_POST['agdescripcion']) : null;
								$_POST['agunimedida'] = is_array($_POST['agunimedida']) ? array_values($_POST['agunimedida']) : null;
								$_POST['agcantidad'] = is_array($_POST['agcantidad']) ? array_values($_POST['agcantidad']) : null;
								$_POST['agvalor'] = is_array($_POST['agvalor']) ? array_values($_POST['agvalor']) : null;
								$_POST['agvalortotal'] = is_array($_POST['agvalortotal']) ? array_values($_POST['agvalortotal']) : null;
								$_POST['agestado'] = is_array($_POST['agestado']) ? array_values($_POST['agestado']) : null;
								$_POST['elimina'] = '';
								$_POST['tipoelimina'] = '';
							}
							if ($_POST['agregadet'] == '02') {

								$_POST['agcodigo'][] = $_POST['articulo'];
								$_POST['agdescripcion'][] = $_POST['narticulo'];
								$_POST['agunimedida'][] = $_POST['unimedida'];
								$_POST['agcantidad'][] = $_POST['cantidad'];
								$_POST['agvalor'][] = $_POST['valor'];
								$_POST['agvalortotal'][] = $_POST['cantidad'] * $_POST['valor'];
								$_POST['agestado'][] = $_POST['estado'];
								$_POST['agregadet'] = 0;
								echo "
										<script>
											document.getElementById('articulo').value='';
											document.getElementById('narticulo').value='';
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
								$total += ($_POST['agvalortotal'][$x]);
								echo "
										<input type='hidden' name='agcodigo[]' value='" . $_POST['agcodigo'][$x] . "'/>
										<input type='hidden' name='agdescripcion[]' value='" . $_POST['agdescripcion'][$x] . "'/>
										<input type='hidden' name='agunimedida[]' value='" . $_POST['agunimedida'][$x] . "'/>
										<input type='hidden' name='agcantidad[]' value='" . $_POST['agcantidad'][$x] . "'/>
										<input type='hidden' name='agvalor[]' value='" . $_POST['agvalor'][$x] . "'/>
										<input type='hidden' name='agvalortotal[]' value='" . $_POST['agvalortotal'][$x] . "'/>
										<input type='hidden' name='agestado[]' value='" . $_POST['agestado'][$x] . "'/>";
								if ($_POST['agestado'][$x] == 'U') {
									$mdestado = "Usado";
								} else {
									$mdestado = "Nuevo";
								}
								echo "
										<tr class='$iter'>
											<td>" . ($x + 1) . "</td>
											<td>" . $_POST['agcodigo'][$x] . "</td>
											<td>" . $_POST['agdescripcion'][$x] . "</td>
											<td>" . $_POST['agunimedida'][$x] . "</td>
											<td>" . $_POST['agcantidad'][$x] . "</td>
											<td>" . $_POST['agvalor'][$x] . "</td>
											<td>" . $_POST['agvalortotal'][$x] . "</td>
											<td>$mdestado</td>
											<td style='text-align:center;' onclick=\"eliminar($x,'3')\"><img src='imagenes/del.png' class='icoop'></td>
										</tr>";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							echo "<tr class='saludo2'>
										<td colspan='6'></td>
										<td style='text-align:right; font-weight: bold'>$ " . number_format((float) ($total ?? 0), 2) . "</td>
										<td colspan='2'></td>
									</tr>";
							echo "<script>document.getElementById('valortotal').value = $total; </script>";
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
		<input type='hidden' name='bt' id='bt' value="" />

		<?php
		if ($_POST['oculto'] == "2") {
			$cons = selconsecutivo('almactoajusteent', 'id');
			$consec = selconsecutivo1('almactoajusteent', 'consecutivo', "$_POST[tipoentra]");
			echo "<input name='idv' value='$cons'>";
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
			$sqlr = "INSERT INTO almactoajusteent (id,fecha,doctercero,nomtercero,valortotal,ciudad,lugarfisico,motivo,otrosdetalles,estado,valorsaldo,tipo_mov,consecutivo) VALUES ('$cons','$fechaf','$_POST[tercero]', '$_POST[ntercero]','$_POST[valort]','$_POST[ciudad]','$_POST[lugarfi]','$_POST[motivo]','$_POST[otdetalles]','A','$_POST[valort]','$_POST[tipoentra]','$consec')";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','Error al almacenar');</script>";
			} else {
				$cont = 0;
				$contx = count((array) $_POST['agtercerop']);
				for ($x = 0; $x < $contx; $x++) {
					$consp = selconsecutivo('almactoajusteentpartici', 'id');
					$sqlr = "INSERT INTO almactoajusteentpartici (id,idacto,documento,nombre,cargo,estado,tipo_mov) VALUES ('$consp','$consec','" . $_POST['agtercerop'][$x] . "','" . $_POST['agntercerop'][$x] . "','" . $_POST['agcargop'][$x] . "','S','$_POST[tipoentra]')";
					if (!mysqli_query($linkbd, $sqlr)) {
						$cont = $cont + 1;
					}
				}
				$cont2 = 0;
				$contx = count((array) $_POST['agdescripcion']);
				for ($x = 0; $x < $contx; $x++) {
					$consa = selconsecutivo('almactoajusteentarticu', 'id');
					$sqlr = "INSERT INTO almactoajusteentarticu (id,idacto,codigo,descripcion,unumedida,cantidad,valor,estadou,estado,saldo,tipo_mov) VALUES ('$consa','$consec','" . $_POST['agcodigo'][$x] . "','" . $_POST['agdescripcion'][$x] . "','" . $_POST['agunimedida'][$x] . "','" . $_POST['agcantidad'][$x] . "','" . $_POST['agvalor'][$x] . "','" . $_POST['agestado'][$x] . "','S','" . $_POST['agcantidad'][$x] . "','$_POST[tipoentra]')";
					echo $sqlr;
					if (!mysqli_query($linkbd, $sqlr)) {
						$cont2 = $cont2 + 1;
					}
				}

				if ($cont != 0) {
					echo "<script>despliegamodalm('visible','2','Error al almacenar Participantes');</script>";
				} elseif ($cont2 != 0) {
					echo "<script>despliegamodalm('visible','2','Error al almacenar Articulos');</script>";
				}
				if ($cont != 0 || $cont2 != 0) {
					$sqlr = "DELETE FROM almactoajusteent WHERE id='$consec' AND tipo_mpv='$_POST[tipoentra]'";
					mysqli_query($linkbd, $sqlr);
					$sqlr = "DELETE FROM almactoajusteentpartici WHERE idacto='$consec' AND tipo_mpv='$_POST[tipoentra]'";
					mysqli_query($linkbd, $sqlr);
					$sqlr = "DELETE FROM almactoajusteentarticu WHERE idacto='$consec' AND tipo_mpv='$_POST[tipoentra]'";
					mysqli_query($linkbd, $sqlr);
				} else {
					echo "<script>despliegamodalm('visible','1','Acto administrativo No $_POST[codigo] solicitada con Exito');</script>";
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