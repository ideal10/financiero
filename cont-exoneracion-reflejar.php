<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<script language="JavaScript1.2">
		function validar() {
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfpredialexoneracion.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function atrasc(id) {
			var id = document.form2.idpres.value - 1;
			if (id != 0) {
				document.form2.action = "cont-exoneracion-reflejar.php?idpres=" + id;
				document.form2.submit();
			}
		}

		function adelente() {
			var id = parseFloat(document.form2.idpres.value) + 1;
			if (id <= document.form2.maximo.value) {
				document.form2.action = "cont-exoneracion-reflejar.php?idpres=" + id;
				document.form2.submit();
			}

		}

		function guardar() {
			if (document.form2.fecha.value != '' && document.form2.tercero.value != '' && document.form2.banco.value != '') {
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

		function guardar() {
			if (document.form2.idpres.value != '' && document.form2.codcat.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.idpres.focus();
				document.form2.codcat.select();
			}
		}
	</script>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("cont");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("cont"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscaexoneracion-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Reflejar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-reflejardocs.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigencia = date('Y');
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;

			$idpred = $_GET['idpres'];

			if ($idpred == '') {
				$sqlr = "SELECT max(id) from tesoexoneracion";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = mysqli_fetch_row($resp);
				$idpred = $ntr[0];
			}
			// echo $idpred;
			//$_POST[codcat]=$_GET[idpredial];
			$_POST['idpres'] = $idpred;
			$_POST['dcuentas'] = [];
			$_POST['dncuentas'] = [];
			$_POST['dtcuentas'] = [];
			$_POST['dvalores'] = [];

			$sqlr = "SELECT max(id) from tesoexoneracion";
			$res = mysqli_query($linkbd, $sqlr);
			$row = mysqli_fetch_row($res);
			$_POST['maximo'] = $row[0];

			$sqlr = "select *from tesoexoneracion where id=" . $_POST['idpres'] . " ";
			$res = mysqli_query($linkbd, $sqlr);
			$row = mysqli_fetch_row($res);
			//echo "s:$sqlr";

			$_POST['idpres'] = $row[0];
			$_POST['fecha'] = $row[1];
			$_POST['nresol'] = $row[2];
			$_POST['codcat'] = $row[3];
			$sqlr = "select *from tesopredios where cedulacatastral=" . $_POST['codcat'] . " ";
			//echo "s:$sqlr";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = mysqli_fetch_row($res)) {
				//$_POST[vigencia]=$row[0];
				$_POST['catastral'] = $row[0];
				$_POST['propietario'] = $row[6];
				$_POST['documento'] = $row[5];
				$_POST['direccion'] = $row[7];
				$_POST['ha'] = $row[8];
				$_POST['mt2'] = $row[9];
				$_POST['areac'] = $row[10];
				$_POST['avaluo'] = number_format($row[11], 2);
				$_POST['tipop'] = $row[14];
				if ($_POST['tipop'] == 'urbano')
					$_POST['estrato'] = $row[15];
				else
					$_POST['rangos'] = $row[15];
				// $_POST[dcuentas][]=$_POST[estrato];		
				$_POST['dtcuentas'][] = $row[1];
				$_POST['dvalores'][] = $row[5];
				$_POST['buscav'] = "";
			}
			?>
			<form name="form2" method="post" action="">
				<input type="hidden" name="maximo" value="<?php echo $_POST['maximo'] ?>">
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="6">.: Exentos Predios</td>
						<td width="72" class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">No Exoneracion:</td>
						<td style="width:12%;">
							<a href="#" onclick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input style="width:65%;" name="idpres" type="text" id="idpres" onClick="document.getElementById('idpres').focus();document.getElementById('idpres').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['idpres'] ?>" readonly>
							<a href="#" onclick="adelente()"><img src="imagenes/next.png" alt="anterior" align="absmiddle"></a>
						</td>

						<td class="saludo1" style="width:10%;"> Tipo:</td>
						<td style="width:15%;">
							<select name="tipoex" id="tipoex" onChange="validar();" onKeyUp="return tabular(event,this)" style="width:50%">
								<option value="Exoneracion" <?php if ($_POST['tipoex'] == 'Exoneracion') echo "SELECTED" ?>> Exoneracion</option>

							</select>
						</td>
					</tr>
					<tr>
						<td class="saludo1" style="width:10%;">C&oacute;digo Catastral:</td>
						<td>
							<input name="tesorero" type="hidden" value="<?php echo $_POST['tesorero'] ?>">
							<input id="codcat" type="text" name="codcat" style="width:100%;" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" readonly>

							<input type="hidden" value="0" name="bt"> <input type="hidden" name="chacuerdo" value="1">
							<input type="hidden" value="1" name="oculto" id="oculto">
						</td>
						<td class="saludo1" style="width:10%;">No Resoluci&oacute;n:</td>
						<td style="width:10%;">
							<input name="nresol" type="text" id="nresol" onClick="document.getElementById('nresol').focus();document.getElementById('nresol').select();" onKeyUp="return tabular(event,this)" style="width:100%;" value="<?php echo $_POST['nresol'] ?>" readonly>
						</td>
						<td class="saludo1">Fecha: </td>
						<td>
							<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" readonly>

						</td>
					</tr>
				</table>
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="8">Informaci&oacute;n Predio</td>
					</tr>
					<tr>
						<td width="119" class="saludo1">C&oacute;digo Catastral:</td>
						<td width="202">
							<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
							<input name="catastral" type="text" id="catastral" onBlur="buscater(event)" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['catastral'] ?>" size="20" readonly>
						</td>
						<td width="82" class="saludo1">Avaluo:</td>
						<td colspan="5">
							<input name="avaluo" type="text" id="avaluo" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['avaluo'] ?>" size="20" readonly>
						</td>
					</tr>
					<tr>
						<td width="82" class="saludo1">Documento:</td>
						<td>
							<input name="documento" type="text" id="documento" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['documento'] ?>" size="20" readonly>
						</td>
						<td width="119" class="saludo1">Propietario:</td>
						<td width="202">
							<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
							<input name="propietario" type="text" id="propietario" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['propietario'] ?>" size="40" readonly>
						</td>
					</tr>
					<tr>
						<td width="119" class="saludo1">Direcci&oacute;n:</td>
						<td width="202">
							<input type="hidden" value="<?php echo $_POST['nbanco'] ?>" name="nbanco">
							<input type="hidden" value="<?php echo $_POST['tercero'] ?>" name="tercero" id="tercero">
							<input name="direccion" type="text" id="direccion" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['direccion'] ?>" size="40" readonly>
						</td>
						<td width="82" class="saludo1">Ha:</td>
						<td>
							<input name="ha" type="text" id="ha" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ha'] ?>" size="6" readonly>
						</td>
						<td class="saludo1">Mt2:</td>
						<td width="144">
							<input name="mt2" type="text" id="mt2" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['mt2'] ?>" size="6" readonly>
						</td>
						<td class="saludo1">Area Cons:</td>
						<td width="206"><input name="areac" type="text" id="areac" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['areac'] ?>" size="6" readonly></td>
					</tr>
					<tr>
						<td width="119" class="saludo1">Tipo:</td>
						<td width="202">
							<input type="hidden" value="<?php echo $_POST['tipopn'] ?>" name="tipopn" id="tipopn">
							<select name="tipop" onChange="validar();" disabled>
								<option value="">Seleccione ...</option>
								<option value="urbano" <?php if ($_POST['tipop'] == 'urbano') echo "SELECTED" ?>>Urbano</option>
								<option value="rural" <?php if ($_POST['tipop'] == 'rural') echo "SELECTED" ?>>Rural</option>
							</select>
						</td>
						<?php
						if ($_POST['tipop'] == 'urbano') {
							$_POST['tipopn'] = '2';
						?>
							<td class="saludo1">Estratos:</td>
							<td>
								<select name="estrato" disabled>
									<option value="">Seleccione ...</option>
									<?php
									$sqlr = "select *from estratos where estado='S'";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = mysqli_fetch_row($res)) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['estrato']) {
											echo "SELECTED";
											$_POST['nestrato'] = $row[1];
										}
										echo ">" . $row[1] . "</option>";
									}
									?>
								</select>
								<input type="hidden" value="<?php echo $_POST['nestrato'] ?>" name="nestrato">
							</td>
						<?php
						} else {
							$_POST['tipopn'] = '1';
						?>
							<td class="saludo1">Rango Avaluo:</td>
							<td>
								<select name="rangos" disabled>
									<option value="">Seleccione ...</option>
									<?php
									$sqlr = "select *from rangoavaluos where estado='S'";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = mysqli_fetch_row($res)) {
										echo "<option value=$row[0] ";
										$i = $row[0];
										if ($i == $_POST['rangos']) {
											echo "SELECTED";
											$_POST['nrango'] = $row[1] . " - " . $row[2] . " SMMLV";
										}
										echo ">Entre " . $row[1] . " - " . $row[2] . " SMMLV</option>";
									}
									?>
								</select>
								<input type="hidden" value="<?php echo $_POST['nrango'] ?>" name="nrango">
								<input type="hidden" value="0" name="agregadet">
							</td>
						<?php
						}
						?>
					</tr>
				</table>
				<div class="subpantallac4">
					<table class="inicio">
						<tr>
							<td colspan="12" class="titulos">.: Detalles</td>
						</tr>
						<tr>
							<td class="titulos2">Vigencia</td>
							<td class="titulos2">Avaluo</td>
							<td class="titulos2"> Fecha Exento </td>
						</tr>
						<?php
						$sqlr = "Select * from tesoexoneracion_det where cedulacatastral=$_POST[codcat]";
						// echo $sqlr;
						$res = mysqli_query($linkbd, $sqlr);
						while ($r = mysqli_fetch_row($res)) {
							$sqlrAvaluo = "SELECT avaluo from tesoprediosavaluos where codigocatastral=$_POST[codcat] AND vigencia='$r[4]'";
							$resAvaluo = mysqli_query($linkbd, $sqlrAvaluo);
							$rowAvaluo = mysqli_fetch_row($resAvaluo);
							echo "<tr>
										<td class='saludo1'>
											<input type='hidden' name='pvigencias[]' id='pvigencias[]' value='" . $r[4] . "'>
											$r[4]
										</td>
										<td class='saludo1'>
										<input type='hidden' name='pavaluo[]' id='pavaluo[]' value='" . $rowAvaluo[0] . "'>
											" . number_format($rowAvaluo[0], 2) . "
										</td>
										<td class='saludo1'>
											$r[1]
										</td>
									</tr>";
						}

						if ($_POST['oculto'] == '2') {
							//preg_match("/([0-9]{2})/([0-9]{2})/([0-9]{2,4})", $_POST[fecha],$fecha);
							$fechaf = $_POST['fecha'];
							$nid = $_POST['idpres'];
							$sql = "DELETE FROM comprobante_cab WHERE numerotipo='$_POST[idpres]' AND  tipo_comp='32' ";
							mysqli_query($linkbd, $sql);
							$sql = "DELETE FROM comprobante_det WHERE id_comp='32 $_POST[idpres]' ";
							mysqli_query($linkbd, $sql);
							$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($nid,32,'$fechaf','EXONERACION PREDIAL COD CAT: $_POST[catastral]',0,0,0,0,'1')";
							//echo $sqlr;
							mysqli_query($linkbd, $sqlr);

							if ($_POST['tipop'] == 'urbano') {
								$esra = $_POST['estrato'];
							} else {
								$esra = $_POST['rangos'];
							}

							$tam = count($_POST['pvigencias']);
							//************** modificacion del presupuesto **************
							for ($x = 0; $x < $tam; $x++) {
								echo "<input name='pvigencias[]' type='hidden' value='" . $_POST['pvigencias'][$x] . "'>";
								echo "<input name='pavaluo[]' type='hidden' value='" . $_POST['pavaluo'][$x] . "'>";
								$vig = $_POST['pvigencias'][$x];

								//*********COMPROBANTE CONTABLE - CONFIGURACIONES CONTABLES ******
								$sqlr2 = "select *from tesotarifaspredial where vigencia='" . $vigusu . "' and tipo='$_POST[tipopn]' and estratos=$esra";
								$res2 = mysqli_query($linkbd, $sqlr2);
								$row2 = mysqli_fetch_row($res2);
								$base = $_POST['pavaluo'][$x];
								$predial = $base * ($row2[5] / 1000);

								$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='03' order by concepto";

								$res3 = mysqli_query($linkbd, $sqlr2);
								$r3 = mysqli_fetch_row($res3);
								$bomberil = ceil($predial * ($r3[5] / 100));

								$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='02' order by concepto";
								//echo $sqlr2;
								$res3 = mysqli_query($linkbd, $sqlr2);
								$r3 = mysqli_fetch_row($res3);
								$ambiental = ceil($predial * ($r3[5] / 100));
								//*** conceptos contables ***
								//***BOMBERIL
								$sq = "select fechainicial from conceptoscontables_det where codigo='01' and modulo='4' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
								$re = mysqli_query($linkbd, $sq);
								while ($ro = mysqli_fetch_assoc($re)) {
									$_POST['fechacausa'] = $ro["fechainicial"];
								}
								$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='02' and tipo='PR' and fechainicial='" . $_POST['fechacausa'] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								while ($row2 = mysqli_fetch_row($res2)) {
									if ($row2[3] == 'N') {
										if ($row2[6] == 'S') {
											$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION BOMBERIL COD CAT $_POST[catastral] - $vig',''," . $bomberil . ",0,'1','" . $vigusu . "')";
											mysqli_query($linkbd, $sqlr);
										}
										if ($row2[6] == 'N') {
											$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION BOMBERIL COD CAT $_POST[catastral] - $vig','',0," . $bomberil . ",'1','" . $vigusu . "')";
											mysqli_query($linkbd, $sqlr);
										}
									}
								}
								//*****AMBIENTAL
								$sq = "select fechainicial from conceptoscontables_det where codigo='01' and modulo='4' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
								$re = mysqli_query($linkbd, $sq);
								while ($ro = mysqli_fetch_assoc($re)) {
									$_POST['fechacausa'] = $ro["fechainicial"];
								}
								$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='09' and tipo='PR' and fechainicial='" . $_POST['fechacausa'] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								while ($row2 = mysqli_fetch_row($res2)) {
									if ($row2[3] == 'N') {
										if ($row2[6] == 'S') {
											$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION SOBRETASA AMBIENTAL COD CAT $_POST[catastral] - $vig',''," . $ambiental . ",0,'1','" . $vigusu . "')";
											mysqli_query($linkbd, $sqlr);
										}
										if ($row2[6] == 'N') {
											$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION SOBRETASA AMBIENTAL COD CAT $_POST[catastral] - $vig','',0," . $ambiental . ",'1','" . $vigusu . "')";
											mysqli_query($linkbd, $sqlr);
										}
									}
								}
								//****** PREDIAL ***
								$sq = "select fechainicial from conceptoscontables_det where codigo='01' and modulo='4' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
								$re = mysqli_query($linkbd, $sq);
								while ($ro = mysqli_fetch_assoc($re)) {
									$_POST['fechacausa'] = $ro["fechainicial"];
								}
								$sqlr2 = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='07' and tipo='PR'and fechainicial='" . $_POST['fechacausa'] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								while ($row2 = mysqli_fetch_row($res2)) {
									if ($row2[3] == 'N') {
										if ($row2[6] == 'S') {
											$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION PREDIAL COD CAT $_POST[catastral] - $vig',''," . $predial . ",0,'1','" . $vigusu . "')";
											mysqli_query($linkbd, $sqlr);
										}
										if ($row2[6] == 'N') {
											$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('32 $nid','" . $row2[4] . "','" . $_POST['documento'] . "','" . $row2[5] . "','EXONERACION PREDIAL COD CAT $_POST[catastral] - $vig','',0," . $predial . ",'1','" . $vigusu . "')";
											mysqli_query($linkbd, $sqlr);
										}
									}
								}
								//****FIN CONTABLE
								echo "<script>
											despliegamodalm('visible','1','Vigencia Exonerada con Exito $vig ');
											document.form2.vguardar.value='1';
										</script>";
						?>
								<script>
									document.form2.tercero.value = "";
									document.form2.ntercero.value = "";
								</script>
						<?php
							}
						}
						?>
					</table>
				</div>

			</form>
			</table>
</body>

</html>