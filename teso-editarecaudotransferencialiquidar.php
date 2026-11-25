<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd_V7 = conectar_v7();
$linkbd_V7->set_charset("utf8");

?>
<html lang="es">

<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>IDEAL 10 SAS - Tesoreria</title>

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
			if (document.form2.codingreso.value != "" && document.form2.valor.value > 0) {
				document.form2.agregadet.value = 1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '1');

			/* if (confirm("Esta Seguro de Eliminar"))
  				{
					document.form2.elimina.value=variable;
					//eli=document.getElementById(elimina);
					vvend=document.getElementById('elimina');
					//eli.value=elimina;
					vvend.value=variable;
					document.form2.submit();
				} */
		}

		//************* genera reporte ************
		//***************************************
		function guardar() {
			ingresos2 = document.getElementsByName('dcoding[]');
			var validacion01 = document.getElementById('concepto').value;
			var validacion02 = document.getElementById('ntercero').value;
			if (document.form2.fecha.value != '' && ingresos2.length > 0 && (validacion01.trim() != '') && (validacion02.trim() != '')) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '2');
			} else {
				despliegamodalm('visible', '2', "Falta información para poder guardar")
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}

			/* ingresos2=document.getElementsByName('dcoding[]');
				if (document.form2.fecha.value!='' && ingresos2.length>0)
 				{
					if (confirm("Esta Seguro de Guardar"))
					{
						document.form2.oculto.value=2;
						document.form2.submit();
  					}
  				}
  				else
				{
  					alert('Faltan datos para completar el registro');
					document.form2.fecha.focus();
					document.form2.fecha.select();
  				} */
		}

		function pdf() {
			document.form2.action = "teso-pdfliquidarecaudostrans.php";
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

		function adelante() {
			//alert("adelante"+document.form2.idcomp.value);
			//document.form2.oculto.value=2;
			if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = '';
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				//document.form2.ncomp.value=parseFloat(document.form2.ncomp.value)+1;
				let id_comprobante = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.idcomp.value = id_comprobante;
				document.form2.action = "teso-editarecaudotransferencialiquidar.php?idrecaudo=" + id_comprobante;
				document.form2.submit();
			}
		}

		function atrasc() {
			//alert("atras"+document.form2.ncomp.value);
			//document.form2.oculto.value=2;
			if (document.form2.idcomp.value >= 1) {
				document.form2.oculto.value = '';
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				//document.form2.ncomp.value=document.form2.ncomp.value-1;
				let id_comprobante = parseFloat(document.form2.idcomp.value) - 1;
				document.form2.idcomp.value = id_comprobante;
				document.form2.action = "teso-editarecaudotransferencialiquidar.php?idrecaudo=" + id_comprobante;
				document.form2.submit();
			}
		}

		function validar2() {
			//alert("Balance Descuadrado");
			document.form2.oculto.value = '';
			let id_comprobante = document.form2.idcomp.value;
			document.form2.ncomp.value = id_comprobante;

			//document.form2.agregadet.value='';
			//document.form2.elimina.value='';
			document.form2.action = "teso-editarecaudotransferencialiquidar.php?idrecaudo=" + id_comprobante;
			document.form2.submit();
		}

		function iratras() {
			var idcomp = document.form2.idcomp.value;
			location.href = "teso-buscarecaudotransferencialiquidar.php?id=" + idcomp;
		}

		function despliegamodal2(_valor, _nvent) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				if (_nvent == '1') {
					document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=codingreso";
				} else {
					document.getElementById('ventana2').src = "ingresos-ventana01.php?ti=I&modulo=4";
				}
			}
		}

		function despliegaModalFuentes(_valor) {

			var codigo = document.getElementById('codingreso').value;

			if (codigo != "") {

				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if (_valor == "hidden") {
					document.getElementById('ventana2').src = "";
				} else {


					if (codigo != "") {
						document.getElementById('ventana2').src = "teso-ventana-fuentes.php?codigo=" + codigo;
					} else {
						alert("Seleccione primero el código de ingreso");
					}
				}
			} else {
				alert("Seleccione primero el código de ingreso");
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('valfocus').value = '';
						document.getElementById('tercero').focus();
						document.getElementById('tercero').select();
						break;
					case "2":
						document.getElementById('valfocus').value = '';
						document.getElementById('codingreso').focus();
						document.getElementById('codingreso').select();
						break;
				}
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

		function funcionmensaje() {
			var numdocar = document.getElementById('idcomp').value;
			document.location.href = "teso-editarecaudotransferencialiquidar.php?idrecaudo=" + numdocar;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = '3';
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = '2';
					document.form2.submit();
					break;
			}
		}
	</script>

	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-recaudotransferencialiquidar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscarecaudotransferencialiquidar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			//$linkbd=conectar_bd();
			/* $vigusu=vigencia_usuarios($_SESSION['cedulausu']);
				$vigencia=$vigusu;
				$_POST['vigencia']=$vigencia; */

			$sqlr = "SELECT MAX(id_recaudo) FROM tesorecaudotransferencialiquidar";
			$res = mysqli_query($linkbd_V7, $sqlr);
			$r = ($res ? mysqli_fetch_row($res) : null);

			$_POST['maximo'] = $r[0];

			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones

			if ($_POST['oculto'] == "") {
				$_POST['idcomp'] = $_GET['idrecaudo'];
				$_POST['ncomp'] = $_POST['idcomp'];

				$sqlr = "SELECT fecha, vigencia, concepto, tercero, cc, medio_pago FROM tesorecaudotransferencialiquidar WHERE id_recaudo = '" . $_POST['ncomp'] . "'";
				$res = mysqli_query($linkbd_V7, $sqlr);
				$row = ($res ? mysqli_fetch_row($res) : null);

				$p1 = substr($row[0], 0, 4);
				$p2 = substr($row[0], 5, 2);
				$p3 = substr($row[0], 8, 2);
				$_POST['fecha'] = $p3 . "/" . $p2 . "/" . $p1;
				$_POST['vigencia'] = $row[1];
				$_POST['concepto'] = $row[2];
				$_POST['tercero'] = $row[3];
				$_POST['ntercero'] = buscatercero($row[3]);
				$_POST['cc'] = $row[4];
				$_POST['medioDePago'] = $row[5];

				$_POST['dcoding'] = [];
				$_POST['dncoding'] = [];
				$_POST['dfuente'] = [];
				$_POST['dcc'] = [];
				$_POST['dvalores'] = [];

				$total = 0;
				$sqlr_det = "SELECT ingreso, valor, fuente, cc FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = '" . $_POST['ncomp'] . "'";
				$res_det = mysqli_query($linkbd_V7, $sqlr_det);
				while ($row_det = ($res_det ? mysqli_fetch_row($res_det) : null)) {
					$_POST['dcoding'][] = $row_det[0];
					$_POST['dncoding'][] = buscaingreso($row_det[0]);
					$_POST['dfuente'][] = $row_det[2];
					$_POST['dcc'][] = $row_det[3];
					$total = $total + $row_det[1];
					$_POST['dvalores'][] = $row_det[1];
				}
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
						<td class="titulos" colspan="9">Liquidacion Recaudos Transferencias</td>
						<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:10%;" class="saludo1">Numero Recaudo:</td>
						<td style="width:15%;">
							<a href="#" onClick="atrasc()">
								<img src="imagenes/back.png" alt="anterior" align="absmiddle">
							</a>
							<input name="idcomp" type="text" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this)" style="width:50%; text-align:center" onBlur='validar2()'>
							<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
							<a href="#" onClick="adelante()">
								<img src="imagenes/next.png" alt="siguiente" align="absmiddle">
							</a>
							<input type="hidden" value="a" name="atras">
							<input type="hidden" value="s" name="siguiente">
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
						</td>
						<td style="width:10%;" class="saludo1">Fecha:</td>
						<td style="width:10%;">
							<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" style="width:70%;" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly>

						</td>
						<td style="width:10%;" class="saludo1">Vigencia:</td>
						<td style="width:10%;">
							<input type="text" id="vigencia" name="vigencia" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus(); document.getElementById('tipocta').select();" readonly>
						</td>
						<td class="saludo1" style="width:10%;">Causacion Contable:</td>
						<td style="width:4%;">
							<select name="causacion" id="causacion" onKeyUp="return tabular(event,this)">
								<option value="1" <?php if ($_POST['causacion'] == '1') echo "SELECTED"; ?>>Si</option>
								<option value="2" <?php if ($_POST['causacion'] == '2') echo "SELECTED"; ?>>No</option>
							</select>
						</td>
						<td class="saludo1" style="width:10%;">Medio de pago: </td>
						<td style="width:10%;">
							<select name="medioDePago" id="medioDePago" onKeyUp="return tabular(event,this)" style="width:100%">
								<option value="1" <?php if (($_POST['medioDePago'] == '1')) echo "SELECTED"; ?>>Con SF</option>
								<option value="2" <?php if ($_POST['medioDePago'] == '2') echo "SELECTED"; ?>>Sin SF</option>
							</select>
							<input type="hidden" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" onKeyUp="return tabular(event,this)" readonly />
						</td>
						<td></td>
					</tr>
					<tr>
						<td class="saludo1">Concepto Recaudo:</td>
						<td colspan="9">
							<textarea name="concepto" id="concepto" style="width:100%; form-sizing: content; max-height: 100px; min-height: 20px; resize: vertical; background-color:#E8F8EF;" class="estilos-scroll" disabled><?php echo $_POST['concepto'] ?></textarea>
						</td>
					</tr>
					<tr>
						<td class="saludo1">NIT: </td>
						<td>
							<input name="tercero" id="tercero" type="text" style="width:80%;" value="<?php echo $_POST['tercero'] ?>" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" readonly>
						</td>
						<td class="saludo1">Contribuyente:</td>
						<td colspan="7">
							<input type="text" id="ntercero" name="ntercero" style="width:100%;" value="<?php echo $_POST['ntercero'] ?>" onKeyUp="return tabular(event,this) " readonly>
							<input type="hidden" value="0" name="bt">
							<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
							<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
							<input type="hidden" value="1" name="oculto">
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

				<div class="subpantalla estilos-scroll" style='height: 360px; resize: vertical;'>
					<table class="inicio">
						<tr>
							<td colspan="6" class="titulos">Detalle Recaudos Transferencia</td>
						</tr>
						<tr>
							<td class="titulos2" style='width:5%;'>Codigo</td>
							<td class="titulos2" style='width:70%;'>Ingreso</td>
							<td class="titulos2" style='width:10%;'>Fuente</td>
							<td class="titulos2" style='width:10%;'>Centro costo</td>
							<td class="titulos2" style='width:10%;'>Valor</td>

						</tr>
						<?php
						if ($_POST['elimina'] != '') {
							//echo "<TR><TD>ENTROS :".$_POST['elimina']."</TD></TR>";
							$posi = $_POST['elimina'];

							unset($_POST['dcoding'][$posi]);
							unset($_POST['dncoding'][$posi]);
							unset($_POST['dfuente'][$posi]);
							unset($_POST['dcc'][$posi]);
							unset($_POST['dvalores'][$posi]);
							$_POST['dcoding'] = is_array($_POST['dcoding']) ? array_values($_POST['dcoding']) : null;
							$_POST['dncoding'] = is_array($_POST['dncoding']) ? array_values($_POST['dncoding']) : null;
							$_POST['dfuente'] = is_array($_POST['dfuente']) ? array_values($_POST['dfuente']) : null;
							$_POST['dcc'] = is_array($_POST['dcc']) ? array_values($_POST['dcc']) : null;
							$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
							$_POST['elimina'] = '';
						}
						if ($_POST['agregadet'] == '1') {
							$_POST['dcoding'][] = $_POST['codingreso'];
							$_POST['dncoding'][] = $_POST['ningreso'];
							$_POST['dfuente'][] = $_POST['fuente'];
							$_POST['dcc'][] = $_POST['cc'];
							$_POST['dvalores'][] = $_POST['valor'];
							$_POST['agregadet'] = 0;
						?>
							<script>
								//document.form2.cuenta.focus();	
								document.form2.codingreso.value = "";
								document.form2.fuente.value = "";
								document.form2.nfuente.value = "";
								document.form2.valor.value = "";
								document.form2.ningreso.value = "";
								document.form2.codingreso.select();
								document.form2.codingreso.focus();
							</script>
						<?php

						}
						$_POST['totalc'] = 0;
						for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
							echo "<tr>
										<td class='saludo1'>
											<input name='dcoding[]' class='inpnovisibles' value='" . $_POST['dcoding'][$x] . "' type='text' style='width:100%;'>
										</td>
										<td class='saludo1'>
											<input name='dncoding[]' class='inpnovisibles' value='" . $_POST['dncoding'][$x] . "' type='text' style='width:100%;'>
										</td>
										<td class='saludo1'>
											<input name='dfuente[]' class='inpnovisibles' value='" . $_POST['dfuente'][$x] . "' type='text' style='width:100%;'>
										</td>
										<td class='saludo1'>
											<input name='dcc[]' class='inpnovisibles' value='" . $_POST['dcc'][$x] . "' type='text' style='width:100%;'>
										</td>
										<td class='saludo1'>
											<input name='dvalores[]' class='inpnovisibles' value='" . $_POST['dvalores'][$x] . "' type='text' style='width:100%;'>
										</td>
										</tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr>
									
										<td colspan = '4' style='font-size:18px; text-align: center; color:gray !important; ' class='saludo1'>TOTAL:</td>
										<td class='saludo1'>
											<input name='totalcf' class='inpnovisibles' type='text' value='$_POST[totalcf]' style='width:100%;'>
											<input name='totalc' class='inpnovisibles' type='hidden' value='$_POST[totalc]' style='width:100%;'>
										</td>
									</tr>
									<tr>
										<td class='saludo1'>Son:</td>
										<td>
											<input name='letras' type='text' class='inpnovisibles' value='$_POST[letras]' style='width:100%;' readonly>
										</td>
									</tr>";
						?>
					</table>
				</div>
				<?php

				if ($_POST['oculto'] == '2') {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

					$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
					//echo $bloq;
					if ($bloq >= 1) {
						$sqlrRecaudo = "SELECT * FROM tesorecaudotransferencia WHERE idcomp = " . $_POST['idcomp'] . " AND estado != 'N'";
						$resRecaudo = mysqli_query($linkbd_V7, $sqlrRecaudo);
						$rowRecaudo = ($resRecaudo ? mysqli_num_rows($resRecaudo) : 0);

						if ($rowRecaudo == 0) {

							//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
							$sqlr = "DELETE FROM comprobante_cab WHERE numerotipo='" . $_POST['idcomp'] . "' AND tipo_comp = '28' ";
							mysqli_query($linkbd_V7, $sqlr);

							$sqlr = "DELETE FROM comprobante_det WHERE numerotipo = '" . $_POST['idcomp'] . "' AND tipo_comp = '28'";
							mysqli_query($linkbd_V7, $sqlr);
							//***busca el consecutivo del comprobante contable

							if ($_POST['causacion'] == '2') {
								$_POST['concepto'] = "ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE - " . $_POST['concepto'];
							}

							//***cabecera comprobante
							$sqlr = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES (" . $_POST['idcomp'] . ", 28, '$fechaf', '" . strtoupper($_POST['concepto']) . "', 0, $_POST[totalc], $_POST[totalc], 0, '1')";

							if (mysqli_query($linkbd_V7, $sqlr)) {
								//echo "$sqlr <br>";	
							} else {
								echo "error:" . mysqli_error($linkbd_V7);
							}

							$idcomp = mysqli_insert_id($linkbd_V7);
							//AQUI FINALIZA EL COMPROBANTE DE CABECERA CONTABILIDAD

							// AQUI INICIA EL PROCESO PARA GUARDAR EL ENCAMBEZADO DE TESORECAUDOTRANSFERENCIALIQUIDAR EN TESORERIA

							$sqlr = "DELETE FROM tesorecaudotransferencialiquidar WHERE id_recaudo = '" . $_POST['idcomp'] . "'";

							mysqli_query($linkbd_V7, $sqlr);

							$sqlr = "DELETE FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = '" . $_POST['idcomp'] . "' ";

							mysqli_query($linkbd_V7, $sqlr);


							//AQUI FINALIZA LA INSERCION DE LA CABECERA EN TESORERIA


							//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
							for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
								//AQUI INICIA LA INSERCION DE EL DETALLE TESORERIA

								$sqlr = "INSERT INTO tesorecaudotransferencialiquidar_det (id_recaudo, ingreso, valor, estado, fuente, cc) VALUES (" . $_POST['idcomp'] . ", '" . $_POST['dcoding'][$x] . "', " . $_POST['dvalores'][$x] . ", 'S', '" . $_POST['dfuente'][$x] . "', '" . $_POST['dcc'][$x] . "')";

								mysqli_query($linkbd_V7, $sqlr);

								//AQUI FINALIZA LA INSERCION DEL DETALLE TESORERIA

								if ($_POST['causacion'] != '2') {
									//***** BUSQUEDA INGRESO ********
									$sqlri = "SELECT concepto, porcentaje FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "' AND vigencia = '" . $_POST['vigencia'] . "' ";

									$resi = mysqli_query($linkbd_V7, $sqlri);

									while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
										//**** busqueda concepto contable*****
										$cuentasContables = concepto_cuentasn2($rowi[0], 'C', 4, $_POST['cc'], "$fechaf");
										$porce = 0;

										foreach ($cuentasContables as $cuentaCont) {
											$porce = $rowi[1];

											if ($cuentaCont[1] == 'N') {
												if ($cuentaCont[2] == 'S') {
													$valordeb = $_POST['dvalores'][$x] * ($porce / 100);
													$valorcred = 0;
												}
												if ($cuentaCont[3] == 'S') {
													$valorcred = $_POST['dvalores'][$x] * ($porce / 100);
													$valordeb = 0;
												}
												$sqlr = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia) VALUES ('28 " . $_POST['idcomp'] . "', '" . $cuentaCont[0] . "', '" . $_POST['tercero'] . "', '" . $_POST['dcc'][$x] . "', 'Recaudo Transferencia" . strtoupper($_POST['dncoding'][$x]) . "', '', " . $valordeb . ", " . $valorcred . ", '1', '" . $_POST['vigencia'] . "')";
												//echo $sqlr."<br>";
												mysqli_query($linkbd_V7, $sqlr);
											}
										}
									}
								}
							}

							$sqlr = "INSERT INTO tesorecaudotransferencialiquidar (id_recaudo, idcomp, fecha, vigencia, concepto, tercero, cc, valortotal, estado, medio_pago) VALUES (" . $_POST['idcomp'] . ", " . $idcomp . ", '$fechaf', " . $_POST['vigencia'] . ", '" . strtoupper($_POST['concepto']) . "', " . $_POST['tercero'] . ", '" . $_POST['cc'] . "', " . $_POST['totalc'] . ", 'S', " . $_POST['medioDePago'] . ")";

							if (!mysqli_query($linkbd_V7, $sqlr)) {
								//mysqli_query($linkbd_V7, $sqlr);
								$e = mysqli_error($linkbd_V7);
								echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petici�n: $e');</script>";
							} else {
								echo "<script>despliegamodalm('visible','3','Se ha almacenado el Recaudo con Exito');</script>";
							}


							//************ insercion de cabecera recaudos ************
						} else {
							echo "<script>despliegamodalm('visible','2',' El documento no se puede modificar porque ya tiene un ingreso de recaudo transferencia.');</script>";
						}
					} else {
						echo "<script>despliegamodalm('visible','2',' La fecha del documento es menor a la fecha de bloqueo.');</script>";
					}
				}
				?>
				<div id="bgventanamodal2">
					<div id="ventanamodal2">
						<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
						</IFRAME>
					</div>
				</div>
			</form>
		</td>
	</tr>
	</div>
	</div>
</body>

</html>