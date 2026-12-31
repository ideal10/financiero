<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Exoneraciones y exentos.
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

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
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.form2.banco.value != "" && document.form2.cb.value != "") {
				document.form2.agregadet.value = 1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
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
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			if (document.form2.tipoex.value == "exoneracion") {
				document.location.href = "teso-exoneracionver.php?idpres=" + document.form2.idpres.value;
			}
			if (document.form2.tipoex.value == "exento") {
				document.location.href = "teso-exentosver.php?idpres=" + document.form2.idpres.value;
			}
			// if($_POST[tipoex]=='exoneracion'){
			// 
			// }
			// if($_POST[tipoex]=='exento'){
			// document.location.href = "teso-exentover.php?idpredial="+document.form2.codcat.value;
			// }

		}

		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.tipop.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function buscar() {
			// alert("dsdd");
			document.form2.buscav.value = '1';
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfpredialexoneracion.php";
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
				document.getElementById('ventana2').src = "catastral-ventana01.php";
			}
		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<script src="JQuery/jquery-2.1.4.min.js"></script>

	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-exoneracionpredios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='teso-buscaexoneraciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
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
			<button type="button" onclick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigencia = date('Y');
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;

			if (!$_POST['oculto']) {
				$sqlr = "select *from  tesoparametros where estado='S' ";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['agespre'] = 0;
					$_POST['tesorero'] = buscatercero($row[1]);
				}
				$_POST['agepar'] = $vigusu - \App\LegacyNumber::of($_POST['agespre']);
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['valoradicion'] = 0;
				$_POST['valorreduccion'] = 0;
				$_POST['valortraslados'] = 0;
				$_POST['valor'] = 0;
			}
			if ($_POST['chacuerdo'] == '2') {
				$_POST['dcuentas'] = [];
				$_POST['dncuetas'] = [];
				$_POST['dingresos'] = [];
				$_POST['dgastos'] = [];
				$_POST['diferencia'] = 0;
				$_POST['cuentagas'] = 0;
				$_POST['cuentaing'] = 0;
			}
			?>
			<div id="bgventanamodalm" class="bgventanamodalm">
				<div id="ventanamodalm" class="ventanamodalm">
					<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
					</IFRAME>
				</div>
			</div>
			<form name="form2" method="post" action="teso-exoneracionpredios.php">
				<?php
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
					}
				}

				if ($_POST['buscav'] == '1') {
					$_POST['dcuentas'] = [];
					$_POST['dncuentas'] = [];
					$_POST['dtcuentas'] = [];
					$_POST['dvalores'] = [];

					$sqlr = "select *from tesopredios where cedulacatastral='" . $_POST['codcat'] . "' ";
					//echo "s:$sqlr";
					$res = mysqli_query($linkbd, $sqlr);
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						//$_POST[vigencia]=$row[0];
						$_POST['catastral'] = $row[0];
						$_POST['propietario'] = $row[6];
						$_POST['documento'] = $row[5];
						$_POST['direccion'] = $row[7];
						$_POST['ha'] = $row[8];
						$_POST['mt2'] = $row[9];
						$_POST['areac'] = $row[10];
						$_POST['avaluo'] = number_format((float) ($row[11] ?? 0), 2);
						$_POST['tipop'] = $row[14];
						if ($_POST['tipop'] == 'urbano')
							$_POST['estrato'] = $row[15];
						else
							$_POST['rangos'] = $row[15];
						// $_POST[dcuentas][]=$_POST[estrato];		
						$_POST['dtcuentas'][] = $row[1];
						$_POST['dvalores'][] = $row[5];
						$_POST['buscav'] = "";
					}
					// echo "dc:".$_POST[dcuentas];
				}
				?>

				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="7">.: Exentos y Exoneraci&oacute;n de Predios</td>
						<td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>

						<td class="saludo1" style="width:10%;"> Tipo:</td>
						<td style="width:10%;">
							<select name="tipoex" id="tipoex" onChange="validar();" onKeyUp="return tabular(event,this)" style="width:40%">
								<option value=""> Seleccione ..</option>
								<option value="exoneracion" <?php if ($_POST['tipoex'] == 'exoneracion') echo "SELECTED" ?>> Exoneraci&oacute;n</option>
								<option value="exento" <?php if ($_POST['tipoex'] == 'exento') echo "SELECTED" ?>> Exento </option>
							</select>
							<?php
							if ($_POST['tipoex'] == 'exoneracion') {
								$sqlr = "select count(id) from tesoexoneracion";
								$res = mysqli_query($linkbd, $sqlr);
								$consec = 0;
								while ($r = ($res ? mysqli_fetch_row($res) : null)) {
									$consec = $r[0];
								}
								$consec = $consec + 1;
								$_POST['idpres'] = $consec;
							}
							if ($_POST['tipoex'] == 'exento') {
								$sqlr = "select count(id) from tesoexentos";

								$res = mysqli_query($linkbd, $sqlr);
								$consec = 0;
								while ($r = ($res ? mysqli_fetch_row($res) : null)) {
									$consec = $r[0];
								}
								$consec = $consec + 1;
								$_POST['idpres'] = $consec;
								//echo $_POST[idpres].h;				
							}
							?>
						</td>
						<td class="saludo1">No Exonerado:</td>
						<td style="width:10%;">
							<input name="idpres" type="text" id="idpres" onClick="document.getElementById('idpres').focus();document.getElementById('idpres').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['idpres'] ?>" style="width:80%;" readonly>
						</td>
						<td class="saludo1">Fecha: </td>
						<td>
							<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onchange="" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:20%"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px" border="0"></a>
						</td>
					</tr>
					<tr>
						<td class="saludo1" style="width:10%;">C&oacute;digo Catastral:</td>
						<td style="width:25%;">
							<input name="tesorero" id="tesorero" type="hidden" value="<?php echo $_POST['tesorero'] ?>">
							<input id="codcat" type="text" name="codcat" style="width:40%;" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();">
							<input id="ord" type="text" name="ord" value="<?php echo $_POST['ord'] ?>" style="width:10%;" readonly>
							<input id="tot" type="text" name="tot" value="<?php echo $_POST['tot'] ?>" style="width:10%;" readonly>&nbsp; <a title="Listado de Predios" onClick="despliegamodal2('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
							<input type="hidden" value="0" name="bt">
							<input type="hidden" name="chacuerdo" value="1">
							<input type="hidden" value="1" name="oculto" id="oculto">
							<input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav">
							<input type="button" name="buscarb" id="buscarb" value="   Buscar   " onClick="buscar()">
						</td>

						<td class="saludo1" style="width:10%;">No Resoluci&oacute;n:</td>
						<td style="width:8%;">
							<input name="nresol" type="text" id="nresol" onClick="document.getElementById('nresol').focus();document.getElementById('nresol').select();" onKeyUp="return tabular(event,this)" style="width:80%;" value="<?php echo $_POST['nresol'] ?>">
						</td>
					</tr>
				</table>
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="10">Informaci&oacute;n Predio</td>
					</tr>
					<tr>
						<td style="width:12%" class="saludo1">C&oacute;digo Catastral:</td>
						<td style="width:10%">
							<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="catastral" type="text" id="catastral" style="width:100%" onBlur="buscater(event)" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" readonly>
						</td>
						<td class="saludo1" style="width:8%">Avaluo:</td>
						<td style="width:10%">
							<input name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['avaluo'] ?>" style="width:100%" readonly>
						</td>
						<td class="saludo1" style="width:8%">Ha:</td>
						<td style="width:5%">
							<input name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ha'] ?>" style="width:100%" readonly>
						</td>
						<td class="saludo1" style="width:8%">Mt2:</td>
						<td style="width:5%"><input name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['mt2'] ?>" style="width:85%" readonly></td>
						<td class="saludo1" style="width:8%">Area Cons:</td>
						<td style="width:5%"><input name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['areac'] ?>" style="width:70%" readonly></td>

					</tr>
					<tr>
						<td class="saludo1">Documento:</td>
						<td><input name="documento" type="text" id="documento" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['documento'] ?>" readonly>
						</td>
						<td class="saludo1">Propietario:</td>
						<td colspan="3"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="propietario" type="text" id="propietario" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['propietario'] ?>" style="width:100%" readonly></td>
					</tr>
					<tr>
						<td class="saludo1">Direcci&oacute;n:</td>
						<td colspan="3"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['direccion'] ?>" style="width:100%" readonly></td>

						<td class="saludo1">Tipo:</td>
						<td>
							<select name="tipop" onChange="validar();">
								<option value="">Seleccione ...</option>
								<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano</option>
								<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural</option>
							</select>
						</td>
						<?php
						if ($_POST['tipop'] == 'urbano') {
						?>
							<td class="saludo1">Estratos:</td>
							<td>
								<select name="estrato">
									<option value="">Seleccione ...</option>
									<?php
									$sqlr = "select *from estratos where estado='S'";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = ($res ? mysqli_fetch_row($res) : null)) {
										echo "<option value=$row[0] ";
										$i = $row[0];

										if ($i == $_POST['estrato']) {
											echo "SELECTED";
											$_POST['nestrato'] = $row[1];
										}
										echo ">" . $row[1] . "</option>";
									}
									?>
								</select>
								<input type="hidden" value="<?php echo $_POST['nestrato'] ?>" name="nestrato">
							</td>
						<?php
						} else {
						?>
							<td class="saludo1">Rango Avaluo:</td>
							<td>
								<select name="rangos" disabled>
									<option value="">Seleccione ...</option>
									<?php
									$sqlr = "select *from rangoavaluos where estado='S'";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = ($res ? mysqli_fetch_row($res) : null)) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['rangos']) {
											echo "SELECTED";
											$_POST['nrango'] = $row[1] . " - " . $row[2] . " SMMLV";
										}
										echo ">Entre " . $row[1] . " - " . $row[2] . " SMMLV</option>";
									}
									?>
								</select>
								<input type="hidden" value="<?php echo $_POST['nrango'] ?>" name="nrango">
								<input type="hidden" value="0" name="agregadet">
							</td>
						<?php
						}
						?>
					</tr>
				</table>
				<div class="subpantallac4">
					<table class="inicio" style="width:45%">
						<tr>
							<td colspan="12" class="titulos">Periodos a Exonerar/Exento</td>
						</tr>
						<tr>
							<td colspan="12" class="saludo1">No A&ntilde;os : <input name="agespre" type="text" size="2" value="<?php echo $_POST['agespre'] ?>" readonly> - Antes de: <input name="agepar" type="text" size="4" value="<?php echo $_POST['agepar'] ?>" readonly></td>
						</tr>
						<tr>
							<td class="titulos2">Vigencia</td>
							<td class="titulos2">Avaluo</td>
							<td class="titulos2"><input type="checkbox" name="selectodo" id="selectodo"></td>
						</tr>

						<?php
						$sqlr = "Select *from tesoprediosavaluos,tesopredios where tesoprediosavaluos.codigocatastral=$_POST[codcat] and tesoprediosavaluos.estado='S' and tesoprediosavaluos.vigencia<='$_POST[agepar]' and tesoprediosavaluos.pago='N' and tesoprediosavaluos.codigocatastral=tesopredios.cedulacatastral order by tesoprediosavaluos.vigencia ASC";

						$res = mysqli_query($linkbd, $sqlr);
						$cuentavigencias = ($res ? mysqli_num_rows($res) : 0);
						$cv = 0;
						while ($r = ($res ? mysqli_fetch_row($res) : null)) {
							echo "<tr>
							<td class='saludo1'>
								<input name='vigencias[]' type='text' value='$r[0]' size='4' readonly>
							</td>
							<td class='saludo1'>
								<input name='avaluos[]' type='text' value='" . number_format((float) ($r[2] ?? 0), 0) . "' readonly>
								<input name='avaluosh[]' type='hidden' value='" . $r[2] . "' >	
							</td>
							<td class='saludo1'>
								<input type='checkbox' class='selector' name='dselvigencias[]' value='$r[0]' onClick='buscavigencias(this)' $chk>
							</td>
						</tr>";
						}
						?>
					</table>
					<script type="text/javascript">
						$("#selectodo").click(function(event) {
							/* Act on the event */
							$('.selector').prop('checked', true);
						});
					</script>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					require_once __DIR__ . '/vendor/autoload.php';
					\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Exoneraciones y exentos');
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					if ($_POST['tipoex'] == 'exoneracion') {

						$sqlr = "insert into tesoexoneracion(id,fecha, resolucion, cedulacatastral, estado) values ('$_POST[idpres]','$fechaf','$_POST[nresol]','$_POST[catastral]','S')";

						mysqli_query($linkbd, $sqlr);
						$nid = mysqli_insert_id($linkbd);
						$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($nid,32,'$fechaf','EXONERACION COD CAT: $_POST[catastral]',0,0,0,0,'1')";
						mysqli_query($linkbd, $sqlr);

						if ($_POST['tipop'] == 'urbano')
							$esra = $_POST['estrato'];
						else
							$esra = $_POST['rangos'];
						$tam = count((array) $_POST['vigencias']);
						$tam2 = count((array) $_POST['dselvigencias']);
						//************** modificacion del presupuesto **************
						for ($x = 0; $x < $tam; $x++) {
							for ($y = 0; $y < $tam2; $y++) {
								if ($_POST['vigencias'][$x] == $_POST['dselvigencias'][$y]) {
									echo "<input name='pvigencias[]' type='hidden' value='" . $_POST['dselvigencias'][$y] . "'>";
									echo "<input name='pavaluo[]' type='hidden' value='" . $_POST['avaluosh'][$x] . "'>";
									$vig = $_POST['dselvigencias'][$y];
									$sqlr = "UPDATE tesoprediosavaluos set pago='S'  where codigocatastral=" . $_POST['catastral'] . " and pago='N' and vigencia='" . $_POST['dselvigencias'][$y] . "'";
									if (!mysqli_query($linkbd, $sqlr)) {
										echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes\alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
										//	 $e =mysql_error($respquery);
										echo "Ocurrió el siguiente problema:<br>";
										//echo htmlentities($e['message']);
										echo "<pre>";
										///echo htmlentities($e['sqltext']);
										// printf("\n%".($e['offset']+1)."s", "^");
										echo "</pre></center></td></tr></table>";
									} else {

										$sqlr = "insert into tesoexoneracion_det(fecha,cedulacatastral,estado,vigencia,detalle,valor) values ('$fechaf','$_POST[catastral]','S',$vig,'EXONERACION PREDIAL','" . $_POST['avaluosh'][$x] . "')";
										mysqli_query($linkbd, $sqlr);
										//*********COMPROBANTE CONTABLE - CONFIGURACIONES CONTABLES ******
										$sqlr2 = "select *from tesotarifaspredial where vigencia='" . $vigusu . "' and tipo='$_POST[tipop]' and estratos=$esra";
										$res2 = mysqli_query($linkbd, $sqlr2);
										$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
										$base = $_POST['avaluosh'][$x];
										$predial = \App\LegacyNumber::of($base) * ($row2[5] / 1000);
										$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='03' order by concepto";


										//echo $sqlr2;
										$res3 = mysqli_query($linkbd, $sqlr2);
										$r3 = ($res3 ? mysqli_fetch_row($res3) : null);
										$bomberil = ceil($predial * ($r3[5] / 100));

										$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='02' order by concepto";
										//echo $sqlr2;
										$res3 = mysqli_query($linkbd, $sqlr2);
										$r3 = ($res3 ? mysqli_fetch_row($res3) : null);
										$ambiental = ceil($predial * ($r3[5] / 100));
										//*** conceptos contables ***
										//***BOMBERIL
										$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='02' and tipo='PR'";
										$res2 = mysqli_query($linkbd, $sqlr2);
										while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
											if ($row2[3] == 'N') {
												if ($row2[6] == 'S') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION BOMBERIL COD CAT $_POST[catastral] - $vig',''," . $bomberil . ",0,'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
												if ($row2[6] == 'N') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION BOMBERIL COD CAT $_POST[catastral] - $vig','',0," . $bomberil . ",'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
										//*****AMBIENTAL
										$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='03' and tipo='PR'";
										$res2 = mysqli_query($linkbd, $sqlr2);
										while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
											if ($row2[3] == 'N') {
												if ($row2[6] == 'S') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION SOBRETASA AMBIENTAL COD CAT $_POST[catastral] - $vig',''," . $ambiental . ",0,'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
												if ($row2[6] == 'N') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION SOBRETASA AMBIENTAL COD CAT $_POST[catastral] - $vig','',0," . $ambiental . ",'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
										//****** PREDIAL ***
										$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='01' and tipo='PR'";
										$res2 = mysqli_query($linkbd, $sqlr2);
										while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
											if ($row2[3] == 'N') {
												if ($row2[6] == 'S') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION PREDIAL COD CAT $_POST[catastral] - $vig',''," . $predial . ",0,'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
												if ($row2[6] == 'N') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION PREDIAL COD CAT $_POST[catastral] - $vig','',0," . $predial . ",'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
										//****FIN CONTABLE


										echo "<script>
											despliegamodalm('visible','1','Vigencia Exonerada con Exito $vig ');
											document.form2.vguardar.value='1';
											
										</script>";
				?>
										<script>
											document.form2.tercero.value = "";
											document.form2.ntercero.value = "";
										</script>
									<?php
									}
								}
							}
						}
					}
					if ($_POST['tipoex'] == 'exento') {
						$sqlr = "insert into tesoexentos(id,fecha, resolucion, cedulacatastral, estado) values ('$_POST[idpres]','$fechaf','$_POST[nresol]','$_POST[catastral]','S')";

						mysqli_query($linkbd, $sqlr);
						$nid = mysqli_insert_id($linkbd);
						$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($nid,33,'$fechaf','EXENTO PREDIAL COD CAT: $_POST[catastral]',0,0,0,0,'1')";
						mysqli_query($linkbd, $sqlr);

						if ($_POST['tipop'] == 'urbano')
							$esra = $_POST['estrato'];
						else
							$esra = $_POST['rangos'];
						$tam = count((array) $_POST['vigencias']);
						$tam2 = count((array) $_POST['dselvigencias']);
						//************** modificacion del presupuesto **************
						for ($x = 0; $x < $tam; $x++) {
							for ($y = 0; $y < $tam2; $y++) {
								if ($_POST['vigencias'][$x] == $_POST['dselvigencias'][$y]) {
									echo "<input name='pvigencias[]' type='hidden' value='" . $_POST['dselvigencias'][$y] . "'>";
									echo "<input name='pavaluo[]' type='hidden' value='" . $_POST['avaluosh'][$x] . "'>";
									$vig = $_POST['dselvigencias'][$y];
									$sqlr = "UPDATE tesoprediosavaluos set pago='S'  where codigocatastral=" . $_POST['catastral'] . " and pago='N' and vigencia='" . $_POST['dselvigencias'][$y] . "'";
									if (!mysqli_query($linkbd, $sqlr)) {
										echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes\alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
										//	 $e =mysql_error($respquery);
										echo "Ocurrió el siguiente problema:<br>";
										//echo htmlentities($e['message']);
										echo "<pre>";
										///echo htmlentities($e['sqltext']);
										// printf("\n%".($e['offset']+1)."s", "^");
										echo "</pre></center></td></tr></table>";
									} else {

										$sqlr = "insert into tesoexentos_det(fecha,cedulacatastral,estado,vigencia,detalle,avaluo) values ('$fechaf','$_POST[catastral]','S',$vig,'EXENTO PREDIAL','" . $_POST['avaluosh'][$x] . "')";
										mysqli_query($linkbd, $sqlr);
										//*********COMPROBANTE CONTABLE - CONFIGURACIONES CONTABLES ******
										$sqlr2 = "select *from tesotarifaspredial where vigencia='" . $vigusu . "' and tipo='$_POST[tipop]' and estratos=$esra";
										$res2 = mysqli_query($linkbd, $sqlr2);
										$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
										$base = $_POST['avaluosh'][$x];
										$predial = \App\LegacyNumber::of($base) * ($row2[5] / 1000);
										$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='03' order by concepto";


										//echo $sqlr2;
										$res3 = mysqli_query($linkbd, $sqlr2);
										$r3 = ($res3 ? mysqli_fetch_row($res3) : null);
										$bomberil = ceil($predial * ($r3[5] / 100));

										$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='02' order by concepto";
										//echo $sqlr2;
										$res3 = mysqli_query($linkbd, $sqlr2);
										$r3 = ($res3 ? mysqli_fetch_row($res3) : null);
										$ambiental = ceil($predial * ($r3[5] / 100));
										//*** conceptos contables ***
										//***BOMBERIL
										$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='02' and tipo='PR'";
										$res2 = mysqli_query($linkbd, $sqlr2);
										while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
											if ($row2[3] == 'N') {
												if ($row2[6] == 'S') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('33 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXENTO BOMBERIL COD CAT $_POST[catastral] - $vig',''," . $bomberil . ",0,'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
												if ($row2[6] == 'N') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('33 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXENTO BOMBERIL COD CAT $_POST[catastral] - $vig','',0," . $bomberil . ",'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
										//*****AMBIENTAL
										$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='03' and tipo='PR'";
										$res2 = mysqli_query($linkbd, $sqlr2);
										while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
											if ($row2[3] == 'N') {
												if ($row2[6] == 'S') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('33 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXENTO SOBRETASA AMBIENTAL COD CAT $_POST[catastral] - $vig',''," . $ambiental . ",0,'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
												if ($row2[6] == 'N') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('33 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXENTO SOBRETASA AMBIENTAL COD CAT $_POST[catastral] - $vig','',0," . $ambiental . ",'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
										//****** PREDIAL ***
										$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='01' and tipo='PR'";
										$res2 = mysqli_query($linkbd, $sqlr2);
										while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
											if ($row2[3] == 'N') {
												if ($row2[6] == 'S') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('33 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXENTO PREDIAL COD CAT $_POST[catastral] - $vig',''," . $predial . ",0,'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
												if ($row2[6] == 'N') {
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('33 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXENTO PREDIAL COD CAT $_POST[catastral] - $vig','',0," . $predial . ",'1','" . $vigusu . "')";
													mysqli_query($linkbd, $sqlr);
												}
											}
										}
										//****FIN CONTABLE


										echo "<script>
									despliegamodalm('visible','1','Vigencia Exonerada con Exito $vig ');
									document.form2.vguardar.value='1';
									
								</script>";
									?>
										<script>
											document.form2.tercero.value = "";
											document.form2.ntercero.value = "";
										</script>
				<?php
									}
								}
							}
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
			</table>
	</div>
	</div>
</body>

</html>