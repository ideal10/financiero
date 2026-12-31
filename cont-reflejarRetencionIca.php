<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet" />
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>

	<script>
		function buscarbotonfiltro() {
			if ((document.form2.fecha.value != "" && document.form2.fecha2.value == "") || (document.form2.fecha.value == "" && document.form2.fecha2.value != "")) {
				alert("Falta digitar fecha");
			} else {
				document.getElementById('numpos').value = 0;
				document.getElementById('nummul').value = 0;
				document.form2.submit();
			}
		}

		function crearexcel() {
			document.form2.action = "teso-buscaindustriaexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function validar() {
			document.form2.submit();
		}

		function reflejar(id) {
			Swal.fire({
				icon: 'question',
				title: 'Seguro que quieres reflejar?',
				showDenyButton: true,
				confirmButtonText: 'Reflejar',
				denyButtonText: 'Cancelar',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.getElementById('oculto').value = 2;
						document.form2.var1.value = id;
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire('No se reflejo', '', 'info');
					}
				}
			)
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex">
		<button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['ventana']['nombre']) ? $data['botones']['ventana']['nombre'] : "Nueva ventana") ?></span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
			</svg>
		</button>
		<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span>Reflejar</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
			</svg>
		</button>
		<button type="button" onclick="location.href='cont-reflejardocsccpet.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['atras']['nombre']) ? $data['botones']['atras']['nombre'] : "Atrás") ?></span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
			</svg>
		</button>
	</div>
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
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
			}
			$_POST['fecha'] ?? date('d/m/Y', strtotime('first day of this month')); 
		}
	?>
	<form name="form2" method="post" action="cont-reflejarRetencionIca.php">
		<?php
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
		$f1 = "$fecha[3]-$fecha[2]-$fecha[1]";
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
		$f2 = "$fecha[3]-$fecha[2]-$fecha[1]";

		$scrtop = $_GET['scrtop'];
		if ($scrtop == "") $scrtop = 0;
		echo "<script>
					window.onload=function(){
						$('#divdet').scrollTop(" . $scrtop . ")
					}
				</script>";
		$gidcta = $_GET['idrecaudo'];

		?>
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="9">:. Buscar Retención Industria y Comercio</td>
				<td style="width:2cm;" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:4cm" class="saludo1">No liquidaci&oacute;n:</td>
				<td style="width:30%"><input type="serch" name="nombre" id="nombre" style="width:95%" value="<?php echo $_POST['nombre'] ?>" /></td>
				<td class="saludo1" style="width:2cm;">Fecha inicial:</td>
				<td style="width:10%;">
					<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?? date('d/m/Y', strtotime('first day of this month')); ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" onchange="" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut" />
				</td>
				<td class="saludo1" style="width:2cm;">Fecha final:</td>
				<td style="width:10%;">
					<input name="fecha2" type="text" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" onchange="" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" title="Calendario" class="icobut" />
				</td>
				<td style="padding-bottom:0px"><em class="botonflecha" onClick="buscarbotonfiltro();">Buscar</em></td>
			</tr>
		</table>
		
		<input name="var1" id="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
		<input name="oculto" id="oculto" type="hidden" value="1">
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;" id="divdet">
			<?php
			$oculto = $_POST['oculto'];
			if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
				$fechaf = $_POST['fecha'];
				$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
				//if ($bloq >= 1) {
				if(1==1){
					$consec = $_POST['var1'];

					/* The voucher (type 43) is written through VoucherStore: closed period, balance, closed bank reconciliation. */
					$sqlr = "SELECT fecha, concepto, valor, banco, tercero, estado, vigencia, sanciones, intereses FROM tesoindustriaretenciones_cab WHERE id = '$consec'";
					$resp = mysqli_query($linkbd, $sqlr);
					$row = $resp instanceof \mysqli_result ? mysqli_fetch_object($resp) : null;

					$varEstado = 1;
					if($row->estado != 'S'){
						$varEstado = 0;
					}

					//********Comprobante contable cabecera

					$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(43, (int) $consec);
					\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, (string) ($row->fecha ?? ''), strtoupper((string) ($row->concepto ?? '')), replaces: true);
					$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);

					$sqlbanco = "SELECT cuenta FROM tesobancosctas WHERE ncuentaban = '$row->banco'";
					$resbanco = mysqli_query($linkbd, $sqlbanco);
					$rowbanco = $resbanco instanceof \mysqli_result ? mysqli_fetch_row($resbanco) : null;
					$cuentacbr = $rowbanco[0];

					//********Comprobante contable sanciones
					if($row->sanciones){
						$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='00' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='00' AND tipo='C' AND fechainicial<='$row->fecha')";
						$res2 = mysqli_query($linkbd, $sqlr2);
						while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
							$vigentem = $row->vigencia;
							if ($row2[3] == 'N') {
								if ($row2[6] == 'S') {
									$valordeb = $row->sanciones;
									$valorcred = 0;

									$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentacbr, (string) $row->tercero, (string) $row2[5], 'Sancion Industria y Comercio Banco', (float) $valordeb, (float) $valorcred));

								} else {
									$valordeb = 0;
									$valorcred = $row->sanciones;
									$cuenta_retencionica = $row2[4];
									$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $row->tercero, (string) $row2[5], 'Sancion Industria y Comercio', (float) $valordeb, (float) $valorcred));
								}
							}
						}
					}

					//********Comprobante contable intereses
					if($row->intereses){
						$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P16' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P16' AND tipo='C' AND fechainicial<='$row->fecha')";
						$res2 = mysqli_query($linkbd, $sqlr2);
						while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
							$vigentem = $row->vigencia;
							if ($row2[3] == 'N') {
								if ($row2[6] == 'S') {
									$valordeb = $row->intereses;
									$valorcred = 0;

									$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentacbr, (string) $row->tercero, (string) $row2[5], 'Intereses Industria y Comercio Banco', (float) $valordeb, (float) $valorcred));

								} else {
									$valordeb = 0;
									$valorcred = $row->intereses;
									$cuenta_retencionica = $row2[4];
									$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $row->tercero, (string) $row2[5], 'intereses Industria y Comercio', (float) $valordeb, (float) $valorcred));
								}
							}
						}
					}

					//********Comprobante contable detalle
					$sqldet = "SELECT valor, tercero FROM tesoindustriaretenciones_det WHERE id_cab = '$consec'";
					$resdet = mysqli_query($linkbd, $sqldet);
					while ($rowdet = $resdet instanceof \mysqli_result ? mysqli_fetch_object($resdet) : null){
						if($row->valor > 0){
							$sqlr2 = "SELECT * FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P11' AND tipo='C' AND fechainicial=(SELECT MAX(fechainicial) FROM conceptoscontables_det WHERE estado='S' AND modulo='4' AND codigo='P11' AND tipo='C' AND fechainicial<='$row->fecha')";
							$res2 = mysqli_query($linkbd, $sqlr2);
							while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
								$vigentem = '2025';
								if ($row2[3] == 'N') {
									if ($row2[6] == 'S') {
										$valordeb = $rowdet->valor;
										$valorcred = 0;

										$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentacbr, (string) $rowdet->tercero, (string) $row2[5], 'Retenciones Industria y Comercio Banco', (float) $rowdet->valor, 0.0));


									} else {
										$valordeb = 0;
										$valorcred = $rowdet->valor;
										$cuenta_retencionica = $row2[4];
										$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $rowdet->tercero, (string) $row2[5], 'Retenciones Industria y Comercio', (float) $valordeb, (float) $valorcred));
									}
								}
							}
						}
					}
					if ($draft->lines() === []) {
						// No lines: no voucher; the stored one, if any, is removed through the store.
						\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
						$resultado = ['status' => true, 'msg' => ''];
						if ((new \Modules\Contabilidad\Comprobante\ComprobanteReader($linkbd))->headerDates($voucherKey) !== []) {
							try {
								(new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->delete($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
							} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
								$resultado = ['status' => false, 'msg' => $e->getMessage()];
							}
						}
					} else {
						$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::reflectForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu'], $varEstado === 1);
					}
					if (! $resultado['status']) {
						echo "
						<script>
							Swal.fire({
								icon: 'error',
								title: 'Error!',
								text: " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ",
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A'
							});
						</script>";
					}
				} else {
					echo "
					<script>
						Swal.fire({
							icon: 'error',
							title: 'Error!',
							text: 'No Tiene los Permisos para Modificar este Documento',
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 2500
						});
					</script>";
				}
			}

			$crit2 = "";
			if ($_POST['nombre'] != "") {
				$crit2 = "AND id LIKE '" . $_POST['nombre'] . "'";
			}

			//sacar el consecutivo 
			$sqlr = "SELECT * FROM tesoindustriaretenciones_cab WHERE id >-1 $crit2 ORDER BY id";
			if (isset($_POST['fecha']) && isset($_POST['fecha2'])) {
				if (!empty($_POST['fecha']) && !empty($_POST['fecha2'])) {
					$sqlr = "SELECT * FROM tesoindustriaretenciones_cab WHERE id >-1 $crit2 AND fecha BETWEEN '$f1' AND '$f2' ORDER BY id";
				}
			}

			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;

			$_POST['numtop'] = $ntr;

			$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));

			$cond2 = "";

			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			}

			$sqlr = "SELECT * FROM tesoindustriaretenciones_cab WHERE id >-1 $crit2 ORDER BY id DESC $cond2";

			if (isset($_POST['fecha']) && isset($_POST['fecha2'])) {
				if (!empty($_POST['fecha']) && !empty($_POST['fecha2'])) {
					$sqlr = "SELECT * FROM tesoindustriaretenciones_cab WHERE id >-1 $crit2 AND fecha BETWEEN '$f1' AND '$f2' ORDER BY id DESC $cond2";
				}
			}

			$resp = mysqli_query($linkbd, $sqlr);

			$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;

			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if ((\App\LegacyNumber::of($_POST['numpos']) == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
			}

			$con = 1;
			echo "<table class='inicio' align='center' >
						<tr>
							<td colspan='5' class='titulos'>.: Resultados Busqueda:</td>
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
							<td colspan='6' id='RecEnc'>Recaudos Encontrados: $ntr2</td>
						</tr>
						<tr class='titulos2'>
							<td style='width:5%'>Código</td>
							<td style='width:15%'>Periodo</td>
							<td style='width:8%'>Fecha</td>
							<td >Contribuyente</td>
							<td >Valor </td>
							<td style='width:5%'>Reflejar</td>
						</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			$filas = 1;

			if ($_POST['fecha'] == '' && $_POST['fecha2'] == '' && $_POST['nombre'] == '') {
				echo "
							<table class='inicio'>
								<tr>
									<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>Utilice el filtro de busqueda</td>
								</tr>
							</table>";
				$nuncilumnas = 0;
			} elseif (($resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null) == 0 || ($resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null) == '0') {
				echo "
							<table class='inicio'>
								<tr>
									<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>No hay resultados de su busqueda.</td>
								</tr>
							</table>";
			} else {
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {

					$ntr2 = $ntr;

					echo "<script>document.getElementById('RecEnc').innerHTML = 'Recaudos Encontrados: $ntr2'</script>";
					$tr = buscatercero($row[5]);

					if ($gidcta != "") {
						if ($gidcta == $row[0]) {
							$estilo = 'background-color:yellow';
						} else {
							$estilo = "";
						}
					} else {
						$estilo = "";
					}

					$meses = explode("-", $row[3]);
					$meses_letras = array_map(mesletras(...), $meses);
					$infomeses = implode(" - ", $meses_letras);
					echo
					"<tr class='$iter' $estilo' >
							<td>$row[0]</td>
							<td>$infomeses</td>
							<td>$row[1]</td>
							<td>  $row[5] - $tr</td>
							<td style='text-align:right;'>$" . number_format((float) ($row[4] ?? 0), 2, ',', '.') . "  </td>
							<td style='text-align:center;' onClick=\"reflejar('$row[0]')\" ><img src='imagenes/reflejar1.png' style='width:18px' title='Ver'></td>
						</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					$filas++;
				}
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
			echo "		&nbsp;&nbsp;<a href='#'>$imagenforward</a>
												&nbsp;<a href='#'>$imagensforward</a>
											</td>
										</tr>
									</table>";

			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>