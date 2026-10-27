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
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>::SPID - Almacen</title>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="funcioneshf.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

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
					case "5":
						document.getElementById('ventanam').src = "ventana-comentarios.php?infor=" + mensa + "&bas=fulanita";
						break;
				}
			}
		}

		function crearexcel() {
			document.form2.action = "inve-saldoinvexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1": //Eliminar Archivo Adjunto de la lista
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		//************* guardar ************
		function funcionmensaje() {
			document.location.href = "inve-fisicoedita.php?is=" + codfis;
		}

		function validar() {
			document.getElementById('oculto').value = "2";
			document.getElementById('form2').submit();
		}
	</script>
	<?php
	titlepag();
	?>
</head>

<body>


	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("inve");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("inve"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" target="_blank" disabled class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" id="form2" method="post" enctype="multipart/form-data">
		<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
			<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
		</div>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="5">.: Saldo Inventario</td>
				<td class="cerrar" style="width:7%;"><a href="inve-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">Grupo Inventario:</td>
				<td style="width:15%">
					<select name="grupoinv" id="grupoinv">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "Select * from almgrupoinv where estado='S' ORDER BY codigo";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							$i = $row[0];
							echo "<option value=$row[0] ";
							if ($i == $_POST['grupoinv']) {
								echo "SELECTED";
								$_POST['grupoinv'] = $row[0];
							}
							echo " >" . $row[0] . " - " . $row[1] . "</option>";
						}
						?>
					</select>
				</td>
				<td><input type="button" name="buscarb" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" onClick="validar();" /></td>
				<td class="tamano03">
					<input type="checkbox" name="todos" id="todos" class="defaultcheckbox" <?php if (!empty($_POST['todos'])) {
																								echo "CHECKED";
																							} ?> />Todos
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>">
		<table class="inicio">
			<tr>
				<td class="titulos" style="width:93%">:.Saldo Inventario</td>
				<td class="cerrar" style="width:7%"><a href="inve-principal.php">&nbsp;Cerrar</a></td>
			</tr>
		</table>
		<div class="subpantalla" style="height:62%; width:99.6%; overflow-x:hidden;">
			<table class='inicio' width="100%">
				<tr>
					<td class="titulos2">Codigo sUNSPSC</td>
					<td class="titulos2">Codigo Articulo</td>
					<td class="titulos2">Nombre Articulo</td>
					<td class="titulos2">Unidad de Medida</td>
					<td class="titulos2">Bodega</td>
					<td class="titulos2">Existencia</td>
				</tr>
				<?php
				$crit1 = "";
				$crit2 = "";
				$co = 'saludo1a';
				$co2 = 'saludo2';
				if ($_POST['grupoinv'] != "-1")
					$crit1 = " AND grupoinven = '$_POST[grupoinv]' ";
				if ($_POST['bodega'] != "-1")
					$crit2 = "almarticulos_exis.bodega = '$_POST[bodega]' AND";
				$sqlr = "SELECT * FROM almarticulos WHERE estado='S' $crit1  ORDER BY length(grupoinven),grupoinven ASC, length(codigo),codigo ASC";
				$resp = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($resp)) {
					$sqlr1 = "SELECT nombre FROM productospaa  WHERE codigo='$row[2]' AND tipo='5'";
					$row1 = mysql_fetch_row(mysql_query($sqlr1, $linkbd));
					$codUNSPSC = "$row[2] - $row1[0]";
					$sqlr2 = "SELECT nombre FROM almgrupoinv WHERE codigo='$row[3]'";
					$row2 = mysql_fetch_row(mysql_query($sqlr2, $linkbd));
					$grupinv = "$row2[0]";
					$codart = "$row[3]$row[0]";
					$unprinart = almconculta_um_principal($codart);
					$disponible = totalinventario2($codart, '2018-12-31');
					if (!empty($_POST['todos'])) {
						echo "
									<tr class='$co' style='text-transform:uppercase'>
										<td>$codUNSPSC</td>
										<td>$codart</td>
										<td>$row[1]</td>
										<td>$unprinart</td>
										<td>ALMACEN GENERAL</td>
										<td style='text-align:right;'>" . number_format($disponible, 2, '.', ',') . "</td>
									</tr>";
						$aux = $co;
						$co = $co2;
						$co2 = $aux;
					} else {
						if ($disponible > 0) {
							echo "
										<tr class='$co' style='text-transform:uppercase'>
											<td>$codUNSPSC</td>
											<td>$codart</td>
											<td>$row[1]</td>
											<td>$unprinart</td>
											<td>ALMACEN GENERAL</td>
											<td style='text-align:right;'>" . number_format($disponible, 2, '.', ',') . "</td>
                                        </tr>";
							echo "<tr>
                                                <td><input class='inpnovisibles' name='codUNSPSC[]' value='" . $codUNSPSC . "' type='hidden'  style='width:100%' readonly></td>
                                                <td><input class='inpnovisibles' name='codart[]' value='" . $codart . "' type='hidden'  style='width:100%' readonly></td>      
                                                <td><input class='inpnovisibles' name='nombreArt[]' value='" . $row[1] . "' type='hidden'  style='width:100%' readonly></td>      
                                                <td><input class='inpnovisibles' name='unprinart[]' value='" . $unprinart . "' type='hidden'  style='width:100%' readonly></td>      
                                                <td><input class='inpnovisibles' name='disponible[]' value='" . $disponible . "' type='hidden'  style='width:100%' readonly></td>           
                                        </tr>";
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
						}
					}
				}
				?>
			</table>
		</div>
	</form>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<a href="javascript:despliegamodal2('hidden')" style="position: absolute; left: 810px; top: 5px; z-index: 100;"><img src="imagenes/exit.png" alt="cerrar" width=22 height=22>Cerrar</a>
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
			</IFRAME>
		</div>
	</div>
</body>

</html>