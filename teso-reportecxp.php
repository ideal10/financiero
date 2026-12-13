<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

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
	<title>IDEAL 10 SAS - Informes</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function verUltimaPos(idcta, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			var fi = document.getElementById("fc_1198971545").value;
			var ff = document.getElementById("fc_1198971546").value;
			location.href = "teso-egresover.php?idop=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro + "&fini=" + fi + "&ffin=" + ff;
		}


		function crearexcel() {
			document.form2.action = "teso-buscaegresoexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			//refrescar();
		}

		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar la liquidacion No " + idr)) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

		function actualizar() {
			document.form2.submit();
		}
	</script>
	<?php
	if (isset($_GET['fini']) && isset($_GET['ffin'])) {
		if (!empty($_GET['fini']) && !empty($_GET['ffin'])) {
			$_POST['fecha'] = $_GET['fini'];
			$_POST['fecha2'] = $_GET['ffin'];
		}
	}
	$fech1 = explode("/", $_POST['fecha']);
	$fech2 = explode("/", $_POST['fecha2']);
	$f1 = $fech1[2] . "-" . $fech1[1] . "-" . $fech1[0];
	$f2 = $fech2[2] . "-" . $fech2[1] . "-" . $fech2[0];

	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
			window.onload=function(){
				$('#divdet').scrollTop(" . $scrtop . ")
			}
		</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-reportecxp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("info"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-informestesoreria.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	if ($_GET['numpag'] != "") {
		$oculto = $_POST['oculto'];
		if (\App\LegacyNumber::of($oculto) != 2) {
			$_POST['numres'] = $_GET['limreg'];
			$_POST['numpos'] = \App\LegacyNumber::of($_GET['limreg']) * (\App\LegacyNumber::of($_GET['numpag']) - 1);
			$_POST['nummul'] = \App\LegacyNumber::of($_GET['numpag']) - 1;
		}
	} else {
		if ($_POST['nummul'] == "") {
			$_POST['numres'] = 10;
			$_POST['numpos'] = 0;
			$_POST['nummul'] = 0;
		}
	}
	?>
	<form name="form2" method="post" action="teso-reportecxp.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['iddeshff'] = 0;
			$_POST['tabgroup1'] = 1;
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
				break;
		}
		?>
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<input name="excel" id="excel" type="hidden" value="<?php echo $_POST['excel'] ?>">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="10">:. Buscar Liquidaciones CxP</td>
				<td class="cerrar" style='width:7%'><a href="info-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3.1cm;">Fecha Inicial:</td>
				<td style="width:12%;"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onchange="" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:80%;" title="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a></td>
				<td class="saludo1" style="width:3.1cm;">Fecha Final:</td>
				<td style="width:12%;"><input name="fecha2" type="text" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onchange="" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:80%;" title="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a></td>
				<td style="width:4.5cm" class="saludo1">N&uacute;mero o Detalle Orden: </td>
				<td>
					<input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:50%">

				</td>
				<td class="saludo1"> Estado</td>
				<td>
					<select name="est" id="est">
						<option value="-1">...</option>
						<option value="S">ACTIVO</option>
						<option value="P">PAGO</option>
						<option value="R">REVERSADO</option>
						<option value="N">ANULADO</option>
					</select>
					<input type="button" name="bboton" onClick="actualizar();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
					<input name="estado" id="estado" type="hidden" value="<?php echo $_POST['est']; ?>">
				</td>
			</tr>

		</table>
		<input name="oculto" id="oculto" type="hidden" value="1">
		<input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
		<script>
			document.form2.nombre.focus();
			document.form2.nombre.select();
		</script>
		<input type="hidden" name="fecham1" id="fecham1" value="<?php echo $_POST['fecham1']; ?>" />
		<input type="hidden" name="fecham2" id="fecham2" value="<?php echo $_POST['fecham2']; ?>" />
		<div class="tabsmeci" style="height:64.5%; width:99.6%;">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
				<label for="tab-1">CxP General</label>
				<div class="content" style="overflow-x:hidden;" id="divdet">
					<?php
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);

					$_POST['fecham1'] = $f1;
					$_POST['fecham2'] = $f2;
					//$_POST[fecha]=$f1;
					//$_POST[fecha2]=$f2;
					if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
						/* $sqlr="select * from tesoordenpago where id_orden=$_POST[var1] and tipo_mov='201' ";
				 	$resp = mysqli_query($linkbd, $sqlr);
				 	$row = ($resp ? mysqli_fetch_row($resp) : null);
				 	$rpe=$row[4];
				 	$vpa=$row[10];
				 	$nop=$row[0];
				 	$vigop=$row[3];
				 	//********Comprobante contable en 000000000000
				  	$sqlr="update comprobante_cab set total_debito=0,total_credito=0,estado='0' where tipo_comp='11' and numerotipo=$row[0]";
				  	mysqli_query($linkbd, $sqlr);
				  	$sqlr="update comprobante_det set valdebito=0,valcredito=0 where id_comp='11 $row[0]'";
				  	mysqli_query($linkbd, $sqlr);
				 	//***anular ppto
				  	$sqlr="update pptocomprobante_cab set estado='0' where tipo_comp='8' and numerotipo=$row[0]";
				  	mysqli_query($linkbd, $sqlr);
				  	$sqlr="update pptocomprobante_det set estado='0' where tipo_comp='8' and numerotipo=$row[0]";
				  	mysqli_query($linkbd, $sqlr);
					$sqlr="update pptocomprobante_det set estado='0' where tipo_comp='7' and numerotipo=$row[4] and doc_receptor=$row[0]";
				  	mysqli_query($linkbd, $sqlr);
				 	//********PREDIAL O RECAUDO SE ACTIVA COLOCAR 'S'
				  	$sqlr="select * from tesoordenpago_det where id_orden=$nop";
				  	$resp=mysqli_query($linkbd, $sqlr);
				  	while($r=($resp ? mysqli_fetch_row($resp) : null)){
						$sqlr="update pptorp_detalle set saldo=saldo+$r[4] where cuenta='$r[2]' and vigencia='".$vigop."' and consvigencia=$rpe and tipo_mov='201' ";
						mysqli_query($linkbd, $sqlr);
					//	echo "<br>".$sqlr;
				   	}
				   	$sqlr="update tesoordenpago  set estado='N' where id_orden=$_POST[var1] and tipo_mov='201' ";
				  	mysqli_query($linkbd, $sqlr);
				  	$sqlr="update pptorp set saldo=saldo+$vpa where vigencia='".$vigop."' and consvigencia=$rpe and tipo_mov='201' ";
				  	mysqli_query($linkbd, $sqlr);	  */
					}

					//******
					$crit1 = "";

					if ($_POST['nombre'] != "")
						$crit1 = "and concat_ws(' ', id_orden, conceptorden) LIKE '%$_POST[nombre]%'";
					if ($_POST['estado'] != '')
						$crit3 = "and estado='$_POST[estado]'";
					//sacar el consecutivo
					if ($_POST['nombre'] != "" || $_POST['fecha'] != "" || $_POST['fecha2'] != "") {
						$sqlr = "select * from tesoordenpago where tesoordenpago.id_orden>-1 $crit1 and tipo_mov='201' order by tesoordenpago.id_orden DESC";
						if (isset($_POST['fecha']) && isset($_POST['fecha2'])) {
							if (!empty($_POST['fecha']) && !empty($_POST['fecha2'])) {
								$sqlr = "select * from tesoordenpago where tesoordenpago.id_orden>-1 $crit1 and fecha between '$f1' AND '$f2' and tipo_mov='201' order by tesoordenpago.id_orden DESC";
							}
						}

						$resp = mysqli_query($linkbd, $sqlr);
						$ntr = ($resp ? mysqli_num_rows($resp) : 0);
						$_POST['numtop'] = $ntr;
						$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));
						$cond2 = "";
						if ($_POST['numres'] != "-1") {
							$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
						}
						$sqlr = "select * from tesoordenpago where tesoordenpago.id_orden>-1 $crit1 and tipo_mov='201' order by tesoordenpago.id_orden desc $cond2";
						if (isset($_POST['fecha']) && isset($_POST['fecha2'])) {
							if (!empty($_POST['fecha']) && !empty($_POST['fecha2'])) {
								$sqlr = "select * from tesoordenpago where tesoordenpago.id_orden>-1 $crit1 and fecha between '$f1' AND '$f2' and tipo_mov='201' order by tesoordenpago.id_orden DESC";
							}
						}
					}

					$resp = ($sqlr ?? '') != '' ? mysqli_query($linkbd, $sqlr) : false;
					$con = 1;
					$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;
					if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
						$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
						$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
					} else {
						$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
					}
					if ((\App\LegacyNumber::of($_POST['numpos']) == 0) || ($_POST['numres'] == "-1")) {
						$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
						$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
					} else {
						$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
						$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
					}

					$con = 1;
					echo "<table class='inicio' align='center'>
					<tr>
						<td colspan='7' class='titulos'>.: Resultados Busqueda:</td>

						</td>
					</tr>
					<tr>
						<td colspan='9'>Liquidaciones Encontrados: $ntr</td>
					</tr>
					<tr>
						<td class='titulos2' style='width:3%'>Item</td>
						<td class='titulos2' style='width:5%'>Vigencia</td>
						<td class='titulos2' style='width:3%'>N RP</td>
						<td class='titulos2' >Detalle</td>
						<td class='titulos2' >Valor</td>
						<td class='titulos2' style='width:6.5%'>Fecha</td>
						<td class='titulos2' style='width:5%'>Estado</td>
					</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$detalle = $row[2];
						$ntr = buscatercero($row[11]);
						switch ($row[13]) {
							case "S":
								$imagen = "src='imagenes/confirm.png' title='Activo'";
								$camcelda = "<td style='text-align:center;'><a href='#' onClick=eliminar($row[0])><img src='imagenes/anular.png' title='Anular'></a></td>";
								break;
							case "P":
								$imagen = "src='imagenes/dinero3.png' title='Pago'";
								$camcelda = "<td style='text-align:center;'><img src='imagenes/candado.png' title='bloqueado' style='width:18px'/></td>";
								break;
							case "N":
								$imagen = "src='imagenes/cross.png' title='Anulado'";
								$camcelda = "<td style='text-align:center;'><img src='imagenes/candado.png' title='bloqueado' style='width:18px'/></td>";
							case "R":
								$imagen = "src='imagenes/reversado.png' title='Reversado'";
								$camcelda = "<td style='text-align:center;'><img src='imagenes/candado.png' title='bloqueado' style='width:18px'/></td>";
						}
						if ($gidcta != "") {
							if ($gidcta == $row[0]) {
								$estilo = 'background-color:#FF9';
							} else {
								$estilo = "";
							}
						} else {
							$estilo = "";
						}
						$idcta = "'$row[0]'";
						$numfil = "'$filas'";
						$filtro = "'$_POST[nombre]'";
						echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
			onMouseOut=\"this.style.backgroundColor=anterior\"  style='text-transform:uppercase; $estilo' >
						 	<td>$row[0]</td>
						 	<td>$row[3]</td>
						 	<td>$row[4]</td>
						 	<td>$row[7]</td>
						 	<td style='text-align:right;'>$ " . number_format((float) ($row[10] ?? 0), (int) ($_SESSION["ndecimales"] ?? 0), $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "&nbsp;&nbsp;</td>
						 	<td>" . date('d-m-Y', strtotime($row[2])) . "</td>
                             <td style='text-align:center;'><img $imagen style='width:18px'></td>
                             </tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
					echo "</table>";
					?></div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
				<label for="tab-2">CxP Reversado</label>
				<div class="content" style="overflow-x:hidden;" id="divdet">
					<?php
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					$_POST['vigencia'] = $vigusu;
					$oculto = $_POST['oculto'];
					$fech1 = explode("/", $_POST['fecha']);
					$fech2 = explode("/", $_POST['fecha2']);
					$f1 = $fech1[2] . "-" . $fech1[1] . "-" . $fech1[0];
					$f2 = $fech2[2] . "-" . $fech2[1] . "-" . $fech2[0];
					/* if($_POST['oculto']==2){

				 	$sqlr="select * from tesoordenpago where id_orden=$_POST[var1] and vigencia=$vigusu and tipo_mov='401' ";
				 	if(isset($_POST['fecha']) && isset($_POST['fecha2'])){
					if(!empty($_POST['fecha']) && !empty($_POST['fecha2'])){
						$sqlr="select * from tesoordenpago where id_orden=$_POST[var1] and fecha between '$f1' AND '$f2' and tipo_mov='401' order by tesoordenpago.id_orden DESC";
					}
				}

				 	$resp = mysqli_query($linkbd, $sqlr);
				 	$row=($resp ? mysqli_fetch_row($resp) : null);
				 	$rpe=$row[4];
				 	$vpa=$row[10];
				 	$nop=$row[0];
				 	$vigop=$row[3];
				 	//********Comprobante contable en 000000000000
				  	$sqlr="update comprobante_cab set total_debito=0,total_credito=0,estado='0' where tipo_comp='11' and numerotipo=$row[0]";
				  	mysql_query($sqlr,$linkbd);
				  	$sqlr="update comprobante_det set valdebito=0,valcredito=0 where id_comp='11 $row[0]'";
				  	mysql_query($sqlr,$linkbd);
				 	//***anular ppto
				  	$sqlr="update pptocomprobante_cab set estado='0' where tipo_comp='8' and numerotipo=$row[0]";
				  	mysql_query($sqlr,$linkbd);
				  	$sqlr="update pptocomprobante_det set estado='0' where tipo_comp='8' and numerotipo=$row[0]";
				  	mysql_query($sqlr,$linkbd);
					$sqlr="update pptocomprobante_det set estado='0' where tipo_comp='7' and numerotipo=$row[4] and doc_receptor=$row[0]";
				  	mysql_query($sqlr,$linkbd);
				 	//********PREDIAL O RECAUDO SE ACTIVA COLOCAR 'S'
				  	$sqlr="select * from tesoordenpago_det where id_orden=$nop and tipo_mov='201' ";
				  	$resp=mysql_query($sqlr,$linkbd);
				  	while($r=mysql_fetch_row($resp)){
						$sqlr="update pptorp_detalle set saldo=saldo+$r[4] where cuenta='$r[2]' and vigencia='".$vigop."' and consvigencia=$rpe and tipo_mov='201' ";
						mysql_query($sqlr,$linkbd);
					//	echo "<br>".$sqlr;
				   	}
				   	$sqlr="update tesoordenpago  set estado='N' where id_orden=$_POST[var1] and tipo_mov='201' ";
				  	mysql_query($sqlr,$linkbd);
				  	$sqlr="update pptorp set saldo=saldo+$vpa where vigencia='".$vigop."' and consvigencia=$rpe and tipo_mov='201' ";
				  	mysql_query($sqlr,$linkbd);
				} */

					//******
					$crit1 = "";
					if ($_POST['nombre'] != "")
						$crit1 = "and concat_ws(' ', id_orden, conceptorden) LIKE '%$_POST[nombre]%'";
					//sacar el consecutivo
					//$sqlr="select * from tesoordenpago_cab_r where tesoordenpago_cab_r.id_orden>-1 $crit1 order by tesoordenpago_cab_r.id_orden DESC";
					$sqlr = "select * from tesoordenpago where tesoordenpago.id_orden>-1 $crit1 and tesoordenpago.tipo_mov='401' order by tesoordenpago.id_orden DESC";

					if (isset($_POST['fecha']) && isset($_POST['fecha2'])) {
						if (!empty($_POST['fecha']) && !empty($_POST['fecha2'])) {

							$sqlr = "select * from tesoordenpago where tesoordenpago.id_orden>-1 $crit1 and tesoordenpago.tipo_mov='401' and fecha between '$f1' AND '$f2' order by tesoordenpago.id_orden DESC";
						}
					}


					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);
					$_POST['numtop'] = $ntr;
					$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));
					$cond2 = "";
					if ($_POST['numres'] != "-1") {
						$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
					}

					$sqlr = "select tesoordenpago.id_orden,tesoordenpago.fecha,tesoordenpago.vigencia,tesoordenpago.id_rp,tesoordenpago.conceptorden,sum(tesoordenpago_det.valor),tesoordenpago.user,(select top.valorrp from tesoordenpago as top where top.id_orden=tesoordenpago.id_orden and top.tipo_mov='201' and top.tipo_mov>-1),(select top1.estado from tesoordenpago as top1 where top1.id_orden=tesoordenpago.id_orden and top1.tipo_mov='201' and top1.tipo_mov>-1) from tesoordenpago,tesoordenpago_det where  tesoordenpago.id_orden>-1 and tesoordenpago_det.id_orden=tesoordenpago.id_orden and tesoordenpago.tipo_mov='401' and tesoordenpago_det.tipo_mov='401'  $crit1 group by tesoordenpago.id_orden order by tesoordenpago.id_orden desc $cond2";
					if (isset($_POST['fecha']) && isset($_POST['fecha2'])) {
						if (!empty($_POST['fecha']) && !empty($_POST['fecha2'])) {
							$sqlr = "select tesoordenpago.id_orden,tesoordenpago.fecha,tesoordenpago.vigencia,tesoordenpago.id_rp,tesoordenpago.conceptorden,sum(tesoordenpago_det.valor),tesoordenpago.user,(select top.valorrp from tesoordenpago as top where top.id_orden=tesoordenpago.id_orden and top.tipo_mov='201' and top.tipo_mov>-1 and top.fecha between '$f1' AND '$f2'),(select top1.estado from tesoordenpago as top1 where top1.id_orden=tesoordenpago.id_orden and top1.tipo_mov='201' and top1.tipo_mov>-1 and top1.fecha between '$f1' AND '$f2') from tesoordenpago,tesoordenpago_det where  tesoordenpago.id_orden>-1 and tesoordenpago_det.id_orden=tesoordenpago.id_orden and tesoordenpago.tipo_mov='401' and tesoordenpago_det.tipo_mov='401' and tesoordenpago.fecha between '$f1' AND '$f2'  $crit1 group by tesoordenpago.id_orden order by tesoordenpago.id_orden desc $cond2";
						}
					}

					$resp = mysqli_query($linkbd, $sqlr);
					$con = 1;
					$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;
					if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
						$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
						$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
					} else {
						$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
					}
					if ((\App\LegacyNumber::of($_POST['numpos']) == 0) || ($_POST['numres'] == "-1")) {
						$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
						$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
					} else {
						$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
						$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
					}

					$con = 1;
					echo "<table class='inicio' align='center'>
					<tr>
						<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>

					</tr>
					<tr>
						<td colspan='11'>Liquidaciones Encontrados: $ntr</td>
					</tr>
					<tr>
						<td class='titulos2' style='width:3%'>Item</td>
						<td class='titulos2' style='width:5%'>Vigencia</td>
						<td class='titulos2' style='width:3%'>N RP</td>
						<td class='titulos2' >Detalle</td>
						<td class='titulos2' >Valor CxP</td>
						<td class='titulos2' >Valor Reintegrado</td>
						<td class='titulos2' >Reintegrado por:</td>
						<td class='titulos2' style='width:6.5%'>Fecha Reintegro</td>
						<td class='titulos2' style='width:5%'>Estado</td>
					</tr>";
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$detalle = $row[2];
						$ntr = buscatercero($row[11]);
						switch ($row[8]) {
							case "S":
								$imagen = "src='imagenes/confirm.png' title='Activo'";
								$camcelda = "<td style='text-align:center;'><a href='#' onClick=eliminar($row[0])><img src='imagenes/anular.png' title='Anular'></a></td>";
								break;
							case "P":
								$imagen = "src='imagenes/dinero3.png' title='Pago'";
								$camcelda = "<td style='text-align:center;'><img src='imagenes/candado.png' title='bloqueado' style='width:18px'/></td>";
								break;
							case "N":
								$imagen = "src='imagenes/cross.png' title='Anulado'";
								$camcelda = "<td style='text-align:center;'><img src='imagenes/candado.png' title='bloqueado' style='width:18px'/></td>";
							case "R":
								$imagen = "src='imagenes/reversado.png' title='Reversado'";
								$camcelda = "<td style='text-align:center;'><img src='imagenes/candado.png' title='bloqueado' style='width:18px'/></td>";
						}
						if ($gidcta != "") {
							if ($gidcta == $row[0]) {
								$estilo = 'background-color:#FF9';
							} else {
								$estilo = "";
							}
						} else {
							$estilo = "";
						}
						$idcta = "'$row[0]'";
						$numfil = "'$filas'";
						$filtro = "'$_POST[nombre]'";

						if ($row[8] != 'R') {
							$estilo = 'background-color:yellow !important';
						}
						echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase; $estilo' >
						 	<td>$row[0]</td>
						 	<td>$row[2]</td>
						 	<td>$row[3]</td>
						 	<td>$row[4]</td>
						 	<td style='text-align:right;'>$ " . number_format((float) ($row[7] ?? 0), (int) ($_SESSION["ndecimales"] ?? 0), $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "&nbsp;&nbsp;</td>
						 	<td style='text-align:right;'>$ " . number_format((float) ($row[5] ?? 0), (int) ($_SESSION["ndecimales"] ?? 0), $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "&nbsp;&nbsp;</td>
						 	<td>" . $row[6] . "</td>
						 	<td>" . date('d-m-Y', strtotime($row[1])) . "</td>
						 	<td style='text-align:center;'><img $imagen style='width:18px'></td>
						</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}

					?></div>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>