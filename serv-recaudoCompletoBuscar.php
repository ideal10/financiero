<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
session_start();
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html;" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function verUltimaPos(idcta, corte, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == "")) {
				numpag = 0;
			}
			if ((limreg == 0) || (limreg == "")) {
				limreg = 10;
			}
			numpag++;
			location.href = "serv-recaudoCompletoVisualizar.php?idban=" + idcta + "&corte=" + corte + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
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
						document.getElementById('ventanam').src = "ventana-consulta2.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function funcionmensaje() {}

		function respuestaconsulta(estado, pregunta) {
			if (estado == "S") {
				switch (pregunta) {
					case "1":
						document.form2.cambioestado.value = "1";
						break;
					case "2":
						document.form2.cambioestado.value = "0";
						break;
				}
			} else {
				switch (pregunta) {
					case "1":
						document.form2.nocambioestado.value = "1";
						break;
					case "2":
						document.form2.nocambioestado.value = "0";
						break;
				}
			}
			document.form2.submit();
		}
	</script>
	<?php
	titlepag();
	$scrtop = @$_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
				window.onload=function(){
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
	$gidcta = @$_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
	?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("serv");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("serv"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='serv-recaudoCompleto.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='serv-recaudoCompletoBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-menuRecaudo.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<?php
	if (@$_POST['oculto'] == "") {
		$_POST['numres'] = 10;
		$_POST['numpos'] = 0;
		$_POST['nummul'] = 0;
	}
	if (@$_GET['numpag'] != "") {
		if (@$_POST['oculto'] != 2) {
			$_POST['numres'] = $_GET['limreg'];
			$_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag'] - 1);
			$_POST['nummul'] = $_GET['numpag'] - 1;
		}
	} else {
		if (@$_POST['nummul'] == "") {
			$_POST['numres'] = 10;
			$_POST['numpos'] = 0;
			$_POST['nummul'] = 0;
		}
	}
	?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<input type="hidden" name="numres" id="numres" value="<?php echo @$_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo @$_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo @$_POST['nummul']; ?>" />
		<input type="hidden" name="oculto" id="oculto" value="1">

		<table class="inicio">
			<tr>
				<td class="titulos" colspan="7">:: Buscar Recibo de Caja</td>
				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style='width:4cm;'>:: C&oacute;digo Factura:</td>

				<td>
					<input type="search" name="codigoFactura" id="codigoFactura" value="<?php echo @$_POST['codigoFactura']; ?>" style='width:100%;height:30px;' onkeydown="if (event.keyCode == 13){document.getElementById('filtro').click()}" ; />
				</td>

				<td class="tamano01" style='width:4cm;'>:: C&oacute;digo Usuario:</td>

				<td>
					<input type="search" name="codigoUsuario" id="codigoUsuario" value="<?php echo @$_POST['codigoUsuario']; ?>" style='width:100%;height:30px;' onkeydown="if (event.keyCode == 13){document.getElementById('filtro').click()}" ; />
				</td>

				<td class="tamano01" style='width:4cm;'>:: Nombre Usuario:</td>

				<td>
					<input type="search" name="nombreUsuario" id="nombreUsuario" value="<?php echo @$_POST['nombreUsuario']; ?>" style='width:100%;height:30px;' onkeydown="if (event.keyCode == 13){document.getElementById('filtro').click()}" ; />
				</td>

				<td style="padding-bottom:0px"><em class="botonflecha" id="filtro" onClick="limbusquedas();">Buscar</em></td>

			</tr>

		</table>

		<div class="subpantallac5" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
			<?php


			if (@$_POST['codigoUsuario'] != '') {
				$crit1 = "AND concat_ws('', C.cod_usuario) LIKE '%" . $_POST['codigoUsuario'] . "%' ";
			}


			if (@$_POST['codigoFactura'] != '') {
				$crit1 = "AND D.numero_facturacion = '" . $_POST['codigoFactura'] . "' ";
			}

			if (@$_POST['nombreUsuario'] != '') {

				$nombredividido = [];
				$nombredividido = explode(" ", $_POST['nombreUsuario']);

				for ($i = 0; $i < count($nombredividido); $i++) {
					$busqueda = '';
					$busqueda = "AND concat_ws(' ', T.nombre1, T.nombre2, T.apellido1, T.apellido2, T.razonsocial) LIKE '%$nombredividido[$i]%' ";

					$crit1 = $crit1 . $busqueda;
				}
			}

			$sqlr = "SELECT R.consecutivo, D.id_corte, R.numero_factura, C.cod_usuario, R.valor_pago, R.id_cliente, R.estado, R.fecha, T.nombre1, T.nombre2, T.apellido1, T.apellido2, T.razonsocial FROM srvrecibo_caja AS R INNER JOIN srvcortes_detalle AS D ON R.numero_factura = D.numero_facturacion INNER JOIN srvclientes AS C ON R.id_cliente = C.id INNER JOIN srvclientes AS SC ON D.id_cliente = SC.id INNER JOIN terceros AS T ON SC.id_tercero = T.id_tercero $crit1 ORDER BY R.consecutivo DESC $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$_POST['numtop'] = mysqli_num_rows($resp);
			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
			$cond2 = "";

			if (@$_POST['numres'] != "-1") {
				$cond2 = "LIMIT " . $_POST['numpos'] . ", " . $_POST['numres'];
			}

			$sqlr = "SELECT R.consecutivo, D.id_corte, R.numero_factura, C.cod_usuario, R.valor_pago, R.id_cliente, R.estado, R.fecha, T.nombre1, T.nombre2, T.apellido1, T.apellido2, T.razonsocial, T.cedulanit FROM srvrecibo_caja AS R INNER JOIN srvcortes_detalle AS D ON R.numero_factura = D.numero_facturacion INNER JOIN srvclientes AS C ON R.id_cliente = C.id INNER JOIN srvclientes AS SC ON D.id_cliente = SC.id INNER JOIN terceros AS T ON SC.id_tercero = T.id_tercero WHERE R.consecutivo != '' $crit1 ORDER BY R.consecutivo DESC $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$con = 1;
			$numcontrol = $_POST['nummul'] + 1;

			if (($nuncilumnas == $numcontrol) || (@$_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if ((@$_POST['numpos'] == 0) || (@$_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
			}
			$con = 1;
			echo "
					<table class='inicio'>
						<tr>
							<td colspan='10' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu'>
							<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
								<option value='10'";
			if (@$_POST['renumres'] == '10') {
				echo 'selected';
			}
			echo ">10</option>
								<option value='20'";
			if (@$_POST['renumres'] == '20') {
				echo 'selected';
			}
			echo ">20</option>
								<option value='30'";
			if (@$_POST['renumres'] == '30') {
				echo 'selected';
			}
			echo ">30</option>
								<option value='50'";
			if (@$_POST['renumres'] == '50') {
				echo 'selected';
			}
			echo ">50</option>
								<option value='100'";
			if (@$_POST['renumres'] == '100') {
				echo 'selected';
			}
			echo ">100</option>
								<option value='-1'";
			if (@$_POST['renumres'] == '-1') {
				echo 'selected';
			}
			echo ">Todos</option>
							</select>
						</td>
						</tr>
						<tr><td colspan='11'>Facturas Encontradas: " . $_POST['numtop'] . "</td></tr>
						<tr>
							<td class='titulos2' height: 30px;'>Consecutivo</td>
							<td class='titulos2' style='text-align:center'>Fecha</td>
                            <td class='titulos2'>N&deg; Corte</td>
							<td class='titulos2'>C&oacute;digo Factura</td>
							<td class='titulos2'>ID Cliente</td>
							<td class='titulos2'>Cod usuario</td>
                            <td class='titulos2'>Nombre Usuario</td>
                            <td class='titulos2' style='text-align:center'>N&deg; Documento</td>
                            <td class='titulos2' style='text-align:center'>Direcci&oacute;n</td>
                            <td class='titulos2' style='text-align:center'>Total Pago</td>
							<td class='titulos2' style='text-align:center'>Estado</td>
						</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			$filas = 1;
			while ($row = mysqli_fetch_row($resp)) {
				if ($row[12] == '') {

					$nombreCliente = $row[8] . ' ' . $row[9] . ' ' . $row[10] . ' ' . $row[11];
				} else {

					$nombreCliente = $row[12];
				}

				$documentoCliente = $row[13];

				$sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = '$row[5]' ";
				$respDireccion = mysqli_query($linkbd, $sqlDireccion);
				$rowDireccion = mysqli_fetch_row($respDireccion);

				if ($gidcta != "") {
					if ($gidcta == $row[0]) {
						$estilo = 'background-color:yellow';
					} else {
						$estilo = "";
					}
				} else {
					$estilo = "";
				}

				switch ($row[6]) {
					case 'S':
						$imgsem = "<img src='imagenes/sema_verdeON.jpg' title='Pago Realizado' style='width:20px;'/>";
						break;
					case 'N':
						$imgsem = "<img src='imagenes/sema_rojoON.jpg' title='Factura reversada' style='width:20px;'/>";
						break;
					default:
						$imgsem = "";
				}

				$idcta  = "'$row[0]'";
				$corte  = "'$row[2]'";
				$numfil = "'$filas'";
				$filtro = "'" . @$_POST['nombre'] . "'";

				echo "
							<tr class='$iter' onDblClick=\"verUltimaPos($idcta, $corte, $numfil, $filtro)\" style='text-transform:uppercase; $estilo'>
								<td class='' style='height: 35px;text-align:center;'>$row[0]</td>
								<td class='' style='text-align:center;'>$row[7]</td>
								<td class='' style='text-align:center;'>$row[1]</td>
								<td class='' style='text-align:center;'>$row[2]</td>
								<td class='' style='text-align:center;'>$row[5]</td>
								<td class='' style='text-align:center;'>$row[3]</td>
                                <td class=''>$nombreCliente</td>
                                <td class='' style='text-align:center;'>$documentoCliente</td>
                                <td class='' style='text-align:center;'>$rowDireccion[0]</td>
                                <td class='' style='text-align:center;'>$row[4]</td>
								<td class='' style='text-align:center;'>$imgsem</td>
							</tr>";

				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
				$filas++;
			}
			if (@$_POST['numtop'] == 0) {
				echo "
							<table class='inicio'>
								<tr>
									<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda<img src='imagenes\alert.png' style='width:25px'></td>
								</tr>
							</table>";
			}
			echo "
					</table>
					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a>$imagensback</a>&nbsp;
								<a>$imagenback</a>&nbsp;&nbsp;";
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
					echo "<a onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";
				} else {
					echo "<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";
				}
			}
			echo "			&nbsp;&nbsp;<a>$imagenforward</a>
								&nbsp;<a>$imagensforward</a>
							</td>
						</tr>
					</table>";
			?>
			<input type="hidden" name="ocules" id="ocules" value="<?php echo @$_POST['ocules']; ?>">
			<input type="hidden" name="actdes" id="actdes" value="<?php echo @$_POST['actdes']; ?>">
			<input type="hidden" name="numtop" id="numtop" value="<?php echo @$_POST['numtop']; ?>" />
	</form>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>
</body>

</html>