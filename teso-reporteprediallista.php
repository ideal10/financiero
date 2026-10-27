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
	<title>:: SPID - Tesoreria</title>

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
			document.form2.action = "pdfcobropredial.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script>
		function buscar() {
			// alert("dsdd");
			document.form2.buscav.value = '1';
			document.form2.submit();
		}
	</script>
	<script>
		function buscavigencias(objeto) {

			//document.form2.buscarvig.value='1';
			vvigencias = document.getElementsByName('dselvigencias[]');
			vtotalpred = document.getElementsByName("dpredial[]");
			vtotaliqui = document.getElementsByName("dhavaluos[]");
			vtotalbomb = document.getElementsByName("dimpuesto1[]");
			vtotalmedio = document.getElementsByName("dimpuesto2[]");
			vtotalintp = document.getElementsByName("dipredial[]");
			vtotalintb = document.getElementsByName("dinteres1[]");
			vtotalintma = document.getElementsByName("dinteres2[]");
			vtotaldes = document.getElementsByName("ddescuentos[]");
			sumar = 0;
			sumarp = 0;
			sumarb = 0;
			sumarma = 0;
			sumarint = 0;
			sumarintp = 0;
			sumarintb = 0;
			sumarintma = 0;
			sumardes = 0;
			for (x = 0; x < vvigencias.length; x++) {
				if (vvigencias.item(x).checked) {
					sumar = sumar + parseFloat(vtotaliqui.item(x).value);
					sumarp = sumarp + parseFloat(vtotalpred.item(x).value);
					sumarb = sumarb + parseFloat(vtotalbomb.item(x).value);
					sumarma = sumarma + parseFloat(vtotalmedio.item(x).value);
					sumarint = sumarint + parseFloat(vtotalintp.item(x).value) + parseFloat(vtotalintb.item(x).value) + parseFloat(vtotalintma.item(x).value);
					sumarintp = sumarintp + parseFloat(vtotalintp.item(x).value);
					sumarintb = sumarintb + parseFloat(vtotalintb.item(x).value);
					sumarintma = sumarintma + parseFloat(vtotalintma.item(x).value);
					sumardes = sumardes + parseFloat(vtotaldes.item(x).value);
				}
			}

			document.form2.totliquida.value = sumar;
			document.form2.totliquida2.value = sumar;
			document.form2.totpredial.value = sumarp;
			document.form2.totbomb.value = sumarb;
			document.form2.totamb.value = sumarma;
			document.form2.totint.value = sumarint;
			document.form2.intpredial.value = sumarintp;
			document.form2.intbomb.value = sumarintb;
			document.form2.intamb.value = sumarintma;
			document.form2.totdesc.value = sumardes;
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
	<script src="css/programas.js"></script>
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
			<button type="button" onClick="buscar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdff();" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo "archivos/" . $_SESSION['usuario'] . "reportepredial.csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-reportepredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			//$vigencia=date(Y);
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			?>
			<?php
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones


			if (!$_POST['oculto']) {
				$linkbd = conectar_bd();
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['vigencia'] = $vigusu;
				$check1 = "checked";
				$sqlr = "select *from tesotasainteres where vigencia=" . $vigusu;
				//echo $sqlr;
				$res = mysql_query($sqlr, $linkbd);
				$r = mysql_fetch_row($res);
				$tasam = [];
				$tasam[0] = $r[6];
				$tasam[1] = $r[7];
				$tasam[2] = $r[8];
				$tasam[3] = $r[9];
				$tasamoratoria[0] = 0;

				preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
				//			$fechaactual=$fecha[3]."-".$fecha[2]."-".$fecha[1];
				//$fecha[2]=round($fecha[2],0);
				//echo "<br>ve:".round($fecha[2],0);
				if ($fecha[2] <= 3) {
					$tasamoratoria[0] = $tasam[0];
				} else {
					if ($fecha[2] <= 6) {
						$tasamoratoria[0] = $tasam[1];
					} else {
						if ($fecha[2] <= 9) {
							$tasamoratoria[0] = $tasam[2];
						} else {
							$tasamoratoria[0] = $tasam[3];
						}
					}
				}
				$_POST['tasamora'] = $tasamoratoria[0];
				if ($_POST['tasamora'] == 0) {
			?>
					<script>
						alert("LA TASA DE INTERES DE MORA ES CERO (0) POR FAVOR ACTUALIZAR EL VALOR")
					</script>
			<?php
				}
				$_POST['tasa'] = 0;
				$_POST['predial'] = 0;
				$_POST['descuento'] = 0;
				//***** BUSCAR FECHAS DE INCENTIVOS
				preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
				$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$sqlr = "select *from tesodescuentoincentivo where vigencia=" . $vigusu . " and ingreso='01' and estado='S'";

				$res = mysql_query($sqlr, $linkbd);
				//echo $sqlr;
				while ($r = mysql_fetch_row($res)) {

					if ($r[7] <= $fechaactual && $fechaactual <= $r[8]) {
						$fdescuento = $r[2];
						$_POST['descuento'] = $r[2];
					}
					if ($fechaactual > $r[9] && $fechaactual <= $r[10]) {
						$fdescuento = $r[2];
						$_POST['descuento'] = $r[3];
					}
					if ($fechaactual > $r[11] && $fechaactual <= $r[12]) {
						$fdescuento = $r[2];
						$_POST['descuento'] = $r[4];
					}
				}
				//*************cuenta caja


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
				$linkbd = conectar_bd();
				?>
				<input type="hidden" value="<?php echo $_POST['buscav'] ?>" name="buscav">
		</td>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="11">Reporte de Estado Predial</td>
				<td width="72" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="128" class="saludo1">C&oacute;digo Catastral:</td>
				<td>
					<input id="codcat" type="text" name="codcat" onKeyUp="return tabular(event,this)" onBlur="buscar(event)" value="<?php echo $_POST['codcat'] ?>" style="width:80%;"> <a href="#" onClick="mypop=window.open('catastral-ventana4.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
					<input type="hidden" name="chacuerdo" value="1"><input type="hidden" value="1" name="oculto">
				</td>

				<td width="128" class="saludo1">Anio:</td>
				<td><input type="text" name="anio" id='anio' value=""></td>

				<td><input type="button" name="buscarb" id="buscarb" value="   Buscar   " onClick="buscar()"><input name="predial" value="<?php echo $_POST['predial'] ?>" type="hidden" readonly></td>
			</tr>
			<?php
			if ($_POST['tipov'] == 'N') {
				echo "<td class='saludo1'>
						Deuda superior a: 
					</td>
					<td>
						<input type='text' name='dsuperior' id='dsuperior' value='$_POST[dsuperior]'>
					</td>";
			}
			if ($_POST['bt'] == '1') {
				$nresul = buscatercero($_POST['tercero']);
				if ($nresul != '') {
					$_POST['ntercero'] = $nresul;
			?>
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
			?>
		</table>
		<div class="subpantallac" style='height: 75%;'>
			<table class="inicio">
				<tr>
					<td colspan="15" class="titulos">Periodos a Liquidar </td>
				</tr>
				<tr>
					<td class="titulos2">Vigencia</td>
					<td class="titulos2">Tercero</td>
					<td class="titulos2">C&oacute;digo Catastral</td>
					<td class="titulos2">Avaluo</td>
					<td class="titulos2">Predial</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Sobretasa Bombe</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Sobretasa Amb</td>
					<td class="titulos2">Intereses</td>
					<td class="titulos2">Descuentos</td>
					<td class="titulos2">Valor Total</td>
					<td class="titulos2">D&iacute;as Mora</td>
					<td class="titulos2">PAGO</td>
					<input type='hidden' name='buscarvig' id='buscarvig'></td>
					<td width="3%" type='hidden' class="titulos2">Sel
				</tr>
				<?php
				$contador = 0;
				preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
				$fechaactual = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

				$sq = "select interespredial from tesoparametros ";
				$result = mysql_query($sq, $linkbd);
				$rw = mysql_fetch_row($result);
				$interespredial = $rw[0];
				if ($_POST['buscav'] == '1') {
					$_POST['totliquida2'] = 0;
					if ($_POST['codcat'] != "") {
						$criterio = " and cedulacatastral='$_POST[codcat]'";
					}
					if ($_POST['tercero'] != "") {
						$criterio2 = " and documento='$_POST[tercero]'";
					}
					if ($_POST['tipov'] != "") {
						$criterio3 = " and tesoprediosavaluos.pago='$_POST[tipov]'";
					}
					$_POST['dcuentas'] = [];
					$_POST['dncuentas'] = [];
					$_POST['dtcuentas'] = [];
					$_POST['dvalores'] = [];
					$linkbd = conectar_bd();
					$sqlr = "SELECT * FROM `tesoparametros` ";
					// echo "s:$sqlr";
					$res = mysql_query($sqlr, $linkbd);
					$row = mysql_fetch_row($res);
					$presc = $row[2];
					$namearch = "archivos/" . $_SESSION['usuario'] . "reportepredial.csv";
					$Descriptor1 = fopen($namearch, "w+");

					fputs($Descriptor1, "VIGENCIA;TERCERO;NOMBRE TERCERO;COD CATASTRAL;DIRECCION;AVALUO;PREDIAL;INTERESES;SOBRETASA BOMBERIL;INTERESES;SOBRETASA AMBIENTAL;INTERESES;VALOR TOTAL;PAGO\r\n");

					$sqlr = "select *from tesopredios where estado<>'' " . $criterio2 . " " . $criterio . "  order by cedulacatastral";
					//echo "$sqlr";

					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$resto = mysql_query($sqlr, $linkbd);
					while ($rowto = mysql_fetch_row($resto)) {
						$diasd = 0;
						$_POST['codcat'] = $rowto[0];
						$sqlr = "select *from tesopredios where cedulacatastral=" . $_POST['codcat'] . " order by cedulacatastral";
						//echo "s2:$sqlr";
						$res = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($res)) {
							//$_POST[vigencia]=$row[0];
							$_POST['catastral'] = $row[0];
							$_POST['ntercero'] = $row[6];
							$_POST['tercero'] = $row[5];
							$_POST['direccion'] = $row[7];
							$_POST['ha'] = $row[8];
							$_POST['mt2'] = $row[9];
							$_POST['areac'] = $row[10];
							$_POST['avaluo'] = number_format($row[11], 2);
							$_POST['avaluo2'] = number_format($row[11], 2);
							$_POST['vavaluo'] = $row[11];
							$_POST['tipop'] = $row[14];
							if ($_POST['tipop'] == 'urbano') {
								$_POST['estrato'] = $row[15];
								$tipopp = $row[15];
							} else {
								$_POST['rangos'] = $row[15];
								$tipopp = $row[15];
							}
							// $_POST[dcuentas][]=$_POST[estrato];		
							$_POST['dtcuentas'][] = $row[1];
							$_POST['dvalores'][] = $row[5];
							$_POST['buscav'] = "";
							$sqlr2 = "select *from tesotarifaspredial where vigencia='" . $vigusu . "' and tipo='$_POST[tipop]' and estratos=$tipopp";
							//echo $sqlr2;
							$res2 = mysql_query($sqlr2, $linkbd);
							while ($row2 = mysql_fetch_row($res2)) {
								$_POST['tasa'] = $row2[5];
								$_POST['predial'] = ($row2[5] / 1000) * $_POST['vavaluo'];
								$_POST['predial'] = number_format($_POST['predial'], 2);
							}
						}
						// echo "dc:".$_POST[dcuentas];

						//$tasaintdiaria=(pow((1+$_POST[tasamora]/100),(1/365))-1); Compuesta
						$tasaintdiaria = ($_POST['tasamora'] / 100);
						$cuentavigencias = 0;
						$tdescuentos = 0;
						$sqlr = "Select *from tesoprediosavaluos,tesopredios where tesoprediosavaluos.codigocatastral=$_POST[catastral] and   tesoprediosavaluos.estado='S'  and tesoprediosavaluos.codigocatastral=tesopredios.cedulacatastral and tesoprediosavaluos.vigencia>='" . ($vigusu - $presc) . "' " . $criterio3 . " order by tesoprediosavaluos.vigencia ASC";

						//-----echo $sqlr;
						$res = mysql_query($sqlr, $linkbd);
						$cuentavigencias = mysql_num_rows($res);
						$cv = 0;


						while ($r = mysql_fetch_row($res)) {
							$pagosnp = $r[3];
							$sqlr2 = "select *from tesotarifaspredial where vigencia='" . $vigusu . "' and tipo='$r[21]' and estratos=$r[22]";
							//echo $sqlr2;
							$res2 = mysql_query($sqlr2, $linkbd);
							$row2 = mysql_fetch_row($res2);
							$base = $r[2];
							$valorperiodo = $base * ($row2[5] / 1000);
							$tasav = $row2[5];
							$predial = $base * ($row2[5] / 1000);
							$valoringresos = 0;
							$sidescuentos = 0;
							//****buscar en el concepto del ingreso *******
							$intereses = [];
							$valoringreso = [];
							$in = 0;
							if ($cuentavigencias > 1) {
								if ($vigusu == $r[0] && $_POST['descuento'] > 0) {
									$diasd = 0;
									$totalintereses = 0;
									$sidescuentos = 0;
								} elseif ($interespredial == 'inicioanio') //Si se cuentan los dias desde el principio del año 
								{
									//$fechaini=mktime(0,0,0,$ulfedes[1],$ulfedes[2],$r[0]);
									//echo "aqui";
									$fechaini = mktime(0, 0, 0, 1, 1, $r[0]);
									$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
									$difecha = $fechafin - $fechaini;
									$diasd = $difecha / (24 * 60 * 60);
									$diasd = floor($diasd);
									$totalintereses = 0;
								} else //Si se cuentan los dias desde el principio del año 
								{
									//echo "hola";
									$fechaini = mktime(0, 0, 0, $ulfedes[1], $ulfedes[2], $r[0]);
									$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
									$difecha = $fechafin - $fechaini;
									$diasd = $difecha / (24 * 60 * 60);
									$diasd = floor($diasd);
									$totalintereses = 0;
								}
							} else { //********* si solo debe la actual vigencia
								$diasd = 0;
								$totalintereses = 0;
								$tdescuentos = 0;
								$sidescuentos = 1;
								// echo "Aqui";
								if ($vigusu == $r[0] && $_POST['descuento'] > 0) {
									$pdescuento = $_POST['descuento'] / 100;
									$tdescuentos += ceil(($valorperiodo) * $pdescuento);
								} elseif ($interespredial == 'inicioanio') //Si se cuentan los dias desde el principio del año 
								{
									//$fechaini=mktime(0,0,0,$ulfedes[1],$ulfedes[2],$r[0]);
									//echo "aqui";
									$fechaini = mktime(0, 0, 0, 1, 1, $r[0]);
									$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
									$difecha = $fechafin - $fechaini;
									$diasd = $difecha / (24 * 60 * 60);
									$diasd = floor($diasd);
									$totalintereses = 0;
								} else //Si se cuentan los dias desde el principio del año 
								{
									//echo "hola";
									$fechaini = mktime(0, 0, 0, $ulfedes[1], $ulfedes[2], $r[0]);
									$fechafin = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
									$difecha = $fechafin - $fechaini;
									$diasd = $difecha / (24 * 60 * 60);
									$diasd = floor($diasd);
									$totalintereses = 0;
								}
							}

							$sqlr2 = "select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and vigencia=$vigusu order by concepto";
							//echo $sqlr2;
							$res3 = mysql_query($sqlr2, $linkbd);
							while ($r3 = mysql_fetch_row($res3)) {
								if ($r3[5] > 0 && $r3[5] < 100) {

									if ($r3[2] == '03') {
										//								 echo $tasaintdiaria."-";
										$valoringreso[0] = ceil($valorperiodo * ($r3[5] / 100));
										$valoringresos += ceil($valorperiodo * ($r3[5] / 100));
										//$intereses[0]=ceil($valoringreso[0]*(pow(1+$tasaintdiaria,$diasd)-1));  Compuesta
										$intereses[0] = round(($valoringreso[0] * $diasd * $tasaintdiaria) / 365, 0);
										$totalintereses += $intereses[0];
									}
									if ($r3[2] == '02') {
										$valoringreso[1] = ceil($valorperiodo * ($r3[5] / 100));
										$valoringresos += ceil($valorperiodo * ($r3[5] / 100));
										//$intereses[1]=ceil($valoringreso[1]*(pow(1+$tasaintdiaria,$diasd)-1)); Compuesta
										$intereses[1] = round(($valoringreso[1] * $diasd * $tasaintdiaria) / 365, 0);
										$totalintereses += $intereses[1];
									}
									if ($sidescuentos == 1 && '03' == $r3[2]) {
										$tdescuentos += ceil($valoringreso[0] * $pdescuento);
									}
									//echo $totalintereses."-";				
								}
							}
							$valorperiodo += $valoringresos;
							//$ipredial=ceil($predial*(pow(1+$tasaintdiaria,$diasd)-1));
							$ipredial = round(($predial * $tasaintdiaria * $diasd) / 365, 0);
							$totalpredial = ceil($valorperiodo + $totalintereses + $ipredial);
							$totalpagar = ceil($totalpredial - ceil($tdescuentos));
							$ch = esta_en_array($_POST['dselvigencias'], $r[0]);
							$chk = "checked";
							if ($ch == 1) {
								$chk = "checked";
							}
							//*************	



							if ($_POST['dsuperior'] != '') {
								$deudasuperior = $_POST['dsuperior'];
							} else {
								$deudasuperior = 0;
							}

							if (intval($totalpagar) > $deudasuperior) {


								if ($r[0] == $_POST['anio'] || $_POST['anio'] == '') {
									echo "<tr class='$iter'>
						<td class=''>
							$r[0]
							<input name='dvigencias[]' value='" . $r[0] . "' type='hidden' size='4' readonly>
						</td>
						<td class=''>$_POST[tercero] <br> $_POST[ntercero]
							<input name='dterceros[]' value='" . $_POST['tercero'] . "' type='hidden' size='10' readonly>
							<input name='dnterceros[]' value='" . $_POST['ntercero'] . "' type='hidden' size='10' readonly>
						</td>
						<td class=''>$r[1]
							<input name='dcodcatas[]' value='" . $r[1] . "' type='hidden' size='16' readonly>

							<input name='dtasavig[]' value='" . $tasav . "' type='hidden' >
						</td>
						<td class=''>$base
							<input name='dvaloravaluo[]' value='" . $base . "' type='hidden' size='8' readonly >
						</td>
						<td class=''>$predial
							<input name='dpredial[]' value='" . $predial . "' type='hidden' size='12' readonly>
						</td>
						<td class=''>$ipredial
							<input name='dipredial[]' value='" . $ipredial . "' type='hidden' size='7' readonly>
						</td>
						<td class=''>$valoringreso[0]
							<input name='dimpuesto1[]' value='" . $valoringreso[0] . "' type='hidden'  size='12' readonly>
						</td>
						<td class=''>$intereses[0]
							<input name='dinteres1[]' value='" . $intereses[0] . "' type='hidden' size='7' readonly>
						</td>
						<td class=''>$valoringreso[1]
							<input name='dimpuesto2[]' value='" . $valoringreso[1] . "' type='hidden'  size='12' readonly>
						</td>
						<td class=''>$intereses[1]
							<input name='dinteres2[]' value='" . $intereses[1] . "' type='hidden' size='7' readonly>
						</td>
						<td class=''>$tdescuentos
							<input type='hidden' name='ddescuentos[]' value='$tdescuentos' size='6' readonly>
						</td>
						<td class=''>$totalpagar
							<input name='davaluos[]' value='" . number_format($totalpagar, 2) . "' type='hidden' size='10' readonly>
							<input name='dhavaluos[]' value='" . $totalpagar . "' type='hidden' >
						</td>
						<td class=''>$diasd
							<input type='hidden' name='dias[]' value='$diasd' size='4' readonly>
						</td>
						<td class=''>$pagosnp
							<input type='hidden' name='pagos[]' value='$pagosnp' size='4' readonly> 
						</td>
						<td class='' type='hidden'>
							$contador
						</td>
					</tr>";

									$contador++;
									$aux = $iter;
									$iter = $iter2;
									$iter2 = $aux;
								}
								$_POST['totalc'] = $_POST['totalc'] + $_POST['davaluos'][$x];
								$_POST['totliquida2'] = $_POST['totliquida2'] + $totalpagar;
								$_POST['totalcf'] = number_format($_POST['totalc'], 2, ".", ",");
								fputs($Descriptor1, $r[0] . ";" . $_POST['tercero'] . ";" . $_POST['ntercero'] . ";Cod: " . $r[1] . ";" . $_POST['direccion'] . ";" . $base . ";" . $predial . ";" . $ipredial . ";" . $valoringreso[0] . ";" . $intereses[0] . ";" . $valoringreso[1] . ";" . $intereses[1] . ";" . $totalpagar . ";" . $pagosnp . "\r\n");
								//$ageliqui=$ageliqui." ".$_POST[dselvigencias][$x];
							}
						}
					}
					$resultado = convertir($_POST['totliquida']);
					//			$_POST[totliquida2]=array_sum($_POST[dhavaluos]);
					$_POST['letras'] = $resultado . " PESOS M/CTE";
					fclose($Descriptor1);
					$_POST['buscav'] = '';
				}

				?>
				<script>
					//   buscavigencias(0);
				</script>
			</table>
		</div>

		</form>
		</td>
	</tr>
	</table>
</body>

</html>