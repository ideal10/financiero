<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";
	require_once __DIR__ . '/vendor/autoload.php';

	$linkbd = conectar_v7();
	$linkbd->set_charset("utf8");

	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Contabilidad</title>
	<<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/cssrefresh.js"></script>
	<script>
		function validar() {
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="window.open('<?php echo "archivos/" . $_SESSION['usuario'] . "-reporterecibos.csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='contabilidad/herramientas/reflejar/recibo-caja/ver'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="cont-buscarecibocaja-reflejar.php">
		<?php if ($_POST['oculto'] == "") {
			$_POST['numres'] = 10;
			$_POST['numpos'] = 0;
			$_POST['nummul'] = 0;
		} ?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">:. Buscar Recibos de Caja</td>
				<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3.5cm;">Numero Liquidaci&oacute;n:</td>
				<td>
					<input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:20%;" />
					<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="var1" value=<?php echo $_POST['var1']; ?>>
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantallap" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
				$sqlr = "select * from tesoreciboscaja where id_recibos=$_POST[var1]";
				$resp = mysqli_query($linkbd, $sqlr);
				$row = ($resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null);
				// Everything local is done in one transaction and AMS is asked last, right
				// before the commit: nothing local changes unless AMS and the voucher store agree.
				$anulacion = new \Modules\Tesoreria\ImpuestoPredial\ReciboPredialAnnulment($linkbd);
				$linkbd->begin_transaction();
				//********Comprobante contable (tipo 5) anulado por VoucherStore: periodo cerrado, conciliacion cerrada
				$resultadoComprobante = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(5, (int) $row[0]), $linkbd, (string) $_SESSION['cedulausu']);
				if (! $resultadoComprobante['status']) {
					$linkbd->rollback();
					echo "<div style='margin:8px;padding:8px 12px;border:1px solid #a3321f;background:#f7e3de;color:#5a1a10'>" . htmlspecialchars($resultadoComprobante['msg'], ENT_QUOTES, 'UTF-8') . "</div>";
				} else {
					$sqlr = "update pptocomprobante_cab set estado='0' where tipo_comp='16' and numerotipo=$row[0]";
					mysqli_query($linkbd, $sqlr);
					//********PREDIAL O RECAUDO SE ACTIVA COLOCAR 'S'
					switch ($row[10]) {
						case '1':
							//********PREDIAL: reabre la cuota del acuerdo o la liquidacion
							$anulacion->reopenLocally($row);
							break;
						case '2':
							$sqlr = "update tesoindustria set estado='S' where id_industria=$row[4]";
							mysqli_query($linkbd, $sqlr);
							break;
						case '3':
							$sqlr = "update tesorecaudos set estado='S' where id_recaudo=$row[4]";
							mysqli_query($linkbd, $sqlr);
							break;
					}
					//******** RECIBO DE CAJA ANULAR 'N'	 
					$sqlr = "update tesoreciboscaja set estado='N' where id_recibos=$row[0]";
					mysqli_query($linkbd, $sqlr);
					$sqlr = "select * from pptorecibocajappto where idrecibo=$row[0]";
					$resp = mysqli_query($linkbd, $sqlr);
					while ($r = ($resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null)) {
						$sqlr = "update pptocuentaspptoinicial set ingresos=ingresos-$r[3] where cuenta='$r[1]'";
						mysqli_query($linkbd, $sqlr);
					}
					$sqlr = "delete from pptorecibocajappto where idrecibo=$row[0]";
					$resp = mysqli_query($linkbd, $sqlr);
					$errorAms = $anulacion->reverseInAms($row);
					if ($errorAms !== null) {
						$linkbd->rollback();
						echo "<div style='margin:8px;padding:8px 12px;border:1px solid #a3321f;background:#f7e3de;color:#5a1a10'>$errorAms</div>";
					} else {
						$linkbd->commit();
					}
				}
			}
			//if($_POST[oculto])
			{
				$crit1 = "";
				if ($_POST['nombre'] != "") {
					$crit1 = " AND tc.id_recibos LIKE '%$_POST[nombre]%'";
				}
				//$crit1="CASE tipo  WHEN '1' THEN select tesoliquidapredial.tercero from tesoliquidapredial,tesoreciboscaja where idpredial=tesoreciboscaja.id_recaudo";
				$sqlr = "SELECT * FROM tesoreciboscaja tc WHERE tc.estado<>'' $crit1";
				$resp = mysqli_query($linkbd, $sqlr);
				$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
				$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));
				$sqlr = "SELECT * FROM tesoreciboscaja tc WHERE tc.estado<>'' $crit1 ORDER BY tc.id_recibos DESC LIMIT $_POST[numpos],$_POST[numres]";
				$resp = mysqli_query($linkbd, $sqlr);
				$con = 1;
				$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;
				if ($nuncilumnas == $numcontrol) {
					$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
					$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
				} else {
					$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if (\App\LegacyNumber::of($_POST['numpos']) == 0) {
					$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
					$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
				} else {
					$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
					$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
				}
				echo "
						<table class='inicio' align='center' >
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
								</select>
							</td>
						</tr>
						<tr><td colspan='10'>Recibos de Caja Encontrados: $_POST[numtop]</td></tr>
						<tr>
							<td width='150' class='titulos2'>No Recibo</td>
							<td class='titulos2'>Concepto</td>
							<td class='titulos2'>Fecha</td>
							<td class='titulos2'>Doc. Contribuyente</td>
							<td class='titulos2'>Contribuyente</td>
							<td class='titulos2'>Valor</td>
							<td class='titulos2'>No Liquid.</td>
							<td class='titulos2'>Tipo</td>
							<td class='titulos2'>Estado</td>
							<td class='titulos2' width='5%'><center>Ver</td>
						</tr>";
				$iter = 'zebra1';
				$iter2 = 'zebra2';
				$tipos = ['Predial', 'Industria y Comercio', 'Otros Recaudos'];
				$namearch = "archivos/" . $_SESSION['usuario'] . "-reporterecibos.csv";
				$Descriptor1 = fopen($namearch, "w+");
				fputs($Descriptor1, "RECIBO;CONCEPTO;FECHA;Doc Tercero;TERCERO;VALOR;NO LIQUIDACION;TIPO;ESTADO\r\n");
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					switch ($row[10]) {
						case 1:
							$sqlrt = "select tercero from tesoliquidapredial where idpredial='$row[4]'";
							break;
						case 2:
							$sqlrt = "select tercero from tesoindustria where id_industria='$row[4]'";
							break;
						case 3:
							$sqlrt = "select tercero from tesorecaudos where tesorecaudos.id_recaudo='$row[4]'";
							break;
					}
					$rest = mysqli_query($linkbd, $sqlrt);
					$rowt = $rest instanceof \mysqli_result ? mysqli_fetch_row($rest) : null;
					$ntercero = buscatercero($rowt[0]);
					fputs($Descriptor1, "$row[0];;$row[2];$rowt[0];$ntercero;$row[8];$row[4];" . $tipos[$row[10] - 1] . ";$row[9]\r\n");
					echo "
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase;cursor:pointer' onDblClick=\"window.open('contabilidad/herramientas/reflejar/recibo-caja/ver/$row[0]','_self');\">
								<td>$row[0]</td>
								<td>$row[17]</td>
								<td>$row[2]</td>
								<td>$rowt[0]</td>
								<td>$ntercero</td>
								<td>" . number_format((float) ($row[8] ?? 0), 2) . "</td>
								<td>$row[4]</td>
								<td>" . $tipos[$row[10] - 1] . "</td>";
					if ($row[9] == 'S')
						echo "<td style='text-align:center;'><img src='imagenes/confirm.png'></td>";
					if ($row[9] == 'N')
						echo "<td style='text-align:center;'><img src='imagenes/del3.png'></td>";
					echo "<td style='text-align:center;'><a href='contabilidad/herramientas/reflejar/recibo-caja/ver/$row[0]'><img src='imagenes/buscarep.png'/></a></td>
							</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				if (\App\LegacyNumber::of($_POST['numtop']) == 0) {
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
			}
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
	</form>
	</div>
	</div>
</body>

</html>