<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: SPID - Contabilidad</title>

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
		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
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
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.fecha.value != '') {
				// if (confirm("Esta Seguro de Guardar"))
				// {
				// document.form2.oculto.value=2;
				// document.form2.submit();
				// }
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				// alert('Faltan datos para completar el registro');
				// document.form2.fecha.focus();
				// document.form2.fecha.select();
				// }
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}
	</script>
	<script>
		function pdf() {
			document.form2.action = "teso-pdfrecaudos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script language="JavaScript1.2">
		function adelante() {
			//   alert("Balance Descuadrado");
			//document.form2.oculto.value=2;
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "cont-entradacompra-reflejar-kardex.php";
				document.form2.submit();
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
				document.form2.action = "cont-entradacompra-reflejar-kardex.php";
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
			document.form2.action = "cont-entradacompra-reflejar-kardex.php";
			document.form2.submit();
		}
	</script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-buscasinrecaudos-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-reflejardocs.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			//$vigencia=$vigusu;

			$linkbd = conectar_bd();
			$sqlr = "select * from admbloqueoanio";
			$res = mysql_query($sqlr, $linkbd);
			$_POST['anio'] = [];
			$_POST['bloqueo'] = [];
			while ($row = mysql_fetch_row($res)) {
				$_POST['anio'][] = $row[0];
				$_POST['bloqueo'][] = $row[1];
			}
			?>
			<?php
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if ($_GET['consecutivo'] != "") {
				echo "<script>document.getElementById('codrec').value=$_GET[consecutivo];</script>";
			}
			if (!$_POST['oculto']) {
				$check1 = "checked";
				$fec = date("d/m/Y");
				$link = conectar_bd();
				$sqlr = "select * from almginventario where tipomov='1' and tiporeg='06' ORDER BY consec DESC";
				$res = mysql_query($sqlr, $link);
				$r = mysql_fetch_row($res);
				$_POST['maximo'] = $r[0];

				if ($_POST['codrec'] != "" || $_GET['consecutivo'] != "") {
					if ($_POST['codrec'] != "") {
						$sqlr = "select * from almginventario WHERE  tipomov='1' and tiporeg='06' and consec='$_POST[codrec]'";
					} else {
						$sqlr = "select * from almginventario WHERE  tipomov='1' and tiporeg='06' and consec='$_GET[consecutivo]'";
					}
				} else {
					$sqlr = "select * from almginventario where tipomov='1' and tiporeg='06' ORDER BY consec DESC";
				}
				$res = mysql_query($sqlr, $linkbd);
				$r = mysql_fetch_row($res);
				$_POST['ncomp'] = $r[9];
				$_POST['idcomp'] = $r[9];
				$check1 = "checked";
				$fec = date("d/m/Y");
			}

			$sqlr = "select * from almginventario where  tipomov='1' and tiporeg='06' and consec=" . $_POST['idcomp'];
			$res = mysql_query($sqlr, $linkbd);
			$consec = 0;
			while ($r = mysql_fetch_row($res)) {
				$_POST['fecha'] = $r[1];
				$_POST['compcont'] = $r[9];
				$consec = $r[9];
				$_POST['ncomp'] = $r[9];
				$_POST['rp'] = $r[6];
				$_POST['cc'] = $r[13];
			}
			//	$_POST[idcomp]=$consec;	
			preg_match("#([0-9]{2,4})\\-([0-9]{1,2})\\-([0-9]{1,2})#m", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
			$_POST['fecha'] = $fechaf;
			$_POST['vigencia'] = $fecha[1];
			$linkbd = conectar_bd();
			$linkbd = conectar_bd();
			$sqlr = "select *from almginventario where tipomov='1' and tiporeg='06' and almginventario.consec=$_POST[idcomp] ";
			$_POST['encontro'] = "";
			$res = mysql_query($sqlr, $linkbd);
			while ($row = mysql_fetch_row($res)) {
				$_POST['concepto'] = $row[8];
				$_POST['valorecaudo'] = $row[5];
				$_POST['valortotal'] = $row[5];
				$_POST['tercero'] = $row[6];
				$_POST['ntercero'] = buscatercero($row[6]);
				$_POST['fecha'] = $row[1];
				preg_match("#([0-9]{2,4})\\-([0-9]{1,2})\\-([0-9]{1,2})#m", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
				$_POST['fecha'] = $fechaf;
				$_POST['vigencia'] = $fecha[1];
				$_POST['valor'] = 0;
				$_POST['encontro'] = 1;
				$_POST['numerocomp'] = $row[8];
				if ($row[7] == 'S')
					$_POST['estadoc'] = 'ACTIVO';
				if ($row[7] == 'P')
					$_POST['estadoc'] = 'PAGO';
				if ($row[7] == 'N')
					$_POST['estadoc'] = 'ANULADO';
			}
			?>
			<div id="bgventanamodalm" class="bgventanamodalm">
				<div id="ventanamodalm" class="ventanamodalm">
					<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
					</IFRAME>
				</div>
			</div>
			<form name="form2" method="post" action="">
				<input type="hidden" name="anio[]" id="anio[]" value="<?php echo $_POST['anio'] ?>">
				<input type="hidden" name="anioact" id="anioact" value="<?php echo $_POST['anioact'] ?>">
				<input type="hidden" name="bloqueo[]" id="bloqueo[]" value="<?php echo $_POST['bloqueo'] ?>">
				<input type="hidden" name="cc" id="cc" value="<?php echo $_POST['cc'] ?>">
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="10">Interfaz Otras entradas por compra - kardex</td>
						<td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:2.5cm" class="saludo1">Consecutivo: </td>
						<td style="width:10%">
							<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input name="idcomp" type="text" style="width:50%" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " onBlur="validar2()">
							<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
							<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
							<input type="hidden" value="a" name="atras"><input type="hidden" value="s" name="siguiente">
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
							<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
						</td>
						<td style="width:2.5cm" class="saludo1">Fecha: </td>
						<td style="width:10%">
							<input name="fecha" type="text" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['fecha'] ?>" style="width:100%" readonly>
						</td>
						<td style="width:2.5cm" class="saludo1">Vigencia:</td>
						<td style="width:10%">
							<input type="text" id="vigencia" name="vigencia" style="width:100%" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
						</td>
						<td style="width:2.5cm" class="saludo1">Estado</td>
						<td style="width:10%">
							<?php
							if ($_POST['estadoc'] == "ACTIVO") {
								$valuees = "ACTIVO";
								$stylest = "width:100%; background-color:#0CD02A; color:white; text-align:center;";
							} else if ($_POST['estadoc'] == "ANULADO") {
								$valuees = "ANULADO";
								$stylest = "width:100%; background-color:#FF0000; color:white; text-align:center;";
							} else if ($_POST['estadoc'] == "PAGO") {
								$valuees = "PAGO";
								$stylest = "width:100%; background-color:#0404B4; color:white; text-align:center;";
							}

							echo "<input type='text' name='estado' id='estado' value='$valuees' style='$stylest' readonly />";
							?>
							<input name="estadoc" type="hidden" id="estadoc" value="<?php echo $_POST['estadoc'] ?>" style="width:100%" readonly>
						</td>
					</tr>
					<tr>
						<td class="saludo1">Descripcion:</td>
						<td colspan="7">
							<input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%" readonly>
						</td>
					</tr>
					<tr>
						<td class="saludo1">Documento: </td>
						<td>
							<input name="tercero" type="text" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['tercero'] ?>" style="width:100%" readonly>
						</td>
						<td class="saludo1">Contribuyente:</td>
						<td colspan="5">
							<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
							<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
							<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
							<input type="hidden" value="1" name="oculto">
						</td>
					</tr>
					<tr>
						<td class="saludo1" width="101">Valor:</td>
						<td>
							<input name="valor" type="text" id="valor" onKeyUp="return tabular(event,this)" value="<?php echo number_format($_POST['valor'], 2, ',', '.') ?>" style="width:100%; text-align:right;" readonly>
						</td>
					</tr>
				</table>
				<div class="subpantalla">
					<?php
					$linkbd = conectar_bd();
					$sqlr = "select *from almginventario_det where tipomov='1' and tiporeg='06' and almginventario_det.codigo=$_POST[idcomp] ";
					$_POST['codunspc'] = [];
					$_POST['codart'] = [];
					$_POST['codartnom'] = [];
					$_POST['cantidad'] = [];
					$_POST['um'] = [];
					$_POST['valunitario'] = [];
					$_POST['valtotal'] = [];
					$res = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						$_POST['codunspc'][] = $row[2];
						$_POST['codart'][] = $row[3];
						$_POST['codartnom'][] = buscararticulos($row[3]);
						$_POST['cantidad'][] = $row[5];
						$_POST['um'][] = $row[9];
						$_POST['valunitario'][] = $row[7];
						$_POST['valtotal'][] = $row[8];
						$_POST['ccd'][] = $row[14];
						$_POST['agcuen'][] = $row[15];
					}
					?>
					<table class="inicio">
						<tr>
							<td colspan="7" class="titulos">Detalle Gestion Inventario Entrada</td>
						</tr>
						<tr>
							<td class="titulos2">Codigo UNSPSC</td>
							<td class="titulos2">Codigo Articulo</td>
							<td class="titulos2">Nombre Articulo</td>
							<td class="titulos2">Cantidad</td>
							<td class="titulos2">U.M</td>
							<td class="titulos2">Valor Unitario</td>
							<td class="titulos2">Valor Total</td>
						</tr>
						<?php
						$_POST['totalc'] = 0;
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						for ($x = 0; $x < count($_POST['codart']); $x++) {
							echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\">
					<td style='width:10%'>
						<input name='codunspc[]' value='" . $_POST['codunspc'][$x] . "' type='hidden'>" . $_POST['codunspc'][$x] . "
                    </td>
                    <td style='width:10%'>
						<input name='codart[]' value='" . $_POST['codart'][$x] . "' type='hidden'>" . $_POST['codart'][$x] . "
					</td>
					<td style='width:70%'>
						<input name='codartnom[]' value='" . $_POST['codartnom'][$x] . "' type='hidden'>" . $_POST['codartnom'][$x] . "
                    </td>
                    <td style='width:10%'>
						<input name='cantidad[]' value='" . $_POST['cantidad'][$x] . "' type='hidden'>" . $_POST['cantidad'][$x] . "
                    </td>
                    <td style='width:10%'>
						<input name='um[]' value='" . $_POST['um'][$x] . "' type='hidden'>" . $_POST['um'][$x] . "
					</td>
					<td align='right'>
						<input name='valunitario[]' value='" . $_POST['valunitario'][$x] . "' type='hidden'>" . number_format($_POST['valunitario'][$x], 2, ',', '.') . "
                    </td>
                    <td align='right'>
                        <input name='valtotal[]' value='" . $_POST['valtotal'][$x] . "' type='hidden'>" . number_format($_POST['valtotal'][$x], 2, ',', '.') . "
                        <input name='ccd[]' value='" . $_POST['ccd'][$x] . "' type='hidden'>
                        <input name='agcuen[]' value='" . $_POST['agcuen'][$x] . "' type='hidden'>
					</td>
				</tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['valtotal'][$x];
							$_POST['totalcf'] = number_format($_POST['totalc'], 2);
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr class='titulos2'>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
				<td>Total</td>
				<td align='right'>
                    <input name='totalcf' type='hidden' value='$_POST[totalcf]' readonly>
                    <input name='totalalm' type='hidden' value='$_POST[totalc]'>
					<input name='totalc' type='hidden' value='$_POST[totalc]'>" . number_format($_POST['totalc'], 2, ',', '.') . "
				</td>
			</tr>
			<tr class='titulos2'>
				<td>Son:</td>
				<td colspan='7'>
					<input name='letras' type='hidden' value='$_POST[letras]'>" . strtoupper($_POST['letras']) . "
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
					$anioact = preg_split("#\\/#m", $_POST['fecha']);
					$_POST['anioact'] = $anioact[2];
					//echo $anioact[2]." anio: ".count($_POST[anio]);
					for ($x = 0; $x < count($_POST['anio']); $x++) {
						if ($_POST['anioact'] == $_POST['anio'][$x]) {
							//echo "anio: ".$_POST[anio][$x]."<br>";
							if ($_POST['bloqueo'][$x] == 'S') {
								$bloquear = "S";
							} else {
								$bloquear = "N";
							}
						}
					}
					//echo $bloquear;
					if ($bloquear == "N") {
						/*	$p1=substr($_POST[fecha],0,2);
		$p2=substr($_POST[fecha],3,2);
		$p3=substr($_POST[fecha],6,4);
		$fechaf=$p3."-".$p2."-".$p1;	*/
						$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
						if ($bloq >= 1) {
							//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
							//***busca el consecutivo del comprobante contable
							if ($_POST['estadoc'] == 'ANULADO') {
								$sqlr = "update comprobante_cab set estado=0 where tipo_comp=54 and numerotipo=$_POST[idcomp]";
								mysql_query($sqlr, $linkbd);
								$sqlr = "update comprobante_det set valcredito=0, valcredito=0 where tipo_comp=54 and numerotipo=$_POST[idcomp]";
								mysql_query($sqlr, $linkbd);
							} else {
								$sqlr = "update comprobante_cab set estado=1 where tipo_comp=54 and numerotipo=$_POST[idcomp]";
								mysql_query($sqlr, $linkbd);

								//***cabecera comprobante
								//echo "<input type='hidden' name='ncomp' value='$idcomp'>";
								//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
								//**** busqueda concepto contable*****
								for ($x = 0; $x < count($_POST['codart']); $x++) {
									if ($_POST['ccd'][$x] == '') {
										$_POST['ccd'][$x] = '01';
									}
									if ($_POST['agcuen'][$x] == '') {
										$_POST['agcuen'][$x] = 39;
									}

									//COMPROBANTE DEBITO
									$ginv = substr($_POST['codart'][$x], 0, 4);
									$sql = "SELECT T2.fechainicial,T2.cuenta,T2.cc FROM almgrupoinv T1 INNER JOIN conceptoscontables_det T2 ON T2.codigo = T1.concepent WHERE T2.modulo='5' AND T2.tipo='AE' AND T2.cuenta<>'' AND T1.codigo='" . $ginv . "' AND T2.fechainicial<'" . $fechaf . "' ORDER BY T2.fechainicial DESC LIMIT 1";
									$row = view($sql);

									$sql = "UPDATE comprobante_det SET numacti='" . $_POST['codart'][$x] . "', cantarticulo='" . $_POST['cantidad'][$x] . "' WHERE tipo_comp='54' AND numerotipo='$_POST[idcomp]' AND cuenta='" . $row[0]['cuenta'] . "' AND valdebito='" . $_POST['valtotal'][$x] . "'";
									view($sql);
									//$sql="INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) VALUES ('54 $_POST[idcomp]','".$row[0][cuenta]."','".$_POST[tercero]."','".$row[0][cc]."','$_POST[concepto]','".$_POST[valtotal][$x]."','0',1,'$_POST[anioact]','54','$_POST[idcomp]')";
									//view($sql);

									//COMPROBANTE CREDITO
									$sql = "SELECT T1.cuenta,T1.codigo FROM conceptoscontables_det T1 WHERE T1.estado='S' AND T1.modulo='5' AND T1.tipo='AT' AND T1.cc='" . $row[0]['cc'] . "' AND T1.fechainicial=(SELECT MAX(T2.fechainicial) FROM conceptoscontables_det T2 WHERE T2.codigo=T1.codigo AND T2.estado='S' AND T2.modulo='5' AND T2.tipo='AT' AND T2.cc='" . $row[0]['cc'] . "' AND fechainicial<='$fechaf')";
									$row = view($sql);

									$sql = "UPDATE comprobante_det SET numacti='" . $_POST['codart'][$x] . "', cantarticulo='" . $_POST['cantidad'][$x] . "' WHERE tipo_comp='54' AND numerotipo='$_POST[idcomp]' AND cuenta='" . $row[0]['cuenta'] . "' AND valcredito='" . $_POST['valtotal'][$x] . "'";
									view($sql);
									//$sql="INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) VALUES ('54 $_POST[idcomp]','".$row[0][cuenta]."','".$_POST[tercero]."','".$row[0][cc]."','$_POST[concepto]','0','".$_POST[valtotal][$x]."',1,'$_POST[anioact]','54','$_POST[idcomp]')";
								}
								//$sql="INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) VALUES ('$_POST[idcomp]','54','$fechaf','$_POST[concepto]','0','".round($_POST[totalalm])."','".round($_POST[totalalm])."','0','1')";
								//view($sql);
								echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Recaudo con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
				?>
								<script>
									despliegamodalm('visible', '1', "Se ha almacenado la Entrada de almacen con Exito");
									document.form2.numero.value = "";
									document.form2.valor.value = 0;
								</script>
						<?php
							}
						}
					} else {
						?>
						<script>
							//alert("¡No se puede reflejar por Bloqueo de Fecha!");
							despliegamodalm('visible', '2', "No se puede reflejar por Cierre de Año");
						</script>
				<?php

					}
				}
				?>
			</form>
		</td>
	</tr>
	</table>
</body>

</html>