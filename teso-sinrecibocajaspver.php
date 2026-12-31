<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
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

$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<script>
		function validar() {
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "teso-pdfsinrecaja.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante(scrtop, numpag, limreg, filtro) {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				var idcta = document.getElementById('ncomp').value;
				document.form2.action = "teso-sinrecibocajaspver.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro) {
			if (document.form2.ncomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				var idcta = document.getElementById('ncomp').value;
				document.form2.action = "teso-sinrecibocajaspver.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('ncomp').value;
			location.href = "teso-buscasinrecibocajasp.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function validar2() {
			//   alert("Balance Descuadrado");
			document.form2.oculto.value = 1;
			document.form2.action = "teso-sinrecibocajaspver.php";
			document.form2.submit();
		}
	</script>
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
	$scrtop = 22 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-sinrecibocajasp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscasinrecibocajasp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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

			$vigencia = date('Y');
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			$sqlr = "select *from cuentacaja where estado='S' and vigencia=" . $_SESSION["vigencia"];
			//	echo $sqlr;
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['cuentacaja'] = $row[1];
			}
			?>
			<?php
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if (!$_POST['oculto']) {
				$sqlr = "select max(id_recibos) from  tesosinreciboscajasp ORDER BY id_recibos DESC";
				$res = mysqli_query($linkbd, $sqlr);
				//echo $sqlr;
				$r = ($res ? mysqli_fetch_row($res) : null);
				$_POST['maximo'] = $r[0];
				$_POST['ncomp'] = $_GET['idrecibo'];
				$_POST['idcomp'] = $_GET['idrecibo'];
			}
			if (!$_POST['oculto']) {
				$_POST['tabgroup1'] = 1;
				$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='COBRO_RECIBOS' AND descripcion_valor='$vigusu' and  tipo='S'";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = ($res ? mysqli_fetch_row($res) : null)) {
					$_POST['cobrorecibo'] = $row[0];
					$_POST['vcobrorecibo'] = $row[1];
					$_POST['tcobrorecibo'] = $row[2];
				}
			}
			$sqlr = "select * from tesosinreciboscajasp where id_recibos=$_POST[idcomp]";
			$res = mysqli_query($linkbd, $sqlr); //echo $sqlr;
			while ($r = ($res ? mysqli_fetch_row($res) : null)) {
				$_POST['tiporec'] = $r[10];
			}

			switch ($_POST['tiporec']) {

				case 3:
					$sqlr = "select *from tesosinreciboscajasp,tesosinrecaudossp where tesosinrecaudossp.id_recaudo=tesosinreciboscajasp.id_recaudo and tesosinreciboscajasp.id_recibos=" . $_POST['idcomp'];
					//echo $sqlr;
					$res = mysqli_query($linkbd, $sqlr);
					while ($row = ($res ? mysqli_fetch_row($res) : null)) {
						//$_POST[idcomp]=$row[0];	
						$_POST['idrecaudo'] = $row[11];
						$_POST['fecha'] = $row[2];
						$_POST['vigencia'] = $row[3];
						$_POST['concepto'] = $row[17];
						$_POST['tiporec'] = $row[10];
						$_POST['modorec'] = $row[5];
						$_POST['banco'] = $row[7];
						$_POST['cb'] = $row[6];
						$_POST['estadoc'] = $row[9];
						if ($_POST['estadoc'] == 'N')
							$_POST['estado'] = "ANULADO";
						else
							$_POST['estado'] = "ACTIVO";
						$_POST['valorecaudo'] = $row[8];
						$_POST['tercero'] = $row[15];
						$_POST['ntercero'] = buscatercero($_POST['tercero']);
					}
					break;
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
				<input name="encontro" type="hidden" value="<?php echo $_POST['encontro'] ?>">
				<input name="codcatastral" type="hidden" value="<?php echo $_POST['codcatastral'] ?>">

				<?php
				if ($_POST['oculto']) {
					/*$sqlr="select *from tesorecaudos where tesorecaudos.id_recaudo=$_POST[idrecaudo] ";
 // echo "$sqlr";
  	  $_POST[encontro]="";
  $res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
	{
	  $_POST[concepto]=$row[6];	
	  $_POST[valorecaudo]=$row[5];	
	  $_POST[totalc]=$row[5];	
	  $_POST[tercero]=$row[4];	
	  $_POST[ntercero]=buscatercero($row[4]);	
	  $_POST[modorec]=$row[5];			 		  
	$_POST[banco]=$row[7];
	  $_POST[encontro]=1;
	}*/
				}
				?>
				<div class="tabsic" style="height:36%; width:99.6%;">
					<div class="tab">
						<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
						<label for="tab-1">Ingresos Propios</label>
						<div class="content" style="overflow-x:hidden;">
							<table class="inicio" align="center">
								<tr>
									<td class="titulos" colspan="8">Ingresos Propios</td>
									<td style="width:7%" class="cerrar"><a href="teso-principal.php"> Cerrar</a></td>
								</tr>
								<tr>
									<td style="width:2.5cm" class="saludo1">No Recibo:</td>
									<td style="width:15%">
										<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a> <input name="cuentacaja" type="hidden" value="<?php echo $_POST['cuentacaja'] ?>">
										<input id="idcomp" name="idcomp" type="text" style="width:50%" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " onBlur="validar2()">
										<input id="ncomp" name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
										<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a> <input type="hidden" value="a" name="atras">
										<input type="hidden" value="s" name="siguiente"><input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
									</td>
									<td style="width:2.5cm" class="saludo1">Fecha:</td>
									<td style="width:10%">
										<input name="fecha" type="text" onKeyDown="mascara(this,'/',patron,true)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['fecha'] ?>" style="width:100%" maxlength="10" readonly>
									</td>
									<td style="width:2.5cm" class="saludo1">Vigencia:</td>
									<td style="width:10%">
										<input type="text" id="vigencia" name="vigencia" style="width:100%" onKeyPress="javascript:return solonumeros(event)"
											onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
									</td>
									<td style="width:2.5cm" class="saludo1">Estado:</td>
									<td style="width:10%">
										<?php
										if ($_POST['estado'] == 'ACTIVO') {
											echo "<input name='estado' type='text' value='ACTIVO' size='5' style='width:100%; background-color:#0CD02A; color:white; text-align:center;' readonly >";
										} else {
											echo "<input name='estado' type='text' value='ANULADO' size='5' style='width:100%; background-color:#FF0000; color:white; text-align:center;' readonly >";
										}
										?>
										<input type="hidden" name="estadoc" value="<?php echo $_POST['estadoc'] ?>">
									</td>
								</tr>
								<tr>
									<td class="saludo1"> Recaudo:</td>
									<td>
										<select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)" onChange="validar()" disabled>
											<option value="1" <?php if ($_POST['tiporec'] == '1') echo "SELECTED"; ?>>Predial</option>
											<option value="2" <?php if ($_POST['tiporec'] == '2') echo "SELECTED"; ?>>Industria y Comercio</option>
											<option value="3" <?php if ($_POST['tiporec'] == '3') echo "SELECTED"; ?>>Otros Recaudos</option>
										</select>
									</td>
									<td class="saludo1">No Liquid:</td>
									<td>
										<input name="idrecaudo" type="text" id="idrecaudo" onChange="validar()" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['idrecaudo'] ?>" style="width:100%" readonly>
									</td>
									<td class="saludo1">Recaudado en:</td>
									<td colspan="3">
										<input id="modorec" name="modorec" type="text" style="width:15%; text-transform:uppercase" value="<?php echo $_POST['modorec'] ?>" readonly>
										<?php
										if ($_POST['modorec'] == 'banco') {
										?>
											<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)" style="width:84%;" disabled>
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
													echo ">" . $row[2] . " - Cuenta " . $row[3] . " - " . $row[4] . "</option>";
												}
												?>
											</select>
											<input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>"><input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
											<input type="hidden" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" style="width:100%" readonly>
									</td>
								<?php
										}
								?>
								</tr>
								<tr>
									<td class="saludo1">Concepto:</td>
									<td colspan="7">
										<input name="concepto" type="text" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['concepto'] ?>" style="width:100%" readonly>
									</td>
								</tr>
								<tr>
									<td class="saludo1">Valor:</td>
									<td>
										<input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST['valorecaudo'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
									</td>
									<td class="saludo1">Documento: </td>
									<td>
										<input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this)" readonly>
									</td>
									<td class="saludo1">Contribuyente:</td>
									<td colspan="3">
										<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" onKeyUp="return tabular(event,this) " readonly>
										<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
										<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
										<input type="hidden" value="1" name="oculto" id="oculto">
										<input type="hidden" value="<?php echo $_POST['tiporeca'] ?>" name="trec">
										<input type="hidden" value="0" name="agregadet">
									</td>
								</tr>
							</table>
						</div>
					</div> <!-- Termina tab -->

					<div class="tab">
						<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
						<label for="tab-2">Afectacion Presupuestal</label>
						<div class="content" style="overflow-x:hidden;">
							<table class="inicio" style="overflow:scroll">
								<tr>
									<td class="titulos" colspan="3">Detalle Comprobantes</td>
								</tr>
								<tr>
									<td class="titulos2">Cuenta</td>
									<td class="titulos2">Nombre Cuenta</td>
									<td class="titulos2">Valor</td>
								</tr>
								<input type="hidden" id="totaldes" name="totaldes" value="<?php echo $_POST['totaldes'] ?>" readonly>

								<?php
								$totaldes = 0;
								$_POST['dcuenta'] = [];
								$_POST['ncuenta'] = [];
								$_POST['rvalor'] = [];

								$sqlr = "select *from pptosinrecibocajaspppto where idrecibo=$_POST[idcomp] and vigencia=$_POST[vigencia] and cuenta!=''";
								$resd = mysqli_query($linkbd, $sqlr);

								$iter = 'saludo1a';
								$iter2 = 'saludo2';
								$cr = 0;
								while ($rowd = ($resd ? mysqli_fetch_row($resd) : null)) {
									$nresult = buscacuentapres($rowd[1], $rowd[4]);
									echo "<tr class=$iter>
												<td >
													<input name='dcuenta[]' value='$rowd[1]' type='text' size='20' readonly>
												</td>
												<td >
													<input name='ncuenta[]' value='$nresult' type='text' size='55' readonly>
												</td>
												<td >
													<input name='rvalor[]' value='" . number_format((float) ($rowd[3] ?? 0), 2) . "' type='text' size='10' readonly>
												</td>
											</tr>";
									$var1 = $rowd[3];
									$var1 = $var1;
									$cuentavar1 = $cuentavar1 + $var1;
									$_POST['varto'] = number_format((float) ($cuentavar1 ?? 0), 2, ".", ",");
								}
								echo "<tr class=$iter><td> </td></tr>";
								echo "<tr >
											<td ></td>
											<td>Total:</td>
											<td >
												<input name='varto' id='varto' value='$_POST[varto]' size='10' readonly>
											</td>
										 </tr>";

								?>
								<input type='hidden' name='contrete' value="<?php echo $_POST['contrete'] ?>" />
							</table>
						</div>

					</div><!-- Termina tab -->
				</div>

				<div class="subpantalla" style="height:52%; width:99.6%; overflow-x:hidden;">
					<?php
					switch ($_POST['tiporec']) {
						case 3: ///*****************otros recaudos *******************
							$_POST['trec'] = 'OTROS RECAUDOS';
							$_POST['dcoding'] = [];
							$_POST['dncoding'] = [];
							$_POST['dvalores'] = [];
							$sqlr = "select *from tesosinreciboscajasp_det where tesosinreciboscajasp_det.id_recibos=$_POST[idcomp] and estado ='S'  and 3=$_POST[tiporec]";
							$res = mysqli_query($linkbd, $sqlr);
							while ($row = ($res ? mysqli_fetch_row($res) : null)) {
								$_POST['dcoding'][] = $row[2];
								$sqlr2 = "select nombre from tesoingresos where codigo='" . $row[2] . "'";
								$res2 = mysqli_query($linkbd, $sqlr2);
								$row2 = ($res2 ? mysqli_fetch_row($res2) : null);
								$_POST['dncoding'][] = $row2[0];
								$_POST['dvalores'][] = $row[3];
							}
							break;
					}
					?>
					<table class="inicio">
						<tr>
							<td colspan="4" class="titulos">Detalle Recibo de Caja</td>
						</tr>
						<tr>
							<td width="20%" class="titulos2">Codigo</td>
							<td class="titulos2">Ingreso</td>
							<td width="15%" class="titulos2">Valor</td>
						</tr>
						<?php
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						$_POST['totalc'] = 0;
						for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
							echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
				<td>
					<input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' type='hidden'>" . $_POST['dcoding'][$x] . "
				</td>
				<td>
					<input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' type='hidden'>" . $_POST['dncoding'][$x] . "
				</td>
				<td align='right'>
					<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='hidden'>" . number_format((float) ($_POST['dvalores'][$x] ?? 0), 2, ',', '.') . "
				</td>
			</tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado . " Pesos";
						echo "<tr class='$iter'>
		 	<td></td>
			<td>Total</td>
			<td align='right'>
				<input name='totalcf' type='hidden' value='$_POST[totalcf]' readonly>
				<input name='totalc' type='hidden' value='$_POST[totalc]'>" . number_format((float) ($_POST['totalc'] ?? 0), 2, ',', '.') . "
			</td>
		</tr>
		<tr class='titulos2'>
			<td>Son:</td>
			<td colspan='5' >
				<input name='letras' type='hidden' value='$_POST[letras]'>" . $_POST['letras'] . "
			</td>
		</tr>";
						?>
					</table>
				</div>
			</form>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>