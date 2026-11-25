<?php
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
require "conversor.php";
session_start();
//cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Servicios publicos</title>
	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
	</script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function validar() {
			document.form2.submit();
		}
	</script>
	<script>
		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script>
		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
	</script>
	<script>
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
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.fecha.value != '' && ((document.form2.modorec.value == 'banco' && document.form2.banco.value != '') || (document.form2.modorec.value == 'caja' && document.form2.cuentacaja.value != ''))) {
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
	</script>
	<script>
		function pdf() {
			document.form2.action = "serv-pdfrecaja.php";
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
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-recaudo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='serv-buscarecaudo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" <?php if ($_POST['oculto'] == 2) { ?> onClick="pdf()" <?php } ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			//$vigencia=date(Y);
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			$linkbd = conectar_bd();
			$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
			$res = mysql_query($sqlr, $linkbd);
			while ($row = mysql_fetch_row($res)) {
				$_POST['cuentacaja'] = $row[0];
			}
			?>
			<?php
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if (!$_POST['oculto']) {
				$check1 = "checked";
				$fec = date("d/m/Y");
				$_POST['vigencia'] = $vigencia;
				$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
				$res = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($res)) {
					$_POST['cuentacaja'] = $row[0];
				}

				$sqlr = "select max(id_recibos) from servreciboscaja ";
				$res = mysql_query($sqlr, $linkbd);
				$consec = 0;
				while ($r = mysql_fetch_row($res)) {
					$consec = $r[0];
				}
				$consec += 1;
				$_POST['idcomp'] = $consec;
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['valor'] = 0;
				// echo "ddd";
			}
			//echo "dddd".$_POST[oculto];
			switch ($_POST['tabgroup1']) {
				case 1:
					$check1 = 'checked';
					break;
				case 2:
					$check2 = 'checked';
					break;
				case 3:
					$check3 = 'checked';
			}
			?>
			<form name="form2" method="post" action="">
				<input name="encontro" type="hidden" value="<?php echo $_POST['encontro'] ?>">
				<input name="cobrorecibo" type="hidden" value="<?php echo $_POST['cobrorecibo'] ?>">
				<input name="vcobrorecibo" type="hidden" value="<?php echo $_POST['vcobrorecibo'] ?>">
				<input name="tcobrorecibo" type="hidden" value="<?php echo $_POST['tcobrorecibo'] ?>">
				<input name="codcatastral" type="hidden" value="<?php echo $_POST['codcatastral'] ?>">
				<?php
				if ($_POST['oculto']) {
					// echo "tiporec".$_POST[tiporec];
					switch ($_POST['tiporec']) {
						case 4:
							// $_POST[idrecaudo]=substr($_POST[idrecaudo],0,strlen($_POST[idrecaudo])-1);
							$sqlr = "select *from  servfacturas where  servfacturas.id_factura=" . $_POST['idrecaudo'] . "  and 4=$_POST[tiporec]";
							//echo "$sqlr";
							$_POST['encontro'] = "";
							$res = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($res)) {
								$nliqui = $row[0];
								$tercero = $row[0];
							}
							$sqlr = "select servliquidaciones_det.servicio, servliquidaciones_det.valorliquidacion, servliquidaciones_det.estrato, servliquidaciones.saldo, servliquidaciones.codusuario, servliquidaciones.tercero, servliquidaciones.id_liquidacion from servliquidaciones, servliquidaciones_det where servliquidaciones.factura=$_POST[idrecaudo] and servliquidaciones.id_liquidacion=servliquidaciones_det.id_liquidacion ";
							$res = mysql_query($sqlr, $linkbd);
							//echo "$sqlr";
							while ($row = mysql_fetch_row($res)) {
								$_POST['intereses'] = $row[3];
								$_POST['codcatastral'] = $row[1];
								$_POST['concepto'] = $row[17] . 'USUARIO ' . $row[4];
								$_POST['valorecaudo'] = $row[8];
								$_POST['totalc'] = $row[8];
								$_POST['tercero'] = $row[5];
								$_POST['liquidacion'] = $row[6];
								$_POST['codigousuario'] = $row[4];
								$_POST['ntercero'] = buscatercero($row[5]);
								if ($_POST['ntercero'] == '') {
									$sqlr2 = "select *from tesopredios where cedulacatastral='" . $row[1] . "' ";
									$resc = mysql_query($sqlr2, $linkbd);
									$rowc = mysql_fetch_row($resc);
									$_POST['ntercero'] = $rowc[6];
								}
								$_POST['encontro'] = 1;
							}

							break;

						case 2:
							$sqlr = "select *from tesoindustria where tesoindustria.id_industria=$_POST[idrecaudo] and estado ='S' and 2=$_POST[tiporec]";
							//echo "$sqlr";
							$_POST['encontro'] = "";
							$res = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($res)) {
								$_POST['concepto'] = "Liquidacion Industria y Comercio avisos y tableros - " . $row[3];
								$_POST['valorecaudo'] = $row[6];
								$_POST['totalc'] = $row[6];
								$_POST['tercero'] = $row[5];
								$_POST['ntercero'] = buscatercero($row[5]);
								$_POST['encontro'] = 1;
								$_POST['cuotas'] = $row[9] + 1;
								$_POST['tcuotas'] = $row[8];
							}

							break;

						case 3:
							$sqlr = "select *from tesorecaudos where tesorecaudos.id_recaudo=$_POST[idrecaudo] and estado ='S' and 3=$_POST[tiporec]";
							//echo "$sqlr";
							$_POST['encontro'] = "";
							$res = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($res)) {
								$_POST['concepto'] = $row[6];
								$_POST['valorecaudo'] = $row[7];
								$_POST['totalc'] = $row[5];
								$_POST['tercero'] = $row[4];
								$_POST['ntercero'] = buscatercero($row[4]);
								$_POST['encontro'] = 1;
							}
							break;
					}
				}
				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="9">Recibo de Caja</td>
						<td width="68" class="cerrar"><a href="serv-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">No Recibo:</td>
						<td><input name="codigousuario" type="hidden" value="<?php echo $_POST['codigousuario'] ?>" size='10'><input name="liquidacion" type="hidden" value="<?php echo $_POST['liquidacion'] ?>" size='3'> <input name="intereses" type="hidden" value="<?php echo $_POST['intereses'] ?>"><input name="cuentacaja" type="hidden" value="<?php echo $_POST['cuentacaja'] ?>"><input name="idcomp" type="text" size="5" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " readonly></td>
						<td class="saludo1">Fecha: </td>
						<td><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
						<td class="saludo1">Vigencia:</td>
						<td><input type="text" id="vigencia" name="vigencia" size="8" onKeyPress="javascript:return solonumeros(event)"
								onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
					</tr>
					<tr>
						<td class="saludo1"> Recaudo:</td>
						<td> <select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)" onChange="validar()">
								<option value="4" <?php if ($_POST['tiporec'] == '4') echo "SELECTED"; ?>>Factura Servicios</option>
							</select>
						</td>
						<?php
						$sqlr = "";
						?>
						<td class="saludo1">No Factura:</td>
						<td><input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST['idrecaudo'] ?>" size="30" onKeyUp="return tabular(event,this)" onBlur="validar()"> </td>
						<td class="saludo1">Recaudado en:</td>
						<td> <select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" onChange="validar()">
								<option value="caja" <?php if ($_POST['modorec'] == 'caja') echo "SELECTED"; ?>>Caja</option>
								<option value="banco" <?php if ($_POST['modorec'] == 'banco') echo "SELECTED"; ?>>Banco</option>
							</select>
							<?php
							if ($_POST['modorec'] == 'banco') {
							?>
								<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)">
									<option value="">Seleccione....</option>
									<?php
									$linkbd = conectar_bd();
									$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
									$res = mysql_query($sqlr, $linkbd);
									while ($row = mysql_fetch_row($res)) {
										echo "<option value=$row[1] ";
										$i = $row[1];
										if ($i == $_POST['banco']) {
											echo "SELECTED";
											$_POST['nbanco'] = $row[4];
											$_POST['ter'] = $row[5];
											$_POST['cb'] = $row[2];
										}
										echo ">" . $row[2] . " - Cuenta " . $row[3] . "</option>";
									}
									?>
								</select>
								<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>"><input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
						</td>
						<td> <input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" size="40" readonly>
						</td>
					<?php
							}
					?>
					</tr>
					<tr>
						<td class="saludo1" width="71">Concepto:</td>
						<td colspan="3"><input name="concepto" size="90" type="text" value="<?php echo $_POST['concepto'] ?>" onKeyUp="return tabular(event,this)"></td>
						<?php
						if ($_POST['tiporec'] == 2) {
						?>
							<td class="saludo1">No Cuota:</td>
							<td><input name="cuotas" size="1" type="text" value="<?php echo $_POST['cuotas'] ?>" readonly>/<input type="text" id="tcuotas" name="tcuotas" value="<?php echo $_POST['tcuotas'] ?>" size="1" readonly></td>
						<?php
						}
						?>
					</tr>
					<tr>
						<td class="saludo1" width="71">Valor:</td>
						<td><input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST['valorecaudo'] ?>" size="30" onKeyUp="return tabular(event,this)" readonly></td>
						<td class="saludo1">Documento: </td>
						<td><input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" size="20" onKeyUp="return tabular(event,this)" readonly>
						</td>
						<td class="saludo1">Contribuyente:</td>
						<td><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" size="50" onKeyUp="return tabular(event,this) " readonly><input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>"><input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
						</td>
						<td>
							<input type="hidden" value="1" name="oculto">
							<input type="hidden" value="<?php echo $_POST['trec'] ?>" name="trec">
							<input type="hidden" value="0" name="agregadet">
						</td>
					</tr>

				</table>
				<div class="subpantallac7">
					<?php

					if ($_POST['oculto'] && $_POST['encontro'] == '1') {
						switch ($_POST['tiporec']) {
							case 4: ///*****************otros recaudos *******************
								$_POST['trec'] = 'Factura Servicios';
								// echo $_POST[tcobrorecibo];
								$_POST['dcoding'] = [];
								$_POST['dncoding'] = [];
								$_POST['dvalores'] = [];
								$_POST['destratos'] = [];
								$_POST['dcargosfijos'] = [];
								$_POST['dtarifas'] = [];
								$_POST['dsubsidios'] = [];
								$_POST['ddescuentos'] = [];
								$_POST['dcontribuciones'] = [];
								$_POST['dsaldos'] = [];
								$_POST['dinteres'] = [];
								$sqlr = "select servliquidaciones_det.servicio, servliquidaciones_det.saldo, servliquidaciones_det.estrato, servliquidaciones_det.valorliquidacion, servliquidaciones_det.cargofijo, servliquidaciones_det.tarifa, servliquidaciones_det.subsidio, servliquidaciones_det.descuento, servliquidaciones_det.contribucion from servliquidaciones, servliquidaciones_det where servliquidaciones.factura=$_POST[idrecaudo] and servliquidaciones.id_liquidacion=servliquidaciones_det.id_liquidacion";
								//echo "$sqlr";				 
								$res = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($res)) {
									$_POST['dcoding'][] = $row[0];
									$_POST['dncoding'][] = buscar_servicio($row[0]);
									$_POST['dcargofijos'][] = $row[4];
									$_POST['dtarifas'][] = $row[5];
									$_POST['dsubsidios'][] = $row[6];
									$_POST['ddescuentos'][] = $row[7];
									$_POST['dcontribuciones'][] = $row[8];
									$_POST['dsaldos'][] = $row[1];
									$_POST['dvalores'][] = $row[3];
									//$tam=count($_POST[dcoding]);
									//$valorint=round($_POST[intereses]/$tam,2);					
									//$_POST[dinteres][]=$valorint;	
									echo 	$valorint;
								}
								break;
						}
					}
					?>
					<table class="inicio">
						<tr>
							<td colspan="11" class="titulos">Detalle Factura</td>
						</tr>
						<tr>
							<td class="titulos2">Codigo</td>
							<td class="titulos2">Servicio</td>
							<td class="titulos2">Cargo Fijo</td>
							<td class="titulos2">Tarifa</td>
							<td class="titulos2">Subsidio</td>
							<td class="titulos2">Descuento</td>
							<td class="titulos2">Contribucion</td>
							<td class="titulos2">Saldo Anterior</td>
							<td class="titulos2">Valor</td>
							<td class="titulos2">Intereses</td>
							<td class="titulos2">Total</td>
						</tr>
						<?php
						$_POST['totalc'] = 0;
						$iter1 = "zebra1";
						$iter2 = "zebra2";
						$tam = count((array) $_POST['dcoding']);
						$valorint = round($_POST['intereses'] / $tam, 2);
						for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
							$_POST['dinteres'][] = $valorint;
							$total = $valorint + $_POST['dvalores'][$x];
							echo "<tr class='$iter1'><td ><input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' type='text' size='2' readonly></td><td><input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' type='text' size='40' readonly></td><td><input name='dcargofijos[]' value='" . $_POST['dcargofijos'][$x] . "' type='text' size='12' readonly></td><td><input name='dtarifas[]' value='" . $_POST['dtarifas'][$x] . "' type='text' size='12' readonly></td><td><input name='dsubsidios[]' value='" . $_POST['dsubsidios'][$x] . "' type='text' size='15' readonly></td><td><input name='ddescuentos[]' value='" . $_POST['ddescuentos'][$x] . "' type='text' size='12' readonly></td><td><input name='dcontribuciones[]' value='" . $_POST['dcontribuciones'][$x] . "' type='text' size='12' readonly></td><td><input name='dsaldos[]' value='" . $_POST['dsaldos'][$x] . "' type='text' size='12' readonly></td><td><input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text' size='12' readonly></td><td><input name='dinteres[]' value='" . $_POST['dinteres'][$x] . "' type='text' size='12' readonly></td><td><input name='dtotales[]' value='" . $total . "' type='text' size='12' readonly></td></tr>";
							$_POST['totalc'] = $_POST['totalc'] + $total;
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 0);
							$aux = $iter1;
							$iter1 = $iter2;
							$iter2 = $aux;
						}
						$resultado = convertir($_POST['totalc'], "PESOS");
						$_POST['letras'] = $resultado . " PESOS M/CTE";
						echo "<tr class='$iter1'><td colspan='9'></td><td >Total</td><td ><input name='totalcf' type='text' value='$_POST[totalcf]' size='12' readonly><input name='totalc' type='hidden' value='$_POST[totalc]'></td></tr><tr><td class='saludo1'>Son:</td><td colspan='10' ><input name='letras' type='text' value='$_POST[letras]' size='200'></td></tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					$linkbd = conectar_bd();
					preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
					if ($bloq >= 1) {
						//************VALIDAR SI YA FUE GUARDADO ************************
						switch ($_POST['tiporec']) {
							case 4: //**************OTROS RECAUDOS
								$sqlr = "select count(*) from servreciboscaja where id_recaudo=$_POST[idrecaudo] and tipo='3' AND ESTADO='S'";
								$res = mysql_query($sqlr, $linkbd);
								//echo $sqlr;
								while ($r = mysql_fetch_row($res)) {
									$numerorecaudos = $r[0];
								}
								if ($numerorecaudos == 0) {
									preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
									$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
									//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
									//***busca el consecutivo del comprobante contable
									$concecc = 0;
									$sqlr = "select max(id_recibos) from servreciboscaja  ";
									//echo $sqlr;
									$res = mysql_query($sqlr, $linkbd);
									while ($r = mysql_fetch_row($res)) {
										$concecc = $r[0];
									}
									$concecc += 1;
									// $consec=$concecc;
									//***cabecera comprobante
									$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($concecc,5,'$fechaf','$_POST[concepto]',0,$_POST[totalc],$_POST[totalc],0,'1')";
									mysql_query($sqlr, $linkbd);
									$idcomp = mysql_insert_id();
									echo "<input type='hidden' name='ncomp' value='$idcomp'>";
									$sqlr = "insert into  pptocomprobante_cab (numerotipo,tipo_comp,fecha,concepto,vigencia,total_debito,total_credito,diferencia,estado) values($concecc,16,'$fechaf	','RECIBO DE CAJA',$_POST[vigencia],0,0,0,1)";
									mysql_query($sqlr, $linkbd);
									//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
									for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
										//***** BUSQUEDA INGRESO ********
										$sqlri = "Select * from servservicios where codigo='" . $_POST['dcoding'][$x] . "' and vigencia='$vigusu'";
										$resi = mysql_query($sqlri, $linkbd);
										//	echo "$sqlri <br>";	    
										while ($rowi = mysql_fetch_row($resi)) {

											//**** busqueda cuenta presupuestal*****
											//busqueda concepto contable
											$sqlrc = "Select * from conceptoscontables_det where estado='S' and modulo='10' AND codigo=" . $rowi[2] . " and tipo='SP'";
											$resc = mysql_query($sqlrc, $linkbd);
											// 		echo "concc: $sqlrc - $_POST[cobrorecibo]<br>";	      
											while ($rowc = mysql_fetch_row($resc)) {

												$columna = $rowc[6];
												$cuentacont = $rowc[4];
												if ($columna == 'S') {
													$valorcred = $_POST['dvalores'][$x] * ($porce / 100);
													$valordeb = 0;
													//	echo "cuenta: $rowc[4] - $columna <br>";	      
													if ($rowc[3] == 'N') {
														//*****inserta del concepto contable  
														//***********MODIFICAR CUENTA PPTAL DE INGRESO AGREGARLE EL RECAUDO *********
														$sqlrpto = "Select * from pptocuentas where estado='S' and cuenta='" . $rowi[6] . "' and vigencia='$vigusu'";
														$respto = mysql_query($sqlrpto, $linkbd);
														//echo "con: $sqlrpto <br>";	      
														$rowpto = mysql_fetch_row($respto);

														$vi = $_POST['dvalores'][$x] * ($porce / 100);
														$sqlr = "update pptocuentaspptoinicial  set ingresos=ingresos+" . $vi . " where cuenta ='" . $rowi[6] . "' and vigencia='$vigusu'";
														mysql_query($sqlr, $linkbd);

														//****creacion documento presupuesto ingresos
														$sqlr = "insert into pptorecibocajappto (cuenta,idrecibo,valor,vigencia) values('$rowi[6]',$concecc,$vi,'" . $vigusu . "')";
														mysql_query($sqlr, $linkbd);
														if ($vi > 0 && $rowi[6] != "") {
															$sqlr = "insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values('" . $rowi[6] . "','','RECIBO CAJA '," . $vi . ",0,1,'$_POST[vigencia]',16,'$concecc')";
															mysql_query($sqlr, $linkbd);

															//  $sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values('".$rowi[6]."','','RECIBO CAJA $consecc',0,".$vi.",1,'$_POST[vigencia]',1,'$_POST[vigencia]')";
															//mysql_query($sqlr,$linkbd);	
														}
														//			echo "ppt:$sqlr";
														//************ FIN MODIFICACION PPTAL

														$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('30 $concecc','" . $cuentacont . "','" . $_POST['tercero'] . "','" . $rowc[5] . "','Ingreso " . strtoupper($_POST['dncoding'][$x]) . "',''," . $valordeb . "," . $valorcred . ",'1','" . $_POST['vigencia'] . "')";
														mysql_query($sqlr, $linkbd);
														//echo $sqlr."<br>";						
														//***cuenta caja o banco
														if ($_POST['modorec'] == 'caja') {
															$cuentacb = $_POST['cuentacaja'];
															$cajas = $_POST['cuentacaja'];
															$cbancos = "";
														}
														if ($_POST['modorec'] == 'banco') {
															$cuentacb = $_POST['banco'];
															$cajas = "";
															$cbancos = $_POST['banco'];
														}
														//$valordeb=$_POST[dvalores][$x]*($porce/100);
														//$valorcred=0;
														//echo "bc:$_POST[modorec] - $cuentacb";
														$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('30 $concecc','" . $cuentacb . "','" . $_POST['tercero'] . "','" . $rowc[5] . "','Ingreso " . strtoupper($_POST['dncoding'][$x]) . "',''," . $valorcred . ",0,'1','" . $_POST['vigencia'] . "')";
														mysql_query($sqlr, $linkbd);
														//echo "Conc: $sqlr <br>";					
													}
												}
											}
										}
									}
									//************ insercion de cabecera recaudos ************

									$sqlr = "insert into servreciboscaja (id_comp,fecha,vigencia,id_recaudo,recaudado,cuentacaja,cuentabanco,valor,estado,tipo) values($idcomp,'$fechaf'," . $vigusu . ",$_POST[idrecaudo],'$_POST[modorec]','$cajas','$cbancos','$_POST[totalc]','S','$_POST[tiporec]')";
									if (!mysql_query($sqlr, $linkbd)) {
										echo "<table><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
										//	 $e =mysql_error($respquery);
										echo "Ocurri� el siguiente problema:<br>";
										//echo htmlentities($e['message']);
										echo "<pre>";
										///echo htmlentities($e['sqltext']);
										// printf("\n%".($e['offset']+1)."s", "^");
										echo "</pre></center></td></tr></table>";
									} else {
										echo "<table class='saludo1'><tr><td class='saludo1'><center>Se ha almacenado el Recibo de Caja con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
										$_POST['ncomp'] = $concecc;
										//echo "c:  ".count($_POST[dcoding]);
										//******* GUARDAR DETALLE DEL RECIBO DE CAJA ******	
										for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
											$sqlr = "insert into servreciboscaja_det (id_recibos,ingreso,cargofijo,tarifa,subsidio,descuento,contribucion,saldoanterior,intereses,subtotal,valor,estado) values($concecc,'" . $_POST['dcoding'][$x] . "'," . $_POST['dcargofijos'][$x] . ",'" . $_POST['dtarifas'][$x] . "'," . $_POST['dsubsidios'][$x] . ",'" . $_POST['ddescuentos'][$x] . "'," . $_POST['dcontribuciones'][$x] . ",'" . $_POST['dsaldos'][$x] . "'," . $_POST['dinteres'][$x] . ", " . $_POST['dvalores'][$x] . "," . $_POST['dtotales'][$x] . ",'S')";
											mysql_query($sqlr, $linkbd);

											$sqlr = "update terceros_servicios set saldo=saldo-" . $_POST['dsaldos'][$x] . "  WHERE CONSECUTIVO='$_POST[codigousuario]' and servicio='" . $_POST['dcoding'][$x] . "'";
											mysql_query($sqlr, $linkbd);
											//	echo "<br>".$sqlr;
											// echo $sqlr."<br>";
										}

										//***** FIN DETALLE RECIBO DE CAJA ***************	
										//descargar factura y liquidaciones :    S=ACTIVA N=ANULADA V=VENCIDA

										$sqlr = "UPDATE SERVLIQUIDACIONES SET ESTADO='P' WHERE FACTURA=$_POST[idrecaudo]";
										mysql_query($sqlr, $linkbd);
										$sqlr = "update servfacturas set estado='P' WHERE id_factura=$_POST[idrecaudo]";
										mysql_query($sqlr, $linkbd);

										//modificar el saldo del tercero
										$sqlr = "update servclientes set intereses=intereses-$_POST[intereses] WHERE codigo='$_POST[codigousuario]'";
										mysql_query($sqlr, $linkbd);
										//	echo "<br>".$sqlr;
				?>
										<script>
											document.form2.numero.value = "";
											document.form2.valor.value = 0;
										</script>
				<?php
									}
								} //fin de la verificacion
								else {
									echo "<table ><tr><td class='saludo1'><center>Ya Existe un Recibo de Caja para esta Liquidacion <img src='imagenes/alert.png'></center></td></tr></table>";
								}
								break;
								//********************* INDUSTRIA Y COMERCIO
						} //*****fin del switch

					} else {
						echo "<div class='inicio'><img src='imagenes\alert.png'> No Tiene los Permisos para Modificar este Documento</div>";
					}
					//****fin if bloqueo  
				} //**fin del oculto 
				?>
			</form>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>