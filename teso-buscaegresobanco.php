<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script>
		function eliminar(idr) {
			Swal.fire({
				icon: 'question',
				title: 'Esta Seguro de Eliminar El Egreso N° ' + idr,
				showDenyButton: true,
				confirmButtonText: 'Guardar',
				confirmButtonColor: '#01CC42',
				denyButtonText: 'Cancelar',
				denyButtonColor: '#FF121A',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.form2.oculto.value = 2;
						document.form2.var1.value = idr;
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire({
							icon: 'info',
							title: 'No se elimino el egreso N°' + idr,
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 2500
						});
					}
				}
			)
		}

		function verUltimaPos(idcta, filas, filtro1, filtro2) {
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
			location.href = "teso-egresobancover.php?idegre=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro1=" + filtro1 + "&filtro2=" + filtro2;
		}

		function iratras() {
			window.location = 'teso-modificabancos.php';
		}
	</script>
	<?php
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>window.onload=function(){ $('#divdet').scrollTop(" . $scrtop . ")}</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro1']))
		$_POST['numero'] = $_GET['filtro1'];
	if (isset($_GET['filtro2']))
		$_POST['nombre'] = $_GET['filtro2'];
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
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
		<button type="button" onClick="<?php echo paginasnuevas("teso"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
	<form name="form2" method="post" action="teso-buscaegresobanco.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['iddeshff'] = 0;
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
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="6">:. Buscar Pagos</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:5cm;">N&deg; Egreso o Concepto:</td>
				<td style="width:35%;"><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:100%;"></td>
				<td class="tamano01" style="width:2cm;">Tercero: </td>
				<td>
					<input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:100%;">
				</td>
				<td style="padding-bottom:0px"><em class="botonflechaverde" onClick="limbusquedas();">Buscar</em></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="var1" value=<?php echo $_POST['var1']; ?>>
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="tabsmeci" style="height:64.5%; width:99.6%;">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">Pagos General</label>
				<div class="content" style="overflow-x:hidden;" id="divdet">
					<?php
					$oculto = $_POST['oculto'];
					$_POST['vigencia'] = $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					if ($_POST['oculto'] == 2) {
						/* $sqlr="SELECT * FROM tesoegresos WHERE id_egreso = ".$_POST['var1']." AND tipo_mov = '201' ";
								$resp = mysqli_query($linkbd,$sqlr);
								$row=($resp ? mysqli_fetch_row($resp) : null);
								$op=$row[2];
								$vpa=$row[7];
								//********Comprobante contable en 000000000000
								$sqlr = "UPDATE comprobante_cab SET total_debito = 0, total_credito = 0, estado = '0' WHERE tipo_comp = '6' AND numerotipo = $row[0]";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE comprobante_det SET valdebito = 0, valcredito = 0 WHERE id_comp = '6 $row[0]'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE pptocomprobante_cab SET estado = '0' WHERE tipo_comp = '11' AND numerotipo = $row[0]";
								mysqli_query($linkbd,$sqlr);
								//********RETENCIONES
								$sqlr = "DELETE FROM pptoretencionpago WHERE idrecibo = $row[0] AND vigencia = '".$_SESSION['vigencia']."'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "DELETE FROM pptorecibopagoppto WHERE idrecibo = $row[0] AND vigencia = '".$_SESSION['vigencia']."'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE tesoordenpago SET estado = 'S' WHERE id_orden = $op AND tipo_mov = '201'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE tesoegresos SET estado = 'N' WHERE id_egreso = ".$_POST['var1']." and tipo_mov = '201'";
								mysqli_query($linkbd,$sqlr); */
					}
					$crit1 = "";
					$crit2 = "";
					if ($_POST['numero'] != "") {
						$crit1 = " AND concat_ws(' ', id_egreso, concepto) LIKE '%" . $_POST['numero'] . "%'";
					}
					if ($_POST['nombre'] != "") {
						$crit2 = "AND EXISTS (SELECT cedulanit FROM terceros WHERE concat_ws(' ', nombre1,nombre2,apellido1,apellido2,razonsocial,cedulanit) LIKE '%$_POST[nombre]%' AND terceros.cedulanit = tesoegresos.tercero)";
					}
					$sqlr = "SELECT * FROM tesoegresos WHERE id_egreso>-1 $crit1 $crit2 AND tipo_mov = '201' AND estado='S'";
					$resp = mysqli_query($linkbd, $sqlr);
					$_POST['numtop'] = ($resp ? mysqli_num_rows($resp) : 0);
					$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
					$cond2 = "";
					if ($_POST['numres'] != "-1") {
						$cond2 = "LIMIT " . $_POST['numpos'] . ", " . $_POST['numres'];
					}
					$sqlr = "SELECT * FROM tesoegresos WHERE id_egreso >-1 $crit1 $crit2 AND tipo_mov = '201' AND estado = 'S' ORDER BY id_egreso DESC $cond2";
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
									<td class='titulos2'>Orden Pago</td>
									<td class='titulos2'>Nombre</td>
									<td class='titulos2' width='6%'>Fecha</td>
									<td class='titulos2' style='text-align:center' width='7%'>Valor</td>
									<td class='titulos2' style='text-align:center'>Concepto</td>
									<td class='titulos2' width='4%'><center>Estado</td>";
					if ($_SESSION["preditar"] == 1) {
						echo "<td class='titulos2' width='4%'><center>Ver</td>";
					}
					echo "</tr>";
					$iter = 'zebra1';
					$iter2 = 'zebra2';
					$filas = 1;
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$ntr = buscatercero($row[11]);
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
						if ($_SESSION["preditar"]  == 1) {
							echo "<tr class='$iter' onDblClick=\"verUltimaPos($idcta, $numfil, $filtro1, $filtro2)\" style='text-transform:uppercase; $estilo'>";
						} else {
							echo "<tr class='$iter' style='text-transform:uppercase; $estilo'>";
						}
						echo "
									<td >$row[0]</td>
									<td >$row[2]</td>
									<td >$ntr</td>
									<td >$row[3]</td>
									<td >" . number_format((float) ($row[7] ?? 0), 2) . "</td>
									<td >" . strtoupper($row[8]) . "</td>";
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
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">Pagos Modificados</label>
				<div class="content" style="overflow-x:hidden;" id="divdet">
					<?php
					$oculto = $_POST['oculto'];
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					$_POST['vigencia'] = $vigusu;
					/* if($_POST['oculto']==2){
								$sqlr="select * from tesoegresos where id_egreso=$_POST[var1] and tipo_mov='201' ";
								$resp = mysqli_query($linkbd,$sqlr);
								$row = ($resp ? mysqli_fetch_row($resp) : null);
								$op = $row[2];
								$vpa = $row[7];
								//********Comprobante contable en 000000000000
								$sqlr = "UPDATE comprobante_cab SET total_debito = 0, total_credito = 0, estado = '0' WHERE tipo_comp = '6' AND numerotipo = $row[0]";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE comprobante_det SET valdebito = 0, valcredito = 0 WHERE id_comp = '6 $row[0]'";
								mysqli_query($linkbd,$sqlr);
								$sqlr = "UPDATE pptocomprobante_cab SET estado = '0' WHERE tipo_comp = '11' and numerotipo = $row[0]";
								mysqli_query($linkbd,$sqlr);
								//********RETENCIONES
								$sqlr="DELETE FROM pptoretencionpago WHERE idrecibo = $row[0] AND vigencia = '".$_SESSION['vigencia']."'";
								mysqli_query($linkbd,$sqlr);
								$sqlr="DELETE FROM pptorecibopagoppto WHERE idrecibo = $row[0] AND vigencia = '".$_SESSION['vigencia']."'";
								mysqli_query($linkbd,$sqlr);
								$sqlr="UPDATE tesoordenpago SET estado='S' WHERE id_orden=$op AND tipo_mov='201' ";
								mysqli_query($linkbd,$sqlr);
								$sqlr="UPDATE tesoegresos SET estado='N' where id_egreso=$_POST[var1] and tipo_mov='201' ";
								mysqli_query($linkbd,$sqlr);
							} */
					$crit1 = "";
					$crit2 = "";
					if ($_POST['numero'] != "") {
						$crit1 = " AND concat_ws(' ', tesoegresos.id_egreso, tesoegresos.id_orden, tesoegresos.concepto) LIKE '%" . $_POST['numero'] . "%'";
					}
					if ($_POST['nombre'] != "") {
						$crit2 = "AND EXISTS (SELECT cedulanit FROM terceros WHERE concat_ws(' ', nombre1, nombre2, apellido1, apellido2, razonsocial, cedulanit) LIKE '%" . $_POST['nombre'] . "%' AND terceros.cedulanit = tesoegresos.tercero)";
					}
					$sqlr = "SELECT * FROM tesoegresos,tesoegresos_banco WHERE tesoegresos.id_egreso>-1 AND tesoegresos_banco.id_egreso = tesoegresos.id_egreso $crit1 $crit2 AND tesoegresos.tipo_mov = '201'";
					$resp = mysqli_query($linkbd, $sqlr);
					$_POST['numtop'] = ($resp ? mysqli_num_rows($resp) : 0);
					$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
					$cond2 = "";
					if ($_POST['numres'] != "-1") {
						$cond2 = "LIMIT " . $_POST['numpos'] . ", " . $_POST['numres'];
					}
					$sqlr = "SELECT tesoegresos.id_egreso,tesoegresos.id_orden,tesoegresos.fecha,tesoegresos_banco.fecha_mod,tesoegresos_banco.banco_ant,tesoegresos_banco.banco_nu,tesoegresos.tercero FROM tesoegresos,tesoegresos_banco WHERE tesoegresos.id_egreso>-1 AND tesoegresos_banco.id_egreso=tesoegresos.id_egreso $crit1 $crit2 and tesoegresos.tipo_mov='201' ORDER BY tesoegresos.id_egreso DESC $cond2";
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
								<tr><td colspan='$ntips2'>Pagos Encontrados: " . $_POST['numtop'] . "</td></tr>
								<tr>
									<td class='titulos2'>Egreso</td>
									<td class='titulos2'>Orden Pago</td>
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
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>">
	</form>
	</div>
	</div>
</body>

</html>