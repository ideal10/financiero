<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

require "./Librerias/core/Helpers.php";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
		}

		function guardar() {
			let estado = document.form2.estadoc.value;

			if (estado == "R") {
				alert("El recaudo ya fue reversado, no se puede guardar");
				return;
			}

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
			document.form2.action = "teso-pdfrecaudostrans.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "ingresos-ventana.php?ti=I&modulo=4";
			}
		}

		function adelante() {
			var maximo = document.form2.maximo.value;
			//alert(maximo);
			var actual = document.form2.idcomp.value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				var idcta = parseFloat(document.form2.idcomp.value) + 1;
				location.href = "cont-recaudotransferencia-reflejar.php?idrecaudo=" + idcta;
			}
		}

		function atrasc() {
			var actual = document.form2.idcomp.value;
			if (0 < parseFloat(actual)) {
				var idcta = document.form2.idcomp.value - 1;
				location.href = "cont-recaudotransferencia-reflejar.php?idrecaudo=" + idcta;
			}
		}

		function iratras() {
			var idcomp = document.form2.idcomp.value;
			location.href = "cont-reflejardocs.php";
		}

		function validar2() {
			document.form2.oculto.value = 1;
			document.form2.ncomp.value = document.form2.idcomp.value;
			let idcta = document.form2.idcomp.value;
			location.href = "cont-recaudotransferencia-reflejar.php?idrecaudo=" + idcta;
			//document.form2.submit();
		}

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
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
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
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Reflejar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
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
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		if ($_GET['consecutivo'] == '' && $_POST['idcomp'] == '') {
			$sqlr = "SELECT * FROM tesorecaudotransferencia WHERE 1 ORDER BY id_recaudo DESC";
			$res = mysqli_query($linkbd, $sqlr);
			$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['idcomp'] = $row[0];
		}
		//echo  "hola";
		//$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
		//$vigencia=$vigusu;
		//$_POST[vigencia]=$vigencia;
		//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones

		$fec = date("d/m/Y");
		if ($_POST['idcomp'] != '') {
			$sqlr = "select distinct *, tesorecaudotransferencia.estado as estadoRec from tesorecaudotransferencia, tesorecaudotransferencia_det   where	  tesorecaudotransferencia.id_recaudo=$_POST[idcomp] AND tesorecaudotransferencia.tipo_mov = '101' AND tesorecaudotransferencia.ID_recaudo=tesorecaudotransferencia_det.ID_recaudo and tesorecaudotransferencia_det.id_recaudo=$_POST[idcomp]";
			$res = mysqli_query($linkbd, $sqlr);
			$cont = 0;
			$total = 0;
		}
		if ($_GET['consecutivo'] != '') {
			$sqlr = "select distinct *, tesorecaudotransferencia.estado as estadoRec from tesorecaudotransferencia, tesorecaudotransferencia_det   where	  tesorecaudotransferencia.id_recaudo=$_GET[consecutivo] AND tesorecaudotransferencia.tipo_mov = '101' AND tesorecaudotransferencia.ID_recaudo=tesorecaudotransferencia_det.ID_recaudo and tesorecaudotransferencia_det.id_recaudo=$_GET[consecutivo]";
			$res = mysqli_query($linkbd, $sqlr);
			$cont = 0;
			$_POST['idcomp'] = $_GET['consecutivo'];
			$total = 0;
		}
		if ($_GET['idrecaudo'] != '') {
			$sqlr = "select distinct *, tesorecaudotransferencia.estado as estadoRec from tesorecaudotransferencia, tesorecaudotransferencia_det   where	  tesorecaudotransferencia.id_recaudo=$_GET[idrecaudo] AND tesorecaudotransferencia.tipo_mov = '101' AND tesorecaudotransferencia.ID_recaudo=tesorecaudotransferencia_det.ID_recaudo and tesorecaudotransferencia_det.id_recaudo=$_GET[idrecaudo]";
			$res = mysqli_query($linkbd, $sqlr);
			$cont = 0;
			$_POST['idcomp'] = $_GET['idrecaudo'];
			$total = 0;
		}
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {
			$p1 = substr($row['fecha'], 0, 4);
			$p2 = substr($row['fecha'], 5, 2);
			$p3 = substr($row['fecha'], 8, 2);
			$_POST['vigencia'] = $row['vigencia'];
			$_POST['fecha'] = $p3 . "/" . $p2 . "/" . $p1;
			/* $_POST['cc']=$row[8]; */
			$_POST['liquidacion'] = $row['idcomp'];
			$_POST['dcoding'][$cont] = $row['ingreso'];
			$_POST['banco'] = $row['banco'];
			$_POST['dnbanco'] = buscatercero($row['banco']);
			$_POST['dncoding'][$cont] = buscaingreso($row['ingreso']);
			$_POST['tercero'] = $row['tercero'];
			$_POST['ntercero'] = buscatercero($row['tercero']);
			$_POST['concepto'] = $row['concepto'];
			$total = $total + $row['valor'];
			$_POST['totalc'] = $total;
			$_POST['dvalores'][$cont] = $row['valor'];
			$_POST['estadoc'] = $row['estadoRec'];
			if ($_POST['oculto'] != '2') {
				$_POST['medioDePagosgr'] = $row['mediopago'];
			}

			$sqlrLiquidarDet = "SELECT cc FROM tesorecaudotransferencialiquidar_det WHERE id_recaudo = $_POST[liquidacion] AND ingreso = " . $row['ingreso'];
			$respLiquidarDet = mysqli_query($linkbd, $sqlrLiquidarDet);
			$rowLiquidarDet = $respLiquidarDet instanceof \mysqli_result ? mysqli_fetch_row($respLiquidarDet) : null;
			$_POST['dseccion'][$cont] = $rowLiquidarDet[0];

			$cont = $cont + 1;
		}
		$sqlr = "select distinct *from tesorecaudotransferencialiquidar where tesorecaudotransferencialiquidar.id_recaudo = $_POST[liquidacion]";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['medioDePago'] = $row[11];
		}

		$sqlr = "select *from cuentacaja where estado='S' and vigencia=$_POST[vigencia]";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentacaja'] = $row[1];
		}

		if ($_GET['consecutivo'] != '') {
			$sqlr = "select distinct *from tesorecaudotransferencia, tesorecaudotransferencia_det,tesobancosctas   where	 tesobancosctas.ncuentaban= tesorecaudotransferencia.ncuentaban  and tesorecaudotransferencia.id_recaudo=$_GET[consecutivo]  AND tesorecaudotransferencia.ID_recaudo=tesorecaudotransferencia_det.ID_recaudo and tesorecaudotransferencia_det.id_recaudo=$_GET[consecutivo]";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {
				$_POST['banco'] = $row['cuenta'];
				$_POST['dnbanco'] = buscatercero($row['banco']);
			}
		}
		if ($_GET['idrecaudo'] != '') {
			$sqlr = "select distinct *from tesorecaudotransferencia, tesorecaudotransferencia_det,tesobancosctas   where	 tesobancosctas.ncuentaban= tesorecaudotransferencia.ncuentaban  and tesorecaudotransferencia.id_recaudo=$_GET[idrecaudo]  AND tesorecaudotransferencia.ID_recaudo=tesorecaudotransferencia_det.ID_recaudo and tesorecaudotransferencia_det.id_recaudo=$_GET[idrecaudo]";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {
				$_POST['banco'] = $row['cuenta'];
				$_POST['dnbanco'] = buscatercero($row['banco']);
			}
		}

		if ($_POST['idcomp'] != '') {
			$sqlr = "select distinct *from tesorecaudotransferencia, tesorecaudotransferencia_det,tesobancosctas   where	 tesobancosctas.ncuentaban= tesorecaudotransferencia.ncuentaban  and tesorecaudotransferencia.id_recaudo=$_POST[idcomp]  AND tesorecaudotransferencia.ID_recaudo=tesorecaudotransferencia_det.ID_recaudo and tesorecaudotransferencia_det.id_recaudo=$_POST[idcomp]";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {
				$_POST['banco'] = $row['cuenta'];
				$_POST['dnbanco'] = buscatercero($row['banco']);
			}
		}

		$sql = "SELECT id_recaudo FROM `tesorecaudotransferencia` where 1 order by id_recaudo desc";
		$res = mysqli_query($linkbd, $sql);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['maximo'] = $row[0];
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8"> Recaudos Transferencias</td>
				<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">No Recaudo:</td>
				<td style="width:10%;">&nbsp;<img class="icobut" src="imagenes/back.png" title="anterior" onClick="atrasc()" />&nbsp;<input type="text" name="idcomp" id="idcomp" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " onBlur="validar2()" style="width:50%;" />&nbsp;<img class="icobut" src="imagenes/next.png" title="siguiente" onClick="adelante()" /></td>
				<input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
				<input type="hidden" value="a" name="atras">
				<input type="hidden" value="s" name="siguiente">
				<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
				<script>
					$("#idcomp").keypress(function(e) {
						var id = $("#idcomp").val();
						if (e.which == 13) {
							location.href = "cont-recaudotransferencia-reflejar.php?idrecaudo=" + id;
						}
					});
				</script>
				<td style="width:7%;" class="saludo1">Liquidacion:</td>
				<td style="width:15%;">
					<input type="text" name="liquidacion" value="<?php echo $_POST['liquidacion'] ?>" style="width:40%;" onKeyUp="return tabular(event,this)" readonly />
					<input type="hidden" name="estadoc" value="<?php echo $_POST['estadoc'] ?>" onKeyUp="return tabular(event,this)" readonly />&nbsp;
					<?php
					if ($_POST['estadoc'] == "S") {
						$valuees = "ACTIVO";
						$stylest = "width:40%; background-color:#0CD02A; color:white; text-align:center;";
					} else if ($_POST['estadoc'] == "N") {
						$valuees = "ANULADO";
						$stylest = "width:40%; background-color:#FF0000; color:white; text-align:center;";
					} else if ($_POST['estadoc'] == "P") {
						$valuees = "PAGO";
						$stylest = "width:40%; background-color:#00472D; color:white; text-align:center;";
					} else if ($_POST['estadoc'] == "R") {
						$valuees = "REVERSADO";
						$stylest = "width:40%; background-color:#FF8000; color:white; text-align:center;";
					}
					echo "<input type='text' name='estado' id='estado' value='$valuees' style='$stylest' readonly />";
					?>
				</td>
				<td style="width:7%;" class="saludo1">Fecha:</td>
				<td style="width:20%;"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" style="width:50%;" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly></td>
				<td class="saludo1">Vigencia:</td>
				<td><input type="text" id="vigencia" name="vigencia" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly /></td>
			</tr>
			<tr>
				<?php
				if (\App\LegacyNumber::of($_POST['medioDePago']) != 2) {
				?>
					<td style="width:10%;" class="saludo1">Recaudado:</td>
					<td colspan="3">
						<select id="banco" name="banco" style="width:100%;" />
						<?php
						$sqlr = "select tesobancosctas.estado, tesobancosctas.cuenta, tesobancosctas.ncuentaban, tesobancosctas.tipo, terceros.razonsocial, tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' order by tesobancosctas.cuenta";
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							$ncb = buscacuenta($row[1]);
							if ($row[1] == $_POST['banco']) {
								echo "<option value='$row[1]' SELECTED>$row[1]-" . substr($ncb, 0, 70) . " - Cuenta $row[3]</option>";
								$_POST['nbanco'] = $row[4];
								$_POST['ter'] = $row[5];
								$_POST['cb'] = $row[2];
							}
						}
						?>
						</select>
						<input type="hidden" name="cb" value="<?php echo $_POST['cb'] ?>" />
						<input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>" />
					</td>
					<td colspan="4"><input type="text" id="nbanco" name="nbanco" style="width:100%;" value="<?php echo $_POST['nbanco'] ?>" readonly /></td>
				<?php
				} else {
					$regalias = "MEDIO PAGO SSF";
				?>
					<td class="saludo1">Recaudo: </td>
					<td colspan="5">
						<input type="text" id="regalias" value="<?php echo $regalias; ?>" style="width:100%;" readonly>
					</td>
					<td style="width:8%;" class="saludo1">Medio de Pago:</td>
					<td style="width:10%;">
						<select name="medioDePagosgr" id="medioDePagosgr" style="width:100%;">
							<option value="">No contabiliza </option>
							<?php
							$sqlr = "select *from tesomediodepago where estado='S'";
							$res = mysqli_query($linkbd, $sqlr);
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								echo "<option value=$row[0] ";
								$i = $row[0];
								if ($i == $_POST['medioDePagosgr']) {
									echo "SELECTED";
								}
								echo ">" . $row[0] . " - " . $row[1] . "</option>";
							}
							?>
						</select>
					</td>
				<?php
				}
				?>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">Concepto Recaudo:</td>
				<td colspan="3"><input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%;" readonly /></td>
				<td style="width:7%;" class="saludo1">NIT: </td>
				<td style="width:20%;"><input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" style="width:80%;" readonly /></td>
				<td style="width:7%;" class="saludo1">Contribuyente:</td>
				<td><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly /></td>
			</tr>
		</table>
		<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>" />
		<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>" />
		<input type="hidden" id="cc" name="cc" value="<?php echo $_POST['cc'] ?>" />
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<div class="subpantalla">
			<table class="inicio">
				<tr>
					<td colspan="5" class="titulos">Detalle Recaudos Transferencia</td>
				</tr>
				<tr class="titulos2">
					<td>Codigo</td>
					<td>Ingreso</td>
					<td>Sección presupuestal</td>
					<td>Valor</td>
				</tr>
				<?php
				$_POST['totalc'] = 0;
				for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
					echo "
                            <input type='hidden' name='dcoding[]' value='" . $_POST['dcoding'][$x] . "'/>
                            <input type='hidden' name='dncoding[]' value='" . $_POST['dncoding'][$x] . "'/>
                            <input type='hidden' name='dseccion[]' value='" . $_POST['dseccion'][$x] . "'/'>
                            <input type='hidden' name='dvalores[]' value='" . $_POST['dvalores'][$x] . "'/'>
                            <tr class='saludo1a'>
                                <td style='width:5%;' >" . $_POST['dcoding'][$x] . "</td>
                                <td>" . $_POST['dncoding'][$x] . "</td>
								<td style='width:10%;' >" . $_POST['dseccion'][$x] . "</td>
                                <td style='width:15%;text-align:right;'>$ " . number_format((float) ($_POST['dvalores'][$x] ?? 0), 2, '.', ',') . "</td>
                            </tr>";
					$_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + \App\LegacyNumber::of($_POST['dvalores'][$x]);
					$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
				}
				$resultado = convertir($_POST['totalc']);
				$_POST['letras'] = $resultado . " Pesos";
				echo "
                        <input type='hidden' name='totalcf' value='$_POST[totalcf]'/>
                        <input type='hidden' name='totalc' value='$_POST[totalc]'/>
                        <input type='hidden' name='letras' value='$_POST[letras]'/>
                        <tr class='saludo2'>
                            <td colspan='3' style='text-align:right;'>Total:</td>
                            <td style='text-align:right;'>$ " . number_format((float) ($_POST['totalc'] ?? 0), 2, '.', ',') . "</td>
                        </tr>
                        <tr class='titulos2'>
                            <td>Son:</td>
                            <td colspan='2'>$_POST[letras]</td>
                        </tr>";
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			/* The voucher (type 14) is written through VoucherStore: closed period, balance, closed bank reconciliation; the payment method update and the voucher are written together. */
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
			//***busca el consecutivo del comprobante contable
			$consec = $_POST['idcomp'];
			if ($_POST['estadoc'] == 'S') {
				$esta = 1;
			} else {
				$esta = 0;
			}
			//***cabecera comprobante
			$voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(14, (int) $consec);
			\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaf, strtoupper((string) $_POST['concepto']), replaces: true);
			$draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::get($voucherKey);
			$linkbd->begin_transaction();
			//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
			if (\App\LegacyNumber::of($_POST['medioDePago']) != 2) {
				for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
					//***** BUSQUEDA INGRESO ********
					$sqlri = "SELECT * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "' and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
					$resi = mysqli_query($linkbd, $sqlri);
					while ($rowi = $resi instanceof \mysqli_result ? mysqli_fetch_row($resi) : null) {
						$seccionP = getCentroCosto($_POST['dseccion'][$x]);
						//**** busqueda concepto contable*****
						$sq = "select fechainicial from conceptoscontables_det where codigo='$rowi[2]' and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' AND cc = '" . $seccionP['id_cc'] . "' order by fechainicial asc";
						$re = mysqli_query($linkbd, $sq);
						while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
							$_POST['fechacausa'] = $ro["fechainicial"];
						}
						$sqlrc = "SELECT * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='$rowi[2]' and tipo='C' and fechainicial='" . $_POST['fechacausa'] . "' AND cc = '" . $seccionP['id_cc'] . "'";
						$resc = mysqli_query($linkbd, $sqlrc);

						while ($rowc = $resc instanceof \mysqli_result ? mysqli_fetch_row($resc) : null) {
							$porce = $rowi[5];
							if ($rowc[6] == "S") {
								$valorcred = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
								$valordeb = 0;
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $rowc[4], (string) $_POST['tercero'], (string) $seccionP['id_cc'], 'Recaudo Transferencia' . strtoupper($_POST['dncoding'][$x]), (float) $valordeb, (float) $valorcred));
								$valordeb = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
								$valorcred = 0;
								$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $_POST['banco'], (string) $_POST['tercero'], (string) $seccionP['id_cc'], 'Recaudo Transferencia' . strtoupper($_POST['dncoding'][$x]), (float) $valordeb, (float) $valorcred));
							}
						}
					}
				}
			} elseif ($_POST['medioDePagosgr'] != '') {
				$sqlr = "UPDATE tesorecaudotransferencia SET mediopago='$_POST[medioDePagosgr]' WHERE id_recaudo=$_POST[idcomp]";
				mysqli_query($linkbd, $sqlr);

				for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
					$seccionP = getCentroCosto($_POST['dseccion'][$x]);
					//***** BUSQUEDA INGRESO ********
					$sqlri = "Select * from tesoingresos_det where codigo='" . $_POST['dcoding'][$x] . "'  and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo = '" . $_POST['dcoding'][$x] . "')";
					$resi = mysqli_query($linkbd, $sqlri);
					while ($rowi = $resi instanceof \mysqli_result ? mysqli_fetch_row($resi) : null) {
						//**** busqueda concepto contable*****
						$sq = "select fechainicial from conceptoscontables_det where codigo='" . $rowi[2] . "' and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
						$re = mysqli_query($linkbd, $sq);
						while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
							$_POST['fechacausa'] = $ro["fechainicial"];
						}
						$sqlrc = "Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=" . $rowi[2] . " and tipo='C' and fechainicial='" . $_POST['fechacausa'] . "'";
						$resc = mysqli_query($linkbd, $sqlrc);
						//	echo "con: $sqlrc <br>";	      
						while ($rowc = $resc instanceof \mysqli_result ? mysqli_fetch_row($resc) : null) {
							$porce = $rowi[5];
							if ($seccionP['id_cc'] == $rowc[5]) {
								if ($rowc[6] == 'S') {
									$valorcred = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
									$valordeb = 0;
									$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $rowc[4], (string) $_POST['tercero'], (string) $seccionP['id_cc'], 'Recaudo Transferencia' . strtoupper($_POST['dncoding'][$x]), (float) $valordeb, (float) $valorcred));
									//echo "<br>".$sqlr;
									$valordeb = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
									$valorcred = 0;
									$sqlrMedioPago = "SELECT cuentacontable FROM tesomediodepago WHERE id='$_POST[medioDePagosgr]' AND estado='S'";
									$resMedioPago = mysqli_query($linkbd, $sqlrMedioPago);
									$rowMedioPago = $resMedioPago instanceof \mysqli_result ? mysqli_fetch_row($resMedioPago) : null;
									$draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) ($rowMedioPago[0] ?? ''), (string) $_POST['tercero'], (string) $seccionP['id_cc'], 'Recaudo Transferencia' . strtoupper($_POST['dncoding'][$x]), (float) $valordeb, (float) $valorcred));

									$sqlrBanco = "select tesobancosctas.estado, tesobancosctas.cuenta, tesobancosctas.ncuentaban, tesobancosctas.tipo, terceros.razonsocial, tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.cuenta='$rowMedioPago[0]' and tesobancosctas.estado='S' ";
									$resBanco = mysqli_query($linkbd, $sqlrBanco);
									$rowBanco = $resBanco instanceof \mysqli_result ? mysqli_fetch_row($resBanco) : null;
									$_POST['nbanco'] = $rowBanco[4];
									$_POST['ter'] = $rowBanco[5];
									$_POST['cb'] = $rowBanco[2];
									$vi = \App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100);
								}
							}
						}
					}
				}
			} else {
				$sqlr = "UPDATE tesorecaudotransferencia SET mediopago='' WHERE id_recaudo=$_POST[idcomp]";
				mysqli_query($linkbd, $sqlr);
			}
			if ($draft->lines() !== []) {
				$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::reflectForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu'], $esta == 1);
			} else {
				/* Without lines (e.g. payment by SGR without a payment method) there is no voucher: the stored one is deleted. */
				\Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
				$resultado = ['status' => true, 'msg' => ''];
				try {
					if ((new \Modules\Contabilidad\Comprobante\ComprobanteReader($linkbd))->headerDates($voucherKey) !== []) {
						(new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->delete($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
					}
				} catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
					$resultado = ['status' => false, 'msg' => $e->getMessage()];
				}
			}
			if ($resultado['status']) {
				$linkbd->commit();
				//************ insercion de cabecera recaudos ************
				//************** insercion de consignaciones **************
				echo "<table  class='inicio'><tr><td class='saludo1'><center>Se ha reflejado el Recaudo con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
			} else {
				$linkbd->rollback();
				echo "<script>despliegamodalm('visible', '2', " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ");</script>";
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
	</table>
	</div>
	</div>
</body>

</html>