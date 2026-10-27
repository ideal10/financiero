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
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
		//************* genera reporte ************
		//***************************************
		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar El Egreso No " + idr)) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.fecha.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function pdf() {
			document.form2.action = "teso-pdfconsignaciones.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscatercero(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />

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
			<button type="button" onclick="var a=document.createElement('a');a.href='<?php echo "archivos/" . $_SESSION['usuario'] . "-reportecontribuyente.csv"; ?>';a.download='<?php echo "archivos/" . $_SESSION['usuario'] . "-reportecontribuyente.csv"; ?>';document.body.appendChild(a);a.click();a.remove()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-informestesoreria.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<form name="form2" method="post" action="teso-reporcontribuyente.php">
				<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				if ($_POST['bc'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
					}
				}
				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="8">:. Reporte contribuyente:</td>
						<td width="139" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1" style="width:6%;">Tercero:</td>
						<td valign="middle" style="width:10%;">
							<input type="text" id="tercero" name="tercero" onKeyPress="javascript:return solonumeros(event)"
								onKeyUp="return tabular(event,this)" onBlur="buscatercero(event)" style="width:80%;" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();">
							<input type="hidden" value="0" name="bc"><a href="#" onClick="mypop=window.open('terceros-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
						</td>
						<td style="width:20%;">
							<input name="ntercero" type="text" id="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly> <input name="oculto" type="hidden" value="1">
						</td>
						<td class="saludo1">Fecha Inicial:</td>
						<td>
							<input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias">
							<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
							<a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
						</td>
						<td class="saludo1">Fecha Final: </td>
						<td>
							<input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
							<a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
							<input type="button" name="generar" value="Generar" onClick="document.form2.submit()"> <input type="hidden" value="1" name="oculto">
						</td>
					</tr>
				</table>
				<?php
				if ($_POST['bc'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
				?>
						<script>
							document.form2.fecha.focus();
							document.form2.fecha.select();
						</script>
					<?php
					} else {
						$_POST['ntercero'] = "";
					?>
						<script>
							alert("Tercero Incorrecta");
							document.form2.tercero.focus();
						</script>
				<?php
					}
				}
				?>
			</form>
			<div class="subpantallap">
				<?php
				$oculto = $_POST['oculto'];
				if ($_POST['oculto']) {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
					$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$crit1 = " ";
					$crit2 = " ";
					//**** EGRESOS
					if ($_POST['tercero'] != "")
						$crit1 = " and tesoegresos.tercero like '%" . $_POST['tercero'] . "%' ";
					if ($_POST['nombre'] != "")
						$crit2 = " and tesoegresos.concepto like '%" . $_POST['nombre'] . "%'  ";
					//sacar el consecutivo 
					//$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
					$sqlr = "select *from tesoegresos where tesoegresos.id_egreso>-1 " . $crit1 . $crit2 . " AND FECHA BETWEEN '$fechaf' AND '$fechaf2' and estado!='N' order by tesoegresos.id_egreso DESC";

					//echo "<div><div>sqlr:".$sqlr."</div></div>";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);
					//****** FIN SQL EGRESOS
					//**** EGRESOS NOMINA
					if ($_POST['tercero'] != "")
						$crit1 = " and tesoegresosnomina.tercero like '%" . $_POST['tercero'] . "%' ";
					if ($_POST['nombre'] != "")
						$crit2 = " and tesoegresosnomina.concepto like '%" . $_POST['nombre'] . "%'  ";
					//sacar el consecutivo 
					//$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
					$sqlr = "select *from tesoegresosnomina where tesoegresosnomina.id_egreso>-1 " . $crit1 . $crit2 . " AND FECHA BETWEEN '$fechaf' AND '$fechaf2' and estado!='N' order by tesoegresosnomina.id_egreso DESC";
					//echo "<div><div>sqlr:".$sqlr."</div></div>";
					$resp2 = mysqli_query($linkbd, $sqlr);
					$ntr2 = ($resp2 ? mysqli_num_rows($resp2) : 0);
					//****** FIN SQL EGRESOS NOMINA
					$ntr += $ntr2;
					$con = 1;
					$namearch = "archivos/" . $_SESSION['usuario'] . "-reportecontribuyente.csv";
					$Descriptor1 = fopen($namearch, "w+");
					fputs($Descriptor1, "TIPO;No MOV;ORDEN PAGO;Doc Tercero;TERCERO;FECHA;VALOR;CONCEPTO;ESTADO\r\n");
					echo "<table class='inicio' align='center' ><tr><td colspan='9' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='9' class='saludo3'>Pagos Encontrados: $ntr</td></tr><tr><td  class='titulos2'>TIPO</td><td  class='titulos2'>No Mov</td><td  class='titulos2'>Orden Pago</td><td class='titulos2'>Doc Tercero</td><td class='titulos2'>Tercero</td><td class='titulos2'>Fecha</td><td class='titulos2'>Valor</td><td class='titulos2'>Concepto</td><td class='titulos2' width='3%'><center>Estado</td></tr>";
					//echo "nr:".$nr;
					$iter = 'saludo1';
					$iter2 = 'saludo2';
					//**** egresos
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$ntr = buscatercero($row[11]);
						echo "<tr class='$iter'><td >EGRESOS</td><td >$row[0]</td><td >$row[2]</td><td >$row[11]</td><td >$ntr</td><td >$row[3]</td><td >" . number_format($row[7], 2) . "</td><td >" . strtoupper($row[8]) . "</td><td >" . strtoupper($row[13]) . "</td></tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						fputs($Descriptor1, "EGRESOS;" . $row[0] . ";" . $row[2] . ";" . $row[11] . ";" . $ntr . ";" . $row[3] . ";" . number_format($row[7], 2, ",", "") . ";" . strtoupper($row[8]) . ";" . strtoupper($row[13]) . "\r\n");
					}
					//**** egresos nomina
					while ($row = ($resp2 ? mysqli_fetch_row($resp2) : null)) {
						$ntr = buscatercero($row[11]);
						echo "<tr class='$iter'><td >EGRESOS NOMINA</td><td >$row[0]</td><td >$row[2]</td><td >$row[11]</td><td >$ntr</td><td >$row[3]</td><td >" . number_format($row[7], 2) . "</td><td >" . strtoupper($row[8]) . "</td><td >" . strtoupper($row[13]) . "</td></tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						fputs($Descriptor1, "EGRESOS NOMINA;" . $row[0] . ";" . $row[2] . ";" . $row[11] . ";" . $ntr . ";" . $row[3] . ";" . number_format($row[7], 2, ",", "") . ";" . strtoupper($row[8]) . ";" . strtoupper($row[13]) . "\r\n");
					}

					fclose($Descriptor1);
					echo "</table>";
				}
				?></div>
		</td>
	</tr>
	</table>
</body>

</html>