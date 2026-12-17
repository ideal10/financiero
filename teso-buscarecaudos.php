<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Tesoreria</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<style>
		input[type='text'] {
			height: 30px;
		}

		input[type='search'] {
			height: 30px;
		}

		select {
			height: 30px;
		}
	</style>
	<script>
		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar el Recibo de Caja")) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

		function archivocsv() {
			window.open(<?php echo json_encode(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "-reporterecaudos.csv", download: true)); ?>, '_blank');
		}

		function crearexcel() {
			document.form2.action = "teso-buscarecaudosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function verUltimaPos(idcta, fila, filtro1, filtro2, filtro3, filtro4) {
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
			location.href = "teso-editarecaudos.php?idrecaudo=" + idcta + "&scrtop=" + scrtop + "&totreg=" + fila + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro1=" + filtro1 + "&filtro2=" + filtro2 + "&filtro3=" + filtro3 + "&filtro4=" + filtro4;
		}

		function generabusqueda() {
			document.form2.oculto.value = 10;
			document.form2.submit();
		}

		function buscarbotonfiltro() {
			if ((document.form2.fechaini.value != "" && document.form2.fechafin.value == "") || (document.form2.fechaini.value == "" && document.form2.fechafin.value != "")) {
				alert("Falta digitar fecha");
			} else {
				document.getElementById('numpos').value = 0;
				document.getElementById('nummul').value = 0;
				document.form2.submit();
			}
		}

		function cambionumero() {
			document.getElementById('numres').value = document.getElementById('renumres').value;
			document.getElementById('nummul').value = 0;
			document.getElementById('numpos').value = 0;
			document.getElementById('oculto').value = 1;
			document.form2.submit();
		}

		function saltopag(pag) {
			document.getElementById('nummul').value = parseInt(pag) - 1;
			document.getElementById('numpos').value = parseInt(document.getElementById('numres').value) * parseInt(document.getElementById('nummul').value);
			document.getElementById('oculto').value = 1;
			document.form2.submit();
		}

		function numsig() {
			document.getElementById('nummul').value = parseInt(document.getElementById('nummul').value) + 1;
			document.getElementById('numpos').value = parseInt(document.getElementById('numres').value) * parseInt(document.getElementById('nummul').value);
			document.getElementById('oculto').value = 1;
			document.form2.submit();
		}

		function numant() {
			document.getElementById('nummul').value = parseInt(document.getElementById('nummul').value) - 1;
			document.getElementById('numpos').value = parseInt(document.getElementById('numres').value) * parseInt(document.getElementById('nummul').value);
			document.getElementById('oculto').value = 1;
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='teso-recaudos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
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
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="teso-buscarecaudos.php">
		<?php
		if ($_POST['bandera'] == "") {
			if (isset($_GET['filtro1'])) {
				$_POST['nLiquid'] = $_GET['filtro1'];
			}

			if (isset($_GET['filtro2'])) {
				$_POST['conLiquid'] = $_GET['filtro2'];
			}

			if (isset($_GET['filtro3'])) {
				$_POST['fechaini'] = $_GET['filtro3'];
			}

			if (isset($_GET['filtro4'])) {
				$_POST['fechafin'] = $_GET['filtro4'];
			}

			$_POST['bandera'] = 1;
			echo "<script>document.form2.bandera.value = 1;
                    document.form2.submit();</script>";

			$scrtop = $_GET['scrtop'];

			if ($scrtop == "") $scrtop = 0;
			echo "<script>
						window.onload=function(){
							$('#divdet').scrollTop(" . $scrtop . ")
						}
					</script>";
			$gidcta = $_GET['idcta'];
		}
		?>
		<div class="loading" id="divcarga"><span>Cargando...</span></div>
		<?php
		if ($_GET['numpag'] != "") {
			$oculto = $_POST['oculto'];
			if (\App\LegacyNumber::of($oculto) != 2) {
				$_POST['numres'] = $_GET['limreg'];
				$_POST['numpos'] = \App\LegacyNumber::of($_GET['limreg']) * (\App\LegacyNumber::of($_GET['numpag']) - 1);
				$_POST['nummul'] = \App\LegacyNumber::of($_GET['numpag']) - 1;
			}
		} else {
			if ($_POST['nummul'] == "") {
				$_POST['numres'] = 10;
				$_POST['numpos'] = 0;
				$_POST['nummul'] = 0;
				echo "<script>document.getElementById('divcarga').style.display='none';</script>";
			}
		}
		?>
		<table class="inicio" style="width:99.7%">
			<tr>
				<td class="titulos" colspan="13">:. Buscar Recaudos </td>
				<td style="width:2cm;" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm;">No Liquidaci&oacute;n: </td>
				<td style="width:20%;"><input type="serch" name="nLiquid" id="nLiquid" value="<?php echo $_POST['nLiquid']; ?>" style="width:98%;"></td>

				<td class="saludo1" style="width:3.5cm;">Concepto Liquidaci&oacute;n: </td>
				<td><input type="serch" name="conLiquid" id="conLiquid" value="<?php echo $_POST['conLiquid'] ?>" style="width:98%;"></td>

				<td class="saludo1" style="width:2.2cm;">Fecha inicial:</td>
				<td style="width:9%;"><input name="fechaini" type="text" value="<?php echo $_POST['fechaini'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onchange="" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a></td>

				<td class="saludo1" style="width:2.2cm;">Fecha final:</td>
				<td style="width:9%;"><input name="fechafin" type="text" value="<?php echo $_POST['fechafin'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onchange="" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a></td>

				<td style="padding-bottom:0px"><em class="botonflecha" onClick="buscarbotonfiltro();">Buscar</em></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="var1" value="<?php echo $_POST['var1']; ?>" />
		<input type="hidden" name="bandera" id="bandera" value="1" />
		<input type="hidden" name="numres" id="numres" value="<?php echo @$_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo @$_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo @$_POST['nummul']; ?>" />
		<div class="subpantallap" style="height:62%; width:99.6%; overflow-x:hidden;" id="divdet">
			<?php
			if (@$_POST['oculto'] == 2) {
				$sqlr = "SELECT * FROM tesorecaudos WHERE id_recaudo=" . $_POST['var1'] . "";
				$resp = mysqli_query($linkbd, $sqlr);
				$row = ($resp ? mysqli_fetch_row($resp) : null);
				/* The voucher (type 2) is annulled through VoucherStore, header and lines keeping their amounts, in one transaction with the settlement. */
				$linkbd->begin_transaction();
				$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(2, (int) $row[0]), $linkbd, (string) $_SESSION['cedulausu']);
				if (!$resultado['status']) {
					$linkbd->rollback();
					echo "<script>Swal.fire({icon: 'error', title: 'Error', text: " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ", confirmButtonText: 'Continuar', confirmButtonColor: '#FF121A'});</script>";
				} else {
				$sqlr = "UPDATE tesorecaudos SET estado='N' WHERE id_recaudo=$row[0]";
				mysqli_query($linkbd, $sqlr);
				$linkbd->commit();
				}

				//echo "<script>";
			}

			if (@$_POST['nLiquid'] != "") {
				$crit1 = "AND id_recaudo LIKE '" . $_POST['nLiquid'] . "' ";
			} else {
				$crit1 = "";
			}

			if (@$_POST['conLiquid'] != "") {
				$crit2 = "AND concepto LIKE '" . $_POST['conLiquid'] . "' ";
			} else {
				$crit2 = "";
			}

			if (@$_POST['fechaini'] != '') {
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
				$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
				if (@$_POST['fechafin'] != '') {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);
					$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
					$crit3 = "AND fecha BETWEEN '$fechai' AND '$fechaf'";
				} else {
					$fechaf = date("Y-m-d");
					$crit3 = "AND fecha BETWEEN '$fechai' AND '$fechaf'";
				}
			} else {
				$crit3 = '';
			}


			$sqlr = "SELECT *FROM tesorecaudos WHERE id_recaudo>-1 $crit1 $crit2 $crit3 ORDER BY id_recaudo DESC $cond2";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = ($resp ? mysqli_num_rows($resp) : 0);

			$con = 1;

			$namearch = "archivos/" . $_SESSION['usuario'] . "-reporterecaudos.csv"; // @storage-path
			$Descriptor1 = fopen('php://temp', 'w+');
			$lista = ['ID_RECAUDO', 'CONCEPTO', 'FECHA', 'DOC TERCERO', 'TERCERO', 'VALOR', 'ESTADO'];
			fputcsv($Descriptor1, $lista, ";", escape: '\\');

			echo "
					<table class='tablamv3'  id='divdet'>
						<thead>
							<tr><th colspan='2' id='RecEnc' >Recaudos Encontrados: $ntr </th></tr>
							<tr >
								<th style='width:7%;'>Código</th>
								<th>Nombre</th>
								<th style='width:7%;'>Fecha</th>
								<th style='width:20%;'>Contribuyente</th>
								<th style='width:12%;'>Valor</th>
								<th style='width:5%;text-align:center;'>Estado</th>
								<th style='width:5%;text-align:center;'>Recibo</th>
								<th style='width:5%;text-align:center;'>Anular</th>
								<th style='width:5%;text-align:center;'>Ver</th>
							</tr>
						</thead>
						<tbody style='height:56vh;'>";
			$iter = 'zebra1';
			$iter2 = 'zebra2';
			$filas = 1;

			while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {

				echo "<script>document.getElementById('RecEnc').innerHTML = 'Recaudos Encontrados: $ntr'</script>";

				$ntercero = buscatercero($row[4]);
				unset($lista);
				$lista = [$row[0], $row[6], $row[2], $row[4], $ntercero, number_format((float) ($row[5] ?? 0), 2, ",", ""), $row[7]];
				fputcsv($Descriptor1, $lista, ";", escape: '\\');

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

				$filtro1 = "'$_POST[nLiquid]'";
				$filtro2 = "'$_POST[conLiquid]'";
				$filtro3 = "'$_POST[fechaini]'";
				$filtro4 = "'$_POST[fechafin]'";

				$sqlrFac = "SELECT factura_electronica FROM tesorecaudo_factura_elec WHERE id_tesorecaudo = '" . $row[0] . "'";
				$respFac = mysqli_query($linkbd, $sqlrFac);
				$rowFac = ($respFac ? mysqli_fetch_row($respFac) : null);

				echo "
							<input type='hidden' name='codigoE[]' value='" . $row[0] . "'>
							<input type='hidden' name='nombreE[]' value='" . $row[6] . "'>
							<input type='hidden' name='fechaE[]' value='" . $row[2] . "'>
							<input type='hidden' name='nomContribuyente[]' value='" . $row[4] . "'>
							<input type='hidden' name='valorE[]' value='" . $row[5] . "'>
							<input type='hidden' name='facturaElectronica[]' value='" . $rowFac[0] . "'>
						";

				if ($row[7] == 'S') {
					echo "
							<input type='hidden' name='estadoE[]' value='ACTIVO'>";
				}
				if ($row[7] == 'N') {
					echo "
							<input type='hidden' name='estadoE[]' value='ANULADO'>";
				}
				if ($row[7] == 'P') {
					echo "
							<input type='hidden' name='estadoE[]' value='PAGO'>";
				}
				$nomtercero = buscatercero($row[4]);
				echo "
						<tr class='$iter' onDblClick=\"verUltimaPos($idcta, $numfil, $filtro1, $filtro2, $filtro3, $filtro4)\" style='text-transform:uppercase; $estilo' >
							<td style='width:7%;'>$row[0]</td>
							<td >$row[6]</td>
							<td style='width:7%;'>$row[2]</td>
							<td style='width:20%;'>$nomtercero</td>
							<td style='text-align:right;width:12%;'>$ " . number_format((float) ($row[5] ?? 0), 2, ".", ",") . "</td>";
				switch ($row[7]) {
					case 'S': {
							echo "
									<td style='text-align:center;width:5%;'><img src='imagenes/confirm.png'></center></td>
									<td style='width:5%;'></td>
									<td style='width:5%;'><a href='#' onClick=eliminar($row[0])><center><img src='imagenes/anular.png'></a></td>";
						}
						break;
					case 'N': {
							echo "<td style='text-align:center;width:5%;'><img src='imagenes/del3.png'></td>
								<td style='width:5%;'></td>
								<td style='width:5%;'></td>";
						}
						break;
					case 'P': {
							$sqlvl = "SELECT GROUP_CONCAT(id_recibos SEPARATOR ' - ') as ids_recibos FROM tesoreciboscaja WHERE id_recaudo = '$row[0]' AND tipo = '3' AND estado = 'S'";
							$resvl = mysqli_query($linkbd, $sqlvl);
							$rowvl = ($resvl ? mysqli_fetch_row($resvl) : null);
							$ids_concatenados = $rowvl[0];
							echo "
									<td style='text-align:center;width:5%;'><img src='imagenes/dinero3.png'></td>
									<td style='text-align:center;width:5%;'>$ids_concatenados</td>
									<td style='width:5%;'></td>";
						}
				}
				echo "
							<td style='text-align:center;width:5%;'><a onClick=\"verUltimaPos($idcta, $numfil, $filtro1, $filtro2, $filtro3, $filtro4)\" style='cursor:pointer;' ><img src='imagenes/lupa02.png'  style='width:19px;'></a>
							</td></tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
				$filas++;
			}

			App\Storage::uploads()->writeStream($namearch, $Descriptor1);
			fclose($Descriptor1);

			echo "<script>document.getElementById('divcarga').style.display='none';</script>";

			echo "</table>";
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo @$_POST['numtop']; ?>" />
	</form>
	</div>
	</div>
</body>

</html>