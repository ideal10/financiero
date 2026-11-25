<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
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

			if (document.form2.fecha.value != '' && ((document.form2.modorec.value == 'banco' && document.form2.banco.value != '') || (document.form2.modorec.value == 'caja'))) {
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
			document.form2.action = "teso-pdfsinrecaja.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script language="JavaScript1.2">
		function adelante() {
			//alert("adelante"+document.form2.ncomp.value);
			//document.form2.oculto.value=2;
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "teso-sinrecibocaja-regrabar.php";
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function atrasc() {
			//alert("atras"+document.form2.ncomp.value);
			//document.form2.oculto.value=2;
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "teso-sinrecibocaja-regrabar.php";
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
			document.form2.action = "teso-sinrecibocaja-regrabar.php";
			document.form2.submit();
		}
	</script>
	<script src="css/programas.js"></script>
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
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscasinrecibocaja-rg.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<form name="form2" method="post" action="">

				<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$vigencia = $vigusu;
				$linkbd = conectar_bd();
				$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
				//echo $sqlr;
				$res = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($res)) {
					$_POST['cuentacaja'] = $row[0];
					//	 echo "cc";
				}
				?>
				<?php
				if (!$_POST['oculto']) {
					$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='COBRO_RECIBOS' AND descripcion_valor='$vigusu' and  tipo='S'";
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						$_POST['cobrorecibo'] = $row[0];
						$_POST['vcobrorecibo'] = $row[1];
						$_POST['tcobrorecibo'] = $row[2];
					}
				}


				//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
				$sqlr = "select id_recibos,id_recaudo from  tesosinreciboscaja ORDER BY id_recibos DESC";
				$res = mysql_query($sqlr, $linkbd);
				//echo $sqlr;
				$r = mysql_fetch_row($res);
				$_POST['maximo'] = $r[0];
				if (!$_POST['oculto']) {
					$check1 = "checked";
					$fec = date("d/m/Y");
					$_POST['vigencia'] = $vigencia;
					$sqlr = "select id_recibos,id_recaudo from  tesosinreciboscaja ORDER BY id_recibos DESC";
					$res = mysql_query($sqlr, $linkbd);
					//echo $sqlr;
					$r = mysql_fetch_row($res);
					$_POST['maximo'] = $r[0];
					$_POST['ncomp'] = $r[0];
					$_POST['idcomp'] = $r[0];
					$_POST['idrecaudo'] = $r[1];
					if ($_GET['idrecibo'] != "") {
						$_POST['idcomp'] = $_GET['idrecibo'];
						$_POST['ncomp'] = $_GET['idrecibo'];
					}
				}
				//echo "Ncomp: ".$_POST[ncomp];
				$sqlr = "select * from tesosinreciboscaja where id_recibos=$_POST[idcomp]";
				$res = mysql_query($sqlr, $linkbd);
				// echo $sqlr;
				while ($r = mysql_fetch_row($res)) {
					$_POST['tiporec'] = $r[10];
					$_POST['idrecaudo'] = $r[4];
					$_POST['ncomp'] = $r[0];
					$_POST['modorec'] = $r[5];
				}
				//echo "ncomp: ".$_POST[ncomp];
				//echo " mrec: ".$_POST[modorec];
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
				<input name="cobrorecibo" type="hidden" value="<?php echo $_POST['cobrorecibo'] ?>">
				<input name="vcobrorecibo" type="hidden" value="<?php echo $_POST['vcobrorecibo'] ?>">
				<input name="tcobrorecibo" type="hidden" value="<?php echo $_POST['tcobrorecibo'] ?>">
				<input name="encontro" type="hidden" value="<?php echo $_POST['encontro'] ?>">
				<input name="codcatastral" type="hidden" value="<?php echo $_POST['codcatastral'] ?>">
				<?php

				switch ($_POST['tiporec']) {
					case 3:
						$sqlr = "select *from tesosinrecaudos where tesosinrecaudos.id_recaudo=$_POST[idrecaudo] and 3=$_POST[tiporec]";
						//echo "$sqlr";
						$_POST['encontro'] = "";
						$res = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($res)) {
							$_POST['concepto'] = $row[6];
							$_POST['valorecaudo'] = $row[5];
							$_POST['totalc'] = $row[5];
							$_POST['tercero'] = $row[4];
							$_POST['ntercero'] = buscatercero($row[4]);
							$_POST['encontro'] = 1;
						}
						$sqlr = "select *from tesosinreciboscaja where  id_recibos=$_POST[idcomp] ";
						$res = mysql_query($sqlr, $linkbd);
						$row = mysql_fetch_row($res);
						//echo "$sqlr";
						//$_POST[idcomp]=$row[0];
						$_POST['fecha'] = $row[2];
						$_POST['estadoc'] = $row[9];
						if ($row[9] == 'N') {
							$_POST['estado'] = "ANULADO";
							$_POST['estadoc'] = '0';
						} else {
							$_POST['estadoc'] = '1';
							$_POST['estado'] = "ACTIVO";
						}

						$_POST['modorec'] = $row[5];
						$_POST['banco'] = $row[7];
						preg_match("#([0-9]{2,4})-([0-9]{1,2})-([0-9]{1,2})#", $_POST['fecha'], $fecha);
						$_POST['fecha'] = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
						//echo "mre:".$_POST[modorec];
						break;
				}

				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="9">Interfaz Cont. Ingresos Propios</td>
						<td width="68" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">No Recibo:</td>
						<td width="203"> <a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a> <input name="cuentacaja" type="hidden" value="<?php echo $_POST['cuentacaja'] ?>"><input name="idcomp" type="text" size="5" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " onBlur="validar2()"><input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>"><a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a> <input type="hidden" value="a" name="atras"><input type="hidden" value="s" name="siguiente"><input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo"></td>
						<td width="103" class="saludo1">Fecha: </td>
						<td width="229"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" size="10" onKeyDown="mascara(this,'/',patron,true)" onKeyUp="return tabular(event,this)"> </td>
						<td width="101" class="saludo1">Vigencia:</td>
						<td width="350"><input type="text" id="vigencia" name="vigencia" size="8" onKeyPress="javascript:return solonumeros(event)"
								onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly> <input type="text" name="estado" value="<?php echo $_POST['estado'] ?>" size="5" readonly> <input type="hidden" name="estadoc" value="<?php echo $_POST['estadoc'] ?>">
					</tr>
					<tr>
						<td class="saludo1"> Recaudo:</td>
						<td> <select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)" onChange="validar()">
								<option value="1" <?php if ($_POST['tiporec'] == '1') echo "SELECTED"; ?>>Predial</option>
								<option value="2" <?php if ($_POST['tiporec'] == '2') echo "SELECTED"; ?>>Industria y Comercio</option>
								<option value="3" <?php if ($_POST['tiporec'] == '3') echo "SELECTED"; ?>>Otros Recaudos</option>
							</select>
						</td>
						<?php
						$sqlr = "";
						?>
						<td class="saludo1">No Liquid:</td>
						<td><input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST['idrecaudo'] ?>" size="30" onKeyUp="return tabular(event,this)" onChange="validar()" readonly> </td>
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
						<td colspan="5"><input name="concepto" size="90" type="text" value="<?php echo $_POST['concepto'] ?>" onKeyUp="return tabular(event,this)"></td>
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
							case 3: ///*****************otros recaudos *******************
								$_POST['trec'] = 'OTROS RECAUDOS';
								$sqlr = "select *from tesosinrecaudos_det where tesosinrecaudos_det.id_recaudo=$_POST[idrecaudo]   and 3=$_POST[tiporec]";
								//  echo "$sqlr";
								$_POST['dcoding'] = [];
								$_POST['dncoding'] = [];
								$_POST['dvalores'] = [];
								$res = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($res)) {
									$_POST['dcoding'][] = $row[2];
									$sqlr2 = "select nombre from tesoingresos where codigo='" . $row[2] . "'";
									$res2 = mysql_query($sqlr2, $linkbd);
									$row2 = mysql_fetch_row($res2);
									$_POST['dncoding'][] = $row2[0];
									$_POST['dvalores'][] = $row[3];
								}
								break;
						}
					}
					?>
					<table class="inicio">
						<tr>
							<td colspan="4" class="titulos">Detalle Recibo de Caja</td>
						</tr>
						<tr>
							<td class="titulos2">Codigo</td>
							<td class="titulos2">Ingreso</td>
							<td class="titulos2">Valor</td>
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
							echo "<tr><td class='saludo1'><input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' type='text' size='4'></td><td class='saludo1'><input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' type='text' size='90'></td><td class='saludo1'><input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text' size='15'></td></tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " PESOS M/CTE";
						echo "<tr><td></td><td class='saludo2'>Total</td><td class='saludo1'><input name='totalcf' type='text' value='$_POST[totalcf]'><input name='totalc' type='hidden' value='$_POST[totalc]'></td></tr><tr><td class='saludo1'>Son:</td><td colspan='5' ><input name='letras' type='text' value='$_POST[letras]' size='90'></td></tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					$linkbd = conectar_bd();
					preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
					if ($bloq >= 1) {
						//************VALIDAR SI YA FUE GUARDADO ************************
						switch ($_POST['tiporec']) {
							case 3: //**************OTROS RECAUDOS	
								$sqlr = "delete from comprobante_cab where numerotipo=$_POST[idcomp] and tipo_comp='25'";
								mysql_query($sqlr, $linkbd);
								$sqlr = "delete from comprobante_det where  numerotipo=$_POST[idcomp] and tipo_comp='25'";
								//echo $sqlr;
								mysql_query($sqlr, $linkbd);
								$sqlr = "delete from pptosinrecibocajappto where idrecibo=$_POST[idcomp]";
								//	echo $sqlr;		
								mysql_query($sqlr, $linkbd);
								preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
								$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
								//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
								//***busca el consecutivo del comprobante contable
								$consec = $_POST['idcomp'];
								//***cabecera comprobante
								$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($consec,25,'$fechaf','$_POST[concepto]',0,$_POST[totalc],$_POST[totalc],0,'$_POST[estadoc]')";
								mysql_query($sqlr, $linkbd);
								echo $sqlr;
								$idcomp = mysql_insert_id();
								//	echo "<input type='hidden' name='ncomp' value='$idcomp'>";

								$sqlr = "delete from pptosinrecibocajappto where idrecibo=$consec ";
								//  mysql_query($sqlr,$linkbd);	
								//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
								for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
									//***** BUSQUEDA INGRESO ********
									$sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=$vigusu";
									$resi = mysql_query($sqlri, $linkbd);
									//	echo "$sqlri <br>";	    
									while ($rowi = mysql_fetch_row($resi)) {

										//**** busqueda cuenta presupuestal*****


										//busqueda concepto contable
										$sqlrc = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=" . $rowi[2] . " and tipo='C'";
										$resc = mysql_query($sqlrc, $linkbd);
										//echo "concc: $sqlrc <br>";	      
										while ($rowc = mysql_fetch_row($resc)) {
											$porce = $rowi[5];
											if ($rowc[6] == 'S') {
												$valorcred = $_POST['dvalores'][$x] * ($porce / 100);
												$valordeb = 0;

												if ($rowc[3] == 'N') {
													//*****inserta del concepto contable  
													//***********MODIFICAR CUENTA PPTAL DE INGRESO AGREGARLE EL RECAUDO *********
													$sqlrpto = "Select * from pptocuentas where estado='S' and cuenta='" . $rowi[6] . "' and vigencia=$vigusu";
													$respto = mysql_query($sqlrpto, $linkbd);
													//echo "con: $sqlrpto <br>";	      
													$rowpto = mysql_fetch_row($respto);

													$vi = $_POST['dvalores'][$x] * ($porce / 100);
													$sqlr = "update pptocuentaspptoinicial  set ingresos=ingresos+" . $vi . " where cuenta ='" . $rowi[6] . "' and vigencia=$vigusu";
													//mysql_query($sqlr,$linkbd);	

													//****creacion documento presupuesto ingresos

													$sqlr = "insert into pptosinrecibocajappto (cuenta,idrecibo,valor,vigencia) values('$rowi[6]',$consec,$vi,'" . $vigusu . "')";
													mysql_query($sqlr, $linkbd);
													//echo "ppt:$sqlr";
													//************ FIN MODIFICACION PPTAL

													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('25 $consec','" . $rowc[4] . "','" . $_POST['tercero'] . "','" . $rowc[5] . "','Ingreso " . strtoupper($_POST['dncoding'][$x]) . "',''," . $valordeb . "," . $valorcred . ",'1','" . $_POST['vigencia'] . "')";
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
													$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('25 $consec','" . $cuentacb . "','" . $_POST['tercero'] . "','" . $rowc[5] . "','Ingreso " . strtoupper($_POST['dncoding'][$x]) . "',''," . $valorcred . ",0,'1','" . $_POST['vigencia'] . "')";
													mysql_query($sqlr, $linkbd);
													//echo "Conc: $sqlr <br>";					
												}
											}
										}
									}
								}

								break;
								//********************* INDUSTRIA Y COMERCIO
						} //*****fin del switch
					} //***bloqueo
					else {
						echo "<div class='inicio'><img src='imagenes\alert.png'> No Tiene los Permisos para Modificar este Documento</div>";
					}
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