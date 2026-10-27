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

		function pdf() {
			document.form2.action = "pdfcobropredial_masivo.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf2() {
			document.form2.action = "pdfcobropredial_masivo2.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf3() {
			document.form2.action = "pdfcobropredial_masivo3.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf4() {
			document.form2.action = "pdfcobropredial_masivo4.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf5() {
			document.form2.action = "pdfcobropredial_masivo5.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf6() {
			document.form2.action = "pdfcobropredial_masivo6.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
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
		<tr>
			<td colspan="3" class="cinta">
				<a href="teso-reportecobropredial_masivo.php" class="mgbt"><img src="imagenes/add.png" alt="Nuevo" title="Nuevo" /></a>
				<a href="#" class="mgbt"><img src="imagenes/guardad.png" alt="Guardar" title="Guardar" /> </a>
				<a onClick="document.form2.submit();" href="#" class="mgbt"><img src="imagenes/busca.png" alt="Buscar" title="Buscar" /></a>
				<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
				<a href="#" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" alt="nueva ventana" title="Nueva ventana"></a>
				<a href="#" onclick="excell()" class="mgbt"><img src="imagenes/excel.png" title="Excel"></a>
				<a href="#" onClick="pdf()" class="mgbt"> <img src="imagenes/print.png" alt="Buscar" title="Imprimir" /></a>
				<a href="#" onClick="pdf2()" class="mgbt"> <img src="imagenes/print111.png" alt="Buscar2" title="Imprimir_v2" /></a>
				<a href="#" onClick="pdf3()" class="mgbt"> <img src="imagenes/print.png" alt="Buscar2" title="Imprimir_v3" /></a>
				<a href="#" onClick="pdf4()" class="mgbt"> <img src="imagenes/print2.png" alt="Buscar2" title="Castillo" /></a>
				<a href="#" onClick="pdf5()" class="mgbt"> <img src="imagenes/print111.png" alt="Buscar2" title="Mapiripan" /></a>
				<a href="#" onClick="pdf6()" class="mgbt"> <img src="imagenes/print2.png" alt="Buscar2" title="Cumaribo" /></a>
				<a href="teso-gestioncobropredial.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
			</td>
		</tr>
	</table>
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
			?>
			<form name="form2" method="post" action="">
				<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
				<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
				<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />

				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="7">:. Buscar Liquidacion Predial</td>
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
						<td style="width:15%" class="saludo1"> No. Resolucion:</td>
						<td style="width:10%">
							<input name="numresolucion" id="numresolucion" type="search" style="width:70%" value="<?php echo $_POST['numresolucion'] ?>" />
						</td>
						<td style="width:15%" class="saludo1"> Busqueda No:</td>
						<td style="width:10%">
							<input name="numbusqueda" id="numbusqueda" type="search" style="width:70%" value="<?php echo $_POST['numbusqueda'] ?>" />
						</td>
						<td><input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
					</tr>

				</table>
				<div class="subpantallac5" style="height:68.5%; width:99.6%; overflow-x:hidden;" id="divdet">
					<?php
					if ($_POST['oculto'] == 2) {
						$sqlr = "update tesocobroreporte set estado='N' where idtesoreporte=$_POST[var1]";
						$resp = mysqli_query($linkbd, $sqlr);
						$row = ($resp ? mysqli_fetch_row($resp) : null);
					}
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

					if ($_POST['numresolucion'] != "") {
						$crit2 = "and numresolucion='$_POST[numresolucion]'";
					}
					if ($_POST['numbusqueda'] != "") {
						$crit3 = "and idconsulta='$_POST[numbusqueda]'";
					}

					//sacar el consecutivo 
					$sqlr = "select *from tesocobroreporte where tesocobroreporte.idtesoreporte>-1 $crit1 $crit2 $crit3";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);

					$_POST['numtop'] = $ntr;
					$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);

					$sqlr = "select *from tesocobroreporte where tesocobroreporte.idtesoreporte>-1 $crit1 $crit2 $crit3 group by tesocobroreporte.numresolucion desc ";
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
				<td colspan='6' class='titulos'>.: Resultados Busqueda:</td>
			</tr>
			<tr>
				<td colspan='6' class='saludo3'>Resoluciones Encontradas: $ntr</td>
			</tr>
			<tr>
				<td class='titulos2' width='10%'>No Resolucion</td>
				<td class='titulos2'>Codigo Catastral</td>
				<td class='titulos2'>Fecha</td>
				<td class='titulos2'>Total debe</td>
				<td class='titulos2' width='10%' align='center'>Estado</td>
				<td class='titulos2' width='5%'><center>Ver</td>
			</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;

					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						if ($gidcta != "") {
							if ($gidcta == $row[0]) {
								$estilo = 'background-color:#FF9';
							} else {
								$estilo = "";
							}
						} else {
							$estilo = "";
						}
						$sql1 = "SELECT pago FROM tesoprediosavaluos WHERE codigocatastral='$row[3]' and vigencia='$row[2]'";
						$r1 = mysqli_query($linkbd, $sql1);
						$row3 = ($r1 ? mysqli_fetch_row($r1) : null);
						if ($row3[0] == "S") {
							$p2luzcem1 = $cmverde;
							$p2luzcem2 = $cmverde;
							$p2luzcem3 = $cmverde;
						} else {
							$sql = "SELECT proceso FROM tesocobroreporte_adj WHERE numresolucion='$row[16]'";
							$r = mysqli_query($linkbd, $sql);
							$row2 = ($r ? mysqli_fetch_row($r) : null);
							if ($row2[0] == "resolucion") {
								$p2luzcem1 = $cmverde;
								$p2luzcem2 = $cmamarillo;
								$p2luzcem3 = $cmrojo;
							} elseif ($row2[0] == "citacion") {
								$p2luzcem1 = $cmverde;
								$p2luzcem2 = $cmverde;
								$p2luzcem3 = $cmamarillo;
							} elseif ($row2[0] == "mandamiento") {
								$p2luzcem1 = $cmverde;
								$p2luzcem2 = $cmverde;
								$p2luzcem3 = $cmverde;
								echo "<td><input name='estado' value='S' type='hidden'></td>";
							} else {
								$p2luzcem1 = $cmamarillo;
								$p2luzcem2 = $cmrojo;
								$p2luzcem3 = $cmrojo;
							}
						}

						$idcta = "'" . $row[0] . "'";

						$sqlrDoc = "SELECT documento, nombrepropietario, direccion FROM tesopredios WHERE cedulacatastral = '$row[3]'";
						$respDoc = mysqli_query($linkbd, $sqlrDoc);
						$rowDoc = ($respDoc ? mysqli_fetch_row($respDoc) : null);

						$sqlr1 = "select sum(valortotal), MIN(vigencia), MAX(vigencia) from tesocobroreporte where numresolucion='$row[16]'";
						$resp1 = mysqli_query($linkbd, $sqlr1);
						$row1 = ($resp1 ? mysqli_fetch_row($resp1) : null);
						$numfil = "'" . $filas . "'";
						$filtro = "'" . $_POST['nombre'] . "'";
						echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase; $estilo' >
					<td>$row[16]</td>
					<td>$row[3]</td>
					<td>$row[17]</td>
					<td>$ " . number_format($row1[0], 2) . "</td>
					<td align='center'><img src='$p2luzcem1' title='Persuasivo' width='16' height='16'><img src='$p2luzcem2' title='Coactivo' width='16' height='16'><img src='$p2luzcem3' title='Mandamiento de Pago' width='16' height='16'></td>
					<td><a href='teso-reportecobropredialver.php?resolucion=$row[16]'><center><img src='imagenes/buscarep.png'></center></a></td>
				</tr>";
						echo "<td >
						<input name='vigencias1[]' value='" . $row1[1] . "' type='hidden' style='width:100%;' readonly>
						<input name='vigencias2[]' value='" . $row1[2] . "' type='hidden' style='width:100%;' readonly>
						<input name='codcatastral[]' value='" . $row[3] . "' type='hidden' style='width:100%;' readonly>
						<input name='documento[]' value='" . $rowDoc[0] . "' type='hidden' style='width:100%;' readonly>
						<input name='nombrepropietario[]' value='" . $rowDoc[1] . "' type='hidden' style='width:100%;' readonly>
						<input name='direccion[]' value='" . $rowDoc[2] . "' type='hidden' style='width:100%;' readonly>
						<input name='codigo[]' value='" . $row[16] . "' type='hidden' style='width:100%;' readonly>
						<input name='total[]' value='" . $row1[0] . "' type='hidden' style='width:100%;' readonly>
					</td>";
						$con += 1;
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
					if ($_POST['excel'] == 1) {
					?>
						<script>
							crearexcel();
						</script>
					<?php
					}

					?>
				</div>
			</form>
		</td>
	</tr>
	</table>
</body>

</html>