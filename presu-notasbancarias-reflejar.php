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
	</script>
	<script>
		function pdf() {
			document.form2.action = "teso-pdfnotasbancarias.php";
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
				document.form2.action = "presu-notasbancarias-reflejar.php";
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
				document.form2.action = "presu-notasbancarias-reflejar.php";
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
			document.form2.action = "presu-notasbancarias-reflejar.php";
			document.form2.submit();
		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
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
			<button type="button" onclick="location.href='presu-buscanotasbancarias-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			$linkbd = conectar_bd();
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			?>
			<form name="form2" method="post" action="">
				<?php
				if ($_GET['idr'] != "") {
					echo "<script>document.getElementById('codrec').value=$_GET[idr];</script>";
				}
				if (!$_POST['oculto']) {
					$sqlr = "select MAX(tesonotasbancarias_cab.id_comp) from tesonotasbancarias_cab ";
					$res = mysql_query($sqlr, $linkbd);
					$r = mysql_fetch_row($res);
					$_POST['maximo'] = $r[0];

					if ($_POST['codrec'] != "" || $_GET['idr'] != "") {
						if ($_POST['codrec'] != "") {
							$sqlr = "select * from tesonotasbancarias_cab where id_comp='$_POST[codrec]'";
							$res = mysql_query($sqlr, $linkbd);
							$r = mysql_fetch_row($res);
							$_POST['ncomp'] = $r[1];
							$_POST['idcomp'] = $r[1];
						} else {
							$sqlr = "select * from tesonotasbancarias_cab where id_comp='$_GET[idr]'";
							$res = mysql_query($sqlr, $linkbd);
							$r = mysql_fetch_row($res);
							$_POST['ncomp'] = $r[1];
							$_POST['idcomp'] = $r[1];
						}
					} else {
						$sqlr = "select MAX(tesonotasbancarias_cab.id_comp) from tesonotasbancarias_cab ";
						$res = mysql_query($sqlr, $linkbd);
						$r = mysql_fetch_row($res);
						$_POST['ncomp'] = $r[0];
						$_POST['idcomp'] = $r[0];
					}
				}
				$_POST['dccs'] = [];
				$_POST['ddocban'] = [];
				$_POST['dbancos'] = [];
				$_POST['dnbancos'] = [];
				$_POST['dgbancarios'] = [];
				$_POST['dngbancarios'] = [];
				$_POST['dcbs'] = [];
				$_POST['dcts'] = [];
				$_POST['dvalores'] = [];
				$_POST['drps'] = [];
				$_POST['drubros'] = [];
				$sqlr = "select *from tesonotasbancarias_cab left join tesonotasbancarias_det on  tesonotasbancarias_cab.id_comp=tesonotasbancarias_det.id_notabancab where tesonotasbancarias_cab.id_comp=$_POST[idcomp]";
				$cont = 0;
				$resp = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($resp)) {
					$_POST['idcomp'] = $row[1];
					$_POST['concepto'] = $row[5];
					$_POST['estadoc'] = $row[4];
					$_POST['fecha'] = $row[2];
					preg_match("#([0-9]{2,4})\\-([0-9]{1,2})\\-([0-9]{1,2})#m", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
					$_POST['fecha'] = $fechaf;
					$_POST['dccs'][] = $row[11];
					$_POST['ddocban'][] = $row[10];
					$_POST['dcts'][] = $row[13];
					$ctaconban = buscabancocn($row[12], $row[13]);
					$_POST['dbancos'][] = $ctaconban;
					$_POST['dgbancarios'][] = $row[14];
					$_POST['dngbancarios'][] = $row[14] . " - " . buscagastoban($row[14]);
					$_POST['dnbancos'][] = buscatercero($row[13]);
					$_POST['dcbs'][] = $row[12];
					$_POST['dvalores'][] = $row[15];
					$_POST['cuenta'] = $row[11];
					$_POST['ncuenta'] = buscacuentapres($row[11], 2);
					$_POST['vigencia'] = $row[3];
					$_POST['drps'][] = $row[19];
					$_POST['drubros'][] = $row[20];
					$cont = $cont + 1;
				}
				$sqlr = "select *from tesonotasbancarias_cab where tesonotasbancarias_cab.id_comp=$_POST[idcomp]";
				$_POST['ids'] = $_GET['is'];
				//echo $sqlr;
				$cont = 0;
				$resp = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($resp)) {
					$_POST['idcomp'] = $row[1];
					$_POST['concepto'] = $row[5];
					$_POST['fecha'] = $row[2];
					preg_match("#([0-9]{2,4})\\-([0-9]{1,2})\\-([0-9]{1,2})#m", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
					$_POST['vigencia'] = $row[3];
					$_POST['fecha'] = $fechaf;
				}
				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="10"> Editar Nota Bancaria </td>
						<td style="width:7%" class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:2.5cm" class="saludo1">Numero Comp:</td>
						<td style="width:10%">
							<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input name="idcomp" type="text" size="5" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this)" onBlur="validar2()">
							<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
							<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
							<input type="hidden" value="a" name="atras">
							<input type="hidden" value="s" name="siguiente">
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
							<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
						</td>
						<td style="width:2.5cm" class="saludo1">Fecha:</td>
						<td style="width:6%">
							<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)" style="width:100%" readonly>
						</td>
						<td style="width:2.5cm" class="saludo1">Concepto Nota:</td>
						<td style="width:30%">
							<input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
						</td>
						<td style="width:2.5cm" class="saludo1">Vigencia:</td>
						<td style="width:6%">
							<input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" style="width:100%" readonly>
						</td>
						<td style="width:2.5cm" class="saludo1">Estado:</td>
						<td style="6%">
							<input name="estadoc" type="text" id="estadoc" value="<?php echo $_POST['estadoc'] ?>" style="width:100%" readonly>
						</td>
						<td style="width:7%"></td>
					</tr>
				</table>
				<div class="subpantalla">
					<table class="inicio">
						<tr>
							<td colspan="9" class="titulos">Detalle Gastos Bancarios</td>
						</tr>
						<tr>
							<td class="titulos2">CC</td>
							<td class="titulos2">Doc Bancario</td>
							<td class="titulos2">Cuenta Bancaria</td>
							<td class="titulos2">Banco</td>
							<td class="titulos2">Gasto Bancario</td>
							<td class="titulos2">Valor
								<input type='hidden' name='elimina' id='elimina'>
								<input type="hidden" id="comp" name="comp" value="<?php echo $_POST['comp'] ?>">
								<input name="oculto" type="hidden" id="oculto" value="1">
							</td>
						</tr>
						<?php
						if ($_POST['elimina'] != '') {
							//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
							$posi = $_POST['elimina'];
							unset($_POST['dccs'][$posi]);
							unset($_POST['ddocban'][$posi]);
							unset($_POST['dbancos'][$posi]);
							unset($_POST['dnbancos'][$posi]);
							unset($_POST['dgbancarios'][$posi]);
							unset($_POST['dngbancarios'][$posi]);
							unset($_POST['dcbs'][$posi]);
							unset($_POST['dcts'][$posi]);
							unset($_POST['dvalores'][$posi]);
							$_POST['dccs'] = array_values($_POST['dccs']);
							$_POST['ddocban'] = array_values($_POST['ddocban']);
							$_POST['dbancos'] = array_values($_POST['dbancos']);
							$_POST['dnbancos'] = array_values($_POST['dnbancos']);
							$_POST['dgbancarios'] = array_values($_POST['dgbancarios']);
							$_POST['dngbancarios'] = array_values($_POST['dngbancarios']);
							$_POST['dcbs'] = array_values($_POST['dcbs']);
							$_POST['dcts'] = array_values($_POST['dcts']);
							$_POST['dvalores'] = array_values($_POST['dvalores']);
						}
						if ($_POST['agregadet'] == '1') {
							$_POST['dccs'][] = $_POST['cc'];
							$_POST['ddocban'][] = $_POST['numero'];
							$_POST['dbancos'][] = $_POST['banco'];
							$_POST['dnbancos'][] = $_POST['nbanco'];
							$_POST['dgbancarios'][] = $_POST['gastobancario'];
							$_POST['dngbancarios'][] = $_POST['ngastobancario'];
							$_POST['dcbs'][] = $_POST['cb'];
							$_POST['dcts'][] = $_POST['ct'];
							$_POST['dvalores'][] = $_POST['valor'];
							$_POST['agregadet'] = 0;
						?>
							<script>
								//document.form2.cuenta.focus();	
								document.form2.banco.value = "";
								document.form2.nbanco.value = "";
								document.form2.cb.value = "";
								document.form2.valor.value = "";
								document.form2.numero.value = "";
								document.form2.numero.select();
								document.form2.numero.focus();
							</script>
						<?php
						}
						$_POST['totalc'] = 0;
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						for ($x = 0; $x < count($_POST['dbancos']); $x++) {
							echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#40b3ff';\" 		onMouseOut=\"this.style.backgroundColor=anterior\">
						<td align='center'>
							<input name='dccs[]' value='" . $_POST['dccs'][$x] . "' type='hidden'>" . $_POST['dccs'][$x] . "
						</td>
						<td>
							<input name='ddocban[]' value='" . $_POST['ddocban'][$x] . "' type='hidden'>" . $_POST['ddocban'][$x] . "
						</td>
						<td>
							<input name='dcts[]' value='" . $_POST['dcts'][$x] . "' type='hidden' >
							<input name='dbancos[]' value='" . $_POST['dbancos'][$x] . "' type='hidden' >
							<input name='dcbs[]' value='" . $_POST['dcbs'][$x] . "' type='hidden'>" . $_POST['dcbs'][$x] . "
						</td>
						<td>
							<input name='dnbancos[]' value='" . $_POST['dnbancos'][$x] . "' type='hidden'>" . $_POST['dnbancos'][$x] . "
						</td>
						<td>
							<input name='dngbancarios[]' value='" . $_POST['dngbancarios'][$x] . "' type='hidden'>
							<input name='dgbancarios[]' value='" . $_POST['dgbancarios'][$x] . "' type='hidden'>" . $_POST['dngbancarios'][$x] . "
						</td>
						<td align='right'>
							<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='hidden'>" . number_format($_POST['dvalores'][$x], 2, ',', '.') . "
						</td>
						<td>
							<input name='dnbancos[]' value='" . $_POST['drps'][$x] . "' type='hidden'>" . $_POST['drps'][$x] . "
						</td>
						<td>
							<input name='dnbancos[]' value='" . $_POST['drubros'][$x] . "' type='hidden'>" . $_POST['drubros'][$x] . "
						</td>
					</tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format($_POST['totalc'], 2, ".", ",");
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr class='titulos2'>
					<td colspan='4'></td>
					<td align='right'>Total</td>
					<td align='right'>
						<input name='totalcf' type='hidden' value='$_POST[totalcf]'>
						<input name='totalc' type='hidden' value='$_POST[totalc]'>" . number_format($_POST['totalc'], 2, ',', '.') . "
					</td>
					<td></td><td></td>
				</tr>
				<tr class='titulos2'>
					<td>Son:</td>
					<td colspan='7'>
						<input name='letras' type='hidden' value='$_POST[letras]'>" . $_POST['letras'] . "
					</td>
				</tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					$linkbd = conectar_bd();
					$p1 = substr($_POST['fecha'], 0, 2);
					$p2 = substr($_POST['fecha'], 3, 2);
					$p3 = substr($_POST['fecha'], 6, 4);
					$fechaf = $p3 . "-" . $p2 . "-" . $p1;
					$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
					if ($bloq >= 1) {
						//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
						//$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						//*********************CREACION DEL COMPROBANTE CONTABLE ***************************	
						//***busca el consecutivo del comprobante contable
						$consec = 0;
						//***cabecera comprobante
						//echo "es ".$_POST[estadoc];
						if ($_POST['estadoc'] == 'S')
							$esta = 1;
						else
							$esta = 0;
						$consec = $_POST['idcomp'];
						$nrev = 0;
						$sql = "SELECT tesonotasbancarias_cab.tipo_mov from tesonotasbancarias_cab  where tesonotasbancarias_cab.id_comp=$_POST[idcomp]";
						$res = mysql_query($sql, $linkbd);
						while ($row = mysql_fetch_row($res)) {
							$nrev += 1;
						}
						$sqlr = "delete from pptocomprobante_cab where tipo_comp=20 and numerotipo=$_POST[idcomp] ";
						mysql_query($sqlr, $linkbd);
						//echo $sqlr;
						$sqlr = "insert into  pptocomprobante_cab (numerotipo,tipo_comp,fecha,concepto,vigencia,total_debito,total_credito,diferencia,estado) values($consec,20,'$fechaf','NOTAS BANCARIAS',$_POST[vigencia],0,0,0,'$esta')";
						if (mysql_query($sqlr, $linkbd)) {
							//echo $sqlr;

							//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
							$sqlr = "delete from pptocomprobante_det where tipo_comp=20 and numerotipo=$_POST[idcomp] ";
							mysql_query($sqlr, $linkbd);
							$sqlr = "delete from pptonotasbanppto where idrecibo=$consec";
							mysql_query($sqlr, $linkbd);

							//	echo "$sqlr <br>";

							for ($x = 0; $x < count($_POST['dccs']); $x++) {
								//** Busca  Gastos Bancarios ****
								$sqlr = "select tesogastosbancarios_det.*,tesogastosbancarios.tipo from tesogastosbancarios_det,tesogastosbancarios where tesogastosbancarios_det.tipoconce='GB' and tesogastosbancarios_det.modulo='4' and tesogastosbancarios_det.codigo='" . $_POST['dgbancarios'][$x] . "' and tesogastosbancarios_det.estado='S' and tesogastosbancarios_det.vigencia='$vigusu' and tesogastosbancarios_det.codigo=tesogastosbancarios.codigo";
								//echo "$sqlr";
								$res = mysql_query($sqlr, $linkbd);
								while ($r = mysql_fetch_row($res)) {
									//******Busca el concepto contable de los gastos bancarios
									//*****SI ES DE GASTO *****
									if ($r[9] == 'G') {
										//**** NOTA  BANCARIA DETALLE CONTABLE*****
										if ($r[5] != '') {
											if ($nrev < 2) {
												$sqlr = "insert into pptonotasbanppto  (cuenta,idrecibo,valor,vigencia,rp) values ('" . $_POST['drubros'][$x] . "',$consec," . $_POST['dvalores'][$x] . ",'" . $_POST['vigencia'] . "','" . $_POST['drps'][$x] . "')";
												mysql_query($sqlr, $linkbd);
												$sqlr = "insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo,tipomovimiento,uniejecutora,doc_receptor,fecha) values('" . $r[5] . "','" . $_POST['dcts'][$x] . "','NOTAS BANCARIAS'," . $_POST['dvalores'][$x] . ",0,$esta,'$_POST[vigencia]',20,'$consec',1,'','','$fechaf')";
												mysql_query($sqlr, $linkbd);
											} else {
												$sqlr = "insert into pptonotasbanppto  (cuenta,idrecibo,valor,vigencia,rp) values ('" . $_POST['drubros'][$x] . "',$consec,0,'" . $_POST['vigencia'] . "','" . $_POST['drps'][$x] . "')";
												mysql_query($sqlr, $linkbd);
											}
										}
									} //*****FIN GASTO
									//*****SI ES DE INGRESO *****
									if ($r[9] == 'I') {
										//**** NOTA  BANCARIA DETALLE CONTABLE*****
										if ($r[5] != '') {
											if ($nrev < 2) {
												$sqlr = "insert into pptonotasbanppto  (cuenta,idrecibo,valor,vigencia,rp, fuente) values ('$r[5]',$consec," . $_POST['dvalores'][$x] . ",'" . $_POST['vigencia'] . "','" . $_POST['drps'][$x] . "', '$r[8]')";
												mysql_query($sqlr, $linkbd);
											} else {
												$sqlr = "insert into pptonotasbanppto  (cuenta,idrecibo,valor,vigencia,rp, fuente) values ('$r[5]',$consec,0,'" . $_POST['vigencia'] . "','" . $_POST['drps'][$x] . "', '$r[8]')";
												mysql_query($sqlr, $linkbd);
											}
										}
									} //*****FIN INGRESO	  
								}
							}
							echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado la Nota con Exito <img src='imagenes/confirm.png'><script></script></center></td></tr></table>";
						} else {
							echo "<table class='inicio'><tr><td class='saludo1'><center>No Se ha almacenado la Nota con Exito <img src='imagenes/alert.png'><script></script></center></td></tr></table>";
						}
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