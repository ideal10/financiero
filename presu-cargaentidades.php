<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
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
		function guardar() {
			if (document.form2.fecha.value != '' && document.form2.cc.value != '' && document.form2.trimestre.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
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
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function cargarotro() {
			document.form2.cargabal.value = 1;
			document.form2.oculto.value = 1;
			document.form2.submit();
		}

		function checktodos() {
			cali = document.getElementsByName('ctes[]');
			//valrubro=document.getElementsByName('dvalores[]');
			for (var i = 0; i < cali.length; i++) {
				if (document.getElementById("todoscte").checked == true) {
					cali.item(i).checked = true;
					document.getElementById("todoscte").value = 1;
				} else {
					cali.item(i).checked = false;
					document.getElementById("todoscte").value = 0;
				}
			}
		}

		function checktodosn() {
			cali = document.getElementsByName('nctes[]');
			//valrubro=document.getElementsByName('dvalores[]');
			for (var i = 0; i < cali.length; i++) {
				if (document.getElementById("todoscten").checked == true) {
					cali.item(i).checked = true;
					document.getElementById("todoscten").value = 1;
				} else {
					cali.item(i).checked = false;
					document.getElementById("todoscten").value = 0;
				}
			}
		}

		function protocolofmt() {
			document.form2.action = "formatos/FMT_CONSOLIDACION_ENTIDADES_PRESU.csv";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function carnomarchivo() {
			var comarchivo = document.getElementById('archivotexto').value;
			var elem = comarchivo.split('\\');
			var totalelem = elem.length - 1;
			document.getElementById('nomarch').value = elem[totalelem];
		}

		function despliegamodal2(_valor, _nomve) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "terceros-ventana1.php";
			}
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='presu-cargaentidades.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='presu-buscarcargaentidades.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("presu"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo "formatos/FMT_CONSOLIDACION_ENTIDADES.csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='presu-gestionentidades.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" action="presu-cargaentidades.php" method="post" enctype="multipart/form-data">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if (!$_POST['oculto']) {
			$_POST['pasos'] = 3;
			$_POST['oculto'] = 1;
		}
		$vact = $vigusu;
		?>
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="9">Cargar Ejecuciones de Entidades Externas - Ejecucion de Gastos</td>
				<td class="cerrar" style="width:7%;"><a href="presu-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:6%;">Trimestre:</td>
				<td>
					<select name="trimestre" id="trimestre">
						<option value="">...</option>
						<option value="1" <?php if ($_POST['trimestre'] == "1") {
												echo "SELECTED";
											} ?>>Enero-Marzo</option>
						<option value="2" <?php if ($_POST['trimestre'] == "2") {
												echo "SELECTED";
											} ?>>Abril-Junio</option>
						<option value="3" <?php if ($_POST['trimestre'] == "3") {
												echo "SELECTED";
											} ?>>Julio-Septiembre</option>
						<option value="4" <?php if ($_POST['trimestre'] == "4") {
												echo "SELECTED";
											} ?>>Octubre-Diciembre</option>
					</select>
				</td>
				<td class="saludo1" style="width:10%;">Unidad Ejecutora:</td>
				<td>
					<select name="cc" onKeyUp="return tabular(event,this)">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "SELECT * FROM pptouniejecu WHERE estado='S' AND entidad='N'";
						$res = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($res)) {
							if ($row[0] == $_POST['cc']) {
								echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
							} else {
								echo "<option value=$row[0]>$row[0] - $row[1]</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Fecha: </td>
				<td>
					<input name="fecha" type="text" id="fecha" title="DD/MM/YYYY" style="width:30%;" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="2" />&nbsp;<a href="#" onClick="displayCalendarFor('fecha');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
				</td>
				<td class="saludo1" style="width:10%;">Archivo (.CSV): </td>
				<td colspan="2">
					<input type="text" name="nomarch" id="nomarch" style="width:90%" value="<?php echo $_POST['nomarch'] ?>" readonly>
					<div class='upload' style="float:right;">
						<a href="#" title="Cargar Documento"><input type="file" name="archivotexto" id="archivotexto" value="<?php echo $_POST['archivotexto'] ?>" onChange="carnomarchivo();"><img src='imagenes/upload01.png' style="width:18px" title='Cargar Documento' /></a>
					</div>
				</td>
				<td>
					<input type="button" name="cargar" value=" Cargar " onClick="cargarotro()">
					<input type="button" name="protocolo" value="Descargar Protocolo Importacion" onClick="protocolofmt()">
				</td>
			</tr>
		</table>
		<input type="hidden" name="bt" id="bt" value="0" />
		<input type="hidden" name="gbalance" value="<?php echo $_POST['gbalance'] ?>" readonly>
		<input type="hidden" name="cargabal" value="<?php echo $_POST['cargabal'] ?>">
		<input type="hidden" name="oculto" value="<?php echo $_POST['oculto'] ?>">
		<div class="subpantalla" style="height:62.5%; width:99.6%; overflow-x:hidden;">
			<?php
			//archivos
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			if ($_POST['cargabal'] == 1) {
				$nivel = 5;
				$digitos = digitosnivelesctas($nivel);
				if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
					$archivo = $_FILES['archivotexto']['name'];
					$archivoF = "./archivos/$archivo";
					if (move_uploaded_file($_FILES['archivotexto']['tmp_name'], $archivoF)) {
						//echo "El archivo se subio correctamente";
						$mes1 = substr($_POST['periodo'], 1, 2);
						$mes2 = substr($_POST['periodo'], 3, 2);
						//$_POST[fecha]='01'.'/'.$mes1.'/'.$_POST[vigencias];	
						$_POST['fecha2'] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $_POST['vigencias'];
						$fechab = date('Y-m-d');
						//Borrar el balance de prueba anterior
						$cerror = 0;
						$fich = $archivoF;
						//echo "Archivo: $fich <br>";
						$contenido = fopen($fich, "r+");
						$exito = 0;
						$errores = 0;
						echo "
							<table class='inicio'>
								<tr>
									<td class='titulos'>CUENTA</td>
									<td class='titulos'>NOMBRE</td>
									<td class='titulos'>INICIAL</td>
									<td class='titulos'>ADICION</td>
									<td class='titulos'>REDUCCION</td>
									<td class='titulos'>CREDITO</td>
									<td class='titulos'>CONTRACREDITO</td>
									<td class='titulos'>DEFINITIVO</td>
									<td class='titulos'>DISPONIBILIDAD</td>
									<td class='titulos'>COMPROMISO</td>
									<td class='titulos'>OBLIGACION</td>
									<td class='titulos'>COMPROMISO EN EJECUCION</td>
									<td class='titulos'>PAGO</td>
									<td class='titulos'>CUENTA POR PAGAR</td>
									<td class='titulos'>SALDO</td>
								</tr>";
						$cuentachipno = [];
						$co = 'saludo1a';
						$co2 = 'saludo2';
						$sumdeb = 0;
						$sumcred = 0;
						$sqlr = "create temporary table precarga (cuenta varchar(20),nombre varchar(400),inicial double,adicion double, reduccion double,credito double,contracredito double,definitivo double,disponibilidad double, compromiso double, obligacion double, comproejecu double,pago double, cxp varchar(60), saldo varchar(30))";
						mysql_query($sqlr, $linkbd);
						while (!feof($contenido)) {
							$buffer = fgets($contenido, 4096);
							$datos = explode(";", $buffer);
							$campos = count($datos);
							$tama = strlen($datos[0]);
							//$arrayDatos = explode(",", $linea); 
							//echo "<br>Linea ".implode(';', trim($datos)) ;
							//echo "<br>Linea ".strlen($datos[0])."=$tama ".trim($datos[0])." ".trim($datos[1])." ".trim($datos[2])." ".trim($datos[3])." " ;		
							$sqlr1 = "select ";
							if ($datos[0] != '' && $datos[0] != 'CUENTA' && $datos[0] != 'Rubro' && $datos[0] != 'Ejecucion Presupuestal de Gastos' && $campos == 16) {
								//echo "<br>Linea ".strlen($datos[0])." ".trim($datos[1])." ".trim($datos[2])." ".trim($datos[3])." " ;
								$msg = "<img src='imagenes/confirm.png'>";
								$exito += 1;
								//echo "hola";
								$credit = str_replace(",", ".", $datos[6]);
								$contracredit = str_replace(",", ".", $datos[7]);
								//echo ". $credit  - $contracredit .";
								$credito = $datos[5];
								$contracredito = $datos[6];
								echo "
											<tr class='$co'>
												<td>$msg $datos[0]</td>
												<td>$datos[1]</td>
												<td>$datos[3]</td>
												<td>$datos[4]</td>
												<td>$credito</td>
												<td>$contracredito</td>
												<td> $datos[7]</td>
												<td>$datos[8]</td>
												<td>$datos[9]</td>
												<td> $datos[10]</td>
												<td>$datos[11]</td>
												<td>$datos[12]</td>
												<td> $datos[13]</td>
												<td>$datos[14]</td>
												<td>$datos[15]</td>
											</tr>";
								$sumcred += $datos[7];
								$sumdeb += $contracredito;
								$aux = $co;
								$co = $co2;
								$co2 = $aux;
								$sqlr = "INSERT INTO precarga (cuenta,nombre,inicial,adicion,reduccion,credito,contracredito,definitivo,disponibilidad,compromiso , obligacion , comproejecu ,pago , cxp,saldo) VALUES ('$datos[0]','$datos[1]', '$datos[3]','$datos[4]','$credito','$contracredito','$datos[7]','$datos[8]','$datos[9]','$datos[10]','$datos[11]','$datos[12]','$datos[13]','$datos[14]','$datos[15]')";
								mysql_query($sqlr, $linkbd);
								echo "
												<input type='hidden' name='cuentas[]' value='$datos[0]'>
												<input type='hidden' name='nombres[]' value='$datos[1]'>
												<input type='hidden' name='inicial[]' value='$datos[3]'>
												<input type='hidden' name='adicion[]' value='$datos[4]'>
												<input type='hidden' name='reduccion[]' value='$credito'>
												<input type='hidden' name='creditos[]' value='$contracredito'>
												<input type='hidden' name='contracredito[]' value='$datos[7]'>
												<input type='hidden' name='definitivo[]' value='$datos[8]'>
												<input type='hidden' name='disponibilidad[]' value='$datos[9]'>
												<input type='hidden' name='compromiso[]' value='$datos[10]'>
												<input type='hidden' name='obligacion[]' value='$datos[11]'>
												<input type='hidden' name='pago[]' value='$datos[12]'>
												<input type='hidden' name='compromisoejecu[]' value='$datos[13]'>
												<input type='hidden' name='cxp[]' value='$datos[14]'>
												<input type='hidden' name='saldo[]' value='$datos[15]'>";
							}
						}
						$dif = round($sumdeb, 0) - round($sumcred, 0);
						$errordif = "";
						if ($dif == 0 && $cerror == 0) {
							$val = 'S';
						} else {
							$val = 'N';
							$errordif = "<br>Error: creditos y contracreditos deben ser iguales  <img src='imagenes/alert.png'>";
						}
						echo "<tr><td class='saludo3'>Exitosos: $exito <img src='imagenes/confirm.png'>Errores: $errores <img src='imagenes/alert.png'><input name='finalizar' type='hidden' value='$val'>$errordif</td></table>";
					}
				}
			}
			if ($_POST['oculto'] == '2') {
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha1);
				$fechaf = $fecha1[3] . "-" . $fecha1[2] . "-" . $fecha1[1];
				for ($i = 0; $i < count((array) $_POST['cuentas']); $i++) {

					$sqlrdel = "DELETE FROM entidadesgastos WHERE cuenta='" . $_POST['cuentas'][$i] . "' AND vigencia='$vigusu' AND trimestre='$_POST[trimestre]' AND unidad='$_POST[cc]' ";
					mysql_query($sqlrdel, $linkbd);
					$sqlr = "INSERT INTO entidadesgastos(cuenta,nombre,inicial,adicion,reduccion,creditos,contracreditos,definitivo,disponibilidad,compromiso,obligacion,compromisoejecu,pago,cxp,saldo,unidad,vigencia,trimestre,fecha,estado) VALUES('" . $_POST['cuentas'][$i] . "','" . $_POST['nombres'][$i] . "','" . str_replace(".", "", $_POST['inicial'][$i]) . "','" . str_replace(".", "", $_POST['adicion'][$i]) . "','" . str_replace(".", "", $_POST['reduccion'][$i]) . "','" . str_replace(".", "", $_POST['creditos'][$i]) . "','" . str_replace(".", "", $_POST['contracredito'][$i]) . "','" . str_replace(".", "", $_POST['definitivo'][$i]) . "','" . str_replace(".", "", $_POST['disponibilidad'][$i]) . "','" . str_replace(".", "", $_POST['compromiso'][$i]) . "','" . str_replace(".", "", $_POST['obligacion'][$i]) . "','" . str_replace(".", "", $_POST['pago'][$i]) . "','" . str_replace(".", "", $_POST['compromisoejecu'][$i]) . "','" . str_replace(".", "", $_POST['cxp'][$i]) . "','" . str_replace(".", "", $_POST['saldo'][$i]) . "','$_POST[cc]','$vigusu','$_POST[trimestre]','$fechaf','S')";
					mysql_query($sqlr, $linkbd);
				}
			}
			?>
		</div>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
				</IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>