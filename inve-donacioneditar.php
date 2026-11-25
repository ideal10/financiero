<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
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
	<title>IDEAL 10 SAS - Almacen</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="JQuery/jquery-2.1.4.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		function despliegamodal2(_valor, _pag) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else if (_pag == "1") {
				document.getElementById('ventana2').src = "inve-greservas-articulos.php";
			} else if (_pag == "2") {
				document.getElementById('ventana2').src = "tercerosalm-ventana.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('articulo').focus();
						document.getElementById('articulo').select();
						break;
					case "2":
						document.getElementById('cuenta').focus();
						document.getElementById('cuenta').select();
						break;
				}
				document.getElementById('valfocus').value = '0';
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
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.getElementById('oculto').value = "3";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "inve-donacion.php";
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function guardar() {
			despliegamodalm('visible', '2', 'Debe reversar el documento');
		}

		function guiabuscar(_opc) {
			if (_opc == 1) {
				if (document.getElementById('articulo').value != "") {
					document.getElementById('busqueda').value = '1';
				}
			} else {
				if (document.getElementById('cuenta').value != "") {
					document.getElementById('busqueda').value = '2';
				}
			}
			document.form2.submit();
		}

		function agregardetalle() {
			val01 = document.getElementById('narticulo').value;
			val02 = document.getElementById('nreserva').value;
			val03 = document.getElementById('nbodega').value;

			if (val01 != "" && val02 != "" && val03 != "") {
				//if(parseInt(val03) >= parseInt(val02)){

				document.form2.agregadet.value = 1;
				document.form2.submit();

				//}else{

				//despliegamodalm('visible','2','La cantidad a donar supera la cantidad en existencia del articulo');
				//}

			} else {
				despliegamodalm('visible', '2', 'Falta información para poder Agregar Detalle de Donacion');
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '2');
		}

		function validar(_opc) {
			document.form2.submit();
		}
		jQuery(function($) {
			$('#nreservav').autoNumeric('init', {
				mDec: '0'
			});
		});
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='inve-donacion.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='inve-donacionbuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("inve"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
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
	<form name="form2" method="post" action="inve-donacion.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php
		if ($_GET['iddonacion'] != "") {
			$sqlr = "SELECT * FROM almdonaciones WHERE codigo='$_GET[iddonacion]' ";
			$resp = mysql_query($sqlr, $linkbd);
			$row = mysql_fetch_row($resp);

			$_POST['codigo'] = $row[0];
			$_POST['fecha'] = $row[1];
			$_POST['descripcion'] = $row[3];
			$_POST['tercero'] = $row[4];
			$_POST['ntercero'] = $row[5];
			$_POST['vautorizadoh'] = $row[7];
		}

		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">.: Gesti&oacute;n de Donaciones </td>
				<td width="7%" class="cerrar"><a href="inve-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" width="7%">.: Consecutivo:</td>
				<td valign="middle" width="8%">
					<input type="text" id="codigo" name="codigo" style="width:100%; text-align:center" value="<?php echo $_POST['codigo'] ?>" readonly>
				</td>
				<td class="saludo1" style="width:10%;">.: Fecha Registro:</td>
				<td style="width:9%"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width: 85%">&nbsp;<img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" onClick="displayCalendarFor('fc_1198971545');" class="icobut" /><input type="hidden" name="chacuerdo" value="1"></td>
				<td class="saludo1" width="8%">.: Descripci&oacute;n:</td>
				<td valign="middle" width="25%"><input type="text" id="descripcion" name="descripcion" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['descripcion'] ?>" /></td>
				<td width="7%">

				</td>
			</tr>
			<tr>
				<td class="saludo1">.: Donante:</td>
				<td valign="middle">
					<input type="hidden" name="npbodega" id="npbodega" value="<?php echo $_POST['npbodega']; ?>">
					<input type="hidden" name="ccaux" id="ccaux" value="<?php echo $_POST['ccaux']; ?>">
					<input type="hidden" value="0" name="bt">
					<input type="text" id="tercero" name="tercero" style="width:80%; text-align:center" value="<?php echo $_POST['tercero'] ?>" onKeyUp="return tabular(event,this)" onBlur="buscater(event)">
					<img src="imagenes/find02.png" onClick="despliegamodal2('visible','2'); " class="icobut" title="Lista de Terceros" />
				</td>
				<td valign="middle" colspan="2">
					<input type="text" id="ntercero" name="ntercero" style="width:100%; text-align:center" value="<?php echo $_POST['ntercero'] ?>" readonly>
				</td>
				<td class="saludo1">.: Valor autorizado:</td>
				<td valign="middle">
					<input type="hidden" name="vautorizado" id="vautorizado" value="<?php echo $_POST['vautorizado'] ?>" />
					<input type="text" name="vautorizadoh" id="vautorizadoh" value="<?php echo $_POST['vautorizadoh'] ?>" style="width:100%;text-align:left;" data-a-dec=',' data-a-sep='.' data-v-min='0' onKeyUp="sinpuntitos('vautorizado','vautorizadoh');" />
				</td>
			</tr>

		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="agregadet" id="agregadet" value="0">
		<input type="hidden" name="busqueda" id="busqueda" value="">
		<input type='hidden' name='elimina' id='elimina'>
		<?php

		if ($_POST['oculto'] == "2") {
			$sqlr = "SELECT  pl.codcargo, pl.dependencia FROM terceros t, planestructura_terceros pt, planaccargos pl WHERE pt.estado='S' AND pt.cedulanit = t.cedulanit AND pl.codcargo = pt.codcargo and t.cedulanit='$_SESSION[cedulausu]'";
			$resp = mysql_query($sqlr, $linkbd);
			$row = mysql_fetch_row($resp);
			$cargo = $row[0];
			$dependencia = $row[1];

			$sqlr = "INSERT INTO almdonaciones (codigo,fecha,solicitante,descripcion,tercero,nombretercero,estado) VALUES ('$_POST[codigo]','$_POST[fecha]', '$_SESSION[cedulausu]','$_POST[descripcion]','$_POST[tercero]','$_POST[ntercero]','S')";
			if (!mysql_query($sqlr, $linkbd)) {
				echo "<script>despliegamodalm('visible','2','Error al almacenar');</script>";
			} else {
				$cont = 0;
				$contx = count((array) $_POST['agcodi']);
				for ($x = 0; $x < $contx; $x++) {
					$sqlr = "INSERT INTO almdonaciones_det (codigodonacion,codarticulo,unidad,cantidad) VALUES ('$_POST[codigo]', '" . $_POST['agcodi'][$x] . "','" . $_POST['aguni'][$x] . "','" . $_POST['agnbod'][$x] . "')";
					if (!mysql_query($sqlr, $linkbd)) {
						$cont = $cont + 1;
					}
				}
				if ($cont != 0) {
					echo "<script>despliegamodalm('visible','2','Error al almacenar');</script>";
				} else {
					echo "<script>despliegamodalm('visible','1','Donacion N° $_POST[codigo] solicitada con Exito');</script>";
				}
			}
		}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
		<input type="hidden" name="conarticulos" id="conarticulos" value="<?php echo $_POST['conarticulos']; ?>">
	</form>
	</div>
	</div>
</body>

</html>