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
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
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
			if (confirm("Esta Seguro de Eliminar el Recibo de Caja No " + idr)) {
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
	</script>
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
			<button type="button" onclick="location.href='teso-sinrecibocajasp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="teso-anulasinrecibocajasp.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">:. Anular Ingresos Servicios Publicos</td>
				<td width="70" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="168" class="saludo1">Numero Ingreso:</td>
				<td width="154"><input name="numero" type="text" value="">
				</td>
				<td width="144" class="saludo1">Concepto Ingreso: </td>
				<td width="498"><input name="nombre" type="text" value="" size="80"></td>


				<input name="oculto" type="hidden" value="1">
				<input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
			</tr>
		</table>
		<div class="subpantallap" style="height:68.5%; width:99.6%;">
			<?php

			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == 2) {
				$sqlr = "select * from tesosinreciboscajasp where id_recibos=$_POST[var1]";
				$resp = mysqli_query($linkbd, $sqlr);
				$row = ($resp ? mysqli_fetch_row($resp) : null);
				//********Comprobante contable en 000000000000
				$sqlr = "update comprobante_cab set total_debito=0,total_credito=0,estado='0' where tipo_comp='37' and numerotipo=$row[0]";
				mysqli_query($linkbd, $sqlr);
				//echo $sqlr;
				$sqlr = "update comprobante_det set valdebito=0,valcredito=0 where id_comp='37 $row[0]'";
				mysqli_query($linkbd, $sqlr);

				if ($row[10] == '3') {
					$sqlr = "update tesosinrecaudossp set estado='S' where id_recaudo=$row[4]";
					mysqli_query($linkbd, $sqlr);
				}
				//******** RECIBO DE CAJA ANULAR 'N'	 
				$sqlr = "update tesosinreciboscajasp set estado='N' where id_recibos=$row[0]";
				mysqli_query($linkbd, $sqlr);
				$sqlr = "update pptocomprobante_cab set estado='0' where  tipo_comp='23' and numerotipo=$row[0]";
				mysqli_query($linkbd, $sqlr);
			}

			$oculto = $_POST['oculto'];

			$crit1 = " ";
			$crit2 = " ";
			if ($_POST['numero'] != "")
				$crit1 = " and tesosinreciboscajasp.id_recibos like '%" . $_POST['numero'] . "%' ";
			if ($_POST['nombre'] != "") { //$crit2=" and tesorecaudos.concepto like '%".$_POST[nombre]."%'  ";}
			}
			$sqlr = "select *from tesosinreciboscajasp where tesosinreciboscajasp.estado<>'' " . $crit1 . $crit2 . " order by tesosinreciboscajasp.id_recibos DESC";
			// echo "<div><div>sqlr:".$sqlr."</div></div>";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = ($resp ? mysqli_num_rows($resp) : 0);
			$con = 1;

			echo "<table class='inicio' align='center' ><tr><td colspan='10' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='2'>Recibos de Caja Encontrados: $ntr</td></tr><tr><td width='150' class='titulos2'>No Recibo</td><td class='titulos2'>Concepto</td><td class='titulos2'>Fecha</td><td class='titulos2'>Contribuyente</td><td class='titulos2'>Valor</td><td class='titulos2'>No Liquid.</td><td class='titulos2'>Tipo</td><td class='titulos2'>ESTADO</td><td class='titulos2' width='5%'><center>Anular</td><td class='titulos2' width='5%'><center>Editar</td></tr>";
			//echo "nr:".$nr;
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			$tipos = ['Predial', 'Industria y Comercio', 'Otros Recaudos'];
			while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
				$ntercero = buscatercero($row[15]);
				if ($row[9] == "S") {
					$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
				} else {
					$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
				}
				echo "<tr class='$iter'><td>$row[0]</td><td>$row[17]</td><td>$row[2]</td><td>$ntercero</td><td>" . number_format($row[8], 2) . "</td><td>$row[4]</td><td>" . $tipos[$row[10] - 1] . "</td><td style='text-align:center;'><img $imgsem style='width:18px'></td>";
				if ($row[9] == 'S')
					echo "<td style='text-align:center;'><a href='#' onClick=eliminar($row[0])><img src='imagenes/anular.png'></a></td>";
				if ($row[9] == 'N')
					echo "<td></td>";
				echo "<td style='text-align:center;'><a href='teso-sinrecibocajaspver.php?idrecibo=$row[0]&tiporeca=$row[10]'><img src='imagenes/b_edit.png' style='width:18px' title='Editar'></a></td></tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "</table>";

			?>
		</div>
	</form>
</body>

</html>