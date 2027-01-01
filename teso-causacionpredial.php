<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

require __DIR__ . '/vendor/autoload.php';

use AMS\PropertyTax;

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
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
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('elimina');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (confirm("Esta Seguro de Guardar")) {
				document.form2.oculto.value = 2;
				document.form2.submit();
			}
		}

		function pdf() {
			document.form2.action = "pdfpredial.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscar() {
			// alert("dsdd");
			document.form2.buscav.value = '1';
			document.form2.submit();
		}

		function buscaprediales() {
			// alert("dsdd");
			document.form2.oculto.value = '1';
			document.form2.submit();
		}

		function buscavigencias(objeto) {
			//document.form2.buscarvig.value='1';
			vvigencias = document.getElementsByName('dselvigencias[]');
			vtotalpred = document.getElementsByName("dpredial[]");
			vtotaliqui = document.getElementsByName("dhavaluos[]");
			vtotalbomb = document.getElementsByName("dimpuesto1[]");
			vtotalmedio = document.getElementsByName("dimpuesto2[]");
			vtotalintp = document.getElementsByName("dipredial[]");
			vtotalintb = document.getElementsByName("dinteres1[]");
			vtotalintma = document.getElementsByName("dinteres2[]");
			vtotaldes = document.getElementsByName("ddescuentos[]");
			sumar = 0;
			sumarp = 0;
			sumarb = 0;
			sumarma = 0;
			sumarint = 0;
			sumarintp = 0;
			sumarintb = 0;
			sumarintma = 0;
			sumardes = 0;
			for (x = 0; x < vvigencias.length; x++) {
				if (vvigencias.item(x).checked) {
					sumar = sumar + parseFloat(vtotaliqui.item(x).value);
					sumarp = sumarp + parseFloat(vtotalpred.item(x).value);
					sumarb = sumarb + parseFloat(vtotalbomb.item(x).value);
					sumarma = sumarma + parseFloat(vtotalmedio.item(x).value);
					sumarint = sumarint + parseFloat(vtotalintp.item(x).value) + parseFloat(vtotalintb.item(x).value) + parseFloat(vtotalintma.item(x).value);
					sumarintp = sumarintp + parseFloat(vtotalintp.item(x).value);
					sumarintb = sumarintb + parseFloat(vtotalintb.item(x).value);
					sumarintma = sumarintma + parseFloat(vtotalintma.item(x).value);
					sumardes = sumardes + parseFloat(vtotaldes.item(x).value);
				}
			}

			document.form2.totliquida.value = sumar;
			document.form2.totliquida2.value = sumar;
			document.form2.totpredial.value = sumarp;
			document.form2.totbomb.value = sumarb;
			document.form2.totamb.value = sumarma;
			document.form2.totint.value = sumarint;
			document.form2.intpredial.value = sumarintp;
			document.form2.intbomb.value = sumarintb;
			document.form2.intamb.value = sumarintma;
			document.form2.totdesc.value = sumardes;
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-causacionpredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscapredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" <?php if (\App\LegacyNumber::of($_POST['oculto']) == 2) { ?> onClick="pdf()" <?php } ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<form name="form2" method="post" action="">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="6">Causacion Predial</td>
				<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<?php
				$sqlrCobroAmb = "select cobro_ambiental from tesoparametros";
				$resCobroAmb = mysqli_query($linkbd_v7, $sqlrCobroAmb);
				while ($rowCobroAmb = ($resCobroAmb ? mysqli_fetch_row($resCobroAmb) : null)) {
					$_POST['cobro_ambiental'] = $rowCobroAmb[0];
				}

				$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='BASE_PREDIAL' ";
				$res = mysqli_query($linkbd_v7, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['basepredial'] = $row[0];
				}

				$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='BASE_PREDIALAMB' ";
				$res = mysqli_query($linkbd_v7, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['basepredialamb'] = $row[0];
				}

				?>
				<!-- <td class="saludo3">Fecha</td>
					<td>
						<input name="fecha" type="text" id="fecha" title="YYYY-MM-DD" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10">         <a href="#" onClick="displayCalendarFor('fecha');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
					</td>
					<td class="saludo3">Fecha Final</td>
					<td>
						<input name="fechaf" type="text" id="fechaf" title="YYYY-MM-DD" size="10" value="<?php echo $_POST['fechaf']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10">         <a href="#" onClick="displayCalendarFor('fechaf');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
					</td> -->
				<td class="saludo3" style="width:15%;">Causar Vigencia: </td>
				<td>
					<select name="vigencias" id="vigencias">
						<option value="">Sel..</option>
						<?php
						$sqlr = "SELECT anio FROM admbloqueoanio WHERE bloqueado='N' ORDER BY anio DESC";
						$res = mysqli_query($linkbd_v7, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							$i = $row[0];
							echo "<option  value=$i ";
							if ($i == $_POST['vigencias']) {
								echo " SELECTED";
							}
							echo " >" . $i . "</option>";
						}

						/* for($x=$vact;$x>=$vact-2;$x--)
								{
									$i=$x;  
									echo "<option  value=$x ";
									if($i==$_POST[vigencias])
									{
										echo " SELECTED";
									}
									echo " >".$x."</option>";	    
								} */
						?>
					</select>
					<input name="buscapredios" type="button" value=" Buscar Predios " onClick="buscaprediales()">
					<input name="cobro_ambiental" type="hidden" value="<?php echo @$_POST['cobro_ambiental'] ?>">
					<input type="hidden" name="basepredial" value="<?php echo  $_POST['basepredial'] ?>" />
					<input type="hidden" name="basepredialamb" value="<?php echo  $_POST['basepredialamb'] ?>" />
					<input name="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>">
				</td>
			</tr>
		</table>
		<div class="subpantallac" style="height:66.8%; width:99.6%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="9">Predios a Causar</td>
				</tr>
				<tr>
					<td class="titulos2">Cod Catastral</td>
					<td class="titulos2">Direccion</td>
					<td class="titulos2">Cedula/Nit</td>
					<td class="titulos2">Propietario</td>
					<td class="titulos2">Tipo Predio</td>
					<td class="titulos2">Avaluo</td>
					<td class="titulos2">Predial</td>
					<td class="titulos2">Bomberil</td>
					<td class="titulos2">Ambiental</td>
				</tr>
				<?php
				$fec = "";

				if (\App\LegacyNumber::of($_POST['oculto']) == 1) {
					try {
						$data = new PropertyTax()->bulkAssessments((int) $_POST['vigencias']);
					} catch (\AMS\ApiException $e) {
						error_log('AMS bulkAssessments failed in teso-causacionpredial.php: ' . $e->getMessage() . ' (status ' . $e->statusCode . ')');
						$data = [];
						echo "<tr class='saludo3'><td colspan='9'>" . htmlspecialchars($e->forStaff(), ENT_QUOTES, 'UTF-8') . '</td></tr>';
					}

					foreach ($data as $value) {
						$assessment = $value['assessments'][0] ?? null;

						$row = [
							'direccion' => $value['latest_record']['address'] ?? null,
							'documento' => $value['latest_main_owner']['identification_number'] ?? null,
							'nombre_propietario' => $value['latest_main_owner']['name'] ?? null,
							'tasa_por_mil' => $value['latest_record']['rate_per_mille'] ?? null,
							'valor_avaluo' => $assessment['total_value'] ?? null,
							'codigo_catastro' => $value['cadastral_code'],
						];

						$base = $row['valor_avaluo'];
						$predial = $base * ($row['tasa_por_mil'] / 1000);

						$sqlr2 = "select *from tesoingresos_predial_det where codigo='01' and modulo='4' and concepto='26' and  estado='S' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = '01' and concepto='26' and modulo='4' and  estado='S')";
						//echo $sqlr2;
						$res3 = mysqli_query($linkbd_v7, $sqlr2);
						$r3 = ($res3 ? mysqli_fetch_row($res3) : null);
						if (\App\LegacyNumber::of($_POST['basepredial']) == 1) {
							$cobroBom = $base;
						} else {
							$cobroBom = $predial;
						}

						$bomberil = ceil($cobroBom * ($r3[5] / 100));


						if ($_POST['cobro_ambiental'] != 'S') {
							/* $sqlr2="select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='02' order by vigencia DESC"; */
							$sqlr2 = "select *from tesoingresos_predial_det where codigo='01' and modulo='4' and concepto='24' and  estado='S' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = '01' and concepto='24' and modulo='4' and  estado='S')";
							//echo $sqlr2;
							$res3 = mysqli_query($linkbd_v7, $sqlr2);
							$r3 = ($res3 ? mysqli_fetch_row($res3) : null);
							if (\App\LegacyNumber::of($_POST['basepredialamb']) == 1) {
								$cobroAmb = $base;
							} else {
								$cobroAmb = $predial;
							}
							$ambiental = ceil($cobroAmb * ($r3[5] / 100));
						}

						if ($predial > 0 && $bomberil > 0) {
							echo "<tr class='saludo3'>
												<td>$row[codigo_catastro]</td>
												<td>$row[direccion]</td>
												<td>$row[documento]</td>
												<td>$row[nombre_propietario]</td>
												<td></td>
												<td>$row[valor_avaluo]</td>
												<td>$predial</td>
												<td>$bomberil</td>
												<td>$ambiental</td>
											";
							echo "
										<td>
											<input type='hidden' name='codcatastral[]' value='" . $row['codigo_catastro'] . "'>
											<input type='hidden' name='tercero[]' value='" . $row['documento'] . "'>
											<input type='hidden' name='predial[]' value='" . $predial . "'>
											<input type='hidden' name='bomberil[]' value='" . $bomberil . "'>
											<input type='hidden' name='ambiental[]' value='" . $ambiental . "'>
										</td>
										</tr>";
							$tpredial += $predial;
							$tbomberil += $bomberil;
							$tambiental += $ambiental;
						}
					}
					echo "<tr class='saludo3'><td colspan='6'></td><td>" . number_format((float) ($tpredial ?? 0), 2) . "</td><td>" . number_format((float) ($tbomberil ?? 0), 2) . "</td><td>" . number_format((float) ($tambiental ?? 0), 2) . "</td></tr>";
				}
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			$fechaf = $_POST['vigencias'] . "-01-15";

			$maximo = 0;
			$numecomp = round(count((array) $_POST['codcatastral']) / 40, 0);

			$numecomp = $numecomp + 1;
			$np1 = 0;
			/* Each block of 40 properties is a type 1 voucher, numbered by VoucherStore and written in one transaction: closed period, balance. */
			$voucherStore = new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd_v7);
			$voucherGuard = \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd_v7), (string) $_SESSION['cedulausu']);
			$errorCausacion = null;
			$linkbd_v7->begin_transaction();
			for ($x = 0; $x < $numecomp; $x++) {
				$lineasCausacion = [];
				{
					$lim = $x * 40;
					$limite = 40 + $lim;
					for ($xy = $lim; $xy < $limite; $xy++) {
						if ($xy >= count((array) $_POST['codcatastral'])) {
							break;
						}
						$sqlre = "SELECT * FROM comprobante_det WHERE detalle LIKE '%$_POST[codcatastral][$xy]%' AND tipo_comp='1' AND vigencia='$_POST[vigencias]'";
						$rs3 = mysqli_query($linkbd_v7, $sqlre);
						$row2 = ($rs3 ? mysqli_fetch_row($rs3) : null);
						if ($row2[0] == '') {
							$sq = "select fechainicial from conceptoscontables_det where codigo='26' and modulo='4' and tipo='PR' and fechainicial<='$fechaf' and cuenta!='' order by fechainicial asc";
							$re = mysqli_query($linkbd_v7, $sq);
							while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
								$_POST['fechacausa'] = $ro["fechainicial"];
							}
							$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='26' and tipo='PR' and fechainicial='" . $_POST['fechacausa'] . "'";
							$res2 = mysqli_query($linkbd_v7, $sqlr2);
							while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
								if ($row2[3] == 'N') {
									if ($row2[6] == 'S') {
										$lineasCausacion[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['tercero'][$xy], (string) $row2[5], "CAUSACION BOMBERIL COD CAT " . $_POST['codcatastral'][$xy] . " - " . $_POST['vigencias'], (float) $_POST['bomberil'][$xy], 0.0);
									}
									if ($row2[6] == 'N') {
										$lineasCausacion[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['tercero'][$xy], (string) $row2[5], "CAUSACION BOMBERIL COD CAT " . $_POST['codcatastral'][$xy] . " - " . $_POST['vigencias'], 0.0, (float) $_POST['bomberil'][$xy]);
									}
								}
							}
							$sq = "select fechainicial from conceptoscontables_det where codigo='25' and modulo='4' and tipo='PR' and fechainicial<='$fechaf' and cuenta!='' order by fechainicial asc";
							$re = mysqli_query($linkbd_v7, $sq);
							while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
								$_POST['fechacausa'] = $ro["fechainicial"];
							}
							$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='25' and tipo='PR' and fechainicial='" . $_POST['fechacausa'] . "'";
							$res2 = mysqli_query($linkbd_v7, $sqlr2);
							while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
								if ($row2[3] == 'N') {
									if ($row2[6] == 'S') {
										$lineasCausacion[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['tercero'][$xy], (string) $row2[5], "CAUSACION AMBIENTAL CUENTAS DE ORDEN COD CAT " . $_POST['codcatastral'][$xy] . " - " . $_POST['vigencias'], (float) $_POST['ambiental'][$xy], 0.0);
									}
									if ($row2[6] == 'N') {
										$lineasCausacion[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['tercero'][$xy], (string) $row2[5], "CAUSACION AMBIENTAL CUENTAS DE ORDEN COD CAT " . $_POST['codcatastral'][$xy] . " - " . $_POST['vigencias'], 0.0, (float) $_POST['ambiental'][$xy]);
									}

									//echo "<tr class='saludo3'><td>$row[0]</td><td>$row[2]</td><td>$row[3]</td><td>$nter</td><td>$row[4]</td><td>$row[1]</td><td>$predial</td><td>$ambiental</td></tr>";
								}
							}
							$sq = "select fechainicial from conceptoscontables_det where codigo='21' and modulo='4' and cc='$cc' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
							$re = mysqli_query($linkbd_v7, $sq);
							while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
								$_POST['fechacausa'] = $ro["fechainicial"];
							}
							$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='21' and tipo='PR' and fechainicial='" . $_POST['fechacausa'] . "'";
							$res2 = mysqli_query($linkbd_v7, $sqlr2);
							while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
								if ($row2[3] == 'N') {
									if ($row2[6] == 'S') {
										$lineasCausacion[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['tercero'][$xy], (string) $row2[5], "CAUSACION PREDIAL COD CAT $" . $_POST['codcatastral'][$xy] . " - " . $_POST['vigencias'], (float) $_POST['predial'][$xy], 0.0);
									}
									if ($row2[6] == 'N') {
										$lineasCausacion[] = \Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $row2[4], (string) $_POST['tercero'][$xy], (string) $row2[5], "CAUSACION PREDIAL COD CAT " . $_POST['codcatastral'][$xy] . " - " . $_POST['vigencias'], 0.0, (float) $_POST['predial'][$xy]);
									}
									//	echo "<tr class='saludo3'><td>$row[0]</td><td>$row[2]</td><td>$row[3]</td><td>$nter</td><td>$row[4]</td><td>$row[1]</td><td>$predial</td><td>$bomberil</td></tr>";
								}
							}
						}
						$np1 += 1;
					}
				}
				if ($lineasCausacion !== []) {
					try {
						$voucherStore->create(1, null, $fechaf, "CAUSACION PREDIAL VIGENCIA " . $_POST['vigencias'], $lineasCausacion, \Modules\Contabilidad\Comprobante\CabeceraTotals::Zero, $voucherGuard);
					} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
						$errorCausacion = $e->getMessage();
						break;
					}
				}
			}
			if ($errorCausacion === null) {
				$linkbd_v7->commit();
			} else {
				$linkbd_v7->rollback();
				echo "<script>alert(" . json_encode('No se guardó la causación: ' . $errorCausacion, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
			}
		}
		?>
	</form>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>