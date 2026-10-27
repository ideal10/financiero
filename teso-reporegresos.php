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

		function buscatercero(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bc.value = '1';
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
			document.form2.action = "pdfreporegresos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
		$(window).load(function() {
			$('#cargando').hide();
		});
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('teso-reporegresoscsv.php?tercero=<?php echo $_POST['tercero'] ?>&fecha1=<?php echo $_POST['fecha'] ?>&fecha2=<?php echo $_POST['fecha2'] ?>&retencion=<?php echo $_POST['chkret'] ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-informestesoreria.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<form name="form2" method="post" action="teso-reporegresos.php">
				<?php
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
						<td class="titulos" colspan="8">:. Buscar Pagos</td>
						<td width="139" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">Tercero:</td>
						<td valign="middle">
							<input type="text" id="tercero" name="tercero" size="20" onKeyPress="javascript:return solonumeros(event)"
								onKeyUp="return tabular(event,this)" onBlur="buscatercero(event)" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();">
							<input type="hidden" value="0" name="bc">
							<a href="#" onClick="mypop=window.open('terceros-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
						</td>
						<td>
							<input name="ntercero" type="text" id="ntercero" value="<?php echo $_POST['ntercero'] ?>" size="60" readonly>
						</td>
						<td class="saludo1">
							<input type="checkbox" name="chkret" <?php if (!empty($_POST['chkret'])) echo "checked='checked'"; ?>>
							Con Retenci&oacute;n
						</td>
						<td class="saludo1">Fecha Inicial:</td>
						<td><input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias">
							<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onchange="" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
						</td>
						<td class="saludo1">Fecha Final: </td>
						<td><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onchange="" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a> <input type="button" name="generar" value="Generar" onClick="document.form2.submit()"> <input type="hidden" value="1" name="oculto"></td>
					</tr>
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
				</table>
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
						$crit20 = "";
						$crit21 = "";
						if ($_POST['tercero'] != "") {
							$crit3 = " and tesoegresos.tercero like '%" . $_POST['tercero'] . "%' ";
							$crit4 = " and tesoegresosnomina.tercero like '%" . $_POST['tercero'] . "%' ";
							$crit5 = " and tesopagoterceros.tercero like '%" . $_POST['tercero'] . "%' ";
							$crit6 = " and tesopagotercerosvigant.tercero like '%" . $_POST['tercero'] . "%' ";
						}
						if ($_POST['numero'] != "") {
							$crit1 = " and tesoegresos.id_egreso like '%" . $_POST['numero'] . "%' ";
							$crit7 = " and tesoegresosnomina.id_egreso like '%" . $_POST['numero'] . "%' ";
							$crit8 = " and tesopagoterceros.id_PAGO like '%" . $_POST['numero'] . "%' ";
							$crit9 = " and tesopagotercerosvigant.id_PAGO like '%" . $_POST['numero'] . "%' ";
						}

						if (!empty($_POST['chkret'])) {
							$crit20 = " and tesoegresos.retenciones>0";
							$crit21 = " and tesoegresosnomina.retenciones>0";
						}


						if ($_POST['nombre'] != "") {
							$crit2 = " and tesoegresos.concepto like '%" . $_POST['nombre'] . "%'  ";
							$crit10 = " and tesoegresosnomina.concepto like '%" . $_POST['nombre'] . "%'  ";
							$crit11 = " and tesopagoterceros.concepto like '%" . $_POST['nombre'] . "%'  ";
							$crit12 = " and tesopagotercerosvigant.concepto like '%" . $_POST['nombre'] . "%'  ";
						}
						//sacar el consecutivo 
						//$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
						$sqlr = "select *from tesoegresos where tesoegresos.id_egreso>-1 " . $crit1 . $crit2 . $crit3 . $crit20 . " AND FECHA BETWEEN '$fechaf' AND '$fechaf2' order by tesoegresos.id_egreso DESC";
						$sqlr2 = "select *from tesoegresosnomina where tesoegresosnomina.id_egreso>-1 " . $crit4 . $crit7 . $crit10 . $crit21 . " AND FECHA BETWEEN '$fechaf' AND '$fechaf2' order by tesoegresosnomina.id_egreso DESC";
						$sqlr3 = "select *from tesopagoterceros where tesopagoterceros.id_PAGO>-1 " . $crit5 . $crit8 . $crit11 . " AND FECHA BETWEEN '$fechaf' AND '$fechaf2' order by tesopagoterceros.id_PAGO DESC";
						$sqlr4 = "select *from tesopagotercerosvigant where tesopagotercerosvigant.id_PAGO>-1 " . $crit6 . $crit9 . $crit12 . " AND FECHA BETWEEN '$fechaf' AND '$fechaf2' order by tesopagotercerosvigant.id_PAGO DESC";
						//echo "<div><div>sqlr:".$sqlr."</div></div>";
						$resp = mysqli_query($linkbd, $sqlr);
						$ntr = ($resp ? mysqli_num_rows($resp) : 0);
						$resp2 = mysqli_query($linkbd, $sqlr2);
						$ntr2 = ($resp2 ? mysqli_num_rows($resp2) : 0);
						$resp3 = mysqli_query($linkbd, $sqlr3);
						$ntr3 = ($resp3 ? mysqli_num_rows($resp3) : 0);
						$resp4 = mysqli_query($linkbd, $sqlr4);
						$ntr4 = ($resp4 ? mysqli_num_rows($resp4) : 0);
						$con = 1;

						echo "<table class='inicio' align='center' >
									<tr>
										<td colspan='12' class='titulos'>.: Resultados Busqueda:</td>
									</tr>
									<tr>
										<td colspan='14' class='saludo3'>Pagos Encontrados: " . ($ntr + $ntr2 + $ntr3 + $ntr4) . "</td>
									</tr>
									<tr>
										<td  class='titulos2'>Egreso</td>
										<td  class='titulos2'>Orden Pago</td>
										<td class='titulos2'>Doc Tercero</td>
										<td class='titulos2'>Tercero</td>
										<td class='titulos2'>Fecha</td>
										<td class='titulos2'>Cheque/Transferencia</td>
                                        <td class='titulos2'>Forma pago</td>
										<td class='titulos2'>Cuenta Bancaria</td>
										<td class='titulos2'>Tipo Comprobante</td>
										<td class='titulos2'>Valor</td>
										<td class='titulos2'>Valor Pago</td>
										<td class='titulos2'>Retenci&oacute;n</td>
										<td class='titulos2'>Concepto</td>
										<td class='titulos2' width='3%'><center>Estado</td>
									</tr>";
						//echo "nr:".$nr;
						$iter = 'saludo1';
						$iter2 = 'saludo2';
						while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
							$ntr = buscatercero($row[11]);
							echo "<tr class='$iter'>
									<td >
										<input type='hidden' name='egresos[]' value='$row[0]'>$row[0]
									</td>
									<td >
										<input type='hidden' name='ordenes[]' value='$row[2]'>$row[2]
									</td>
									<td >
										<input type='hidden' name='terceros[]' value='$row[11]'>$row[11]
									</td>
									<td >
										<input type='hidden' name='nterceros[]' value='$ntr'>$ntr
									</td>
										<td ><input type='hidden' name='fechas[]' value='$row[3]'>$row[3]
									</td>
									<td >
										<input type='hidden' name='forma_pago[]' value='$row[10]'>$row[10]
									</td>
                                    <td >
										<input type='hidden' name='cuenta_bancaria[]' value='$row[12]'>$row[12]
									</td>
                                    <td >
										<input type='hidden' name='tipo_comprobante[]' value='Egresos Normales'>Egresos Normales
									</td>
									<td >
										<input type='hidden' name='cheques[]' value='$row[14]'>$row[14]
									</td>
									<td align='right' >
										<input type='hidden' name='valoresb[]' value='$row[5]'>" . number_format($row[5], 2) . "
									</td>
									<td align='right' >
										<input type='hidden' name='valores[]' value='$row[7]'>" . number_format($row[7], 2) . "
									</td>
									<td align='right' >
										<input type='hidden' name='retenciones[]' value='$row[6]'>" . number_format($row[6], 2) . "
									</td>
									<td >
										<input type='hidden' name='conceptos[]' value='EGRESOS $row[8]'>" . strtoupper("EGRESOS " . $row[8]) . "
									</td>
									<td >
										<input type='hidden' name='estados[]' value='$row[13]'>" . strtoupper($row[13]) . "
									</td>
									</tr>";
							$con += 1;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						while ($row2 = ($resp2 ? mysqli_fetch_row($resp2) : null)) {
							$ntr = buscatercero($row2[11]);
							echo "<tr class='$iter'>
									<td >
										<input type='hidden' name='egresos[]' value='$row2[0]'>$row2[0]
									</td>
									<td >
										<input type='hidden' name='ordenes[]' value='$row2[2]'>$row2[2]
									</td>
									<td >
										<input type='hidden' name='terceros[]' value='$row2[11]'>$row2[11]
									</td>
									<td >
										<input type='hidden' name='nterceros[]' value='$ntr'>$ntr
									</td>
									<td >
										<input type='hidden' name='fechas[]' value='$row2[3]'>$row2[3]
									</td>
									<td >
										<input type='hidden' name='cheques[]' value='$row2[10]'>$row2[10]
									</td>
									<td >
									</td>
                                    <td >
										<input type='hidden' name='cuenta_bancaria[]' value='$row[12]'>$row[12]
									</td>
                                    <td >
										<input type='hidden' name='tipo_comprobante[]' value='Egresos Normales'>Egresos Nomina
									</td>
									<td align='right' >
										<input type='hidden' name='valoresb[]' value='$row2[5]'>" . number_format($row2[5], 2) . "
									</td>
									<td align='right' >
										<input type='hidden' name='valores[]' value='$row2[7]'>" . number_format($row2[7], 2) . "
									</td>
									<td align='right' >
										<input type='hidden' name='retenciones[]' value='$row2[6]'>" . number_format($row2[6], 2) . "
									</td>
									<td >
										<input type='hidden' name='conceptos[]' value='EGRESO NOMINA $row2[8]'>" . strtoupper("EGRESO NOMINA " . $row2[8]) . "
									</td>
									<td >
										<input type='hidden' name='estados[]' value='$row2[13]'>" . strtoupper($row2[13]) . "
									</td>
									</tr>";
							$con += 1;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						if (($crit20 == "") && ($crit21 == "")) {
							while ($row3 = ($resp3 ? mysqli_fetch_row($resp3) : null)) {
								$sqlrCB = "SELECT ncuentaban FROM tesobancosctas WHERE cuenta = '$row[2]'";
								$resCB = mysqli_query($linkbd, $sqlrCB);
								$rowCB = ($resCB ? mysqli_fetch_row($resCB) : null);
								$ntr = buscatercero($row3[1]);
								echo "<tr class='$iter'>
										<td >
											<input type='hidden' name='egresos[]' value='$row3[0]'>$row3[0]
										</td>
										<td >
											<input type='hidden' name='ordenes[]' value='$row3[0]'>$row3[0]
										</td>
										<td >
											<input type='hidden' name='terceros[]' value='$row3[1]'>$row3[1]
										</td>
										<td >
											<input type='hidden' name='nterceros[]' value='$ntr'>$ntr
										</td>
										<td >
											<input type='hidden' name='fechas[]' value='$row3[10]'>$row3[10]
										</td>
										<td >
											<input type='hidden' name='fechas[]' value='$row3[3]'>$row3[3]
										</td>
										<td >
										</td>
                                        <td >
										<input type='hidden' name='cuenta_bancaria[]' value='$rowCB[0]'>$rowCB[0]
                                        </td>
                                        <td >
                                            <input type='hidden' name='tipo_comprobante[]' value='Egresos Normales'>Pago Terceros
                                        </td>
										<td align='right' >
											<input type='hidden' name='valoresb[]' value='$row3[5]'>" . number_format($row3[5], 2) . "
										</td>
										<td align='right' >
											<input type='hidden' name='valores[]' value='$row3[5]'>" . number_format($row3[5], 2) . "
										</td>
										<td align='right' >
											<input type='hidden' name='retenciones[]' value='0'>" . number_format('0', 2) . "
										</td>
										<td >
											<input type='hidden' name='conceptos[]' value='PAGO TERCEROS $row3[7]'>" . strtoupper("PAGO TERCEROS" . $row3[7]) . "
										</td>
										<td >
											<input type='hidden' name='estados[]' value='$row3[9]'>" . strtoupper($row3[9]) . "
										</td>
										</tr>";
								$con += 1;
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							while ($row4 = ($resp4 ? mysqli_fetch_row($resp4) : null)) {
								$sqlrCB = "SELECT ncuentaban FROM tesobancosctas WHERE cuenta = '$row[2]'";
								$resCB = mysqli_query($linkbd, $sqlrCB);
								$rowCB = ($resCB ? mysqli_fetch_row($resCB) : null);
								$ntr = buscatercero($row4[1]);
								echo "<tr class='$iter'>
										<td >
											<input type='hidden' name='egresos[]' value='$row4[0]'>$row4[0]
										</td>
										<td >
											<input type='hidden' name='ordenes[]' value='$row4[0]'>$row4[0]
										</td>
										<td >
											<input type='hidden' name='terceros[]' value='$row4[1]'>$row4[1]
										</td>
										<td >
											<input type='hidden' name='nterceros[]' value='$ntr'>$ntr
										</td>
										<td >
											<input type='hidden' name='fechas[]' value='$row4[10]'>$row4[10]
										</td>
										<td >
											<input type='hidden' name='fechas[]' value='$row4[3]'>$row4[3]
										</td>
										<td >
										</td>
                                        <td >
										<input type='hidden' name='cuenta_bancaria[]' value='$rowCB[0]'>$rowCB[0]
                                        </td>
                                        <td >
                                            <input type='hidden' name='tipo_comprobante[]' value='Egresos Normales'>Egresos no presupuestales
                                        </td>
										<td align='right' >
											<input type='hidden' name='valoresb[]' value='$row3[5]'>" . number_format($row3[5], 2) . "
										</td>
										<td align='right'>
											<input type='hidden' name='valores[]' value='$row4[5]'>" . number_format($row4[5], 2) . "
										</td>
										<td align='right' >
											<input type='hidden' name='retenciones[]' value='0'>" . number_format('0', 2) . "
										</td>
										<td >
											<input type='hidden' name='conceptos[]' value='PAGO VIG ANTERIOR $row4[7]'>" . strtoupper("PAGO VIG ANTERIOR" . $row4[7]) . "
										</td>
										<td >
											<input type='hidden' name='estados[]' value='$row4[9]'>" . strtoupper($row4[9]) . "
										</td>
										</tr>";
								$con += 1;
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
						}
						echo "</table>";
					}
					?></div>
			</form>
		</td>
	</tr>
	</table>
</body>

</html>