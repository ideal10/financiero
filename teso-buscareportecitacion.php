<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SPID - Tesoreria</title>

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
			numpag++;
			//location.href="teso-predialver.php?idpredial="+idcta+"&scrtop="+scrtop+"&totreg="+filas+"&altura="+altura+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

		function pdf() {
			document.form2.action = "pdfcitacion.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "teso-buscapredialexcel.php";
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
	<?php titlepag(); ?>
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
			<button type="button" onclick="location.href='teso-reportemandamiento.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-gestioncobropredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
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
						<td class="titulos" colspan="5">:. Buscar Liquidacion Predial</td>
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
						<td><input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
					</tr>

				</table>
				<div class="subpantallac5" style="height:68.5%; width:99.6%; overflow-x:hidden;" id="divdet">
					<?php
					if ($_POST['oculto'] == 2) {
						$linkbd = conectar_bd();
						$sqlr = "update tesocobroreporte set estado='N' where idtesoreporte=$_POST[var1]";
						$resp = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($resp);
					}
					$cmoff = 'imagenes/sema_rojoOFF.jpg';
					$cmrojo = 'imagenes/sema_rojoON.jpg';
					$cmamarillo = 'imagenes/sema_amarilloON.jpg';
					$cmverde = 'imagenes/sema_verdeON.jpg';
					$oculto = $_POST['oculto'];
					$excel = $_POST['excel'];
					$linkbd = conectar_bd();
					$crit1 = "";
					$crit2 = "";
					if ($_POST['nombre'] != "") {
						$crit1 = "and tesocobroreporte.codcatastral LIKE '%$_POST[nombre]%'";
					}

					if ($_POST['numresolucion'] != "") {
						$crit2 = "and tesocobroreporte.numresolucion='$_POST[numresolucion]'";
					}

					$sqlr = "select *from tesocobroreporte,tesoreportecitacion where tesocobroreporte.idtesoreporte>-1 AND tesoreportecitacion.numresolucion=tesocobroreporte.numresolucion $crit1 $crit2 group by tesocobroreporte.numresolucion asc";
					//echo $sqlr;
					$resp = mysql_query($sqlr, $linkbd);
					$ntr = mysql_num_rows($resp);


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
				
			</tr>
			<tr>
				<td colspan='6' class='saludo3'>Procesos Encontrados: $ntr</td>
			</tr>
			<tr>
				<td class='titulos2' width='10%'>No Proceso</td>
				<td class='titulos2'>Codigo Catastral</td>
				<td class='titulos2'>Fecha</td>
				<td class='titulos2'>Total debe</td>
				<td class='titulos2' width='10%' align='center'>Estado</td>
				<td class='titulos2' width='5%'><center>Ver</td>
			</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;

					while ($row = mysql_fetch_row($resp)) {
						$sqlr3 = "select *from tesoreportecitacion where numresolucion='$row[16]' group by numresolucion";
						$resp3 = mysql_query($sqlr3, $linkbd);
						while ($row4 = mysql_fetch_row($resp3)) {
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
							$r1 = mysql_query($sql1, $linkbd);
							$row3 = mysql_fetch_row($r1);
							if ($row3[0] == "S") {
								$p2luzcem1 = $cmverde;
								$p2luzcem2 = $cmverde;
								$p2luzcem3 = $cmverde;
							} else {
								$sql = "SELECT numresolucion FROM tesoreportecitacion WHERE numresolucion='$row[16]'";
								$r = mysql_query($sql, $linkbd);
								$row2 = mysql_fetch_row($r);
								$val1 = $row2[0];
								$sql = "SELECT 1 FROM tesoreportemandamiento WHERE codproceso='$row[19]' ";
								$res = mysql_query($sql, $linkbd);
								$num = mysql_num_rows($res);
								if ($num > 0) {
									$p2luzcem1 = $cmverde;
									$p2luzcem2 = $cmamarillo;
									$p2luzcem3 = $cmamarillo;
								} else {
									if ($val1 != 0)
										$p2luzcem1 = $cmverde;
									$p2luzcem2 = $cmamarillo;
									$p2luzcem3 = $cmrojo;
								}
							}
							$sql5 = "SELECT numresolucion,codproceso FROM tesoreportecitacion WHERE numresolucion='$row[16]'";
							$r5 = mysql_query($sql5, $linkbd);
							$row5 = mysql_fetch_row($r5);
							if ($row3[0] != "" && $row5[0] != "") {
								$idcta = "'" . $row[0] . "'";
								$sqlr1 = "select sum(valortotal) from tesocobroreporte where numresolucion='$row[16]'";
								$resp1 = mysql_query($sqlr1, $linkbd);
								$row1 = mysql_fetch_row($resp1);
								$numfil = "'" . $filas . "'";
								$filtro = "'" . $_POST['nombre'] . "'";
								echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase; $estilo' >
					<td>$row5[1]</td>
					<td>$row[3]</td>
					<td>$row[17]</td>
					<td>$ " . number_format($row1[0], 2) . "</td>
					<td align='center'><img src='$p2luzcem1' width='16' height='16'><img src='$p2luzcem2' width='16' height='16'><img src='$p2luzcem3' width='16' height='16'></td>
					<td><a href='teso-reportecitacionver.php?cod=$row5[1]&resolucion=$row[16]&codcatas=$row[3]'><center><img src='imagenes/buscarep.png'></center></a></td>
				</tr>";
								echo "<td ><input name='codcatastral[]' value='" . $row[3] . "' type='hidden' style='width:100%;' readonly></td>
						<td ><input name='codigo[]' value='" . $row5[1] . "' type='hidden' style='width:100%;' readonly></td>";
								$con += 1;
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
								$filas++;
							}
						}
					}
					echo "</table>";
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
			<br><br>
		</td>
	</tr>
	</table>
</body>

</html>