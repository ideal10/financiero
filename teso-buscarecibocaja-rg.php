<?php
/**
 * RETIRED - predial retirement (gen-1 -> AMS). Dead code, kept for reference only.
 * Reason: old copy of teso-buscarecibocaja.php, not linked; annuls without AMS.
 * Superseded by teso-recibocaja.php / teso-anularecibocaja.php (registran el pago en AMS).
 * Do not extend, reuse or link to this file.
 */
//V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
	<title>:: Spid - Tesoreria</title>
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
			if (confirm("Esta Seguro de Eliminar el Recibo de Caja")) {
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
	<?php titlepag(); ?>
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
			<button type="button" onclick="window.open('<?php echo "archivos/" . $_SESSION['usuario'] . "-reporterecibos.csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="teso-buscarecibocaja-rg.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">:. Buscar Recibos de Caja</td>
				<td width="70" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="168" class="saludo1">Numero Liquidacion:</td>
				<td width="154"><input name="numero" type="text" value="">
				</td>
				<td width="144" class="saludo1">Concepto Liquidacion: </td>
				<td width="498"><input name="nombre" type="text" value="" size="80"></td>


				<input name="oculto" type="hidden" value="1"><input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
			</tr>
		</table>
		<div class="subpantallap" style="height:67.5%; width:99.6%; overflow-x:hidden;">
			<?php
			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == 2) {
				$linkbd = conectar_bd();
				$sqlr = "select * from tesoreciboscaja where id_recibos=$_POST[var1]";
				$resp = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($resp);
				//********Comprobante contable en 000000000000
				$sqlr = "update comprobante_cab set total_debito=0,total_credito=0,estado='0' where tipo_comp='5' and numerotipo=$row[0]";
				mysql_query($sqlr, $linkbd);
				$sqlr = "update comprobante_det set valdebito=0,valcredito=0 where id_comp='5 $row[0]'";
				mysql_query($sqlr, $linkbd);
				//********PREDIAL O RECAUDO SE ACTIVA COLOCAR 'S'
				if ($row[10] == '1') {
					$sqlr = "update tesoliquidapredial set estado='S' where id_predial=$row[4]";
					mysql_query($sqlr, $linkbd);
				}
				if ($row[10] == '2') {
					$sqlr = "update tesoindustria set estado='S' where id_industria=$row[4]";
					mysql_query($sqlr, $linkbd);
				}
				if ($row[10] == '3') {
					$sqlr = "update tesorecaudos set estado='S' where id_recaudo=$row[4]";
					mysql_query($sqlr, $linkbd);
				}
				//******** RECIBO DE CAJA ANULAR 'N'	 
				$sqlr = "update tesoreciboscaja set estado='N' where id_recibos=$row[0]";
				mysql_query($sqlr, $linkbd);
				$sqlr = "select * from pptorecibocajappto where idrecibo=$row[0]";
				$resp = mysql_query($sqlr, $linkbd);
				while ($r = mysql_fetch_row($resp)) {
					$sqlr = "update pptocuentaspptoinicial set ingresos=ingresos-$r[3] where cuenta='$r[1]'";
					mysql_query($sqlr, $linkbd);
				}
				$sqlr = "delete from pptorecibocajappto where idrecibo=$row[0]";
				$resp = mysql_query($sqlr, $linkbd);
			}
			?>
			<?php
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$linkbd = conectar_bd();
				$crit1 = " ";
				$crit2 = " ";
				if ($_POST['numero'] != "")
					$crit1 = " and tesoreciboscaja.id_recibos like '%" . $_POST['numero'] . "%' ";
				if ($_POST['nombre'] != "") { //$crit2=" and tesorecaudos.concepto like '%".$_POST[nombre]."%'  ";}
				}
				$sqlr = "select *from tesoreciboscaja where tesoreciboscaja.estado<>'' " . $crit1 . $crit2 . " order by tesoreciboscaja.id_recibos DESC";
				// echo "<div><div>sqlr:".$sqlr."</div></div>";
				$resp = mysql_query($sqlr, $linkbd);
				$ntr = mysql_num_rows($resp);
				$con = 1;

				echo "<table class='inicio' align='center' ><tr><td colspan='11' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='8'>Recibos de Caja Encontrados: $ntr</td></tr><tr><td width='150' class='titulos2'>No Recibo</td><td class='titulos2'>Concepto</td><td class='titulos2'>Fecha</td><td class='titulos2'>Doc. Contribuyente</td><td class='titulos2'>Contribuyente</td><td class='titulos2'>Valor</td><td class='titulos2'>No Liquid.</td><td class='titulos2'>Tipo</td><td class='titulos2'>ESTADO</td><td class='titulos2' width='5%'><center>Editar</td></tr>";
				//echo "nr:".$nr;
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$tipos = ['Predial', 'Industria y Comercio', 'Otros Recaudos'];
				$namearch = "archivos/" . $_SESSION['usuario'] . "-reporterecibos.csv";
				$Descriptor1 = fopen($namearch, "w+");
				fputs($Descriptor1, "RECIBO;CONCEPTO;FECHA;Doc Tercero;TERCERO;VALOR;NO LIQUIDACION;TIPO;ESTADO\r\n");

				while ($row = mysql_fetch_row($resp)) {
					if ($row[10] == 1) {
						$sqlrt = "select tercero from tesoliquidapredial where tesoliquidapredial.idpredial=$row[4]";
					}
					if ($row[10] == 2) {
						$sqlrt = "select tercero from tesoindustria where $row[4]=tesoindustria.id_industria";
					}

					if ($row[10] == 3) {
						$sqlrt = "select tercero from tesorecaudos where tesorecaudos.id_recaudo=$row[4]";
					}
					$rest = mysql_query($sqlrt, $linkbd);
					$rowt = mysql_fetch_row($rest);

					$ntercero = buscatercero($rowt[0]);
					fputs($Descriptor1, "$row[0];;$row[2];$rowt[0];$ntercero;$row[8];$row[4];" . $tipos[$row[10] - 1] . ";$row[9]\r\n");
					echo "<tr class='$iter'><td>$row[0]</td><td>$row[17]</td><td>$row[2]</td><td>$rowt[0]</td><td>$ntercero</td><td style='text-align:right;'>" . number_format($row[8], 2) . "</td><td >$row[4]</td><td>" . $tipos[$row[10] - 1] . "</td><td>$row[9]</td>";
					echo "<td><a href='teso-recibocaja-regrabar.php?idrec=$row[0]&tiporeca=$row[10]'><center><img src='imagenes/b_edit.png' style='width:18px' title='Editar'></center></a></td></tr>";

					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table>";
			}
			?></div>
	</form>
</body>

</html>