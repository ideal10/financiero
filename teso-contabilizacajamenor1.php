<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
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
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="JQuery/jquery-2.1.4.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		/* function despliegamodal2(_valor,_pag)
			{
				document.getElementById("bgventanamodal2").style.visibility=_valor;
				if(_valor=="hidden"){document.getElementById('ventana2').src="";}
				else if(_pag=="1"){
					document.getElementById('ventana2').src="inve-greservas-articulos.php";
				}
				else{
					document.getElementById('ventana2').src="inve-greservas-cuentas.php";
				}
			} */
		function despliegamodal2(_valor, _nomve) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				switch (_nomve) {
					case "1":
						document.getElementById('ventana2').src = "terceros-ventana1.php";
						break;
					case "2":
						document.getElementById('ventana2').src = "cuentas-ventana06.php";
						break;
					case "3":
						document.getElementById('ventana2').src = "cuentas-ventana05.php";
						break;
					case "4":
						document.getElementById('ventana2').src = "cc-ventana01.php";
						break;
				}

			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('articulo').focus();
						document.getElementById('articulo').select();
						break;
					case "2":
						document.getElementById('cuenta').focus();
						document.getElementById('cuenta').select();
						break;
				}
				document.getElementById('valfocus').value = '0';
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.getElementById('oculto').value = "3";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "teso-contabilizacajamenor1.php";
		}

		function guardar() {
			valg01 = document.form2.codigo.value;
			valg02 = document.form2.fecha.value;
			valg03 = document.form2.objeto.value;
			if (valg01 != '' && valg02 != '' && valg03 != 0) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function guiabuscar(_opc) {
			if (_opc == 1) {
				if (document.getElementById('articulo').value != "") {
					document.getElementById('busqueda').value = '1';
				}
			} else {
				if (document.getElementById('cuenta').value != "") {
					document.getElementById('busqueda').value = '2';
				}
			}
			document.form2.submit();
		}

		function agregardetalle() {
			val01 = document.getElementById('tercero').value;
			val02 = document.getElementById('detalle').value;
			val03 = document.getElementById('cc').value;
			val04 = document.getElementById('valor').value;
			val05 = document.getElementById('cuenta').value;
			val05 = document.getElementById('cuentaCaja').value;
			if (val01 != "" && val02 != "" && val03 != "" && val04 != "" && val05 != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informacion para poder Agregar Detalle de Modalidad');
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '2');
		}

		function validar(_opc) {
			document.form2.submit();
		}

		function limpiar() {
			document.getElementById('articulo').value = '';
			document.getElementById('narticulo').value = '';
			document.getElementById('nbodega').value = '';
			document.getElementById('nreserva').value = '';
			document.getElementById('nreservav').value = '';
			document.getElementById('cuenta').value = '';
			document.getElementById('ncuenta').value = '';
			document.getElementById('cc').value = '';
			document.getElementById('umedida').value = '';
		}
		jQuery(function($) {
			$('#nreservav').autoNumeric('init', {
				mDec: '0'
			});
		});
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
			<button type="button" onClick="location.href='teso-contabilizacajamenor1.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-buscacajamenor1.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("teso"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-gestioncajamenor.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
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
	<form name="form2" method="post" action="teso-contabilizacajamenor1.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['fecha'] = date("d/m/Y");
			$_POST['conarticulos'] = 0;
			$_POST['codigo'] = selconsecutivo('tesocontabilizacajamenor', 'id_cajamenor');
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">.: Contabilizaci&oacute;n de reintegro caja menor</td>
				<td class="cerrar" style="width:7%" onClick="location.href='inve-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">.: C&oacute;digo Caja Menor:</td>
				<td style="width:9%;"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo'] ?>" style="width:100%;" readonly /></td>
				<td class="saludo1" style="width:12%;">.: Fecha:</td>
				<td style="width:8%;"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width: 70%">&nbsp;<img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" onClick="displayCalendarFor('fc_1198971545');" class="icobut" /><input type="hidden" name="chacuerdo" value="1"></td>
				<td style="width:12%;" class="saludo1">.: Tercero:</td>
				<td style="width:14%;">
					<input id="tercero" type="text" name="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>">
					<input type="hidden" value="0" name="bt">
					<a href="#" onClick="mypop=window.open('terceros-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();">
						<img src="imagenes/buscarep.png" align="absmiddle" border="0">
					</a>
				</td>
				<td colspan="2">
					<input id="ntercero" style="width:100.5%;" name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" readonly>
				</td>
			</tr>
			<tr>
				<td style="width:11%;" class="saludo1">.: Objeto:</td>
				<td colspan="3">
					<input type="text" id="objeto" name="objeto" placeholder="Detalle cabecera" style="width:100.45%;" value="<?php echo $_POST['objeto'] ?>">
				</td>
				<td class="saludo1">.: Detalle Orden de Pago:</td>
				<td colspan="2">
					<input type="text" id="detalle" name="detalle" placeholder="Descripcion del gasto" style="width:100.45%;" value="<?php echo $_POST['detalle'] ?>">
				</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%;">Cuenta:</td>
				<td valign="middle" style="width:12%;">
					<input type="text" id="cuenta" name="cuenta" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onKeyDown="llamadoesc(event,'1')" style="width:80%;" />
					<input type="hidden" value="0" name="bc">&nbsp;<a href="#" onClick="despliegamodal2('visible','2');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
				</td>

				<td colspan='2'>
					<input type="text" name="ncuenta" id="ncuenta" value="<?php echo $_POST['ncuenta'] ?>" style="width:100%;" readonly>
				</td>

				<td class="saludo1" style="width:10%;">Cuenta Caja:</td>
				<td valign="middle" style="width:12%;">
					<input type="text" id="cuentaCaja" name="cuentaCaja" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuentaCaja'] ?>" onKeyDown="llamadoesc(event,'1')" style="width:80%;" />
					<input type="hidden" value="0" name="bc">&nbsp;<a href="#" onClick="despliegamodal2('visible','3');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
				</td>

				<td colspan='2'>
					<input type="text" name="ncuentaCaja" id="ncuentaCaja" value="<?php echo $_POST['ncuentaCaja'] ?>" style="width:100%;" readonly>
				</td>

			</tr>
			<tr>
				<td class="saludo1">.: Valor:</td>
				<td>
					<input type="hidden" name="nreserva" id="nreserva" value="<?php echo $_POST['nreserva'] ?>" />
					<input type="number" name="valor" id="valor" value="<?php echo $_POST['valor'] ?>" style="width:100%;text-align:right;" data-a-dec=',' data-a-sep='.' data-v-min='0' />
				</td>



				<td style="width:11%;" class="saludo1">Centro Costo:</td>
				<td style="width:15%;">
					<select name="cc" id="cc" onChange="validar()" style="width:90%;" onKeyUp="return tabular(event,this)">
						<?php
						$sqlr = "select *from centrocosto where estado='S'";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							echo "<option value=$row[0] ";
							$i = $row[0];
							if ($i == $_POST['cc']) {
								echo "SELECTED";
							}
							echo ">" . $row[0] . " - " . $row[1] . "</option>";
						}
						?>
					</select>
				</td>
				<td><em class="botonflecha" onClick="agregardetalle()">agregar detalle</em></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="agregadet" id="agregadet" value="0">
		<input type="hidden" name="busqueda" id="busqueda" value="">
		<input type='hidden' name='elimina' id='elimina'>
		<div class="subpantalla" style="height:50%; width:99.6%; overflow-x:hidden;">
			<table class='inicio'>
				<tr>
					<td class='titulos' colspan='9'>Detalles del Comprobante</td>
				</tr>
				<tr class='titulos2'>
					<td style="width:8%;">Tercero</td>
					<td>Detalle</td>
					<td style="width:5%;">Centro costo</td>
					<td style="width:5%;">Valor</td>
					<td style="width:8%;">Cod. Cuenta</td>
					<td style="width:8%;">Cuenta Caja</td>
					<td style="width:4%;">Eliminar</td>
				</tr>
				<?php
				if ($_POST['oculto'] == '3') {
					$posi = $_POST['elimina'];
					unset($_POST['atercero'][$posi]);
					unset($_POST['adetalle'][$posi]);
					unset($_POST['acc'][$posi]);
					unset($_POST['avalor'][$posi]);
					unset($_POST['acuenta'][$posi]);
					unset($_POST['acuentaCaja'][$posi]);
					$_POST['atercero'] = is_array($_POST['atercero']) ? array_values($_POST['atercero']) : null;
					$_POST['adetalle'] = is_array($_POST['adetalle']) ? array_values($_POST['adetalle']) : null;
					$_POST['acc'] = is_array($_POST['acc']) ? array_values($_POST['acc']) : null;
					$_POST['avalor'] = is_array($_POST['avalor']) ? array_values($_POST['avalor']) : null;
					$_POST['acuenta'] = is_array($_POST['acuenta']) ? array_values($_POST['acuenta']) : null;
					$_POST['acuentaCaja'] = is_array($_POST['acuentaCaja']) ? array_values($_POST['acuentaCaja']) : null;
				}
				if ($_POST['agregadet'] == '1') {
					$_POST['atercero'][] = $_POST['tercero'];
					$_POST['adetalle'][] = $_POST['detalle'];
					$_POST['acc'][] = $_POST['cc'];
					$_POST['avalor'][] = $_POST['valor'];
					$_POST['acuenta'][] = $_POST['cuenta'];
					$_POST['acuentaCaja'][] = $_POST['cuentaCaja'];
					$_POST['agregadet'] = 0;
					echo "<script>
                                        document.getElementById('tercero').value='';
                                        document.getElementById('ntercero').value='';
                                        document.getElementById('detalle').value='';
                                        document.getElementById('cuenta').value='';
                                        document.getElementById('ncuenta').value='';
                                        document.getElementById('ncuentaCaja').value='';
                                        document.getElementById('cuentaCaja').value='';
                                        document.getElementById('valor').value='';
                                    </script>";
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$_POST['total'] = 0;
				for ($x = 0; $x < count((array) $_POST['atercero']); $x++) {
					echo "
							<input type='hidden' name='atercero[]' value='" . $_POST['atercero'][$x] . "'/>
							<input type='hidden' name='adetalle[]' value='" . $_POST['adetalle'][$x] . "'/>
							<input type='hidden' name='acc[]' value='" . $_POST['acc'][$x] . "'/>
							<input type='hidden' name='avalor[]' value='" . $_POST['avalor'][$x] . "'/>
							<input type='hidden' name='acuenta[]' value='" . $_POST['acuenta'][$x] . "'/>
							<input type='hidden' name='acuentaCaja[]' value='" . $_POST['acuentaCaja'][$x] . "'/>
							<tr class='$iter'>
								<td>" . $_POST['atercero'][$x] . "</td>
								<td>" . $_POST['adetalle'][$x] . "</td>
								<td>" . $_POST['acc'][$x] . "</td>
								<td style='text-align:right;'>" . $_POST['avalor'][$x] . "</td>
								<td style='text-align:right;'>" . $_POST['acuenta'][$x] . "</td>
								<td style='text-align:right;'>" . $_POST['acuentaCaja'][$x] . "</td>
								<td class='icobut' style='text-align:center;'><img src='imagenes/del.png' onclick='eliminar($x)'></td>
                            </tr>";
					$_POST['total'] = \App\LegacyNumber::of($_POST['total']) + (\App\LegacyNumber::of($_POST['avalor'][$x]));
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}

				?>
			</table>

		</div>
		<table class='inicio'>
			<tr class='titulos2'>
				<td style="width:82%;"></td>
				<?php echo "<td style='width:8%;'>$ $_POST[total]</td>"; ?>
				<td style="width:10%;"></td>
			</tr>
		</table>
		<?php
		if ($_POST['oculto'] == "2") {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			$vigencia = $fecha[3];
			$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
			if ($bloq >= 1) {
				/* The petty cash accounting and its voucher (type 38, written through VoucherStore) are saved together or not at all. */
				$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(38, (int) $_POST['codigo']);
				$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, (string) $_POST['objeto']);
				$linkbd->begin_transaction();
				try {
					$sqlr = "INSERT INTO tesocontabilizacajamenor (id_cajamenor,objeto,fecha,valor,estado) VALUES ($_POST[codigo],'$_POST[objeto]','$fechaf',$_POST[total],'1')";
					if (!mysqli_query($linkbd, $sqlr)) {
						$linkbd->rollback();
						\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
						echo "<script>despliegamodalm('visible','2','Error no se almaceno en tesocontabilizacajamenor');</script>";
					} else {
						for ($x = 0; $x < count((array) $_POST['atercero']); $x++) {
							$sqlr = "INSERT INTO tesocontabilizacajamenor_det (id_cajamenor,tercero,detalle,cc,valor,conceptocontable,estado,cuenta_cja) VALUES ($_POST[codigo],'" . $_POST['atercero'][$x] . "','" . $_POST['adetalle'][$x] . "','" . $_POST['acc'][$x] . "','" . $_POST['avalor'][$x] . "','" . $_POST['acuenta'][$x] . "','1','" . $_POST['acuentaCaja'][$x] . "')";
							if (!mysqli_query($linkbd, $sqlr)) {
								echo "<script>despliegamodalm('visible','2','Error no se almaceno en tesocontabilizacajamenor_det');</script>";
								$cont = $cont + 1;
							} else {
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['acuenta'][$x], (string) $_POST['atercero'][$x], (string) $_POST['acc'][$x], (string) $_POST['adetalle'][$x], (float) $_POST['avalor'][$x], 0.0));
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['acuentaCaja'][$x], (string) $_POST['atercero'][$x], (string) $_POST['acc'][$x], (string) $_POST['adetalle'][$x], 0.0, (float) $_POST['avalor'][$x]));
							}
						}
						\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save($voucherKey, $linkbd, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
						$linkbd->commit();
						if ($cont != 0) {
							echo "<script>despliegamodalm('visible','2','Error no se almaceno');</script>";
						} else {
							echo "<script>despliegamodalm('visible','1','Se almaceno el comprobante con exito');</script>";
						}
					}
				} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
					$linkbd->rollback();
					\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
					echo "<script>despliegamodalm('visible','2'," . json_encode('No se almaceno: ' . $e->getMessage(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
				} catch (\Throwable $e) {
					$linkbd->rollback();
					\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
					throw $e;
				}
			} else {
				echo "<div class='inicio'><img src='imagenes\alert.png'> No Tiene los Permisos para Modificar este Documento</div>";
			}
		}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
		<input type="hidden" name="conarticulos" id="conarticulos" value="<?php echo $_POST['conarticulos']; ?>">
	</form>
	</div>
	</div>
</body>

</html>