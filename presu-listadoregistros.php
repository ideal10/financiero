<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid - Presupuesto</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			if (document.form2.documento.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
			}
		}

		function validar(formulario) {
			document.form2.action = "presu-buscarp.php";
			document.form2.submit();
		}

		function excell() {
			document.form2.action = "presu-listadoregistrosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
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
			<button type="button" onclick="location.href='presu-rp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>

	<form name="form2" method="post" action="presu-listadoregistros.php">
		<table width="100%" align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="5">:: Buscar .: Registro Presupuestal </td>
				<td class="cerrar"><a href="presu-principal.php"> Cerrar</a></td>
				<input name="oculto" type="hidden" value="1">
			</tr>
			<tr>
				<td class="saludo1" style="width:3cm;">Fecha Inicial: </td>
				<td style="width:15%;"><input name="fechaini" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;">&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px;"></a> </td>
				<td class="saludo1" style="width:3cm;">Fecha Final: </td>
				<td style="width:15%;"><input name="fechafin" type="text" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;">&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px;"></a></td>
				<td><input type="button" name="Buscar" value="   Buscar   " onClick="document.form2.submit()"> </td>
			</tr>
			<tr>
				<td><input type="hidden" value="1" name="oculto2"></td>
			</tr>
		</table>

		<div class="subpantallac5" style="height:67%; width:99.6%; overflow-x:hidden;">
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$linkbd = conectar_bd();
				$crit1 = " ";
				$crit2 = " ";
				$crit3 = " ";
				$crit4 = " ";
				$crit5 = " ";


				if ($_POST['vigencia'] != "")
					$crit1 = " and pptorp.vigencia ='$_POST[vigencia]' ";
				if ($_POST['numero'] != "")
					$crit2 = " and pptorp.consvigencia like '%$_POST[numero]%' ";
				if ($_POST['fechaini'] != "" and $_POST['fechafin'] != "") {
					preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fechaini'], $fecha);
					$fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fechafin'], $fecha);
					$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

					$crit3 = " and pptorp.fecha between '$fechai' and '$fechaf'  ";
				}

				//sacar el consecutivo 
				//$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
				//if ($_POST[vigencia]!="" and $_POST[numero]!="" and  $_POST[fecha]!="" and  $_POST[solicita]!="" and $_POST[objeto]!="" )
				//	$sqlr="select *from pptocdp order by pptocdp.consvigencia";
				//else	 
				$sqlr = "select *from pptorp  where pptorp.estado<>'' " . $crit1 . $crit2 . $crit3 . " and pptorp.vigencia=" . $vigusu . " order by pptorp.consvigencia";

				//echo "<div><div>sqlr:".$sqlr."</div></div>";
				$resp = mysql_query($sqlr, $linkbd);
				$ntr = mysql_num_rows($resp);
				$con = 1;
				echo "
<table class='inicio' align='center' width='80%'>
	<tr><td colspan='11' class='titulos'>.: Resultados Busqueda:</td></tr>
	<tr><td colspan='5'>Registro Presupuestal Encontrados: $ntr</td></tr>
	<tr>
		<td class='titulos2'>Vigencia</td>
		<td class='titulos2'>RP</td>
		<td class='titulos2'>CDP</td>
		<td class='titulos2'>Objeto</td>
		<td class='titulos2'>Documento</td>
		<td class='titulos2'>Tercero</td>
		<td class='titulos2'>Valor</td>
		<td class='titulos2' >Fecha</td>
		<td class='titulos2'>Estado</td>
		<td class='titulos2' >Saldo Pagar</td>
		<td class='titulos2' >Contrato</td>
	</tr>";
				//echo "nr:".$nr;
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				while ($row = mysql_fetch_row($resp)) {
					$sqlr2 = "select pptocdp.objeto from pptocdp where pptocdp.consvigencia=$row[2] and pptocdp.vigencia=$row[0]";
					$resp2 = mysql_query($sqlr2, $linkbd);
					$r2 = mysql_fetch_row($resp2);
					$nrub = existecuentain($row[12]);
					$tercero = buscatercero($row[5]);
					echo "
	 <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase;' >
		<td>$row[0]</td>
		<td>$row[1]</td>
		<td>$row[2]</td>
		<td style='text-align:justify;padding-right:0.5em;'>$r2[0]</td>
		<td>" . number_format($row[5], 0, ',', '.') . "</td>
		<td style='width:15%;'>$tercero</td>
		<td style='text-align:right; width:10%;'>$ " . number_format($row[6], 2, ',', '.') . "</td>
		<td style='text-align:center; width:7%;'>" . date('d-m-Y', strtotime($row[4])) . "</td>
		<td>$row[3]</td>
		<td style='text-align:right; width:10%;'>$ " . number_format($row[7], 2, ',', '.') . "</td>
		<td>$row[8]</td>
	</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table>";
			}
			?></div>
	</form>

</body>

</html>