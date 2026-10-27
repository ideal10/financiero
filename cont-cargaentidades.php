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
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			if (confirm("Esta Seguro de Guardar")) {
				document.form2.oculto.value = 2;
				document.form2.cargabal.value = 1;
				document.form2.submit();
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
			document.form2.action = "formatos/FMT_CONSOLIDACION_ENTIDADES.csv";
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
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("cont");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("cont"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='cont-cargaentidades.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("cont"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="window.open('<?php echo "formatos/FMT_CONSOLIDACION_ENTIDADES.csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<form name="form2" action="cont-cargaentidades.php" method="post" enctype="multipart/form-data">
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
				<td class="titulos" colspan="9">Cargar Balances Entidades </td>
				<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:6%;">Nit:</td>
				<td style="width:13%;"><input id="tercero" type="text" name="tercero" style="width:80%;" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();">&nbsp;<a href="#" onClick="despliegamodal2('visible');"><img src="imagenes/find02.png" style="width:20px;" align="absmiddle" border="0"></a></td>
				<td style="width:25%;" colspan="2"><input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" style="width:98%;" readonly></td>
				<td class="saludo1" style="width:10%;">Centro Costo:</td>
				<td>
					<select name="cc" onKeyUp="return tabular(event,this)">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "SELECT * FROM centrocosto WHERE estado='S' AND entidad='N'";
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
					<input name="fecha" type="text" id="fecha" title="DD/MM/YYYY" style="width:50%;" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="2" />&nbsp;<a href="#" onClick="displayCalendarFor('fecha');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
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
						$_POST['fecha'] = '01' . '/' . $mes1 . '/' . $_POST['vigencias'];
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
									<td class='titulos'>NOMBRE CUENTA</td>
									<td class='titulos'>DEBITO</td>
									<td class='titulos'>CREDITO</td>
								</tr>";
						$cuentachipno = [];
						$co = 'saludo1a';
						$co2 = 'saludo2';
						$sumdeb = 0;
						$sumcred = 0;
						$sqlr = "create temporary table precarga (cuenta varchar(20),tercero varchar(50),cc varchar(4), detalle varchar(200),debito double,credito double)";
						mysql_query($sqlr, $linkbd);
						while (!feof($contenido)) {
							$buffer = fgets($contenido, 4096);
							$datos = explode(";", $buffer);
							$campos = count($datos);
							$tama = strlen($datos[0]);
							//$arrayDatos = explode(",", $linea); 
							//echo "<br>Linea ".implode(';', trim($datos)) ;
							//echo "<br>Linea ".strlen($datos[0])."=$tama ".trim($datos[0])." ".trim($datos[1])." ".trim($datos[2])." ".trim($datos[3])." " ;			
							if ($datos[0] != '' && $tama == $digitos && $campos == 6) {
								//echo "<br>Linea ".strlen($datos[0])." ".trim($datos[1])." ".trim($datos[2])." ".trim($datos[3])." " ;
								if (strlen($datos[0]) == $digitos) {
									$sqlrchip = "SELECT count(*) FROM cuentasnicsp WHERE cuenta=$datos[0]";
									$reschip = mysql_query($sqlrchip, $linkbd);
									$rowchip = mysql_fetch_row($reschip);
									//echo "<br>".$sqlrchip;
									$msg = "";
									if ($rowchip[0] == 0) {
										$cuentachipno[] = $datos[0];
										$msg = "<img src='imagenes/alert.png'>CUENTA NO EXISTE";
										$errores += 1;
									} else {
										$msg = "<img src='imagenes/confirm.png'>";
										$exito += 1;
									}
									$debi = str_replace(",", ".", $datos[3]);
									$credi = str_replace(",", ".", $datos[4]);
									//echo "$debi  $credi";		  
									if ($debi > 0) {
										$deb = abs(round($debi, 2));
										$cred = 0;
										echo "
											<tr class='$co'>
												<td>$msg $datos[0]</td>
												<td>$datos[1]</td>
												<td style=''>$deb</td>
												<td>$cred</td>
											</tr>";
										$sumcred += $cred;
										$sumdeb += $deb;
										$aux = $co;
										$co = $co2;
										$co2 = $aux;
										$sqlr = "INSERT INTO precarga (cuenta,tercero,cc,detalle,debito,credito) VALUES ('$datos[0]', '$_POST[tercero]','$_POST[cc]','Consolidacion','$deb','$cred')";
										mysql_query($sqlr, $linkbd);
										echo "
												<input type='hidden' name='cuentas[]' value='$datos[0]'>
												<input type='hidden' name='debitos[]' value='$deb'>
												<input type='hidden' name='creditos[]' value='$cred'>";
									}
									if ($credi > 0) {
										$deb = 0;
										$cred = abs(round($credi, 2));
										echo "
											<tr class='$co'>
												<td>$msg $datos[0]</td>
												<td>$datos[1]</td>
												<td style=''>$deb</td>
												<td>$cred</td>
											</tr>";
										$sumcred += $cred;
										$sumdeb += $deb;
										$aux = $co;
										$co = $co2;
										$co2 = $aux;
										$sqlr = "insert into precarga (cuenta,tercero,cc,detalle,debito,credito) values('" . $datos[0] . "','" . $_POST['tercero'] . "','" . $_POST['cc'] . "','Consolidacion'," . $deb . "," . $cred . ")";
										mysql_query($sqlr, $linkbd);
										echo "
												<input type='hidden' name='cuentas[]' value='" . $datos[0] . "'>
												<input type='hidden' name='debitos[]' value='$deb'>
												<input type='hidden' name='creditos[]' value='$cred'>";
									}
								}
							}
						}
						echo "
							<tr class='$co'>
								<td></td>
								<td>Total:</td>
								<td>" . round($sumdeb, 0) . "</td>
								<td>" . round($sumcred, 0) . "</td>
							</tr>";
						$dif = round($sumdeb, 0) - round($sumcred, 0);
						$errordif = "";
						if ($dif == 0 && $cerror == 0) {
							$val = 'S';
						} else {
							$val = 'N';
							$errordif = "<br>Error: Debitos y Creditos deben ser iguales  <img src='imagenes/alert.png'>";
						}
						echo "<tr><td class='saludo3'>Exitosos: $exito <img src='imagenes/confirm.png'>Errores: $errores <img src='imagenes/alert.png'><input name='finalizar' type='hidden' value='$val'>$errordif</td></table>";
					}
				}
			}
			//echo "fin:".$_POST[finalizar]." oc:".$_POST[oculto]; 
			if ($_POST['oculto'] == '2') {
				if ($_POST['finalizar'] == 'S' && $_POST['oculto'] == '2') {
					preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$sqlr = "SELECT MAX(numerotipo) FROM comprobante_cab WHERE tipo_comp=19 ";
					$res = mysql_query($sqlr, $linkbd);
					while ($r = mysql_fetch_row($res)) {
						$maximo = $r[0];
					}
					$maximo += 1;
					$co = 'saludo1';
					$co2 = 'saludo2';
					//$sqlr="select *from precarga ";
					//$res=mysql_query($sqlr,$linkbd);
					//if(!$res)
					//echo "errorrororoorooror".mysql_error($linkbd);
					echo "
						<table class='inicio'>
							<tr>
								<td class='titulos'>CUENTA</td>
								<td class='titulos'>NOMBRE CUENTA</td>
								<td class='titulos'>TERCERO</td>
								<td class='titulos'>CC</td>
								<td class='titulos'>DEBITO</td>
								<td class='titulos'>CREDITO</td>
							</tr>";
					//while($row=mysql_fetch_row($res))
					$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($maximo,19,'$fechaf','CONSOLIDACION ENTIDAD $_POST[tercero]',0,0,0,0,'1')";
					if (mysql_query($sqlr, $linkbd)) {
						//echo "<br>".$sqlr;
						$containse = 0;
						$contanoinse = 0;
						for ($x = 0; $x < count($_POST['cuentas']); $x++) {
							//echo "<tr class='$co'><td> $row[0]</td><td>$row[1]</td><td style=''>$row[4]</td><td>$row[5]</td></tr>";  
							echo "
								<tr class='$co'>
									<td>" . $_POST['cuentas'][$x] . "</td>
									<td>" . existecuenta($_POST['cuentas'][$x]) . "</td>
									<td>$_POST[tercero]</td>
									<td>$_POST[cc]</td>
									<td style=''>" . $_POST['debitos'][$x] . "</td>
									<td>" . $_POST['creditos'][$x] . "</td>
								</tr>";
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
							$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito, estado,vigencia) VALUES ('19 $maximo','" . $_POST['cuentas'][$x] . "','$_POST[tercero]','$_POST[cc]','CONSOLIDADO ',''," . $_POST['debitos'][$x] . "," . $_POST['creditos'][$x] . ",'1','$vigusu')";
							if (!mysql_query($sqlr, $linkbd)) {
								echo "<br>" . mysql_error($linkbd);
								$contanoinse += 1;
							} else {
								$containse += 1;
							}
						}
					} else {
						echo "<table><tr><td class='saludo1'><center>NO Se ha almacenado el Comprobante con Exito:" . mysql_error($linkbd) . "<img src='imagenes/alert.png'></center></td></tr></table>";
					}
					echo "</table>";
					echo "<div class='saludo3'>Exitosos: $containse <img src='imagenes/confirm.png'>   Errores: $contanoinse <img src='imagenes/alert.png'></div>";
				} else {
					echo "<DIV class='SALUDO3'>NO SE PUEDE GUARDAR EL DOCUMENTO - VERIFIQUE LOS ERRORES  <img src='imagenes/alert.png'></DIV>";
				}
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
</body>

</html>