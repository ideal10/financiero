<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Tesoreria</title>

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
			if (document.form2.codingreso.value != "" && document.form2.valor.value > 0) {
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
			ingresos2 = document.getElementsByName('dcoding[]');
			if (document.form2.fecha.value != '' && ingresos2.length > 0) {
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
			document.form2.action = "teso-pdfrecaudostrans.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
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
		function buscaing(e) {
			if (document.form2.codingreso.value != "") {
				document.form2.bin.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function adelante() {

			//document.form2.oculto.value=2;
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "teso-editarecaudotransferenciappto.php";
				document.form2.submit();
			} else {
				// alert("Balance Descuadrado"+parseFloat(document.form2.maximo.value));
			}
		}
	</script>
	<script language="JavaScript1.2">
		function atrasc() {

			//document.form2.oculto.value=2;
			if (document.form2.ncomp.value > 1) {

				document.form2.oculto.value = 1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "teso-editarecaudotransferenciappto.php";
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function validar2() {
			//   alert("Balance Descuadrado");
			document.form2.oculto.value = 1;
			document.form2.ncomp.value = document.form2.idcomp.value;
			//document.form2.agregadet.value='';
			//document.form2.elimina.value='';
			document.form2.action = "teso-editarecaudotransferenciappto.php";
			document.form2.submit();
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-recaudotransferenciappto.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-actualizardocs.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			//$_POST[vigencia]=$vigencia;
			$linkbd = conectar_bd();
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if (!$_POST['oculto']) {
				$sqlr = "select max(id_recaudo) from tesorecaudotransferencia ORDER BY tesorecaudotransferencia.ID_recaudo DESC";
				$res = mysql_query($sqlr, $linkbd);
				//echo $sqlr;
				$r = mysql_fetch_row($res);
				$_POST['maximo'] = $r[0];
				$_POST['ncomp'] = $_POST['maximo'];
				$_POST['idcomp'] = $_POST['ncomp'];
				$check1 = "checked";
				//	$fec=date("d/m/Y");
				$_POST['vigencia'] = $vigencia;
			}

			//$linkbd=conectar_bd();
			$_POST['dcoding'] = [];
			$_POST['dncoding'] = [];
			$_POST['dvalores'] = [];
			$sqlr = "select distinct *from tesorecaudotransferencia, tesorecaudotransferencia_det   where	  tesorecaudotransferencia.id_recaudo=$_POST[ncomp]  AND tesorecaudotransferencia.ID_recaudo=tesorecaudotransferencia_det.ID_recaudo and tesorecaudotransferencia_det.id_recaudo=$_POST[ncomp]";
			$res = mysql_query($sqlr, $linkbd);
			$cont = 0;
			//	echo $sqlr;
			//$_POST[idcomp]=$_GET[idrecaudo];	
			$total = 0;
			while ($row = mysql_fetch_row($res)) {
				$p1 = substr($row[2], 0, 4);
				$p2 = substr($row[2], 5, 2);
				$p3 = substr($row[2], 8, 2);
				$_POST['fecha'] = $p3 . "/" . $p2 . "/" . $p1;
				$_POST['cc'] = $row[8];
				$_POST['dcoding'][$cont] = $row[13];
				$_POST['banco'] = $row[16];
				$_POST['dnbanco'] = buscatercero($row[4]);
				$_POST['dncoding'][$cont] = buscaingreso($row[13]);
				$_POST['tercero'] = $row[7];
				$_POST['ntercero'] = buscatercero($row[7]);
				$_POST['concepto'] = $row[6];
				$total = $total + $row[15];
				$_POST['totalc'] = $total;
				$_POST['vigencia'] = $row[3];

				$_POST['dvalores'][$cont] = $row[14];
				if ($row[10] == 'N') {
					$_POST['estado'] = "ANULADO";
					$_POST['estadoc'] = '0';
				} else {
					$_POST['estadoc'] = '1';
					$_POST['estado'] = "ACTIVO";
				}
				$cont = $cont + 1;
			}

			$sqlr = "select distinct *from tesorecaudotransferencia, tesorecaudotransferencia_det ,tesobancosctas   where	 tesobancosctas.ncuentaban= tesorecaudotransferencia.ncuentaban  and tesorecaudotransferencia.id_recaudo=$_POST[ncomp]  AND tesorecaudotransferencia.ID_recaudo=tesorecaudotransferencia_det.ID_recaudo and tesorecaudotransferencia_det.id_recaudo=$_POST[ncomp]";
			$res = mysql_query($sqlr, $linkbd);
			//$cont=0;
			//	echo $sqlr;
			//$_POST[idcomp]=$_GET[idrecaudo];	
			//$total=0;
			while ($row = mysql_fetch_row($res)) {	/*$p1=substr($row[2],0,4);
		$p2=substr($row[2],5,2);
		$p3=substr($row[2],8,2);
		$_POST[fecha]=$p3."/".$p2."/".$p1;	
		$_POST[cc]=$row[8];
		$_POST[dcoding][$cont]=$row[13];			 */
				$_POST['banco'] = $row[16];
				$_POST['dnbanco'] = buscatercero($row[4]);
				/*		$_POST[dncoding][$cont]=buscaingreso($row[13]);
		$_POST[tercero]=$row[7];
		$_POST[ntercero]=buscatercero($row[7]);
		$_POST[concepto]=$row[6];
		$total=$total+$row[15]; 
		$_POST[totalc]=$total;
		$_POST[dvalores][$cont]=$row[14];
		$cont=$cont+1;		*/
			}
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
				<?php
				//***** busca tercero
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
					}
				}
				//******** busca ingreso *****
				//***** busca tercero
				if ($_POST['bin'] == '1') {
					$nresul = buscaingreso($_POST['codingreso']);
					if ($nresul != '') {
						$_POST['ningreso'] = $nresul;
					} else {
						$_POST['ningreso'] = "";
					}
				}

				?>


				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="11"> Recaudos Transferencias</td>
						<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">Numero Recaudo:</td>
						<td><input type="hidden" value="1" name="oculto"><a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a><input name="idcomp" type="text" size="5" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this)" onBlur="validar2()"><input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>"><a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a> <input type="hidden" value="a" name="atras"><input type="hidden" value="s" name="siguiente"><input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo"></td>
						<td class="saludo1">Fecha:</td>
						<td><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
						<td class="saludo1">Vigencia:</td>
						<td><input type="text" id="vigencia" name="vigencia" size="8" onKeyPress="javascript:return solonumeros(event)"
								onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly> <input type="text" name="estado" value="<?php echo $_POST['estado'] ?>" size="5" readonly> <input type="hidden" name="estadoc" value="<?php echo $_POST['estadoc'] ?>"> </td>
						<td colspan="3">&nbsp;</td>
					</tr>
					<tr>
						<td class="saludo1">Recaudado:</td>
						<td colspan="5">
							<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)">
								<option value="">Seleccione....</option>
								<?php
								$linkbd = conectar_bd();
								$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' order by tesobancosctas.cuenta";
								$res = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($res)) {
									echo "<option value=$row[1] ";
									$i = $row[1];
									$ncb = buscacuenta($row[1]);
									if ($i == $_POST['banco']) {
										echo "SELECTED";
										$_POST['nbanco'] = $row[4];
										$_POST['ter'] = $row[5];
										$_POST['cb'] = $row[2];
									}
									echo ">" . $row[1] . "-" . substr($ncb, 0, 70) . " - Cuenta " . $row[3] . "</option>";
								}
								?>
							</select>
							<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>"><input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
						</td>
						<td colspan="3"> <input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" size="86" readonly>
						</td>
					</tr>
					<tr>
						<td class="saludo1">Concepto Recaudo:</td>
						<td colspan="7"><input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" size="169" onKeyUp="return tabular(event,this)"></td>
					</tr>
					<tr>
						<td class="saludo1">NIT: </td>
						<td><input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" size="20" onKeyUp="return tabular(event,this)" onBlur="buscater(event)">
							<a href="#" onClick="mypop=window.open('terceros-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
						</td>
						<td class="saludo1">Contribuyente:</td>
						<td colspan="6"><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" size="80" onKeyUp="return tabular(event,this) " readonly><input type="hidden" value="0" name="bt"><input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>"><input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>"> </td>
					</tr>

				</table>
				<?php
				//***** busca tercero
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
				?>
						<script>
							document.getElementById('codingreso').focus();
							document.getElementById('codingreso').select();
						</script>
					<?php
					} else {
						$_POST['ntercero'] = "";
					?>
						<script>
							alert("Tercero Incorrecto o no Existe")
							document.form2.tercero.focus();
						</script>
					<?php
					}
				}
				//*** ingreso
				if ($_POST['bin'] == '1') {
					$nresul = buscaingreso($_POST['codingreso']);
					if ($nresul != '') {
						$_POST['ningreso'] = $nresul;
					?>
						<script>
							document.getElementById('valor').focus();
							document.getElementById('valor').select();
						</script>
					<?php
					} else {
						$_POST['codingreso'] = "";
					?>
						<script>
							alert("Codigo Ingresos Incorrecto");
							document.form2.codingreso.focus();
						</script>
				<?php
					}
				}
				?>

				<div class="subpantalla">
					<table class="inicio">
						<tr>
							<td colspan="4" class="titulos">Detalle Recaudos Transferencia</td>
						</tr>
						<tr>
							<td class="titulos2">Codigo</td>
							<td class="titulos2">Ingreso</td>
							<td class="titulos2">Valor</td>
							<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
						</tr>
						<?php
						if ($_POST['elimina'] != '') {
							//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
							$posi = $_POST['elimina'];

							unset($_POST['dcoding'][$posi]);
							unset($_POST['dncoding'][$posi]);
							unset($_POST['dvalores'][$posi]);
							$_POST['dcoding'] = is_array($_POST['dcoding']) ? array_values($_POST['dcoding']) : null;
							$_POST['dncoding'] = is_array($_POST['dncoding']) ? array_values($_POST['dncoding']) : null;
							$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
						}
						if ($_POST['agregadet'] == '1') {
							$_POST['dcoding'][] = $_POST['codingreso'];
							$_POST['dncoding'][] = $_POST['ningreso'];
							$_POST['dvalores'][] = $_POST['valor'];
							$_POST['agregadet'] = 0;
						?>
							<script>
								//document.form2.cuenta.focus();	
								document.form2.codingreso.value = "";
								document.form2.valor.value = "";
								document.form2.ningreso.value = "";
								document.form2.codingreso.select();
								document.form2.codingreso.focus();
							</script>


						<?php
						}
						$_POST['totalc'] = 0;
						for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
							echo "<tr><td class='saludo1'><input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' type='text' size='4'></td><td class='saludo1'><input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' type='text' size='90'></td><td class='saludo1'><input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text' size='15'></td><td class='saludo1'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td></tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr><td></td><td class='saludo2'>Total</td><td class='saludo1'><input name='totalcf' type='text' value='$_POST[totalcf]'><input name='totalc' type='hidden' value='$_POST[totalc]'></td></tr><tr><td class='saludo1'>Son:</td><td colspan='5' ><input name='letras' type='text' value='$_POST[letras]' size='90'></td></tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {

					$linkbd = conectar_bd();
					preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
					$sqlr = "delete from pptocomprobante_cab where numerotipo='$_POST[idcomp]' and tipo_comp='19'";
					mysql_query($sqlr, $linkbd);
					//***busca el consecutivo del comprobante contable
					$consec = $_POST['idcomp'];
					//***cabecera comprobante
					$sqlr = "insert into pptocomprobante_cab (numerotipo,tipo_comp,fecha,concepto,vigencia,total_debito,total_credito,diferencia,estado) values ($consec,19,'$fechaf','" . strtoupper($_POST['concepto']) . "',$_POST[vigencia],0,0,0,'$_POST[estadoc]')";
					//echo $sqlr;
					if (mysql_query($sqlr, $linkbd)) {
						$idcomp = mysql_insert_id();
						$sqlr = "delete from pptocomprobante_det where  numerotipo='$_POST[idcomp]' and tipo_comp='19'";
						mysql_query($sqlr, $linkbd);
						$sqlr = "delete from pptoingtranppto where id_recibo=$consec";
						mysql_query($sqlr, $linkbd);
						//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
						for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
							//***** BUSQUEDA INGRESO ********
							$sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=$vigusu";
							$resi = mysql_query($sqlri, $linkbd);
							//echo "$sqlri <br>";	    
							while ($rowi = mysql_fetch_row($resi)) {
								//**** busqueda concepto contable*****
								if ($rowi[6] != "") {
									$porce = $rowi[5];
									$vi = $_POST['dvalores'][$x] * ($porce / 100);
									$valordeb = 0;
									$sqlr = "insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values('" . $rowi[6] . "','" . $_POST['tercero'] . "','RECAUDO TRANSFERENCIA'," . $vi . ",0,1,'$vigusu',19,'$consec')";
									mysql_query($sqlr, $linkbd);
									//echo "<br>".$sqlr;
									$sqlr = "update pptocuentaspptoinicial  set ingresos=ingresos+" . $vi . " where cuenta ='" . $rowi[6] . "' AND VIGENCIA='$vigusu'";
									//mysql_query($sqlr,$linkbd);	
									//****creacion documento presupuesto ingresos
									$sqlr = "insert into pptoingtranppto (cuenta,idrecibo,valor,vigencia) values('$rowi[6]',$consec,$vi,'" . $_POST['vigencia'] . "')";
									// mysql_query($sqlr,$linkbd);				  
									//echo "Conc: $sqlr <br>";
								}
							}
						}
						echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Recaudo con Exito <img src='imagenes/confirm.png'><script></script></center></td></tr></table>";
					} else {
						echo "<table class='inicio'><tr><td class='saludo1'><center>No Se ha almacenado el Recaudo con Exito <img src='imagenes/alert.png'><script></script></center></td></tr></table>";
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