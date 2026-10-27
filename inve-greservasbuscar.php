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
	<title>:: Spid - Almacen</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function anular(variable) {
			despliegamodalm('visible', '5', 'Desea Cancelar la Reserva', '3', variable);
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "plan-acresponsables.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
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
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.getElementById('oculto').value = "3";
					document.form2.submit();
					break;
				case "3":
					document.getElementById('oculto').value = "7";
					document.getElementById('elimina').value = variable;
					document.form2.submit();
					break;
			}
		}

		function redirecciona(cod) {
			window.location.href = "inve-greservaseditar.php?idreserva=" + cod
		}
	</script>
	<?php titlepag(); ?>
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
			<button type="button" onClick="location.href='inve-greservas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="inve-greservasbuscar.php">
		<?php if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
		}
		if ($_POST['oculto'] == "7") {
			$sql = "UPDATE  almreservas SET estado = 'DEL' WHERE codigo=$_POST[elimina];";
			view($sql);
			$sql = "UPDATE  almreservas_det SET estado = 'DEL' WHERE codreserva=$_POST[elimina];";
			view($sql);
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="5">:: Buscar Reservas</td>
				<td class="cerrar" style="width:7%;"><a href="inve-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2cm;">c&oacute;digo:</td>
				<td style="width:15%;"><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:100%;"></td>
				<td class="saludo1" style="width:2cm;">.: Solicitante:</td>
				<td style="width:12%;"><input type="text" name="responsable" id="responsable" value="<?php echo $_POST['responsable'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="guiabuscar('1');" style="width:80%" />&nbsp;<a href="#" onClick="despliegamodal2('visible');"><img src="imagenes/buscarep.png" /></a></td>
				<td><input type="text" name="nresponsable" id="nresponsable" value="<?php echo $_POST['nresponsable'] ?>" style="width:60%;text-transform:uppercase" readonly />&nbsp;<input type="submit" name="Submit" value="&nbsp;Buscar&nbsp;"></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="elimina" id="elimina">
		<input type="hidden" name="cargotercero" id="cargotercero">
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantalla" style="height:69.5%; width:99.6%; overflow-x:hidden;">
			<?php
			$crit1 = " ";
			$crit2 = " ";
			if ($_POST['nombre'] != "") {
				$crit1 = "WHERE codigo LIKE '%$_POST[nombre]%'";
			}
			if ($_POST['responsable'] != "") {
				if ($_POST['nombre'] != "") {
					$crit2 = "AND solicitante LIKE '%$_POST[responsable]%'";
				} else {
					$crit2 = "WHERE solicitante LIKE '%$_POST[responsable]%'";
				}
			}
			$sqlr = "SELECT * FROM almreservas $crit1 $crit2";
			$resp = mysql_query($sqlr, $linkbd);
			$_POST['numtop'] = mysql_num_rows($resp);
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			$sqlr = "SELECT * FROM almreservas $crit1 $crit2 ORDER BY codigo LIMIT $_POST[numpos],$_POST[numres]";
			$resp = mysql_query($sqlr, $linkbd);
			$con = 1;
			$numcontrol = $_POST['nummul'] + 1;
			if ($nuncilumnas == $numcontrol) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if ($_POST['numpos'] == 0) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			echo "
                    <table class='inicio' align='center' width='80%'>
                        <tr>
							<td colspan='9' class='titulos'>.: Resultados Busqueda: <label style='float:right;'>::<img src='imagenes/sema_azulON.jpg' style='width:16px'/>&nbsp;Reserva Entregada&nbsp;&nbsp;::<img src='imagenes/sema_verdeON.jpg' style='width:16px'/>&nbsp;Reserva Activa&nbsp;&nbsp;::<img src='imagenes/sema_rojoON.jpg' style='width:16px'/>&nbsp;Reserva Cancelada&nbsp;&nbsp;::<img src='imagenes/candado.png' style='width:15px'/>&nbsp;Bloqueo por Usuario&nbsp;&nbsp;&nbsp;</label></td>
							<td class='submenu'>
								<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
									<option value='10'";
			if ($_POST['renumres'] == '10') {
				echo 'selected';
			}
			echo ">10</option>
									<option value='20'";
			if ($_POST['renumres'] == '20') {
				echo 'selected';
			}
			echo ">20</option>
									<option value='30'";
			if ($_POST['renumres'] == '30') {
				echo 'selected';
			}
			echo ">30</option>
									<option value='50'";
			if ($_POST['renumres'] == '50') {
				echo 'selected';
			}
			echo ">50</option>
									<option value='100'";
			if ($_POST['renumres'] == '100') {
				echo 'selected';
			}
			echo ">100</option>
								</select>
							</td>
						</tr>
                        <tr><td colspan='9'>Bodegas Encontrados: $_POST[numtop]</td>
							
						</tr>
                        <tr>
                            <td class='titulos2'>C&oacute;digo</td>
                            <td class='titulos2'>Fecha</td>
							<td class='titulos2'>Solicitante</td>
							<td class='titulos2'>Dependencia</td>
							<td class='titulos2'>Articulo</td>
							<td class='titulos2'>Cantidad</td>
							<td class='titulos2'>U.M</td>
							<td class='titulos2' width='4%'>Estado</td>
                            <td class='titulos2' width='4%'>Editar</td>
							<td class='titulos2' width='4%'>Cancelar</td>
                        </tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			while ($row = mysql_fetch_row($resp)) {
				$dependencia = buscarareatrabajo($row[3]);
				$tercero = buscatercero($row[2]);
				$sqlr2 = "SELECT * FROM almreservas_det WHERE codreserva='$row[0]'";
				$resp2 = mysql_query($sqlr2, $linkbd);
				$row2 = mysql_fetch_row($resp2);
				$ntr2 = mysql_num_rows($resp2);
				$codarticulo = substr($row2[1], -5);
				$sqlr3 = "SELECT nombre FROM almarticulos WHERE estado='S' AND codigo='$codarticulo'";
				$row3 = mysql_fetch_row(mysql_query($sqlr3, $linkbd));
				$narticulo = $row3[0];
				$imganu = "<a href='#' onclick='anular($row[0])' ><img src='imagenes/anular.png' title='Anular' style='width:24px'/></a>";
				$imgedi = "<a href='inve-greservaseditar.php?idreserva=$row[0]'><img src='imagenes/b_edit.png' title='Editar'></a>";
				switch ($row[5]) {
					case "S":
						$imgsem = "<img src='imagenes/sema_verdeON.jpg' title='Activa' style='width:21px'/>";
						break;
					case "ENT":
						$imgsem = "<img src='imagenes/sema_azulON.jpg' title='Entregada' style='width:21px'/>";
						$imganu = "<img src='imagenes/anulard.png' title='Imposible Anular' style='width:24px'/>";
						$imgedi = "<img src='imagenes/b_editd.png' title='Imposible Editar' />";
						break;

					case "DEL":
						$imgsem = "<img src='imagenes/sema_rojoON.jpg' title='Anulada' style='width:21px'/>";
						$imgedi = "<img src='imagenes/b_editd.png' title='Imposible Editar' />";
						$imganu = "<img src='imagenes/anulard.png' title=' Ya Anulada' style='width:24px'/>";
						break;
				}
				if ($row[2] != $_SESSION['cedulausu']) {
					$imganu = "<img src='imagenes/candado.png' title='Solo Usuario Solicitante' style='width:22px'/>";
					$imgedi = "<img src='imagenes/candado.png' title='Solo Usuario Solicitante' style='width:22px'/>";
				}
				echo "
                        <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick='redirecciona($row[0])' style='text-transform:uppercase'>
                            <td rowspan='$ntr2'>$row[0]</td>
                            <td rowspan='$ntr2'>$row[1]</td>
                            <td rowspan='$ntr2'>$tercero</td>
                            <td rowspan='$ntr2'>$dependencia</td>
							<td>$narticulo</td>
							<td style='text-align:right;'>" . number_format($row2[4], 0, ',', '.') . "</td>
							<td>$row2[6]</td>
							<td rowspan='$ntr2' style='text-align:center;'>$imgsem</td>
                            <td rowspan='$ntr2' style='text-align:center;'>$imgedi</td>
							<td rowspan='$ntr2' style='text-align:center;'>$imganu</td>
                        </tr>";
				if ($ntr2 != 1) {
					while ($row2 = mysql_fetch_row($resp2)) {
						$codarticulo = substr($row2[1], -5);
						$sqlr3 = "SELECT nombre FROM almarticulos WHERE estado='S' AND codigo='$codarticulo'";
						$row3 = mysql_fetch_row(mysql_query($sqlr3, $linkbd));
						$narticulo = $row3[0];
						echo "
									<tr class='$iter' style='text-transform:uppercase'>
										<td>$narticulo</td>
										<td style='text-align:right;'>" . number_format($row2[4], 0, ',', '.') . "</td>
									</tr>";
					}
				}


				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "
						</table>
						<table class='inicio'>
							<tr>
								<td style='text-align:center;'>
									<a href='#'>$imagensback</a>&nbsp;
									<a href='#'>$imagenback</a>&nbsp;&nbsp;";
			if ($nuncilumnas <= 9) {
				$numfin = $nuncilumnas;
			} else {
				$numfin = 9;
			}
			for ($xx = 1; $xx <= $numfin; $xx++) {
				if ($numcontrol <= 9) {
					$numx = $xx;
				} else {
					$numx = $xx + ($numcontrol - 9);
				}
				if ($numcontrol == $numx) {
					echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
				} else {
					echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
				}
			}
			echo "		&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
								</td>
							</tr>
						</table>";
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
</body>

</html>