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

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.codingreso.value != "" && parseFloat(document.form2.valor.value) > 0) {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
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

		function pdf() {
			document.form2.action = "teso-pdfrecaudos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function buscaing(e) {
			if (document.form2.codingreso.value != "") {
				document.form2.bin.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
		<tr>
			<td colspan="3" class="cinta">
				<a href="teso-sinrecaudossp.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo" /></a>
				<a onClick="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar" /></a>
				<a href="teso-buscasinrecaudossp.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar" /></a>
				<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
				<a onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
				<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				<a <?php if ($_POST['oculto'] == 2) { ?> onClick="pdf()" <?php } ?>> <img src="imagenes/print.png" title="Imprimir" /></a>
			</td>
		</tr>
	</table>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigencia = date('Y');
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			?>
			<?php
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if ($_POST['oculto'] == "") {
				$_POST['dcoding'] = array();
				$_POST['dncoding'] = array();
				$_POST['dvalores'] = array();
				$check1 = "checked";
				$fec = date("d/m/Y");
				$_POST['vigencia'] = $vigusu;

				$sqlr = "select *from cuentacaja where estado='S' and vigencia=" . $vigusu;
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['cuentacaja'] = $row[1];
				}
				/*$sqlr="select valor_inicial,valor_final, tipo from dominios where nombre_dominio='COBRO_RECIBOS' AND descripcion_valor='$vigusu' and  tipo='S'";	
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
	{
	 $_POST[cobrorecibo]=$row[0];
	 $_POST[vcobrorecibo]=$row[1];
	 $_POST[tcobrorecibo]=$row[2];	 
	// echo $sqlr;
	}
	 if($_POST[tcobrorecibo]=='S')
		 {	 
		 $_POST[dcoding][]=$_POST[cobrorecibo];
		 $_POST[dncoding][]=buscaingreso($_POST[cobrorecibo])." ".$vigusu;			 		
    	 $_POST[dvalores][]=$_POST[vcobrorecibo];
		// echo $sqlr;
		 }*/
				/*$sqlr="select max(numerotipo) from comprobante_cab where tipo_comp='2' and EXTRACT(YEAR FROM fecha)=".$_SESSION["vigencia"];
	$res=mysql_query($sqlr,$linkbd);
	$consec=0;
	while($r=mysql_fetch_row($res))
	 {
	  $consec=$r[0];	  
	 }
	 $consec+=1;*/
				$sqlr = "select max(id_recaudo) from tesosinrecaudossp ";
				$res = mysqli_query($linkbd, $sqlr);
				$consec = 0;
				while ($r = ($res ? mysqli_fetch_row($res) : null)) {
					$consec = $r[0];
				}
				$consec += 1;
				$_POST['idcomp'] = $consec;
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['valor'] = 0;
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
						<td class="titulos" colspan="9">Liquidar Recaudos</td>
						<td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td width="142" class="saludo1">Numero Liquidacion:</td>
						<td width="252"><input name="idcomp" type="text" size="5" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " readonly></td>
						<td class="saludo1">Fecha: </td>
						<td width="318"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
						<td width="98" class="saludo1">Vigencia:</td>
						<td width="42"><input type="text" id="vigencia" name="vigencia" size="8" onKeyPress="javascript:return solonumeros(event)"
								onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
					</tr>
					<tr>
						<td class="saludo1">Concepto Liquidacion:</td>
						<td colspan="4"><input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" size="113" onKeyUp="return tabular(event,this)"></td>
					</tr>
					<tr>
						<td class="saludo1">Documento: </td>
						<td><input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" size="20" onKeyUp="return tabular(event,this)" onBlur="buscater(event)">
							<a href="#" onClick="mypop=window.open('terceros-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
						</td>
						<td class="saludo1">Contribuyente:</td>
						<td><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" size="50" onKeyUp="return tabular(event,this) " readonly><input type="hidden" value="0" name="bt"><input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>"><input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">

							<input type="hidden" value="1" name="oculto">
							<input name="cobrorecibo" type="hidden" value="<?php echo $_POST['cobrorecibo'] ?>">
							<input name="vcobrorecibo" type="hidden" value="<?php echo $_POST['vcobrorecibo'] ?>">
							<input name="tcobrorecibo" type="hidden" value="<?php echo $_POST['tcobrorecibo'] ?>">
						</td>

					</tr>
					<tr>
						<td class="saludo1">Cod Ingreso:</td>
						<td><input type="text" id="codingreso" name="codingreso" value="<?php echo $_POST['codingreso'] ?>" size="10" onKeyUp="return tabular(event,this)" onBlur="buscaing(event)">
							<a href="#" onClick="mypop=window.open('ingresos-ventana.php?ti=I&modulo=4','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"> </a><input type="hidden" value="0" name="bin">
							<input name="ningreso" type="text" id="ningreso" value="<?php echo $_POST['ningreso'] ?>" size="50" readonly>
						</td>
						<td class="saludo1" width="101">Valor:</td>
						<td><input type="text" id="valor" name="valor" value="<?php echo $_POST['valor'] ?>" size="30" onKeyDown="return tabular(event,this)" onKeyUp="puntitos(this,this.value.charAt(this.value.length-1))"></td>
						<td colspan="2"><input type="button" name="agregact" value="Agregar" onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet"></td>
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

				<div class="subpantallac7">
					<table class="inicio">
						<tr>
							<td colspan="4" class="titulos">Detalle Liquidacion Recaudos</td>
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
							$_POST['dcoding'] = array_values($_POST['dcoding']);
							$_POST['dncoding'] = array_values($_POST['dncoding']);
							$_POST['dvalores'] = array_values($_POST['dvalores']);
						}
						if ($_POST['agregadet'] == '1') {
							$_POST['dcoding'][] = $_POST['codingreso'];
							$_POST['dncoding'][] = $_POST['ningreso'];
							$_POST['valor'] = str_replace(".", "", $_POST['valor']);
							$_POST['dvalores'][] = $_POST['valor'];
							$_POST['agregadet'] = 0;
						?>
							<script>
								//document.form2.cuenta.focus();	
								document.form2.codingreso.value = "";
								document.form2.valor.value = "0";
								document.form2.ningreso.value = "";
								document.form2.codingreso.select();
								document.form2.codingreso.focus();
							</script>


						<?php
						}
						$_POST['totalc'] = 0;
						for ($x = 0; $x < count(is_array($_POST['dcoding'] ?? null) ? $_POST['dcoding'] : []); $x++) {
							echo "<tr><td class='saludo1'><input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' type='text' size='4' readonly></td><td class='saludo1'><input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' type='text' size='90' readonly></td><td class='saludo1'><input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text' size='15' readonly></td><td class='saludo1'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td></tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format($_POST['totalc'], 2);
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr><td></td><td class='saludo2'>Total</td><td class='saludo1'><input name='totalcf' type='text' value='$_POST[totalcf]' readonly ><input name='totalc' type='hidden' value='$_POST[totalc]'></td></tr><tr><td class='saludo1'>Son:</td><td colspan='5' ><input name='letras' type='text' value='$_POST[letras]' size='90'></td></tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
					if ($bloq >= 1) {
						//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
						//***busca el consecutivo del comprobante contable
						$consec = 0;
						$sqlr = "select max(id_recaudo) from tesosinrecaudossp";
						//echo $sqlr;
						$res = mysqli_query($linkbd, $sqlr);
						while ($r = ($res ? mysqli_fetch_row($res) : null)) {
							$consec = $r[0];
						}
						$consec += 1;
						//***cabecera comprobante
						$sqlr = "insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($consec,36,'$fechaf','" . strtoupper($_POST['concepto']) . "',0,$_POST[totalc],$_POST[totalc],0,'1')";
						mysqli_query($linkbd, $sqlr);

						$idcomp = mysqli_insert_id($linkbd);
						echo "<input type='hidden' name='ncomp' value='$idcomp'>";
						//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
						for ($x = 0; $x < count(is_array($_POST['dcoding'] ?? null) ? $_POST['dcoding'] : []); $x++) {
							//***** BUSQUEDA INGRESO ********
							$sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
							$resi = mysqli_query($linkbd, $sqlri);
							//	echo "$sqlri <br>";	    
							while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
								//**** busqueda concepto contable*****
								$sqlrc = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=" . $rowi[2] . " and tipo='C'";
								$resc = mysqli_query($linkbd, $sqlrc);
								//	echo "con: $sqlrc <br>";	      
								while ($rowc = ($resc ? mysqli_fetch_row($resc) : null)) {
									$porce = $rowi[5];
									if ($rowc[6] == 'S') {
										$valordeb = $_POST['dvalores'][$x] * ($porce / 100);
										$valorcred = 0;
									} else {
										$valorcred = $_POST['dvalores'][$x] * ($porce / 100);
										$valordeb = 0;
									}

									$sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('36 $consec','" . $rowc[4] . "','" . $_POST['tercero'] . "','" . $rowc[5] . "','Causacion " . strtoupper($_POST['dncoding'][$x]) . "',''," . $valordeb . "," . $valorcred . ",'1','" . $_POST['vigencia'] . "')";
									mysqli_query($linkbd, $sqlr);
									//echo "Conc: $sqlr <br>";
								}
							}
						}
						//************ insercion de cabecera recaudos ************

						$sqlr = "insert into tesosinrecaudossp (id_recaudo,id_comp,fecha,vigencia,tercero,valortotal,concepto,estado) values($consec,0,'$fechaf'," . $vigusu . ",'$_POST[tercero]','0','" . strtoupper($_POST['concepto']) . "','S')";
						mysqli_query($linkbd, $sqlr);
						//echo $sqlr;
						//$idrec=mysql_insert_id();
						//************** insercion de consignaciones **************
						for ($x = 0; $x < count(is_array($_POST['dcoding'] ?? null) ? $_POST['dcoding'] : []); $x++) {
							$sqlr = "insert into tesosinrecaudossp_det (id_recaudo,ingreso,valor,estado) values($consec,'" . $_POST['dcoding'][$x] . "'," . $_POST['dvalores'][$x] . ",'S')";
							if (!mysqli_query($linkbd, $sqlr)) {
								echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
								//	 $e =mysql_error($respquery);
								echo "Ocurri� el siguiente problema:<br>";
								//echo htmlentities($e['message']);
								echo "<pre>";
								///echo htmlentities($e['sqltext']);
								// printf("\n%".($e['offset']+1)."s", "^");
								echo "</pre></center></td></tr></table>";
							} else {
								echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Recaudo con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
				?>
								<script>
									document.form2.numero.value = "";
									document.form2.valor.value = 0;
								</script>
						<?php
							}
						}
						?>
						<script>
							pdf();
							//function recarga() 
							//{
							//var pagina="teso-sinrecaudossp.php";
							//location.href=pagina;
							//} 
							//setTimeout ("recarga()", 1500);
						</script>
				<?php
					} else {
						echo "<div class='inicio'><img src='imagenes\alert.png'> No Tiene los Permisos para Modificar este Documento</div>";
					}
					//****fin if bloqueo  
				}
				?>
			</form>
		</td>
	</tr>
	</table>
</body>

</html>