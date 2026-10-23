<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
ini_set('max_execution_time', 3600);
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function buscactap(e) {
			if (document.form2.cuentap.value != "") {
				document.form2.bcp.value = '1';
				document.form2.submit();
			}
		}

		function buscacodigos(e) {
			if (document.form2.codigo.value != "") {
				document.form2.buscodi.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.getElementById('ncuentap').value != "") {
				document.form2.agregadet.value = 1;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar Detalle');
			}
		}

		function eliminar(variable) {
			document.form2.elimina.value = variable;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar Detalle', '1');
		}

		function guardar() {
			var validacion01 = document.getElementById('nombre').value;
			if (document.form2.codigo.value != '' && validacion01.trim() != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '2')
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "contconceptos-ventana01.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value != "0") {
					if (document.getElementById('valfocus').value == 11) {
						document.getElementById('valfocus').value = '0';
						document.getElementById('codigo').focus();
						document.getElementById('codigo').select();
					} else {
						document.getElementById('valfocus').value = '0';
						document.getElementById('cuentap').focus();
						document.getElementById('cuentap').select();
					}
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
			document.location.href = "cont-contexoformatosagregar.php";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "6";
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}
	</script>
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
		<tr>
			<td colspan="3" class="cinta">
				<a class="mgbt" href='cont-contexoformatosagregar.php'><img src="imagenes/add.png" title="Nuevo" /></a>
				<a onClick="guardar();" class="mgbt"><img src="imagenes/guarda.png" title="Guardar" /></a>
				<a href='cont-contexoformatosbuscar.php' class="mgbt"><img src="imagenes/busca.png" title="Buscar" /></a>
				<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
				<a onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
				<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				<a href='cont-contexoformatosbuscar.php' class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
			</td>
		</tr>
	</table>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['condeta'] = "0";
		}
		if (!$_POST['oculto']) {
			$_POST['idnum'] = $_POST['codigo'] = selconsecutivo('contexoformatos', 'idnum');
			if (strlen($_POST['codigo']) == 1) {
				$_POST['codigo'] = '0' . $_POST['codigo'];
			}
		}

		?>
		<input type="hidden" name="valfocus" id="valfocus" value="1" />
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="10">.: Agregar Formatos</td>
				<td style="width:7%"><label class="boton02" onClick="location.href='cont-principal.php'">Cerrar</label></td>
			</tr>
			<tr style="height: 35px;">
				<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>
				<td style="width:5%;"><input type="text" name="codigo" id="codigo" value="<?php echo @$_POST['codigo']; ?>" maxlength="5" style="width:98%;height:35px!important;" onKeyUp="return tabular(event,this)" class="tamano02" onBlur="buscacodigos(event)" /></td>
				<td class="tamano01" style="width:4cm;">Nombre:</td>
				<td style="width:40%"><input type="text" name="nombre" id="nombre" value="<?php echo @$_POST['nombre']; ?>" style="width:100%;height:35px!important;" onKeyUp="return tabular(event,this)" class="tamano02" /></td>
				<td class="tamano01" style="width:10%">Monto minimo:</td>
				<td><input type="text" name="monto" id="monto" value="<?php echo @$_POST['monto']; ?>" style="width:100%;height:35px!important;" onKeyUp="return tabular(event,this)" class="tamano02" /></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="idnum" id="idnum" id="" value="<?php echo @$_POST['idnum']; ?>" />

		<input type="hidden" name="condeta" id="condeta" value="<?php echo $_POST['condeta']; ?>" />
		<?php
		$oculto = $_POST['oculto'];
		if ($_POST['oculto'] == '2') {
			if ($_POST['nombre'] != "") {

				$_POST['idnum'] = selconsecutivo('contexoformatos', 'idnum');
				$sqlr = "INSERT INTO contexoformatos (idnum,codigo,nombre,monto,estado) VALUES ('" . $_POST['idnum'] . "','" . $_POST['codigo'] . "','" . iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $_POST['nombre']) . "','" . $_POST['monto'] . "','S')";
				echo $sqlr;
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD humvariables, No se pudo ejecutar la petici�n');</script>";
				} else {
					for ($x = 0; $x < count(is_array($_POST['dcodigo'] ?? null) ? $_POST['dcodigo'] : []); $x++) {
						$niddet = selconsecutivo('contexoformatos_det', 'iddet');
						$sqlr = "INSERT INTO contexoformatos_det (iddet,idnum,concepto,nombre,estado)VALUES ('$niddet','" . $_POST['idnum'] . "','" . $_POST['dcodigo'][$x] . "','" . $_POST['dncuentas'][$x] . "','S')";
						if (!mysqli_query($linkbd, $sqlr)) {
							echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD contcodigosinternos_det, No se pudo ejecutar la petici�n');</script>";
						} else {
							echo "<script>despliegamodalm('visible','1','Se ha almacenado la Variable con Exito');</script>";
						}
					} //***** fin del for	
					if (count(is_array($_POST['dcodigo'] ?? null) ? $_POST['dcodigo'] : []) == 0) {
						echo "<script>despliegamodalm('visible','1','Se ha almacenado la Variable con Exito');</script>";
					}
				}
			} else {
				echo "<script>despliegamodalm('visible','2','Falta informacion para Crear la Variable');</script>";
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
</body>

</html>