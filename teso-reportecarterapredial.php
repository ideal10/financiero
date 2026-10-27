<?php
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
ini_set('max_execution_time', 0);
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />

	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function verUltimaPos(idcta, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++; //location.href="teso-predialver.php?idpredial="+idcta+"&scrtop="+scrtop+"&totreg="+filas+"&altura="+altura+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

		function excell() {
			document.form2.action = "teso-buscareportecobropredialexcel.php";
			//document.form2.excel.value=1;
			document.form2.target = "_BLANK";
			document.form2.submit();
			refrescar();

		}

		function crearexcel() {
			document.form2.action = "teso-buscapredialexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			refrescar();
		}

		function refrescar() {
			document.form2.excel.value = "";
			document.form2.action = "";
			document.form2.target = "";
			//document.form2.submit();
		}

		function filtrarcatastral(codigo) {
			document.getElementById('nombre').value = codigo;
			limbusquedas();
		}
		$(window).load(function() {
			$('#cargando').hide();
		});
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
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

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
			<button type="button" onclick="location.href='teso-reportecarterapredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="var a=document.createElement('a');a.href='<?php echo "archivos/" . $_SESSION['usuario'] . "-reportecarterapredial.csv"; ?>';a.download='<?php echo "archivos/" . $_SESSION['usuario'] . "-reportecarterapredial.csv"; ?>';document.body.appendChild(a);a.click();a.remove()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-informespredios.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="5" class="tablaprin">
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
			$sqlrFec = "SELECT fecha FROM tesocarterapredial LIMIT 1";
			$respFec = mysqli_query($linkbd, $sqlrFec);
			$rowFec = ($respFec ? mysqli_fetch_row($respFec) : null);
			$fechaCartera = $rowFec[0];

			?>
			<form name="form2" method="post" action="">
				<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
				<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
				<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />

				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="7">:. Buscar Cartera Predial</td>
						<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:15%" class="saludo1"> Codigo Catastral:</td>
						<td style="width:15%">
							<input name="nombre" id="nombre" type="search" style="width:90%" value="<?php echo $_POST['nombre'] ?>" />
							<input name="oculto" id="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>" />
							<input name="excel" id="excel" type="hidden" value="<?php echo $_POST['excel'] ?>" />
							<input name="var1" id="var1" type="hidden" value="<?php echo $_POST['var1'] ?>" />
						</td>

						<td><input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
						<td style="width:30%" class="saludo1">
							<p>Nota: Esta cartera fue generada el dia <?php echo $fechaCartera; ?>, a esta fecha estan calculados los intereses. </p>
						</td>

					</tr>

				</table>
				<div class="subpantallac5" style="height:62.5%; width:99.6%;" id="divdet">
					<?php

					$cmoff = 'imagenes/sema_rojoOFF.jpg';
					$cmrojo = 'imagenes/sema_rojoON.jpg';
					$cmamarillo = 'imagenes/sema_amarilloON.jpg';
					$cmverde = 'imagenes/sema_verdeON.jpg';
					$oculto = $_POST['oculto'];
					$excel = $_POST['excel'];
					$crit1 = "";
					$crit2 = "";
					if ($_POST['nombre'] != "") {
						$crit1 = "and codcatastral LIKE '%$_POST[nombre]%'";
					}

					//sacar el consecutivo 
					$sqlr = "select *from tesocarterapredial where tesocarterapredial.idtesoreporte>-1 $crit1";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);

					$_POST['numtop'] = $ntr;
					$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);

					$sqlr = "select *from tesocarterapredial where tesocarterapredial.idtesoreporte>-1 $crit1";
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
				<td colspan='15' class='titulos'>.: Resultados Busqueda:</td>
			</tr>
			<tr>
				<td colspan='15' class='saludo3'>Predios Encontradas: $ntr</td>
			</tr>
			<tr>
				<td class='titulos2'>Vigencia</td>
				<td class='titulos2'>Codigo Catastral</td>
				<td class='titulos2'>Documento</td>
				<td class='titulos2'>Nombre propietario</td>
				<td class='titulos2'>Direccion</td>
				<td class='titulos2'>Predial</td>
				<td class='titulos2'>Intereses Predial</td>
				<td class='titulos2'>Sobretasa Bomberil</td>
				<td class='titulos2'>Intereses Bomberil</td>
				<td class='titulos2'>Sobretasa ambiental</td>
				<td class='titulos2'>Intereses ambiental</td>
				<td class='titulos2'>Descuentos</td>
				<td class='titulos2'>Total</td>
				<td class='titulos2'>Fecha deuda</td>
				<td class='titulos2'>Estado</td>
				
			</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;

					$namearch = "archivos/" . $_SESSION['usuario'] . "-reportecarterapredial.csv";
					$Descriptor1 = fopen($namearch, "w+");
					fputs($Descriptor1, "VIGENCIA;CODIGO CATASTRAL;DOCUMENTO;NOMBRE PROPIETARIO;DIRECCION;PREDIAL;INTERESES PREDIAL;BOMBERIL;INTERESES BOMBERIL;AMBIENTAL;INTERESES AMBIENTAL;DESCUENTOS;TOTAL;FECHA DEUDA;ESTADO\r\n");

					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {

						$sql1 = "SELECT pago FROM tesoprediosavaluos WHERE codigocatastral='$row[3]' and vigencia='$row[2]'";
						$r1 = mysqli_query($linkbd, $sql1);
						$row3 = ($r1 ? mysqli_fetch_row($r1) : null);
						$titleFlag = '';
						if ($row3[0] != "N") {
							$p2luzcem1 = $cmverde;
							$titleFlag = 'Pago';
						} else {
							$p2luzcem1 = $cmrojo;
							$titleFlag = 'Debe';
						}


						$idcta = "'" . $row[0] . "'";

						$sqlrDoc = "SELECT documento, nombrepropietario, direccion FROM tesopredios WHERE cedulacatastral = '$row[3]'";
						$respDoc = mysqli_query($linkbd, $sqlrDoc);
						$rowDoc = ($respDoc ? mysqli_fetch_row($respDoc) : null);

						$numfil = "'" . $filas . "'";
						$filtro = "'" . $_POST['nombre'] . "'";
						echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase; $estilo' >
					<td>$row[2]</td>
					<td>$row[3]</td>
					<td>$rowDoc[0]</td>
					<td>$rowDoc[1]</td>
					<td>$rowDoc[2]</td>
					<td>$ " . number_format($row[4], 2) . "</td>
					<td>$ " . number_format($row[5], 2) . "</td>
					<td>$ " . number_format($row[6], 2) . "</td>
					<td>$ " . number_format($row[7], 2) . "</td>
					<td>$ " . number_format($row[8], 2) . "</td>
					<td>$ " . number_format($row[9], 2) . "</td>
					<td>$ " . number_format($row[10], 2) . "</td>
					<td>$ " . number_format($row[12], 2) . "</td>
                    <td>$row[17]</td>
					<td align='center'>
                        <img src='$p2luzcem1' title='$titleFlag' width='16' height='16'>
					</td>
				</tr>";
						fputs($Descriptor1, $row[2] . ";'" . $row[3] . "';" . $rowDoc[0] . ";" . $rowDoc[1] . ";" . $rowDoc[2] . ";" . round($row[4]) . ";" . round($row[5], 0) . ";" . round($row[6], 0) . ";" . round($row[7], 0) . ";" . round($row[8], 0) . ";" . round($row[9], 0) . ";" . round($row[10], 0) . ";" . round($row[12], 0) . ";" . round($row[17], 0) . ";" . $titleFlag . "\r\n");

						$con += 1;
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
					/* if($_POST['excel']==1){
		?>
			<script>crearexcel();</script>
		<?php
		} */

					?>
				</div>
			</form>
		</td>
	</tr>
	</table>
</body>

</html>