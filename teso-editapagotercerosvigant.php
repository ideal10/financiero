<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");
titlepag();
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />

	<script>
		//************* ver reporte *************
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

		function generar() {
			document.form2.oculto.value = '1';
			document.form2.submit();
		}

		function validar() {
			document.form2.submit();
		}

		function buscarp(e) {
			if (document.form2.rp.value != "") {
				document.form2.brp.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function agregardetalled() {
			if (document.form2.retencion.value != "" && document.form2.vporcentaje.value != "") {
				document.form2.agregadetdes.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			//eli=document.getElementById(elimina);
			vvend = document.getElementById('elimina');
			//eli.value=elimina;
			vvend.value = variable;
			document.form2.submit();
		}

		function eliminard(variable) {
			document.form2.eliminad.value = variable;
			//eli=document.getElementById(elimina);
			vvend = document.getElementById('eliminad');
			//eli.value=elimina;
			vvend.value = variable;
			document.form2.submit();
		}

		//************* genera reporte ************
		//***************************************
		function guardar() {
			var tipo_pago = document.form2.tipop.value;
			if (tipo_pago == 'transferencia') {
				if (document.form2.fecha.value != '' && document.form2.tercero.value != '' && document.form2.banco.value != '' && document.form2.ntransfe.value != '') {
					if (confirm("Esta Seguro de Guardar")) {
						document.form2.oculto.value = 2;
						document.form2.submit();
					}
				} else {
					alert('Faltan datos para completar el registro');
					document.form2.fecha.focus();
					document.form2.fecha.select();
				}
			} else {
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

		}

		function calcularpago() {
			//alert("dddadadad");
			valorp = document.form2.valor.value;
			descuentos = document.form2.totaldes.value;
			valorc = valorp - descuentos;
			document.form2.valorcheque.value = valorc;
			document.form2.valoregreso.value = valorp;
			document.form2.valorretencion.value = descuentos;

		}

		function agregardetalled() {
			if (document.form2.retencion.value != "") {
				document.form2.agregadetdes.value = 1;
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Seleccione una retencion");
			}
		}

		function eliminard(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.eliminad.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('eliminad');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}

		function pdfMunicipal() {
			document.form2.action = "teso-pagoterceros-vigantpdf";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdfDepartamental() {
			document.form2.action = "teso-otrosEgresosDptalPdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscater(e) {
			//  alert('rrrr');
			if (document.form2.tercero.value != "") {
				//	 alert('ffff');
				document.form2.bt.value = '1';
				// alert('rrrr');
				document.form2.submit();
			}
		}

		function adelante() {
			//alert(document.form2.maximo.value);
			//document.form2.oculto.value=2;
			if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				var idcta = document.getElementById('idcomp').value;
				//totreg--;
				//document.form2.action="teso-editapagotercerosvigant.php?idcta="+idcta;
				location.href = "teso-editapagotercerosvigant.php?idpago=" + idcta;
				//document.form2.submit();
			} else {
				//alert("rtrrr");
				// alert("Balance Descuadrado"+parseFloat(document.form2.maximo.value));
			}
		}

		function iratras() {

			var idpago = document.getElementById('idcomp').value;
			location.href = "teso-pago-tercero-vigant-buscar.php";
		}

		function atrasc() {

			if (document.form2.idcomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				var idcta = document.getElementById('idcomp').value;
				location.href = "teso-editapagotercerosvigant.php?idpago=" + idcta;
			}
		}
	</script>
	<script src="css/calendario.js"></script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-pagoterceros-vigant.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-pago-tercero-vigant-buscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<?php
				$sqlr = "SELECT version FROM configbasica";
				$resr = mysqli_query($linkbd, $sqlr);
				$rowr = ($resr ? mysqli_fetch_array($resr) : null);
				$orden = $rowr['version'];
				if ($orden == 2) {
				?>
			<button type="button" onClick="pdfDepartamental()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<?php
				} else {
				?>
			<button type="button" onClick="pdfMunicipal()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<?php
				}
				?>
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
			<form name="form2" method="post" action="">
				<?php
				$vigencia = date('Y');
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$vigencia = $vigusu;
				if ($_POST['oculto'] == "") {
					$sqlr = "select max(id_pago) from tesopagotercerosvigant";
					$resp = mysqli_query($linkbd_v7, $sqlr);
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$_POST['maximo'] = $row[0];
						$_POST['idcomp'] = $_POST['maximo'];
						if ($_GET['idr'] != "") {
							$_POST['idcomp'] = $_GET['idr'];
						}
						// $cont=$cont+1;
					}
				}
				//*********** cuenta origen va al credito y la destino al debito
				if (!$_POST['oculto']) {
					$sqlr = "select *from cuentapagar where estado='S' ";
					$res = mysqli_query($linkbd_v7, $sqlr);
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						$_POST['cuentapagar'] = $row[1];
					}
					$sqlr = "select *from cuentamiles where estado='S' ";
					$res = mysqli_query($linkbd_v7, $sqlr);
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						$_POST['cuentamiles'] = $row[1];
					}
					$check1 = "checked";
					//$fec=date("d/m/Y");
					//$_POST[fecha]=$fec; 		 		  			 
					//$_POST[valor]=0;
					//$_POST[valorcheque]=0;
					//$_POST[valorretencion]=0;
					//$_POST[valoregreso]=0;
					//$_POST[totaldes]=0;
					$_POST['vigencia'] = $vigusu;
					$sqlr = "select * from tesopagotercerosvigant where id_pago=$_GET[idpago]";
					$res = mysqli_query($linkbd_v7, $sqlr);
					$consec = 0;
					while ($r = ($res ? mysqli_fetch_row($res) : null)) {
						$consec = $r[0];
						$_POST['fecha'] = date('d-m-Y', strtotime($r[10]));
						if ($r[3] != '') {
							$_POST['tipop'] = "cheque";
							$_POST['ncheque'] = $r[3];
						}
						if ($r[4] != '') {
							$_POST['tipop'] = "transferencia";
							$_POST['ntransfe'] = $r[4];
						}
						$_POST['mes'] = $r[6];
						$_POST['banco'] = $r[2];
						if (strlen($_POST['banco']) < 9) {
							$_POST['banco'] = substr($_POST['banco'], 0, -2) . '0' . substr($_POST['banco'], -2);
						}
						$_POST['tercero'] = $r[1];
						$_POST['ntercero'] = buscatercero($r[1]);
						$_POST['cc'] = $r[8];
						$_POST['concepto'] = $r[7];
						$_POST['valorpagar'] = $r[5];
						$_POST['estado'] = $r[9];
						$_POST['idcomp'] = $r[0];
						//echo "t".$r[3];
					}
					//echo $sqlr;
					//echo "t".$r[3];
					$consec += 1;
					//$_POST[idcomp]=$r[0];	
					$sqlr = "select * from tesopagotercerosvigant_det where id_pago='$_GET[idpago]'";
					$res = mysqli_query($linkbd_v7, $sqlr);
					$consec = 0;
					//echo $sqlr."<br>";
					$_POST['mddescuentos'] = [];
					$_POST['mtdescuentos'] = [];
					$_POST['mddesvalores'] = [];
					$_POST['mddesvalores2'] = [];
					$_POST['mdndescuentos'] = [];
					$_POST['ddescuentos'] = [];
					$_POST['mdctas'] = [];
					while ($r = ($res ? mysqli_fetch_row($res) : null)) {
						//echo $r[1]."-".$r[2]."-".$r[3]."-".$r[4]."<br>";
						$_POST['dtdescuentos'][] = $r[2];
						// $_POST[dndescuentos][]=$r[2].'-'.$r[1];
						$_POST['dfvalores'][] = number_format((float) ($r[3] ?? 0), 2);
						$_POST['dvalores'][] = $r[3];
						$_POST['dcontable'][] = $r[4];
						//mddescuentos		 
						if ($r[2] == 'I') {
							$_POST['dndescuentos'][] = $r[2] . '-' . $r[1] . '-' . buscaingreso($r[1]);
						}
						if ($r[2] == 'R') {
							//echo $r[2]."-".buscaretencioncod($r[1])."-".buscaretencion($r[1]);
							$_POST['dndescuentos'][] = $r[2] . '-' . buscaretencioncod($r[1]) . '-' . buscaretencionNew($r[1]);
							$resi = buscaretencionNew($r[1]);
						}

						$_POST['ddescuentos'][] = $r[2] . '-' . $r[1];
						//$_POST[mdctas][]=$row3[4];
						//echo $r[2]." d: ".$resi."  ".$r[1];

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

				$meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
					}
				}
				?>

				<table class="inicio" align="center">
					<tr>
						<td colspan="8" class="titulos">Egreso no presupuestal</td>
						<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:12%;" class="saludo1">N&uacute;mero Pago:</td>
						<td style="width:12%;">
							<a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input name="idcomp" id="idcomp" type="text" value="<?php echo $_POST['idcomp'] ?>" style="width:65%;" readonly>
							<a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
						</td>
						<td class="saludo1">Fecha: </td>
						<td>
							<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" style="width:50%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" onchange="">
							<a href="#" onClick="displayCalendarFor('fc_1198971545');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
						</td>
						<td class="saludo1">Vigencia: </td>
						<td style="width:13%;">
							<input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="2" style="width:30%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>

							<input name="estado" type="hidden" value="<?php echo $_POST['estado'] ?>" onKeyUp="return tabular(event,this) " readonly>
							<?php
							if ($_POST['estado'] == "S") {
								$valuees = "ACTIVO";
								$stylest = "width:67%; background-color:#0CD02A; color:white; text-align:center;";
							} else if ($_POST['estado'] == "N") {
								$valuees = "ANULADO";
								$stylest = "width:67%; background-color:#FF0000; color:white; text-align:center;";
							} else if ($_POST['estado'] == "P") {
								$valuees = "PAGO";
								$stylest = "width:67%; background-color:#00472D; color:white; text-align:center;";
							}
							echo "<input type='text' name='estadoC' id='estadoC' value='$valuees' style='$stylest' readonly />";
							?>
						</td>
						<td class="saludo1">Forma de Pago:</td>
						<td>
							<select name="tipop" onChange="validar();">
								<option value="">Seleccione ...</option>
								<option value="cheque" <?php if ($_POST['tipop'] == 'cheque') echo "SELECTED" ?>>Cheque</option>
								<option value="transferencia" <?php if ($_POST['tipop'] == 'transferencia') echo "SELECTED" ?>>Transferencia</option>
								<option value="caja" <?php if ($_POST['tipop'] == 'caja') echo "SELECTED" ?>>Efectivo</option>
							</select>
						</td>
					</tr>
					<?php
					//**** if del cheques
					if ($_POST['tipop'] == 'cheque') {
					?>
						<tr>
							<td class="saludo1">Cuenta Bancaria:</td>
							<td>
								<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)">
									<option value="">Seleccione....</option>
									<?php
									$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = ($res ? mysqli_fetch_row($res) : null)) {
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
								<?php

								$sqlr = "select count(*) from tesochequeras where banco='$_POST[ter]' and cuentabancaria='$_POST[cb]' and estado='S' ";
								$res2 = mysqli_query($linkbd_v7, $sqlr);
								$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
								if ($row2[0] <= 0 && $_POST['oculto'] != '') {
									echo "<script>alert('No existe una chequera activa para esta Cuenta');document.form2.banco.value=''; document.form2.banco.focus();</script>";
									$_POST['nbanco'] = "";
									$_POST['ncheque'] = "";
								} else {
									$sqlr = "select * from tesochequeras where banco='$_POST[ter]' and cuentabancaria='$_POST[cb]' and estado='S' ";
									$res2 = mysqli_query($linkbd_v7, $sqlr);
									$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
									//$_POST[ncheque]=$row2[6];

								}
								?>
								<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
								<input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
							</td>
							<td colspan="3">
								<input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" style="width:100%;" readonly>
							</td>
							<td class="saludo1">Cheque:</td>
							<td>
								<input type="text" id="ncheque" name="ncheque" value="<?php echo $_POST['ncheque'] ?>">
							</td>
						</tr>
					<?php
					} //cie	rre del if de cheques

					//**** if del transferencias
					if ($_POST['tipop'] == 'transferencia') {
					?>
						<tr>
							<td class="saludo1">Cuenta Bancaria:</td>
							<td>
								<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)">
									<option value="">Seleccione....</option>
									<?php
									$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
									$res = mysqli_query($linkbd, $sqlr);
									while ($row = ($res ? mysqli_fetch_row($res) : null)) {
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

								<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
								<input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
							</td>
							<td colspan="3">
								<input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" style="width:100%;" readonly>
							</td>
							<td class="saludo1">No Transferencia:</td>
							<td>
								<input type="text" id="ntransfe" name="ntransfe" style="width:100%;" value="<?php echo $_POST['ntransfe'] ?>">
							</td>
						</tr>
					<?php
					} //cierre del if de cheques

					if ($_POST['tipop'] == 'caja') {
						if ($_POST['escuentas'] == '' || $_POST['escuentas'] == 'che') {
							$_POST['escuentas'] = 'tran';
							$_POST['cb'] = '';
							$_POST['nbanco'] = '';
							$_POST['banco'] = '';
							$_POST['tcta'] = '';
							$_POST['ter'] = '';
							$_POST['ntransfe'] = '';
						}

						$sqlr = "SELECT cuentacaja FROM tesoparametros";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = ($res ? mysqli_fetch_row($res) : null)) {
							$_POST['banco'] = $row[0];
							$_POST['nbanco'] = buscacuenta($row[0]);
						}
						echo "
							<tr>
								<td class='saludo1'>Cuenta Caja:</td>
								<td>
									<input type='text' name='banco' id='banco' value='$_POST[banco]' style='width:80%' readonly/>
								&nbsp;
								</td>
								<td colspan='6'><input type='text' id='nbanco' name='nbanco' value='$_POST[nbanco]' style='width:100%' readonly></td>
								
							</tr>
							<input type='hidden' name='banco' id='banco' value='$_POST[banco]'/>";
					}
					?>
					<tr>
						<td class="saludo1">Tercero:</td>
						<td>
							<input id="tercero" type="text" name="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" style="width:78%;" value="<?php echo $_POST['tercero'] ?>">
							<a href="#" onClick="mypop=window.open('terceros-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900, height=500px'); mypop.focus();">
								<img src="imagenes/buscarep.png" align="absmiddle" border="0">
							</a>
						</td>
						<td colspan="3">
							<input name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly>
						</td>
						<td class="saludo1">Centro Costo:</td>
						<td colspan="3">
							<select name="cc" onChange="validar()" onKeyUp="return tabular(event,this)">
								<?php

								$sqlr = "select *from centrocosto where estado='S'";
								$res = mysqli_query($linkbd_v7, $sqlr);
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									echo "<option value=$row[0] ";
									$i = $row[0];

									if ($i == $_POST['cc']) {
										echo "SELECTED";
									}
									echo ">" . $row[0] . " - " . $row[1] . "</option>";
								}
								?>
							</select>
						</td>
					</tr>
					<tr>
						<td class="saludo1">Concepto</td>
						<td colspan="4">
							<input type="hidden" value="<?php echo "1" ?>" name="oculto">
							<input type="text" name="concepto" style="width:100%;" value="<?php echo $_POST['concepto'] ?>" readonly>
						</td>
						<td class="saludo1">Valor a Pagar:</td>
						<td>
							<input name="valorpagar" type="text" id="valorpagar" onKeyUp="return tabular(event,this)" style="width:100%;" value="<?php echo $_POST['valorpagar'] ?>" readonly>
						</td>
					</tr>
					<tr>
						<td class="saludo1">Retenciones e Ingresos:</td>
						<td colspan="3">
							<select name="retencion" style="width:100%;" onChange="validar()" onKeyUp="return tabular(event,this)">
								<option value="">Seleccione ...</option>
								<?php
								//PARA LA PARTE CONTABLE SE TOMA DEL DETALLE DE LA PARAMETRIZACION LAS CUENTAS QUE INICIAN EN 2**********************


								$sqlr = "select *from tesoretenciones where estado='S' and terceros='1'";
								$res = mysqli_query($linkbd_v7, $sqlr);
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									echo "<option value='R-$row[0]' ";
									$i = $row[0];

									if ('R-' . $i == $_POST['retencion']) {
										echo "SELECTED";
										$_POST['nretencion'] = 'R - ' . $row[1] . " - " . $row[2];
									}
									echo ">R - " . $row[1] . " - " . $row[2] . "</option>";
								}
								$sqlr = "select *from tesoingresos where estado='S' and terceros!=''";
								$res = mysqli_query($linkbd_v7, $sqlr);
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									echo "<option value='I-$row[0]' ";
									$i = $row[0];

									if ('I-' . $i == $_POST['retencion']) {
										echo "SELECTED";
										$_POST['nretencion'] = 'I - ' . $row[0] . " - " . $row[1];
									}
									echo ">I - " . $row[0] . " - " . $row[1] . "</option>";
								}
								?>
							</select>
						</td>
						<td class="saludo1">Valor:</td>
						<td>
							<input name="valor" type="text" id="valor" onKeyUp="return tabular(event,this)" style="width:100%;" value="<?php echo $_POST['valor'] ?>">
						</td>
						<td>
							<input type="hidden" value="<?php echo $_POST['nretencion'] ?>" name="nretencion">
							<input type="button" name="agregard" id="agregard" value="   Agregar   " onClick="agregardetalled()">
							<input type="hidden" value="0" name="agregadetdes">
						</td>
					</tr>
				</table>
				<table class="inicio" style="overflow:scroll">
					<?php
					if ($_POST['eliminad'] != '') {
						//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
						$posi = $_POST['eliminad'];
						unset($_POST['dcontable'][$posi]);
						unset($_POST['ddescuentos'][$posi]);
						unset($_POST['dtdescuentos'][$posi]);
						unset($_POST['dndescuentos'][$posi]);
						unset($_POST['dfvalores'][$posi]);
						unset($_POST['dvalores'][$posi]);
						$_POST['dcontable'] = is_array($_POST['dcontable']) ? array_values($_POST['dcontable']) : null;
						$_POST['dtdescuentos'] = is_array($_POST['dtdescuentos']) ? array_values($_POST['dtdescuentos']) : null;
						$_POST['ddescuentos'] = is_array($_POST['ddescuentos']) ? array_values($_POST['ddescuentos']) : null;
						$_POST['dndescuentos'] = is_array($_POST['dndescuentos']) ? array_values($_POST['dndescuentos']) : null;
						$_POST['dfvalores'] = is_array($_POST['dfvalores']) ? array_values($_POST['dfvalores']) : null;
						$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
					}
					if ($_POST['agregadetdes'] == '1') {
						$_POST['dtdescuentos'][] = substr($_POST['retencion'], 0, 1);
						$_POST['ddescuentos'][] = $_POST['retencion'];
						$_POST['dndescuentos'][] = $_POST['nretencion'];
						$_POST['dvalores'][] = $_POST['valor'];
						$_POST['dfvalores'][] = number_format((float) ($_POST['valor'] ?? 0), 2);
						$_POST['agregadetdes'] = '0';
					?>
						<script>
							document.form2.porcentaje.value = 0;
							document.form2.vporcentaje.value = 0;
							document.form2.retencion.value = '';
							document.form2.valor.value = '';
						</script>
					<?php
					}
					?>
					<tr>
						<td class="titulos">Retenciones e Ingresos</td>
						<td class="titulos">Contable</td>
						<td class="titulos">Valor</td>
						<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='eliminad' id='eliminad'></td>
					</tr>
					<?php
					$totalpagar = 0;
					//		echo "v:".$_POST[valor];

					for ($x = 0; $x < count((array) $_POST['dndescuentos']); $x++) {
						$tm = strlen($_POST['dndescuentos'][$x]);
						if (str_starts_with($_POST['dndescuentos'][$x], 'R')) {
							$sqlr = "select *from tesoretenciones_det,tesoretenciones where tesoretenciones.id='" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "'  and tesoretenciones_det.codigo=tesoretenciones.codigo  order by tesoretenciones_det.codigo asc";
							$res2 = mysqli_query($linkbd_v7, $sqlr);
							//echo $sqlr;
							//$row2 =mysql_fetch_row($res2);
							while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
								//if(substr($row2[2],0,1)=='2')
								// {
								//$vpor=$row2[4];
								$vcont = $row2[2];
								//}
							}
						}
						//************
						if (str_starts_with($_POST['dndescuentos'][$x], 'I')) {
							$sqlr = "select *from  tesoingresos_det where codigo='" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "' ";
							$res2 = mysqli_query($linkbd_v7, $sqlr);
							// echo "<br>$row[0] - ".$sqlr;
							while ($row2 = ($res2 ? mysqli_fetch_row($res2) : null)) {
								$sqlr = "select *from  conceptoscontables_det where codigo='$row2[2]' and modulo='4' and tipo='C' ";
								$res3 = mysqli_query($linkbd_v7, $sqlr);
								//echo "<br>$row2[1] - ".$sqlr;
								while ($row3 = ($res3 ? mysqli_fetch_row($res3) : null)) {
									if (str_starts_with($row3[4], '2')) {
										$vpor = $row2[5];
										//$_POST[dtdescuentos][]='I';
										//$_POST[dvalores][]=$row[1]*($vpor/100);
										//$_POST[dfvalores][]=$row[1]*($vpor/100);		   
										//$_POST[ddescuentos][]=$row[0];
										$vcont = $row3[4];
										//$_POST[dndescuentos][]=buscaingreso($row[0]);
										//$totalpagar+=$row[1]*($vpor/100);		   
										//$nv=buscaingreso($row[0]);
										// echo "ing:$row3[4]";
									}
								}
							}
						}
						//**********
						echo "<tr>
								<td class='saludo2'>
									<input name='dtdescuentos[]' value='" . $_POST['dtdescuentos'][$x] . "' type='hidden'>
									<input name='dndescuentos[]' value='" . $_POST['dndescuentos'][$x] . "' type='text' size='100' readonly>
									<input name='ddescuentos[]' value='" . $_POST['ddescuentos'][$x] . "' type='hidden'>
								</td>
								<td class='saludo2'>
									<input name='dcontable[]' value='" . $_POST['dcontable'][$x] . "' type='text' size='20' readonly>
								</td>
								<td class='saludo2'><input name='dfvalores[]' value='" . $_POST['dfvalores'][$x] . "' type='text' size='20' readonly>
									<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='hidden'>
								</td>";
						echo "<td class='saludo2'>
										<a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a>
									</td>
		 						</tr>";
						$totalpagar += $_POST['dvalores'][$x];
					}
					$_POST['valorretencion'] = $totaldes;

					$resultado = convertir($totalpagar);
					$_POST['letras'] = $resultado . " PESOS M/CTE";
					echo "<tr>
								<td>
								</td>
								<td>Total:</td>
								<td class='saludo2'>
									<input type='hidden' name='totalpago2' value='$totalpagar' >
									<input type='text' name='totalpago' value='" . number_format((float) ($totalpagar ?? 0), 2) . "' size='20' readonly>
								</td>
							</tr>";
					echo "<tr>
							<td colspan='3'>
								<input name='letras' type='text' value='$_POST[letras]' size='150' >
							</td>
							</tr>";
					?>
					<script>
						document.form2.valorpagar.value = <?php echo $totalpagar; ?>;
					</script>
				</table>
				<?php
				//***** busca tercero
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
				?>
						<script>
							document.getElementById('retencion').focus();
							document.getElementById('retencion').select();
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

				?>
				<script>
					document.form2.valorpagar.value = <?php echo round($totalpagar, 2); ?>;
					document.form2.diferencia.value = <?php echo round($dif, 2); ?>; //calcularpago();
				</script>
				</table>
				</div>
				<?php
				//  echo "oculto".$_POST[oculto];
				if ($_POST['oculto'] == '2') {

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
					//echo "$bloq  ".$_POST[fecha];
					if ($bloq >= 1) {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fecha);
						$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

						/* The payment and its voucher (type 15, written through VoucherStore) are saved together or not at all. */
						$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(15, (int) $_POST['idcomp']);
						$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, (string) $_POST['concepto'], replaces: true);
						$chequeTransferencia = $_POST['ncheque'] . $_POST['ntransfe'];
						$linkbd_v7->begin_transaction();
						try {
							$sqlr = "delete from tesopagotercerosvigant where id_pago=$_POST[idcomp]";
							mysqli_query($linkbd_v7, $sqlr);
							$sqlr = "delete from tesopagotercerosvigant_det where id_pago=$_POST[idcomp]";
							mysqli_query($linkbd_v7, $sqlr);
							//**verificacion de guardado anteriormente *****
							$sqlr = "insert into tesopagotercerosvigant (`id_pago`, `tercero`, `banco`, `cheque`, `transferencia`, `valor`, `mes`, `concepto`, `cc`, `estado`,fecha) values ($_POST[idcomp],'$_POST[tercero]','$_POST[banco]', '$_POST[ncheque]','$_POST[ntransfe]',$totalpagar,'$_POST[mes]' , '$_POST[concepto]','$_POST[cc]','S','$fechaf')";
							mysqli_query($linkbd_v7, $sqlr);
							for ($x = 0; $x < count((array) $_POST['ddescuentos']); $x++) {
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['dcontable'][$x], (string) $_POST['tercero'], (string) $_POST['cc'], "PAGO RECAUDO A VIG ANTERIOR MES " . $meses[$_POST['mes']], (float) $_POST['dvalores'][$x], 0.0, ['cheque' => $chequeTransferencia]));
								//*** Cuenta BANCO **
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $_POST['cc'], "PAGO RECAUDO A TERCERO MES " . $meses[$_POST['mes']], 0.0, (float) $_POST['dvalores'][$x], ['cheque' => $chequeTransferencia]));

								$sqlr = "insert into tesopagotercerosvigant_det(`id_pago`, `movimiento`, `tipo`, `valor`, `cuenta`, `estado`) values ($_POST[idcomp],'" . substr($_POST['ddescuentos'][$x], 2, $tm - 2) . "','" . $_POST['dtdescuentos'][$x] . "'," . $_POST['dvalores'][$x] . ",'" . $_POST['dcontable'][$x] . "','S')";
								mysqli_query($linkbd_v7, $sqlr);
							}
							\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::save($voucherKey, $linkbd_v7, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd_v7), (string) $_SESSION['cedulausu']));
							$linkbd_v7->commit();
							echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Recaudo a Terceros con Exito <img src='imagenes/confirm.png'><script>pdf()</script></center></td></tr></table>";
						} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
							$linkbd_v7->rollback();
							\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
							echo "<table class='inicio'><tr><td class='saludo1'><center><img src='imagenes/alert.png'>No se guardó el pago: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</center></td></tr></table>";
						} catch (\Throwable $e) {
							$linkbd_v7->rollback();
							\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
							throw $e;
						}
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