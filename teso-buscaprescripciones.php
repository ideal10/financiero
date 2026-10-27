<?php
ini_set('max_execution_time', 3600);
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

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
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />

	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function verUltimaPos(idpres, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "teso-prescripcionver.php?idpres=" + idpres;
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Reversar la prescripcion")) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}


		function crearexcel() {
			document.form2.action = "teso-buscapredialexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
			//refrescar();
		}
	</script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<?php
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
				window.onload=function(){
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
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
			<button type="button" onclick="location.href='teso-prescripciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<!--
			<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			-->
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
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
			<form name="form2" method="post" action="">
				<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
				<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
				<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />

				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="2">:. Buscar Prescripci&oacute;n Predial</td>
						<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:8%;" class="saludo1">C&oacute;digo Catastral:</td>
						<td style="width:20%">
							<input name="nombre" id="nombre" type="search" style="width:60%" value="<?php echo $_POST['nombre'] ?>">
							<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
							<input name="oculto" id="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>">
							<input type="hidden" name="var1" id="var1" value="<?php echo $_POST['var1'] ?>" />
						</td>
					</tr>
				</table>
				<div class="subpantallac5" style="height:68.5%; width:99.6%; overflow-x:hidden;" id="divdet">
					<?php
					if ($_POST['oculto'] == 2) {
						$sqlr = "UPDATE tesoprescripciones SET estado='N' WHERE id=$_POST[var1]";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "UPDATE tesoprescripciones_det SET estado='N' WHERE id=$_POST[var1]";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "select * from tesoprescripciones where id=$_POST[var1]";
						$resp = mysqli_query($linkbd, $sqlr);
						$row = ($resp ? mysqli_fetch_row($resp) : null);
						// //********Comprobante contable en 000000000000
						$sqlr = "update comprobante_cab set estado='0' where tipo_comp='18' and numerotipo='$row[0]'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "update comprobante_det set estado='0' where id_comp='18 $row[0]'";
						mysqli_query($linkbd, $sqlr);
						$sqlr = "update tesoprediosavaluos set pago='N' where codigocatastral=$row[3]";
						mysqli_query($linkbd, $sqlr);
					}
					$oculto = $_POST['oculto'];
					$crit1 = "";
					if ($_POST['nombre'] != "") {
						$crit1 = "and tpr.cedulacatastral LIKE '%$_POST[nombre]%'";
					}
					//sacar el consecutivo 
					$sqlr = "select * from tesopredios tp, tesoprescripciones tpr where tpr.cedulacatastral=tp.cedulacatastral $crit1";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);
					$_POST['numtop'] = $ntr;
					$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
					$cond2 = "";
					if ($_POST['numres'] != "-1") {
						$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
					}
					$sqlr = "select tpr.estado,tp.documento,tpr.id,tpr.fecha,tpr.resolucion,tpr.cedulacatastral,tp.nombrepropietario,tp.tipopredio from tesopredios tp, tesoprescripciones tpr where tpr.cedulacatastral=tp.cedulacatastral and tp.estado='S' $crit1 group by tpr.id order by id desc";
					$resp = mysqli_query($linkbd, $sqlr);

					$numcontrol = $_POST['nummul'] + 1;
					if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
						$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
						$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
					} else {
						$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
					}
					if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
						$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
						$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
					} else {
						$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
						$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
					}

					$con = 1;
					echo "<table class='inicio' align='center'>
			<tr>
				<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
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
				<td colspan='10' class='saludo3'>Recaudos Encontrados: $ntr</td>
			</tr>
			<tr>
				<td width='150' class='titulos2' style='width:8%;'><center>Id exoneraci&oacute;n </center></td>
				<td class='titulos2' style='width:8%;'><center>Fecha</center></td>
				<td class='titulos2' style='width:6%;'><center>Resolucion</center></td>
				<td class='titulos2'><center>C&oacute;digo catastral</center></td>
				<td class='titulos2'><center>Propietario</center></td>
				<td class='titulos2'><center>Documento</center></td>
				<td class='titulos2'><center>Tipo Predio</center></td>
				<td class='titulos2'><center>Estado</center></td>
				<td class='titulos2'><center>Reversar</center></td>
				<td class='titulos2'><center>Ver</center></td>
			
			</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {

						if ($row[0] == 'S') {
							$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
							$coloracti = "#0F0";
						} else {
							$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
							$coloracti = "#C00";;
						}

						$nter = buscatercero($row[1]);
						if ($gidcta != "") {
							if ($gidcta == $row[0]) {
								$estilo = 'background-color:#FF9';
							} else {
								$estilo = "";
							}
						} else {
							$estilo = "";
						}
						$idpres = "'$row[2]'";
						$numfil = "'$filas'";
						$filtro = "'$_POST[nombre]'";
						echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idpres, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
					<td style='text-align:center;'>$row[2]</td>
					<td style='text-align:center;'>$row[3]</td>
					<td style='text-align:center;'>$row[4]</td>
					<td>$row[5]</td>
					<td >$row[6]</td>
					<td >$row[1]</td>
					<td style='text-align:center;'> $row[7]</td>
					<td style='text-align:center;'><img $imgsem style='width:20px'/></td>";
						if ($row[0] == 'S')
							echo "<td style='text-align:center;'><a href='#' onClick=eliminar($row[16])><img src='imagenes/anular.png'></a></td>";
						if ($row[0] == 'N')
							echo "<td></td>";
						echo "<td style='text-align:center;'>
								<a onClick=\"verUltimaPos($idpres, $numfil, $filtro)\" style='cursor:pointer;'>
									<img src='imagenes/lupa02.png' style='width:20px' title='Ver'>
								</a>
							</td>
				</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
					echo "</table>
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
					echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
						&nbsp;<a href='#'>$imagensforward</a>
				</td>
			</tr>
		</table>";

					?>
				</div>
			</form>
			<br><br>
		</td>
	</tr>
	</table>
</body>

</html>