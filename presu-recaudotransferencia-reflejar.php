<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
session_start();
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SPID - Presupuesto</title>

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
				document.form2.action = "presu-recaudotransferencia-reflejar.php";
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
				document.form2.action = "presu-recaudotransferencia-reflejar.php";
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
			document.form2.action = "presu-recaudotransferencia-reflejar.php";
			document.form2.submit();
		}
	</script>

	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("presu");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("presu"); ?></tr>

	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="#" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-buscarecaudotransferencia-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-reflejardocs.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			//$_POST[vigencia]=$vigencia;
			$linkbd = conectar_bd();
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if ($_GET['idr'] != "") {
				echo "<script>document.getElementById('codrec').value=$_GET[idr];</script>";
			}
			if (!$_POST['oculto']) {
				$sqlr = "select max(id_recaudo) from tesorecaudotransferencia ORDER BY tesorecaudotransferencia.ID_recaudo DESC";
				$res = mysql_query($sqlr, $linkbd);
				$r = mysql_fetch_row($res);
				$_POST['maximo'] = $r[0];

				if ($_POST['codrec'] != "" || $_GET['idr'] != "") {
					if ($_POST['codrec'] != "") {
						$sqlr = "select * from tesorecaudotransferencia where id_recaudo='$_POST[codrec]'";
					} else {
						$sqlr = "select * from tesorecaudotransferencia where id_recaudo='$_GET[idr]'";
					}
				} else {
					$sqlr = "select max(id_recaudo) from tesorecaudotransferencia ORDER BY tesorecaudotransferencia.ID_recaudo DESC";
				}
				$res = mysql_query($sqlr, $linkbd);
				$r = mysql_fetch_row($res);
				$_POST['ncomp'] = $r[0];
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
				$_POST['dcoding'][$cont] = $row[15];
				$_POST['banco'] = $row[18];
				$_POST['dnbanco'] = buscatercero($row[4]);
				$_POST['dncoding'][$cont] = buscaingreso($row[15]);
				$_POST['tercero'] = $row[7];
				$_POST['ntercero'] = buscatercero($row[7]);
				$_POST['concepto'] = $row[6];
				$total = $total + $row[17];
				$_POST['totalc'] = $total;
				$_POST['vigencia'] = $row[3];

				$_POST['dvalores'][$cont] = $row[16];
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
			while ($row = mysql_fetch_row($res)) {
				/*$p1=substr($row[2],0,4);
		$p2=substr($row[2],5,2);
		$p3=substr($row[2],8,2);
		$_POST[fecha]=$p3."/".$p2."/".$p1;	
		$_POST[cc]=$row[8];
		$_POST[dcoding][$cont]=$row[13];			 */
				$_POST['banco'] = $row[18];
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
						<td class="titulos" colspan="6"> Recaudos Transferencias</td>
						<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:2.5cm" class="saludo1">Numero Recaudo:</td>
						<td style="width:10%">
							<input type="hidden" value="1" name="oculto">
							<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input name="idcomp" type="text" size="5" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this)" onBlur="validar2()">
							<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
							<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
							<input type="hidden" value="a" name="atras"><input type="hidden" value="s" name="siguiente">
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
							<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
						</td>
						<td style="width:2.5cm" class="saludo1">Fecha:</td>
						<td style="width:10%">
							<input name="fecha" type="text" title="DD/MM/YYYY" style="width:100%" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " readonly>
						</td>
						<td style="width:2.5cm" class="saludo1">Vigencia:</td>
						<td style="width:20%">
							<input type="text" id="vigencia" name="vigencia" style="width:40%" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
							<input type="text" name="estado" value="<?php echo $_POST['estado'] ?>" style="width:40%" readonly>
							<input type="hidden" name="estadoc" value="<?php echo $_POST['estadoc'] ?>">
						</td>
					</tr>
					<tr>
						<td style="width:2.5cm" class="saludo1">Recaudado:</td>
						<td colspan="5">
							<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)">
								<?php
								$linkbd = conectar_bd();
								$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' order by tesobancosctas.cuenta";
								$res = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($res)) {
									if ($row[1] == $_POST['banco']) {
										$ncb = buscacuenta($row[1]);
										echo "<option value=$row[1] SELECTED>" . $row[1] . "-" . substr($ncb, 0, 70) . " - Cuenta " . $row[3] . " - " . $row[4] . "</option>";
										$_POST['nbanco'] = $row[4];
										$_POST['ter'] = $row[5];
										$_POST['cb'] = $row[2];
									}
								}
								?>
							</select>
							<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>"><input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
							<input type="hidden" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>">
						</td>
					</tr>
					<tr>
						<td style="width:2.5cm" class="saludo1">Concepto Recaudo:</td>
						<td colspan="5">
							<input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
						</td>
					</tr>
					<tr>
						<td style="width:2.5cm" class="saludo1">NIT: </td>
						<td>
							<input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
						</td>
						<td class="saludo1">Contribuyente:</td>
						<td colspan="3">
							<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this) " readonly>
							<input type="hidden" value="0" name="bt">
							<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
							<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
						</td>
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
							<td colspan="3" class="titulos">Detalle Recaudos Transferencia</td>
						</tr>
						<tr>
							<td class="titulos2">Codigo</td>
							<td class="titulos2">Ingreso</td>
							<td class="titulos2">Valor</td>
						</tr>
						<?php
						$_POST['totalc'] = 0;
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						for ($x = 0; $x < count($_POST['dcoding']); $x++) {
							echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\">
					<td style='width:10%' align='center'>
						<input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' type='hidden'>" . $_POST['dcoding'][$x] . "
					</td>
					<td style='width:70%'>
						<input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' type='hidden'>" . $_POST['dncoding'][$x] . "
					</td>
					<td align='right'>
						<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='hidden'>" . number_format($_POST['dvalores'][$x], 2, ',', '.') . "
					</td>
				</tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format($_POST['totalc'], 2);
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr class='titulos2'>
		 	<td></td>
			<td>Total</td>
			<td align='right'>
				<input name='totalcf' type='hidden' value='$_POST[totalcf]'>
				<input name='totalc' type='hidden' value='$_POST[totalc]'>" . number_format($_POST['totalc'], 2, ',', '.') . "
				</td>
			</tr>
			<tr>
				<td class='saludo1'>Son:</td>
				<td colspan='5'>
					<input name='letras' type='hidden' value='$_POST[letras]'>" . $_POST['letras'] . "
				</td>
			</tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					$linkbd = conectar_bd();
					preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					//***busca el consecutivo del comprobante contable
					$consec = $_POST['idcomp'];


					$sqlr = "DELETE from pptoingtranppto where idrecibo=$consec";
					mysql_query($sqlr, $linkbd);
					//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
					for ($x = 0; $x < count($_POST['dcoding']); $x++) {
						//***** BUSQUEDA INGRESO ********
						$sqlri = "SELECT * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=$vigusu";
						$resi = mysql_query($sqlri, $linkbd);
						//echo "$sqlri <br>";	    
						while ($rowi = mysql_fetch_row($resi)) {
							//**** busqueda concepto contable*****
							if ($rowi[6] != "") {
								$porce = $rowi[5];
								$vi = $_POST['dvalores'][$x] * ($porce / 100);
								$valordeb = 0;

								//****creacion documento presupuesto ingresos
								//$fuenteIngreso = consularFuenteIngresos($rowi[6], $_POST['vigencia']);
								$sqlr = "INSERT into pptoingtranppto (cuenta,idrecibo,valor,vigencia, fuente) values('$rowi[6]',$consec,$vi,'" . $_POST['vigencia'] . "', '$rowi[10]')";
								mysql_query($sqlr, $linkbd);
							}
						}
					}
					echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Recaudo con Exito <img src='imagenes/confirm.png'><script></script></center></td></tr></table>";
				}
				?>
			</form>
		</td>
	</tr>
	</table>
</body>

</html>