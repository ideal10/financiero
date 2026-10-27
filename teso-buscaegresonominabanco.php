<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: SPID - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function verUltimaPos(idcta, filas, filtro) {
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
			location.href = "teso-egresonominabancover.php?idegre=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Anular El Egreso No " + idr)) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

		function pdf() {
			document.form2.action = "teso-pdfconsignaciones.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function iratras() {
			window.location = 'teso-modificabancos.php';
		}
	</script>
	<?php
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") {
		$scrtop = 0;
	}
	echo "<script> window.onload=function(){ $('#divdet').scrollTop(" . $scrtop . ") }</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
	?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='teso-egresonomina.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>

	<?php
	if ($_GET['numpag'] != "") {
		$oculto = $_POST['oculto'];
		if ($oculto != 2) {
			$_POST['numres'] = $_GET['limreg'];
			$_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag'] - 1);
			$_POST['nummul'] = $_GET['numpag'] - 1;
		}
	} else {
		if ($_POST['nummul'] == "") {
			$_POST['numres'] = 10;
			$_POST['numpos'] = 0;
			$_POST['nummul'] = 0;
		}
	}
	?>
	<form name="form2" method="post" action="teso-buscaegresonominabanco.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['tabgroup1'] = 1;
		}
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;
			case 2:
				$check2 = 'checked';
				break;
			case 3:
				$check3 = 'checked';
				break;
		}
		?>
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="3">:. Buscar Pagos Nomina</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:4cm;">N&uacute;mero de Pago:</td>
				<td style="width:15%;"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:98%;" /></td>
				<td><input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
				<input type="hidden" name="oculto" id="oculto" value="1">
				<input type="hidden" name="var1" value=<?php echo $_POST['var1']; ?>>
			</tr>
		</table>
		<div class="tabsmeci" style="height:68.5%; width:99.6%; overflow-x:hidden;" id="divdet">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Pagos Nomina General</label>
				<div class="content" style="overflow-x:hidden;" id="divdet">
					<?php
					$oculto = $_POST['oculto'];
					/* if($_POST['oculto'] == 2){
								$sqlr = "SELECT * FROM tesoegresos WHERE id_egreso=$_POST[var1]";
								$resp = mysqli_query($linkbd,$sqlr);
								$row = ($resp ? mysqli_fetch_row($resp) : null);
								$op = $row[2];
								$vpa = $row[7];
								//********Comprobante contable en 000000000000
								$sqlr = "UPDATE comprobante_cab SET total_debito = 0, total_credito = 0, estado = '0' WHERE tipo_comp = '17' AND numerotipo = '$row[0]'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE comprobante_det SET valdebito = 0, valcredito = 0 WHERE id_comp = '17 $row[0]'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE pptocomprobante_cab SET estado = '0' WHERE tipo_comp = '10' AND numerotipo = '$row[0]'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE tesoordenpago SET estado = 'S' WHERE id_orden = '$op'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE tesoegresosnomina SET estado = 'N' WHERE id_egreso = '$_POST[var1]'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE tesoegresos SET estado = 'N' WHERE id_egreso = '$_POST[var1]'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "SELECT * FROM tesoegresosnomina_det WHERE id_egreso = '$_POST[var1]'";
								$res = mysqli_query($linkbd,$sqlr);
								while($row=($res ? mysqli_fetch_row($res) : null)){
									if($row[3]=='N'){
										$sqlru = "UPDATE humnomina_det SET estado='S' WHERE id_nom=$_POST[var1] AND cedulanit=$row[4]";
										mysqli_query($linkbd,$sqlru);
									}else if($row[3]=='SE' || $row[3]=='PR' || $row[3]=='PE' || $row[3]=='SR'){
										$sqlru = "UPDATE humnomina_saludpension SET estado='S' WHERE id_nom=$_POST[var1] AND tercero=$row[4]";
										mysqli_query($linkbd,$sqlru);
									}else if($row[3]=='F'){
										$sqlru = "UPDATE humnomina_parafiscales SET estado='S' WHERE id_nom=$_POST[var1] AND valor=$row[8]";
										mysqli_query($linkbd,$sqlru);
									}
								}
							}   */
					$crit1 = "";
					if ($_POST['nombre'] != "")
						$crit1 = "AND concat_ws(' ', id_egreso) LIKE '%$_POST[nombre]%'";
					$sqlr = "SELECT * FROM tesoegresosnomina WHERE id_egreso>-1 $crit1 ORDER BY id_egreso DESC";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);
					$_POST['numtop'] = $ntr;
					$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
					$cond2 = "";
					if ($_POST['numres'] != "-1") {
						$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
					}
					$sqlr = "SELECT * FROM tesoegresosnomina WHERE id_egreso>-1 $crit1 ORDER BY id_egreso DESC $cond2";
					$resp = mysqli_query($linkbd, $sqlr);
					$con = 1;
					$numcontrol = $_POST['nummul'] + 1;
					if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
						$imagenforward = "<img src='imagenes/forward02.png' class='icomen2n'/>";
						$imagensforward = "<img src='imagenes/skip_forward02.png' class='icomen1n'/>";
					} else {
						$imagenforward = "<img src='imagenes/forward01.png' class='icomen2' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward = "<img src='imagenes/skip_forward01.png' class='icomen1' title='Fin' onClick='saltocol(\"$nuncilumnas\")'/>";
					}
					if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
						$imagenback = "<img src='imagenes/back02.png' class='icomen2n'>";
						$imagensback = "<img src='imagenes/skip_back02.png' class='icomen1n'/>";
					} else {
						$imagenback = "<img src='imagenes/back01.png' class='icomen2' title='Anterior' onClick='numanterior();'>";
						$imagensback = "<img src='imagenes/skip_back01.png' class='icomen1' title='Inicio' onClick='saltocol(\"1\")'/>";
					}
					$con = 1;
					echo "
							<table class='inicio' align='center' >
								<tr>
									<td colspan='10' class='titulos'>.: Resultados Busqueda:</td>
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
											<option value='-1'";
					if ($_POST['renumres'] == '-1') {
						echo 'selected';
					}
					echo ">Todos</option>
										</select>
									</td>
								</tr>
								<tr>
									<td colspan='11'>Pagos Encontrados: $ntr</td>
								</tr>
								<tr>
									<td  class='titulos2'>Egreso</td>
									<td  class='titulos2'>Nomina</td>
									<td class='titulos2'>Nombre</td>
									<td class='titulos2'>Fecha</td>
									<td class='titulos2'>Banco</td>
									<td class='titulos2'>Cuenta</td>
									<td class='titulos2'>Valor</td>
									<td class='titulos2'>Concepto</td>
									<td class='titulos2' width='5%'><center>Estado</td>
									<td class='titulos2' width='5%'><center>Anular</td>
									<td class='titulos2' width='5%'><center>Ver</td>
								</tr>";
					$iter = 'zebra1';
					$iter2 = 'zebra2';
					$filas = 1;
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$ntr = buscatercero($row[11]);
						$banco = buscatercero(buscabanco($row[9]));
						if ($gidcta != "") {
							if ($gidcta == $row[0]) {
								$estilo = 'background-color:yellow';
							} else {
								$estilo = "";
							}
						} else {
							$estilo = "";
						}
						$idcta = "'$row[0]'";
						$numfil = "'$filas'";
						$filtro = "'$_POST[nombre]'";
						if ($row[13] == 'S') {
							$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
							$coloracti = "#0F0";
							$_POST['lswitch1'][$row[0]] = 0;
							$iconanu = "<img src='imagenes/anular.png' onClick=\"eliminar($row[0])\" class='icoop' title='Anular'/>";
						} else {
							$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
							$coloracti = "#C00";
							$_POST['lswitch1'][$row[0]] = 1;
						}
						echo "
								<tr class='$iter' onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
									<td>$row[0]</td>
									<td>$row[2]</td>
									<td>$row[11] - $ntr</td>
									<td>$row[3]</td>
									<td>$banco</td>
									<td>$row[12]</td>
									<td>" . number_format($row[7], 2) . "</td>
									<td>" . strtoupper($row[8]) . "</td>
									<td style='text-align:center;'><img $imgsem style='width:20px'/></td>
									<td style='text-align:center;'>$iconanu</td>
									<td style='text-align:center;'><img src='imagenes/lupa02.png' class='icoop' title='Ver' onClick=\"verUltimaPos($idcta, $numfil, $filtro)\"/></td>
								</tr>";
						$con += 1;
						$filas++;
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
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Pagos Nomina Modificados</label>
				<div class="content" style="overflow-x:hidden;" id="divdet">
					<?php
					$oculto = $_POST['oculto'];
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					$_POST['vigencia'] = $vigusu;
					if ($_POST['oculto'] == 2) {
						$sqlr = "SELECT * FROM tesoegresos WHERE id_egreso = $_POST[var1]";
						$resp = mysqli_query($linkbd, $sqlr);
						$row = ($resp ? mysqli_fetch_row($resp) : null);
						$op = $row[2];
						$vpa = $row[7];
						//********Comprobante contable en 000000000000
						$sqlr = "UPDATE comprobante_cab SET total_debito=0, total_credito=0, estado='0' WHERE tipo_comp = '17' AND numerotipo = '$row[0]'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "UPDATE comprobante_det SET valdebito = 0, valcredito = 0 WHERE id_comp = '17 $row[0]'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "UPDATE pptocomprobante_cab SET estado = '0' WHERE tipo_comp = '10' AND numerotipo = '$row[0]'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "UPDATE tesoordenpago  SET estado='S' WHERE id_orden = '$op'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "UPDATE tesoegresosnomina SET estado='N' WHERE id_egreso = '$_POST[var1]'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "UPDATE tesoegresos SET estado = 'N' WHERE id_egreso = '$_POST[var1]'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "SELECT * FROM tesoegresosnomina_det WHERE id_egreso = '$_POST[var1]'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							if ($row[3] == 'N') {
								$sqlru = "UPDATE humnomina_det SET estado='S' WHERE id_nom=$_POST[var1] AND cedulanit=$row[4]";
								mysqli_query($linkbd, $sqlru);
							} else if ($row[3] == 'SE' || $row[3] == 'PR' || $row[3] == 'PE' || $row[3] == 'SR') {
								$sqlru = "UPDATE humnomina_saludpension SET estado='S' WHERE id_nom=$_POST[var1] AND tercero=$row[4]";
								mysqli_query($linkbd, $sqlru);
							} else if ($row[3] == 'F') {
								$sqlru = "UPDATE humnomina_parafiscales SET estado='S' WHERE id_nom=$_POST[var1] AND valor=$row[8]";
								mysqli_query($linkbd, $sqlru);
							}
						}
					}
					$crit1 = "";
					$crit2 = "";
					if ($_POST['numero'] != "") {
						$crit1 = "AND concat_ws(' ', tesoegresosnomina.id_egreso, tesoegresosnomina.id_orden, tesoegresosnomina.concepto) LIKE '%$_POST[numero]%'";
					}
					if ($_POST['nombre'] != "") {
						$crit2 = "AND EXISTS (SELECT cedulanit FROM terceros WHERE concat_ws(' ', nombre1,nombre2,apellido1,apellido2,razonsocial,cedulanit) LIKE '%$_POST[nombre]%' AND terceros.cedulanit = tesoegresosnomina.tercero)";
					}
					$sqlr = "SELECT * FROM tesoegresosnomina,tesoegresosnomina_banco WHERE tesoegresosnomina.id_egreso>-1 AND tesoegresosnomina_banco.id_egreso=tesoegresosnomina.id_egreso $crit1 $crit2 and tesoegresosnomina.vigencia=$vigusu";
					$resp = mysqli_query($linkbd, $sqlr);
					$_POST['numtop'] = ($resp ? mysqli_num_rows($resp) : 0);
					$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
					$cond2 = "";
					if ($_POST['numres'] != "-1") {
						$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
					}
					$sqlr = "SELECT tesoegresosnomina.id_egreso,tesoegresosnomina.id_orden,tesoegresosnomina.fecha,tesoegresosnomina_banco.fecha_mod,tesoegresosnomina_banco.banco_ant,tesoegresosnomina_banco.banco_nu,tesoegresosnomina.tercero FROM tesoegresosnomina,tesoegresosnomina_banco WHERE tesoegresosnomina.id_egreso>-1 AND tesoegresosnomina_banco.id_egreso=tesoegresosnomina.id_egreso $crit1 $crit2  ORDER BY tesoegresosnomina.id_egreso DESC $cond2";
					$resp = mysqli_query($linkbd, $sqlr);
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
					$ntips1 = 7;
					$ntips2 = 9;
					if ($_SESSION["preditar"] != 1) {
						$ntips1 = $ntips1 - 1;
						$ntips2 = $ntips2 - 1;
					}
					if ($_SESSION["preliminar"] != 1) {
						$ntips1 = $ntips1 - 1;
						$ntips2 = $ntips2 - 1;
					}
					echo "
							<table class='inicio' align='center' >
								<tr>
									<td colspan='$ntips1' class='titulos'>.: Resultados Busqueda:</td>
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
											<option value='-1'";
					if ($_POST['renumres'] == '-1') {
						echo 'selected';
					}
					echo ">Todos</option>
										</select>
									</td>
								</tr>
								<tr><td colspan='$ntips2'>Pagos Encontrados: $_POST[numtop]</td></tr>
								<tr>
									<td class='titulos2'>Egreso</td>
									<td class='titulos2'>Nomina</td>
									<td class='titulos2'>Nombre</td>
									<td class='titulos2' width='6%'>Fecha Original</td>
									<td class='titulos2' style='text-align:center' width='6%'>Fecha Modificacion</td>
									<td class='titulos2' style='text-align:center'>Banco Ant.</td>
									<td class='titulos2' style='text-align:center'>Banco Nue.</td>";
					if ($_SESSION["preditar"] == 1) {
						echo "<td class='titulos2' width='4%'><center>Ver</td>";
					}
					echo "</tr>";
					$iter = 'zebra1';
					$iter2 = 'zebra2';
					$filas = 1;
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$ntr = buscatercero($row[6]);
						if ($gidcta != "") {
							if ($gidcta == $row[0]) {
								$estilo = 'background-color:yellow';
							} else {
								$estilo = "";
							}
						} else {
							$estilo = "";
						}
						$idcta = "'" . $row[0] . "'";
						$numfil = "'" . $filas . "'";
						$filtro1 = "'" . $_POST['numero'] . "'";
						$filtro2 = "'" . $_POST['nombre'] . "'";
						if ($_SESSION["preditar"] == 1) {
							echo "<tr class='$iter' onDblClick=\"verUltimaPos($idcta, $numfil, $filtro1, $filtro2)\" style='text-transform:uppercase; '>";
						} else {
							echo "<tr class='$iter' style='text-transform:uppercase; $estilo'>";
						}
						echo "
									<td >$row[0]</td>
									<td >$row[1]</td>
									<td >$ntr</td>
									<td >$row[2]</td>
									<td >$row[3]</td>
									<td ><center>$row[4]</center></td>
									<td ><center>$row[5]</center></td>";
						switch ($row[13]) {
							case "S":
								echo "<td ><center><img src='imagenes/confirm.png'></center></td>";
								break;
							case "P":
								echo "<td ><center><img src='imagenes/dinero3.png'></center></td>";
								break;
							case "N":
								echo "<td ><center><img src='imagenes/del3.png'></center></td>";
								break;
							case "R":
								echo "<td ><center><img src='imagenes/reversado.png' style='width:18px'></center></td>";
								break;
						}
						if ($_SESSION["preditar"] == 1) {
							echo "<td style='text-align:center;'>
											<a onClick=\"verUltimaPos($idcta, $numfil, $filtro1, $filtro2)\" style='cursor:pointer;'>
												<img src='imagenes/lupa02.png' style='width:18px' title='Ver'>
											</a>
										</td>";
						}
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
					if ($_POST['numtop'] == 0) {
						echo "
								<table class='inicio'>
									<tr>
										<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda $tibusqueda<img src='imagenes\alert.png' style='width:25px'></td>
									</tr>
								</table>";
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
			</div>
		</div>
	</form>
</body>

</html>