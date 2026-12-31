<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Prescripcion (ams-treasury/forgiveness).
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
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
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.form2.banco.value != "" && document.form2.cb.value != "") {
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
			if (document.form2.nresol.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
					//document.form2.action="pdfcdp.php";
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.tercero.focus();
				document.form2.tercero.select();
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function buscar() {
			// alert("dsdd");
			document.form2.buscav.value = '1';
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfpredialprescripcion.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-prescripciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='teso-buscaprescripciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigencia = date('Y');
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			if (!$_POST['oculto']) {
				$sqlr = "select *from  tesoparametros where estado='S' ";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['agespre'] = $row[2];
					$_POST['tesorero'] = buscatercero($row[1]);
				}
				$_POST['agepar'] = intval($vigusu) - intval($_POST['agespre']);
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['valoradicion'] = 0;
				$_POST['valorreduccion'] = 0;
				$_POST['valortraslados'] = 0;
				$_POST['valor'] = 0;
				$sqlr = "select max(id) from tesoprescripciones";
				$res = mysqli_query($linkbd, $sqlr);
				$consec = 0;
				while ($r = ($res ? mysqli_fetch_row($res) : null)) {
					$consec = $r[0];
				}
				$consec += 1;
				$_POST['idpres'] = $consec;
			}
			if ($_POST['chacuerdo'] == '2') {
				$_POST['dcuentas'] = [];
				$_POST['dncuetas'] = [];
				$_POST['dingresos'] = [];
				$_POST['dgastos'] = [];
				$_POST['diferencia'] = 0;
				$_POST['cuentagas'] = 0;
				$_POST['cuentaing'] = 0;
			}
			?>

			<form name="form2" method="post" action="">
				<?php
				if ($_POST['oculto'] == '2') {
					require_once __DIR__ . '/vendor/autoload.php';
					\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Prescripcion (ams-treasury/forgiveness)');
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$sqlr = "insert into tesoprescripciones (fecha, resolucion, cedulacatastral, estado) values ('$fechaf','$_POST[nresol]','$_POST[catastral]','S')";
					mysqli_query($linkbd, $sqlr);
					$nid = mysqli_insert_id($linkbd);
					$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($nid,18,'$fechaf','PRESCRIPCION COD CAT: $_POST[catastral]',0,0,0,0,'1')";
					//Siga trabajando--voy a estar revisando el estado
					mysqli_query($linkbd, $sqlr);

					$tam = count((array) $_POST['vigencias']);
					$tam2 = count((array) $_POST['dselvigencias']);
					//************** modificacion del presupuesto **************
					for ($x = 0; $x < $tam; $x++) {
						for ($y = 0; $y < $tam2; $y++) {
							if ($_POST['vigencias'][$x] == $_POST['dselvigencias'][$y]) {
								echo "<input name='pvigencias[]' type='hidden' value='" . $_POST['dselvigencias'][$y] . "'>";
								echo "<input name='pavaluo[]' type='hidden' value='" . $_POST['avaluosh'][$x] . "'>";
								$vig = $_POST['dselvigencias'][$y];
								$sqlr = "update tesoprediosavaluos set pago='P'  where codigocatastral=" . $_POST['catastral'] . " and vigencia='" . $_POST['dselvigencias'][$y] . "' and pago='N'";
								if (!mysqli_query($linkbd, $sqlr)) {
									echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes\alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
									//$e =mysql_error($respquery);
									echo "Ocurri� el siguiente problema:<br>";
									//echo htmlentities($e['message']);
									echo "<pre>";
									///echo htmlentities($e['sqltext']);
									// printf("\n%".($e['offset']+1)."s", "^");
									echo "</pre></center></td></tr></table>";
								} else {
									$sqlr = "insert into tesoprescripciones_det (`id`, `vigencia`, `avaluo`, `estado`) values ($nid,'$vig','" . $_POST['avaluosh'][$x] . "','S')";
									mysqli_query($linkbd, $sqlr);
									//*********COMPROBANTE CONTABLE - CONFIGURACIONES CONTABLES ******
									$sqlr2 = "select IF(tasa='-1',0,tasa) from tesoprediosavaluos where vigencia='" . $_POST['dselvigencias'][$y] . "' and codigocatastral='" . $_POST['catastral'] . "' ";
									$res2 = mysqli_query($linkbd, $sqlr2);
									$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
									$base = $_POST['avaluosh'][$x];
									$predial = \App\LegacyNumber::of($base) * ($row2[0] / 1000);
									$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='03' order by concepto";
									//echo $sqlr2;
									$res3 = mysqli_query($linkbd, $sqlr2);
									$r3 = ($res3 ? mysqli_fetch_row($res3) : null);
									$bomberil = ceil($predial * ($r3[5] / 100));

									$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='02' order by concepto";
									//echo $sqlr2;
									$res3 = mysqli_query($linkbd, $sqlr2);
									$r3 = ($res3 ? mysqli_fetch_row($res3) : null);
									$ambiental = ceil($predial * ($r3[5] / 100));
									//*** conceptos contables ***
									//***BOMBERIL
									$sq = "select fechainicial from conceptoscontables_det where codigo='02' and modulo='4' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
									$re = mysqli_query($linkbd, $sq);
									while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
										$_POST['fechacausa'] = $ro["fechainicial"];
									}
									$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='02' and tipo='PR' AND fechainicial='" . $_POST['fechacausa'] . "'";
									$res2 = mysqli_query($linkbd, $sqlr2);
									while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
										if ($row2[3] == 'N') {
											if ($row2[6] == 'S') {
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('18 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','PRESCRIPCION BOMBERIL COD CAT $_POST[catastral] - $vig',''," . $bomberil . ",0,'1','" . $vigusu . "')";
												mysqli_query($linkbd, $sqlr);
											}
											if ($row2[6] == 'N') {
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('18 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','PRESCRIPCION BOMBERIL COD CAT $_POST[catastral] - $vig','',0," . $bomberil . ",'1','" . $vigusu . "')";
												mysqli_query($linkbd, $sqlr);
											}
										}
									}
									//*****AMBIENTAL
									$sq = "select fechainicial from conceptoscontables_det where codigo='03' and modulo='4' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
									$re = mysqli_query($linkbd, $sq);
									while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
										$_POST['fechacausa'] = $ro["fechainicial"];
									}
									$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='03' and tipo='PR' and fechainicial='" . $_POST['fechacausa'] . "'";
									$res2 = mysqli_query($linkbd, $sqlr2);
									while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
										if ($row2[3] == 'N') {
											if ($row2[6] == 'S') {
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('18 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','PRESCRIPCION SOBRETASA AMBIENTAL COD CAT $_POST[catastral] - $vig',''," . $ambiental . ",0,'1','" . $vigusu . "')";
												mysqli_query($linkbd, $sqlr);
											}
											if ($row2[6] == 'N') {
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('18 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','PRESCRIPCION SOBRETASA AMBIENTAL COD CAT $_POST[catastral] - $vig','',0," . $ambiental . ",'1','" . $vigusu . "')";
												mysqli_query($linkbd, $sqlr);
											}
										}
									}
									//****** PREDIAL ***
									$sq = "select fechainicial from conceptoscontables_det where codigo='01' and modulo='4' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
									$re = mysqli_query($linkbd, $sq);
									while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
										$_POST['fechacausa'] = $ro["fechainicial"];
									}
									$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='01' and tipo='PR' and fechainicial='" . $_POST['fechacausa'] . "'";
									$res2 = mysqli_query($linkbd, $sqlr2);
									while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
										if ($row2[3] == 'N') {
											if ($row2[6] == 'S') {
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('18 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','PRESCRIPCION PREDIAL COD CAT $_POST[catastral] - $vig',''," . $predial . ",0,'1','" . $vigusu . "')";
												mysqli_query($linkbd, $sqlr);
											}
											if ($row2[6] == 'N') {
												$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('18 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','PRESCRIPCION PREDIAL COD CAT $_POST[catastral] - $vig','',0," . $predial . ",'1','" . $vigusu . "')";
												mysqli_query($linkbd, $sqlr);
											}
										}
									}
									//****FIN CONTABLE		 
									echo "<table class='inicio'><tr><td class='saludo1'><center>Vigencia Prescrita con Exito $vig <img src='imagenes\confirm.png'></center></td></tr></table>";
				?>
									<script>
										document.form2.tercero.value = "";
										document.form2.ntercero.value = "";
									</script>
				<?php
								}
							}
						}
					}
				}
				?>
				<?php
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
					}
				}
				if ($_POST['buscav'] == '1') {
					$_POST['dcuentas'] = [];
					$_POST['dncuentas'] = [];
					$_POST['dtcuentas'] = [];
					$_POST['dvalores'] = [];

					$sqlr = "select *from tesopredios where cedulacatastral=" . $_POST['codcat'] . " ";
					//echo "s:$sqlr";
					$res = mysqli_query($linkbd, $sqlr);
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						$_POST['catastral'] = $row[0];
						$_POST['propietario'] = $row[6];
						$_POST['documento'] = $row[5];
						$_POST['direccion'] = $row[7];
						$_POST['ha'] = $row[8];
						$_POST['mt2'] = $row[9];
						$_POST['areac'] = $row[10];
						$_POST['avaluo'] = number_format((float) ($row[11] ?? 0), 2);
						$_POST['codigo'] = $row[15];
						$_POST['tipop'] = $row[15];
						$_POST['nestrato'] = $row[16];
						if ($_POST['tipop'] == 'urbano') {
							$_POST['estrato'] = $row[16];
						} else {
							$_POST['rangos'] = $row[16];
						}
						$_POST['dtcuentas'][] = $row[1];
						$_POST['dvalores'][] = $row[5];
						$_POST['buscav'] = "";
						$_POST['vigencia'] = $row[12];
					}
					// echo "dc:".$_POST[dcuentas];
				}
				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="6">.: Prescripci&oacute;n Predios</td>
						<td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1" style="width:10%;">C&oacute;digo Catastral:</td>
						<td><input name="tesorero" type="hidden" value="<?php echo $_POST['tesorero'] ?>">
							<input id="codcat" type="text" name="codcat" style="width:82%;" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();"> <a href="#" onClick="mypop=window.open('catastral-ventana2.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a><input type="hidden" value="0" name="bt"> <input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" name="oculto">
						</td>
						<td>
							<input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav"><input type="button" name="buscarb" id="buscarb" value="   Buscar   " onClick="buscar()">
						</td>
					</tr>
					<tr>
						<td class="saludo1">No Prescripci&oacute;n:</td>
						<td style="width:12%;">
							<input name="idpres" type="text" id="idpres" onClick="document.getElementById('idpres').focus();document.getElementById('idpres').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['idpres'] ?>" readonly>
						</td>
						<td class="saludo1" style="width:10%;">No Resoluci&oacute;n:</td>
						<td style="width:10%;">
							<input name="nresol" type="text" id="nresol" onClick="document.getElementById('nresol').focus();document.getElementById('nresol').select();" onKeyUp="return tabular(event,this)" style="width:100%;" value="<?php echo $_POST['nresol'] ?>">
						</td>
						<td class="saludo1">Fecha: </td>
						<td><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onchange="" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a> </td>
					</tr>
				</table>
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="8">Informaci&oacute;n Predio</td>
					</tr>
					<tr>
						<td width="119" class="saludo1">C&oacute;digo Catastral:</td>
						<td width="202"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="catastral" type="text" id="catastral" onBlur="buscater(event)" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" size="20" readonly></td>

						<td width="82" class="saludo1">Avaluo:</td>
						<td colspan="5"><input name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['avaluo'] ?>" size="20" readonly>
						</td>
					</tr>
					<tr>
						<td width="82" class="saludo1">Documento:</td>
						<td><input name="documento" type="text" id="documento" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['documento'] ?>" size="20" readonly>
						</td>
						<td width="119" class="saludo1">Propietario:</td>
						<td width="202"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="propietario" type="text" id="propietario" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['propietario'] ?>" size="40" readonly></td>
					</tr>
					<tr>
						<td width="119" class="saludo1">Direcci&oacute;n:</td>
						<td width="202"><input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco"> <input name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['direccion'] ?>" size="40" readonly></td>
						<td width="82" class="saludo1">Ha:</td>
						<td><input name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ha'] ?>" size="6" readonly>
						</td>
						<td class="saludo1">Mt2:</td>
						<td width="144"><input name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['mt2'] ?>" size="6" readonly></td>
						<td class="saludo1">Area Cons:</td>
						<td width="206"><input name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['areac'] ?>" size="6" readonly></td>
					</tr>
					<tr>
						<td width="119" class="saludo1">Tipo:</td>
						<td width="202">
							<select name="tipop" onChange="validar();" id="tipop">
								<option value="">Seleccione ...</option>
								<?php
								$ano = date("Y");
								$sql = "SELECT codigo,nombre FROM teso_clasificapredios WHERE vigencia='$ano' GROUP BY codigo,nombre";
								$result = mysqli_query($linkbd, $sql);
								while ($row = ($result ? mysqli_fetch_array($result) : null)) {
									if ($row[0] == $_POST['tipop']) {
										echo "<option value='$row[0]' SELECTED >$row[1]</option>";
									} else {
										echo "<option value='$row[0]'>$row[1]</option>";
									}
								}
								?>
							</select>
							<input type="hidden" name='codigo' id="codigo" value="<?php echo $_POST['codigo']; ?>" />
						</td>
					</tr>
				</table>
				<div class="subpantallac4">
					<table class="inicio" style="width:45%">
						<tr>
							<td colspan="12" class="titulos">Periodos a Prescribir</td>
						</tr>
						<tr>
							<td colspan="12" class="saludo1">No A&ntilde;os despues de la Vigencia para Prescripciones: <input name="agespre" type="text" size="2" value="<?php echo $_POST['agespre'] ?>" readonly> - Antes de: <input name="agepar" type="text" size="4" value="<?php echo $_POST['agepar'] ?>" readonly></td>
						</tr>
						<tr>
							<td class="titulos2">Vigencia</td>
							<td class="titulos2">Avaluo</td>
							<td class="titulos2"> - </td>
						</tr>
						<?php
						$sqlr = "Select *from tesoprediosavaluos,tesopredios where tesoprediosavaluos.codigocatastral=$_POST[codcat] and   tesoprediosavaluos.estado='S' and tesoprediosavaluos.vigencia<='$_POST[agepar]' and tesoprediosavaluos.pago='N' and tesoprediosavaluos.codigocatastral=tesopredios.cedulacatastral and tesopredios.vigencia='$vigusu' and tesopredios.ord='001' order by tesoprediosavaluos.vigencia ASC ";
						$res = mysqli_query($linkbd, $sqlr);
						$cuentavigencias = ($res ? mysqli_num_rows($res) : 0);
						$cv = 0;
						while ($r = ($res ? mysqli_fetch_row($res) : null)) {
							echo "<tr><td class='saludo1'><input name='vigencias[]' type='text' value='$r[0]' size='4' readonly></td><td class='saludo1'><input name='avaluos[]' type='text' value='" . number_format((float) ($r[2] ?? 0), 0) . "' readonly><input name='avaluosh[]' type='hidden' value='" . $r[2] . "' ></td><td class='saludo1'><input type='checkbox' name='dselvigencias[]' value='$r[0]' onClick='buscavigencias(this)' $chk></td></tr>";
						}
						?>
					</table>
				</div>
			</form>
			</table>
	</div>
	</div>
</body>

</html>