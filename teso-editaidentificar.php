<?php
/**
 * RETIRED: an identification now opens at
 * tesoreria/recaudos/identificar/ver/{number}
 * (app/Http/Controllers/Tesoreria/Recaudos/IdentificarRecaudoController.php,
 * Modules\Tesoreria\RecaudoPorClasificar\Identificacion), which does the same.
 * The re-save of the identification and its voucher (oculto=2), which nothing
 * on the screen reached, was not ported. This page only forwards old links
 * (the search, the other identified collection searches) and bookmarks there,
 * keeping ?idrecaudo=; the code below is kept only as a record.
 */
$number = (int) ($_GET['idrecaudo'] ?? 0);
// Without a number the old route sent the browser home; ver/0 would now reach the screen.
header('Location: '.($number > 0 ? 'tesoreria/recaudos/identificar/ver/'.$number : 'principal/inicio'));
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
require 'conversor.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
titlepag();
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Tesoreria</title>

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
			var x = document.getElementById("tipomov").value;
			document.form2.movimiento.value = x;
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
			document.form2.action = "teso-pdfidentificar.php";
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
			//alert("Balance Descuadrado");
			//document.form2.oculto.value=2;
			//alert(document.form2.maximo.value);
			if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
				//document.form2.oculto.value=1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				//document.form2.ncomp.value=parseFloat(document.form2.ncomp.value)+1;

				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				var idcta = document.form2.idcomp.value;
				document.form2.action = "";
				location.href = "teso-editaidentificar.php?idrecaudo=" + idcta + "#";
			}
		}

		function atrasc() {
			//document.form2.oculto.value=2;
			if (document.form2.idcomp.value > 1) {
				//document.form2.oculto.value=1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				var idcta = document.form2.idcomp.value;
				location.href = "teso-editaidentificar.php?idrecaudo=" + idcta + "#";
			}
		}

		function iratras() {
			var idcta = document.getElementById('idcomp').value;
			location.href = "teso-buscaidentificar.php?idcta=" + idcta;
		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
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
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-identificar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscaidentificar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			$_POST['vigencia'] = $vigencia;
			$sqlr = "select valor_inicial,descripcion_valor from dominios where nombre_dominio='INGRESOS_IDENTIFICAR'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['codingreso'] = $row[0];
				$_POST['ningreso'] = $row[1];
			}
			?>
			<?php
			if (!$_POST['oculto']) {

				$sqlr = "select max(id) from  tesoidentificar";
				$res = mysqli_query($linkbd, $sqlr);
				//echo $sqlr;
				$r = ($res ? mysqli_fetch_row($res) : null);
				$_POST['maximo'] = $r[0];
			}
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if (!$_POST['oculto']) {
				$check1 = "checked";
				$fec = date("d/m/Y");
				$_POST['vigencia'] = $vigencia;

				$sqlr = "select *from cuentacaja where estado='S' and vigencia=" . $vigusu;
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['cuentacaja'] = $row[1];
				}
				if (!$_POST['oculto']) {
					$sqlr = "select distinct *from tesoidentificar, tesoidentificar_det   where tesoidentificar.id=$_GET[idrecaudo]  AND tesoidentificar.id=tesoidentificar_det.id_identificar and tesoidentificar_det.id_identificar=$_GET[idrecaudo] and tesoidentificar_det.tipo_mov='201' and tesoidentificar.tipo_mov='201'";
					if ($_POST['movimiento'] == '401') {
						$sqlr = "select distinct *from tesoidentificar, tesoidentificar_det   where tesoidentificar.id=$_GET[idrecaudo]  AND tesoidentificar.id=tesoidentificar_det.id_identificar and tesoidentificar_det.id_identificar=$_GET[idrecaudo] and tesoidentificar_det.tipo_mov='401' and tesoidentificar.tipo_mov='401'";
					}
					$res = mysqli_query($linkbd, $sqlr);
					$cont = 0;
					$_POST['idcomp'] = $_GET['idrecaudo'];
					$total = 0;
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						$p1 = substr($row[2], 0, 4);
						$p2 = substr($row[2], 5, 2);
						$p3 = substr($row[2], 8, 2);
						$_POST['fecha'] = $p3 . "/" . $p2 . "/" . $p1;
						$_POST['cc'] = $row[8];
						$_POST['dcoding'][$cont] = $row[14];
						$_POST['banco'] = $row[18];
						$_POST['dnbanco'] = buscatercero($row[4]);
						$_POST['dncoding'][$cont] = buscaingresoPorIdentificar($row[14]);
						$_POST['tercero'] = $row[7];
						$_POST['ntercero'] = buscatercero($row[7]);
						// $row[7]."<br>";
						$_POST['concepto'] = $row[6];
						$total = $total + $row[15];
						$_POST['totalc'] = $total;
						$_POST['dvalores'][$cont] = $row[15];
						$cont = $cont + 1;
					}

					$sqlr = "SELECT estado FROM `tesoidentificar` WHERE id=$_GET[idrecaudo]";
					$res = mysqli_query($linkbd, $sqlr);
					$row = ($res ? mysqli_fetch_row($res) : null);
					if ($row[0] == "S" || $row[0] == "P") {
						$_POST['estado'] = "ACTIVO";
						$_POST['estadoc'] = "#0CD02A";
					} elseif ($row[0] == "R") {
						$_POST['estado'] = "REVERSADO";
						$_POST['estadoc'] = "#FF0000";
					} else {
						$_POST['tipomovimiento'] = 201;
						$_POST['estado'] = "ANULADO";
						$_POST['estadoc'] = "#FF0000";
					}


					$sqlr = "select distinct *from tesoidentificar, tesoidentificar_det ,tesobancosctas   where	 tesobancosctas.ncuentaban= tesoidentificar.ncuentaban  and tesoidentificar.id=$_GET[idrecaudo]  AND tesoidentificar.id=tesoidentificar_det.id_identificar and tesoidentificar_det.id_identificar=$_GET[idrecaudo] and tesoidentificar.tipo_mov='201' and tesoidentificar_det.tipo_mov='201'";
					$res = mysqli_query($linkbd, $sqlr);
					//$cont=0;
					//echo $sqlr;
					//$_POST[idcomp]=$_GET[idrecaudo];	
					//$total=0;
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {	/*$p1=substr($row[2],0,4);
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
			<form name="form2" id="form2" method="post" action="">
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
					$nresul = buscaingresoPorIdentificar($_POST['codingreso']);
					if ($nresul != '') {
						$_POST['ningreso'] = $nresul;
					} else {
						$_POST['ningreso'] = "";
					}
				}

				?>
				<table class="inicio" align="center">
					<tr>
						<td style="width:95%;" class="titulos" colspan="2">Ingresos Identificados</td>
						<td style="width:5%;" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:80%;">
							<table>
								<tr>
									<td style="width:15%; " class="saludo1">Numero Ingreso:</td>
									<td style="width:20%;">
										<a href="#" onClick="atrasc()"><img src="imagenes/back.png" title="anterior" align="absmiddle"></a>
										<input name="idcomp" id="idcomp" type="text" value="<?php echo $_POST['idcomp'] ?>" style="width:70%;" onKeyUp="return tabular(event,this) " readonly>
										<a href="#" onClick="adelante()"><img src="imagenes/next.png" title="siguiente" align="absmiddle"></a>
										<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
									</td>
									<td style="width:10%; " class="saludo1">Fecha:</td>
									<td style="width:20%;">
										<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" style="width:60%;" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly>

									</td>
									<td style="width:10%;" class="saludo1">Vigencia:</td>
									<td style="width:10%;">
										<input type="text" id="vigencia" name="vigencia" onKeyPress="javascript:return solonumeros(event)"
											onKeyUp="return tabular(event,this)" style="width:40%;" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
									</td>
									<td class="saludo1">Estado:</td>
									<td style="width:50%">
										<input type="text" name="estado" value="<?php echo $_POST['estado'] ?>" style="width:40%; background-color:<?php echo $_POST['estadoc'] ?>; color:white; text-align:center;" readonly>
										<input type="hidden" name="estadoc" value="<?php echo $_POST['estadoc'] ?>">
										<select name="tipomov" id="tipomov" style="width:50%;" onKeyUp="return tabular(event,this)" onChange="validar()" style="float:right">
											<?php
											$codMovimiento = '201';
											if (isset($_POST['movimiento'])) {
												if (!empty($_POST['movimiento']))
													$codMovimiento = $_POST['movimiento'];
											}
											$sql = "SELECT tipo_mov FROM tesoidentificar where id=$_POST[idcomp] ORDER BY tipo_mov";

											$resultMov = mysqli_query($linkbd, $sql);
											$movimientos = [];
											$movimientos["201"]["nombre"] = "201-Documento de Creacion";
											$movimientos["201"]["estado"] = "";
											$movimientos["401"]["nombre"] = "401-Reversion Total";
											$movimientos["401"]["estado"] = "";
											while ($row = ($resultMov ? mysqli_fetch_row($resultMov) : null)) {
												$mov = $movimientos[$row[0]]["nombre"];
												$movimientos[$codMovimiento]["estado"] = "selected";
												$state = $movimientos[$row[0]]["estado"];
												echo "<option value='$row[0]' $state>$mov</option>";
											}
											$movimientos[$codMovimiento]["estado"] = "";
											echo "<input type='hidden' id='movimiento' name='movimiento' value='$_POST[movimiento]' />";
											?>
										</select>
										<input name="estado" type="hidden" id="estado" value="<?php echo $_POST['estado'] ?>">
									</td>
								</tr>
								<tr>
									<td class="saludo1">Recaudado:</td>
									<td colspan="3">
										<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)" style="width:100%;" disabled>
											<option value="">Seleccione....</option>
											<?php

											$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
											$res = mysqli_query($linkbd, $sqlr);
											while ($row = ($res ? mysqli_fetch_row($res) : null)) {
												echo "<option value=$row[1] ";
												$i = $row[1];
												$ncb = buscacuenta($row[1]);
												if ($i == $_POST['banco']) {
													echo "SELECTED";
													$_POST['nbanco'] = $row[4];
													$_POST['ter'] = $row[5];
													$_POST['cb'] = $row[2];
												}
												echo ">" . substr($ncb, 0, 70) . " - Cuenta " . $row[3] . "</option>";
											}
											?>
										</select>
										<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>"><input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
									</td>
									<td colspan="4">
										<input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" style="width:100%;" readonly>
									</td>
								</tr>
								<tr>
									<td class="saludo1">Concepto Recaudo:</td>
									<td colspan="7">
										<input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" readonly>
									</td>
								</tr>
								<tr>
									<td class="saludo1">NIT: </td>
									<td>
										<input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" readonly>

									</td>
									<td class="saludo1">Contribuyente:</td>
									<td colspan="5" style="width:25%;">
										<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this) " readonly>
										<input type="hidden" value="0" name="bt">
										<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
										<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
										<input type="hidden" value="1" name="oculto">
									</td>

								</tr>
								<tr>
									<td class="saludo1">Ingreso:</td>
									<td style="width:60%;" colspan="3">
										<input type="text" id="codingreso" name="codingreso" value="<?php echo $_POST['codingreso'] ?>" style="width:14%;" onKeyUp="return tabular(event,this)" onBlur="buscaing(event)" readonly>
										<input type="hidden" value="0" name="bin">
										<input name="ningreso" type="text" id="ningreso" value="<?php echo $_POST['ningreso'] ?>" style="width:85%;" readonly>
									</td>
									<td class="saludo1">Centro Costo:</td>
									<td colspan="4">
										<select name="cc" onChange="validar()" onKeyUp="return tabular(event,this)">
											<?php
											$sqlr = "select *from centrocosto where estado='S'";
											$res = mysqli_query($linkbd, $sqlr);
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
							</table>
						</td>
						<td colspan="2" style="width:20%; background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:left; background-size: 70% 100%;"></td>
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
					$nresul = buscaingresoPorIdentificar($_POST['codingreso']);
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

				<div class="subpantalla" style="height:46%">
					<table class="inicio">
						<tr>
							<td colspan="3" class="titulos">Detalle Identificados</td>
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
								document.form2.valor.value = "";
								document.form2.valor.select();
								document.form2.valor.focus();
							</script>

						<?php
						}
						$_POST['totalc'] = 0;
						for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
							echo "<tr>
									 			<td class='saludo1' style='width:8%;'>
									 				<input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' type='text' style='width:100%;' readonly>
									 			</td>
									 			<td class='saludo1' style='width:70%;'>
									 				<input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' type='text' style='width:100%;' readonly>
									 			</td>
									 			<td class='saludo1' style='width:20%;'>
									 				<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text' style='width:100%;' readonly>
									 			</td>
									 			
									 		</tr>";
							$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + \App\LegacyNumber::of($_POST['dvalores'][$x]);
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr>
							 				<td></td>
							 				<td class='saludo2'>Total</td>
							 				<td class='saludo1'>
							 					<input name='totalcf' type='text' style='width:100%;' value='$_POST[totalcf]' readonly>
							 					<input name='totalc' type='hidden' value='$_POST[totalc]'>
							 				</td>
							 			</tr>
							 			<tr>
							 				<td class='saludo1'>Son:</td>
							 				<td >
							 					<input name='letras' type='text' value='$_POST[letras]' style='width:100%;' readonly>
							 				</td>
							 			</tr>";
						?>
					</table>
				</div>
				<?php
				if ($_POST['oculto'] == '2') {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
					/* The voucher (type 35) is written through VoucherStore: closed period, balance, closed bank reconciliation. */
					$consec = $_POST['idcomp'];
					$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(35, (int) $consec);
					\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, strtoupper((string) $_POST['concepto']), replaces: true);
					$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);

					echo "<input type='hidden' name='ncomp' value='$consec'>";

					for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
						//***** BUSQUEDA INGRESO ********
						$sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
						$resi = mysqli_query($linkbd, $sqlri);
						//	echo "$sqlri <br>";	    
						while ($rowi = ($resi ? mysqli_fetch_row($resi) : null)) {
							//**** busqueda concepto contable*****
							$sq = "select fechainicial from conceptoscontables_det where codigo=" . $rowi[2] . " and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
							$re = mysqli_query($linkbd, $sq);
							while ($ro = ($re ? mysqli_fetch_assoc($re) : null)) {
								$_POST['fechacausa'] = $ro["fechainicial"];
							}
							$sqlrc = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=" . $rowi[2] . " and tipo='C' and fechainicial='" . $_POST['fechacausa'] . "'";
							$resc = mysqli_query($linkbd, $sqlrc);
							//	echo "con: $sqlrc <br>";	      
							while ($rowc = ($resc ? mysqli_fetch_row($resc) : null)) {
								$porce = $rowi[5];
								if ($_POST['cc'] == $rowc[5]) {
									if ($rowc[7] == 'S') {
										$valorcred = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
										//echo "-Valor:".$_POST[dvalores][$x];
										$valordeb = 0;
										$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $rowc[4], (string) $_POST['tercero'], (string) $_POST['cc'], "Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valorcred, (float) $valordeb));
										//									echo "<br>".$sqlr;
										$valordeb = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
										$valorcred = 0;
										$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $_POST['cc'], "Ingreso por Identificar " . strtoupper($_POST['dncoding'][$x]), (float) $valorcred, (float) $valordeb));
										$vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
									}
								}
								//echo "Conc: $sqlr <br>";
							}
						}
					}
					$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::reflectForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu'], true);
					if (!$resultado['status']) {
						echo "<script>alert(" . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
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