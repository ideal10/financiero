<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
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
			if (confirm("Esta Seguro de Eliminar el Recaudo Transferencia " + idr)) {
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

		function verUltimaPos(idcta) {
			/*var scrtop=$('#divdet').scrollTop();
			var altura=$('#divdet').height();
			var numpag=$('#nummul').val();
			var limreg=$('#numres').val();
			if((numpag<=0)||(numpag==""))
				numpag=0;
			if((limreg==0)||(limreg==""))
				limreg=10;
			numpag++;*/
			location.href = "teso-editarecaudotransferenciasgr.php?idrecaudo=" + idcta;
		}
	</script>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-recaudotransferenciasgr.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="teso-buscarecaudotransferenciasgr.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">:. Buscar Recaudos Transferencia</td>
				<td width="70" class="cerrar"><a href="teso-principal.php"> Cerrar</a></td>
			</tr>
			<tr>
				<td width="168" class="saludo1">Numero Recaudo:</td>
				<td width="154"><input name="numero" type="text" value="">
				</td>
				<td width="144" class="saludo1">Concepto Recaudo: </td>
				<td width="498"><input name="nombre" type="text" value="" size="80"></td>


				<input name="oculto" type="hidden" value="1"><input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
			</tr>
		</table>
		<div class="subpantallap" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			$oculto = $_POST['oculto'];
			if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
				$sqlr = "select * from tesorecaudotransferenciasgr where id_recaudo=$_POST[var1]  ";
				$resp = mysqli_query($linkbd, $sqlr);
				$row = ($resp ? mysqli_fetch_row($resp) : null);
				/* The voucher (type 46) is annulled through VoucherStore, header and lines keeping their amounts, in one transaction with the collection. */
				$linkbd->begin_transaction();
				$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(46, (int) $row[0]), $linkbd, (string) $_SESSION['cedulausu']);
				if (!$resultado['status']) {
					$linkbd->rollback();
					echo "<script>alert(" . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
				} else {

				//******** RECIBO DE CAJA ANULAR 'N'	 
				$sqlr = "update tesorecaudotransferenciasgr set estado='N' where id_recaudo=$row[0]";
				mysqli_query($linkbd, $sqlr);
				$sqlr = "update tesorecaudotransferenciaretencionsgr set estado='N' where id_recaudo=$row[0]";
				mysqli_query($linkbd, $sqlr);
				$linkbd->commit();
				}
			}
			?>


			<?php
			$oculto = $_POST['oculto'];
			//if($_POST[oculto]=="1")
			{
				$crit1 = " ";
				$crit2 = " ";
				if ($_POST['numero'] != "")
					$crit1 = " and tesorecaudotransferenciasgr.id_recaudo  like '%" . $_POST['numero'] . "%' ";
				if ($_POST['nombre'] != "")
					$crit2 = " and tesorecaudotransferenciasgr.concepto like '%" . $_POST['nombre'] . "%'  ";


				//sacar el consecutivo 
				//$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
				$sqlr = "select *from tesorecaudotransferenciasgr where tesorecaudotransferenciasgr.id_RECAUDO>-1 and tesorecaudotransferenciasgr.tipo_mov='101' " . $crit1 . $crit2 . " order by tesorecaudotransferenciasgr.id_RECAUDO desc ";

				// echo "<div><div>sqlr:".$sqlr."</div></div>";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = ($resp ? mysqli_num_rows($resp) : 0);
				$con = 1;

				echo "<table class='inicio' align='center' >
		<tr>
			<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
		</tr>
		<tr>
			<td colspan='2'>Recaudos Encontrados: $ntr</td>
		</tr>
		<tr>
			<td class='titulos2' style='width:8%'>Codigo</td>
			<td class='titulos2' style='width:25%'>Detalle</td>
			<td class='titulos2' style='width:8%'>Fecha</td>
			<td class='titulos2'>Contribuyente</td>
			<td class='titulos2' style='width:10%'>Valor</td>
			<td class='titulos2' style='width:8%'>Estado</td>
			<td class='titulos2' style='width:8%'><center>Anular</td>
			<td class='titulos2' ><center>Ver</td>
		</tr>";
				//echo "nr:".$nr;
				$iter = 'zebra1';
				$iter2 = 'zebra2';
				$id = $_GET['id'];
				//echo $id;
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					$estilo = '';
					if ($id == $row[0]) {
						$estilo = 'background-color:yellow';
					}
					$nter = buscatercero($row[7]);
					if ($row[10] == 'S') {
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
					}
					if ($row[10] == 'N') {
						$imgsem = "src='imagenes/sema_rojoON.jpg' title='Anulado'";
					}
					if ($row[10] == 'R') {
						$imgsem = "src='imagenes/sema_rojoON.jpg' title='Reversado'";
					}

					echo "<tr class='$iter' onDblClick=\"verUltimaPos($row[0])\" style='$estilo'>
				<td>$row[0]</td>
				<td>$row[5]</td>
				<td>$row[2]</td>
				<td>$nter</td>
				<td style='text-align:right;'>" . number_format((float) ($row[9] ?? 0), 2) . "</td>
				<td style='text-align:center;'>
					<img $imgsem style='width:18px'/>
				</td>";
					if ($row[10] == 'S')
						echo "<td><a href='#'  onClick=eliminar($row[0])><center><img src='imagenes/anular.png'></center></a></td>";
					if ($row[10] == 'N' || $row[10] == 'R')
						echo "<td></td>";
					echo "<td><a href='teso-editarecaudotransferenciasgr.php?idrecaudo=$row[0]'><center><img src='imagenes/buscarep.png'></center></a></td></tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table>";
			}
			?></div>
	</form>
	</div>
	</div>
</body>

</html>