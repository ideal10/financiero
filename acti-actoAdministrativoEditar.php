<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private");
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Activos fijos</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="JQuery/jquery-2.1.4.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		function despliegamodal2(_valor, _pag, cod01, cod02) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;

			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else if (_pag == "1") {
				document.getElementById('ventana2').src = "inve-greservas-articulos.php";
			} else if (_pag == "2") {
				var nompag = "tercerosalm-ventana01.php?objeto=" + cod01 + "&nobjeto=" + cod02;
				document.getElementById('ventana2').src = nompag;
			} else if (_pag == "3") {
				var nompag = "acti-ventana-activos.php";
				document.getElementById('ventana2').src = nompag;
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
					document.getElementById('tipoelimina').value = "1";
					document.form2.submit();
					break;

				case "3":
					document.getElementById('tipoelimina').value = "2";
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			var codig = document.form2.codigo.value;
			document.location.href = "acti-actoAdministrativoEditar.php?codi=" + codig;
		}

		function buscater(tipo) {
			switch (tipo) {
				case '01':
					if (document.form2.tercero.value != "") {
						document.form2.bt.value = '1';
						document.form2.submit();
					}
					break;

				case '02':
					if (document.form2.tercerop.value != "") {
						document.form2.bt.value = '2';
						document.form2.submit();
					}
					break;
			}
		}

		function guardar() {

			if (document.form2.estadogn.value == "A") {
				valg01 = document.form2.codigo.value;
				valg02 = document.form2.fecha.value;
				valg03 = document.form2.ntercero.value;
				valg04 = document.form2.valort.value;
				valg05 = document.form2.ciudad.value;
				valg06 = document.form2.lugarfi.value;
				valg07 = document.form2.motivo.value;

				if (valg01 != '' && valg02 != '' && valg03 != '' && valg04 != '' && valg05 != '' && valg06 != '' && valg07 != '') {
					despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
				} else {
					despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
				}
			} else {
				despliegamodalm('visible', '2', 'Este Acto Administrativo ya tiene un proceso o fue anulada; así que no se puede editar');
			}
		}

		function agregardetalle(tipo) {
			switch (tipo) {
				case '01':
					val01 = document.getElementById('tercerop').value;
					val02 = document.getElementById('ntercerop').value;
					val03 = document.getElementById('cargop').value;

					if (val01 != "" && val02 != "" && val03 != "") {
						document.form2.agregadet.value = '01';
						document.form2.submit();
					} else {
						despliegamodalm('visible', '2', 'Falta información para poder Agregar Participante');
					}
					break;

				case '02':
					val01 = document.getElementById('placa').value;
					val02 = document.getElementById('nombre').value;
					val03 = document.getElementById('valor').value;
					val04 = document.getElementById('valorDepreciado').value;

					if (val01 != "" && val02 != "" && val03 != "" && val04 != "") {
						document.form2.agregadet.value = '02';
						document.form2.submit();
					} else {
						despliegamodalm('visible', '2', 'Falta información para poder Agregar Articulo');
					}
					break;
			}
		}

		function eliminar(posi, tipo) {
			document.form2.elimina.value = posi;
			despliegamodalm('visible', '4', 'Esta Seguro de Eliminar', '2');
		}

		function validar(_opc) {
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "inve-ajusteentradapdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
				//document.form2.oculto.value=1;
				document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
				document.form2.codigo.value = parseFloat(document.form2.codigo.value) + 1;
				document.form2.action = "acti-actoAdministrativoEditar.php";
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.ncomp.value > 1) {
				//document.form2.oculto.value=1;
				document.form2.ncomp.value = document.form2.ncomp.value - 1;
				document.form2.codigo.value = document.form2.codigo.value - 1;
				document.form2.action = "acti-actoAdministrativoEditar.php";
				document.form2.submit();
			}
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='acti-actosAdministrativos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='acti-actosAdministrativosBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="location.href='acti-actosAdministrativosBuscar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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

	<form name="form2" method="post" action="acti-actoAdministrativoEditar.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />

		<?php
		if ($_GET['codi'] != "") {
			$_POST['codigo'] = $_GET['codi'];
			$_POST['ncomp'] = $_GET['codi'];
			$total = 0;
		}

		if ($_POST['oculto'] == "") {
			unset($_POST['agcodigo']);
			unset($_POST['agtercerop']);
			unset($_POST['agntercerop']);
			unset($_POST['agcargop']);

			$_POST['agcodigo'] = is_array($_POST['agcodigo']) ? array_values($_POST['agcodigo']) : null;
			$_POST['agtercerop'] = is_array($_POST['agtercerop']) ? array_values($_POST['agtercerop']) : null;
			$_POST['agntercerop'] = is_array($_POST['agntercerop']) ? array_values($_POST['agntercerop']) : null;
			$_POST['agcargop'] = is_array($_POST['agcargop']) ? array_values($_POST['agcargop']) : null;

			$sqlr = "SELECT MAX(id) FROM actictoajusteent";
			$resp = mysqli_query($linkbd, $sqlr);
			$r = $resp ? mysqli_fetch_row($resp) : null;

			$_POST['maximo'] = $r[0];

			$sqlr = "SELECT * FROM actictoajusteent WHERE id='$_POST[ncomp]'";
			$resp = mysqli_query($linkbd, $sqlr);
			$row = $resp ? mysqli_fetch_row($resp) : null;

			$_POST['fecha']          = date('d/m/Y', strtotime($row[1]));
			$_POST['tercero']        = $row[2];
			$_POST['centrocosto']    = $row[10];
			$_POST['ntercero']       = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[3]);
			$_POST['valort']         = $row[4];
			$_POST['ciudad']         = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[5]);
			$_POST['lugarfi']        = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[6]);
			$_POST['motivo']         = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[7]);
			$_POST['otdetalles']     = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[8]);
			$_POST['consec']         = $row[12];
			$_POST['estadogn']       = $row[9];
			$_POST['tipomovimiento'] = $row[11];
			$tipocodigo              = substr($row[11], -2);
			$tipom                   = substr($row[11], 0, 1);

			$sqlrTipoMov = "SELECT nombre from almtipomov where tipom='$tipom' and codigo='$tipocodigo'";
			$respTipoMov = mysqli_query($linkbd, $sqlrTipoMov);
			$rowTipoMov = $respTipoMov ? mysqli_fetch_row($respTipoMov) : null;

			$_POST['tipomov'] = $rowTipoMov[0];

			unset($_POST['agcodigoart']);
			unset($_POST['agdescripcion']);
			unset($_POST['agunimedida']);
			unset($_POST['agcantidad']);
			unset($_POST['agvalortotal']);
			unset($_POST['agestado']);

			$sqlr = "SELECT id,documento,nombre,cargo FROM actictoajusteentpartici WHERE idacto='$_POST[consec]' AND tipo_mov='$_POST[tipomovimiento]' AND estado='S'";
			$resp = mysqli_query($linkbd, $sqlr);
			while ($resp && ($row = mysqli_fetch_row($resp))) {
				$_POST['agcodigo'][]    = $row[0];
				$_POST['agtercerop'][]  = $row[1];
				$_POST['agntercerop'][] = $row[2];
				$_POST['agcargop'][]    = $row[3];
			}

			$sqlr = "SELECT codigo,descripcion,valor,valordep,tipo_mov FROM actictoajusteentarticu WHERE idacto='$_POST[consec]' AND tipo_mov='$_POST[tipomovimiento]' AND estado='S'";
			//echo $sqlr;
			$resp = mysqli_query($linkbd, $sqlr);
			while ($resp && ($row = mysqli_fetch_row($resp))) {
				$_POST['dPlaca'][]   		 = $row[0];
				$_POST['dNombre'][] 		 = $row[1];
				$_POST['dValor'][]   		 = $row[2];
				$_POST['dValorDepreciado'][] = $row[3];
				$_POST['tipoentra'] 		 = $row[4];
			}

			$_POST['partielimina'] = "";
			$_POST['articelimina'] = "";
			$_POST['tabgroup1'] = 1;
		}

		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);

			if ($nresul != '') {
				$_POST['ntercero'] = $nresul;
			} else {
				$_POST['ntercero'] = "";
			}
		}
		if ($_POST['bt'] == '2') {
			$nresul = buscatercero($_POST['tercerop']);
			if ($nresul != '') {
				$_POST['ntercerop'] = $nresul;
			} else {
				$_POST['ntercerop'] = "";
			}
		}

		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;

			case 2:
				$check2 = 'checked';
				break;
		}
		?>

		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="7">.: Acto Administrativo </td>

				<td class="cerrar" style="width:7%" onClick="location.href='acti-principal.php'">Cerrar</td>
			</tr>

			<tr>
				<td class="saludo1" style="width:8%;">.: Id:</td>

				<input type="hidden" name="ncomp" value="<?php echo $_POST['ncomp'] ?>" />
				<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" />

				<td style="width:10%;">
					<img src="imagenes/back.png" title="Anterior" onClick="atrasc()" class="icobut">&nbsp;<input type="text" id="codigo" name="codigo" style="width:50%; text-align:center" value="<?php echo $_POST['codigo'] ?>" readonly />&nbsp;<img src="imagenes/next.png" title="Siguiente" onClick="adelante()" class="icobut" />
				</td>

				<td class="saludo1" style="width:8%;">.: Consecutivo:</td>

				<td style="width:10%;">
					<input type="text" id="consec" name="consec" style="width:100%;" value="<?php echo $_POST['consec'] ?>" readonly />
				</td>

				<td class="saludo1" style="width:9%;">.: Fecha Registro:</td>

				<td style="width:13%">
					<input type="text" name="fecha" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width: 80%">&nbsp;<img src="imagenes/calendario04.png" title="Calendario" onClick="displayCalendarFor('fc_1198971545');" class="icobut" />
				</td>
			</tr>

			<tr>
				<td class="saludo1">.: Valor Total:</td>

				<td>
					<input type="text" id="valort" name="valort" style="width:100%;" value="<?php echo $_POST['valort'] ?>" />
				</td>

				<td class="saludo1">.: Ciudad:</td>

				<td>
					<input type="text" id="ciudad" name="ciudad" style="width:100%;" value="<?php echo $_POST['ciudad'] ?>" />
				</td>

				<td class="saludo1">.: Lugar f&iacute;sico:</td>

				<td colspan="1">
					<input type="text" id="lugarfi" name="lugarfi" style="width:100%;" value="<?php echo $_POST['lugarfi'] ?>" />
				</td>

				<td>
					<input type="text" id="tipomov" name="tipomov" style="width:100%; text-align:center" value="<?php echo $_POST['tipomov'] ?>" readonly />
				</td>
			</tr>

			<tr>
				<td class="saludo1">.: Motivo:</td>

				<td colspan="3">
					<input type="text" id="motivo" name="motivo" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['motivo'] ?>" />
				</td>

				<td class="saludo1" style="width:10%;">.: Tercero:</td>

				<td style="width:12%;">
					<input type="text" id="tercero" name="tercero" style="width:80%; text-align:center" value="<?php echo $_POST['tercero'] ?>" onKeyUp="return tabular(event,this)" onBlur="buscater('01')" />&nbsp;<img src="imagenes/find02.png" onClick="despliegamodal2('visible','2','tercero','ntercero'); " class="icobut" title="Lista de Terceros" />
				</td>

				<td>
					<input type="text" id="ntercero" name="ntercero" style="width:100%; text-align:center" value="<?php echo $_POST['ntercero'] ?>" readonly>
				</td>
			</tr>

			<tr>
				<td class="saludo1">.: Otros Detalles:</td>

				<td colspan="6">
					<input type="text" id="otdetalles" name="otdetalles" style="width:100%;" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['otdetalles'] ?>" />
				</td>
			</tr>
		</table>

		<div class="tabscontra" style="height:54%; width:99.6%">
			<div class="tab">
				<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?> />

				<label for="tab-1">Participantes</label>

				<div class="content" style="overflow:hidden">
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td class="saludo1" style="width:10%;">.: Terceros:</td>

							<td style="width:12%;">
								<input type="text" id="tercerop" name="tercerop" style="width:80%; text-align:center;" value="<?php echo $_POST['tercerop'] ?>" onKeyUp="return tabular(event,this)" onBlur="buscater('02')" />&nbsp;<img src="imagenes/find02.png" onClick="despliegamodal2('visible','2','tercerop','ntercerop'); " class="icobut" title="Lista de Terceros" />
							</td>

							<td style="width:40%;">
								<input type="text" id="ntercerop" name="ntercerop" style="width:100%; text-align:center;" value="<?php echo $_POST['ntercerop'] ?>" readonly />
							</td>

							<td><em class="botonflecha" onClick="agregardetalle('01')">Agregar</em></td>
						</tr>

						<tr>
							<td class="saludo1">.: Cargo</td>

							<td colspan="2">
								<input type="text" id="cargop" name="cargop" style="width:100%;" value="<?php echo $_POST['cargop'] ?>" />
							</td>
						</tr>
					</table>

					<div class="subpantalla" style="height:79%; width:99.5%;overflow-x:hidden;">
						<table class='inicio' align='center' width='99%'>
							<tr>
								<td class="titulos" colspan="5">Participantes Inscritos</td>
							</tr>

							<tr>
								<td class="titulos2" style="width:5%;">N°</td>
								<td class="titulos2" style="width:10%;">Documento</td>
								<td class="titulos2" style="width:35%;">Nombre</td>
								<td class="titulos2">Cargo</td>
								<td class="titulos2" style="width:5%;">Eliminar</td>
							</tr>

							<?php
							if ($_POST['tipoelimina'] == '1') {
								$posi = $_POST['elimina'];

								if ($_POST['partielimina'] == "") {
									$_POST['partielimina'] = $_POST['agcodigo'][$posi];
								} else {
									$_POST['partielimina'] = "<->" . $_POST['agcodigo'][$posi];
								}

								unset($_POST['agcodigo'][$posi]);
								unset($_POST['agtercerop'][$posi]);
								unset($_POST['agntercerop'][$posi]);
								unset($_POST['agcargop'][$posi]);

								$_POST['agcodigo'] = is_array($_POST['agcodigo']) ? array_values($_POST['agcodigo']) : null;
								$_POST['agtercerop'] = is_array($_POST['agtercerop']) ? array_values($_POST['agtercerop']) : null;
								$_POST['agntercerop'] =  is_array($_POST['agntercerop']) ? array_values($_POST['agntercerop']) : null;
								$_POST['agcargop'] =  is_array($_POST['agcargop']) ? array_values($_POST['agcargop']) : null;
								$_POST['elimina'] = '';
								$_POST['tipoelimina'] = '';
							}

							if ($_POST['agregadet'] == '01') {
								$_POST['agcodigo'][] = "N";
								$_POST['agtercerop'][] = $_POST['tercerop'];
								$_POST['agntercerop'][] = $_POST['ntercerop'];
								$_POST['agcargop'][] = $_POST['cargop'];
								$_POST['agregadet'] = 0;

								echo "
										<script>
											document.getElementById('tercerop').value='';
											document.getElementById('ntercerop').value='';
											document.getElementById('cargop').value='';
										</script>";
							}

							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							$conparti = count((array) $_POST['agtercerop']);

							for ($x = 0; $x < $conparti; $x++) {
								echo "
										<input type='hidden' name='agcodigo[]' value='" . $_POST['agcodigo'][$x] . "'/>
										<input type='hidden' name='agtercerop[]' value='" . $_POST['agtercerop'][$x] . "'/>
										<input type='hidden' name='agntercerop[]' value='" . $_POST['agntercerop'][$x] . "'/>
										<input type='hidden' name='agcargop[]' value='" . $_POST['agcargop'][$x] . "'/>

										<tr class='$iter'>
											<td>" . ($x + 1) . "</td>
											<td>" . $_POST['agtercerop'][$x] . "</td>
											<td>" . $_POST['agntercerop'][$x] . "</td>
											<td >" . $_POST['agcargop'][$x] . "</td>
											<td style='text-align:center;' onclick=\"eliminar($x,'2')\">
                                                <img src='imagenes/del.png' class='icoop'>
                                            </td>
										</tr>";

								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							?>
						</table>
					</div>
				</div>
			</div>

			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?> />

				<label for="tab-2">Activos</label>

				<div class="content" style="overflow:hidden">
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td class="saludo1" style="width:8%;">Activo:</td>

							<td style="width:10%;">
								<input type="text" name="placa" id="placa" value="<?php echo $_POST['placa'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:70%" readonly />

								<img class="icobut" src="imagenes/find02.png" title="Lista de Activos" onClick="despliegamodal2('visible','3')" />

								<input type="hidden" name="unsart" id="unsart" value="<?php echo $_POST['unsart'] ?>" />
							</td>

							<td colspan="4">
								<input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" style="width:100%;text-transform:uppercase" readonly />
							</td>

							<td><em class="botonflecha" onClick="agregardetalle('02')">Agregar</em></td>
						</tr>

						<tr>
							<td class="saludo1">.: Valor:</td>

							<td style="width:10%;">
								<input type="text" id="valor" name="valor" style="width:100%;" value="<?php echo $_POST['valor']; ?>" onKeyPress="javascript:return solonumerossinpuntos(event)" readonly />
							</td>

							<td class="saludo1" style="width:8%;">.: Valor Depreciado:</td>

							<td>
								<input type="text" id="valorDepreciado" name="valorDepreciado" value="<?php echo $_POST['valorDepreciado']; ?>" onKeyPress="javascript:return solonumeros(event)" readonly />
							</td>
						</tr>
					</table>

					<div class="subpantalla" style="height:79%; width:99.5%;overflow-x:hidden;">
						<table class='inicio' align='center' width='99%'>
							<tr>
								<td class="titulos" colspan="6">Articulos Contenidos en el Acta</td>
							</tr>

							<tr>
								<td class="titulos2" style="width:5%;">N&deg;</td>

								<td class="titulos2" style="width:10%;">Placa</td>

								<td class="titulos2">Nombre</td>

								<td class="titulos2" style="width:15%;">Valor</td>

								<td class="titulos2" style="width:10%;">Valor Depreciado</td>

								<td class="titulos2" style="width:5%;">Eliminar</td>
							</tr>

							<?php
							if ($_POST['tipoelimina'] == '2') {
								$posi = $_POST['elimina'];
								unset($_POST['dPlaca'][$posi]);
								unset($_POST['dNombre'][$posi]);
								unset($_POST['dValor'][$posi]);
								unset($_POST['dValorDepreciado'][$posi]);
								unset($_POST['dValorTotal'][$posi]);


								$_POST['dPlaca']			= is_array($_POST['dPlaca']) ? array_values($_POST['dPlaca']) : null;
								$_POST['dNombre'] 			= is_array($_POST['dNombre']) ? array_values($_POST['dNombre']) : null;
								$_POST['dValor']			= is_array($_POST['dValor']) ? array_values($_POST['dValor']) : null;
								$_POST['dvalorDepreciado']	= is_array($_POST['dValorDepreaciado']) ? array_values($_POST['dValorDepreaciado']) : null;

								$_POST['elimina']			= '';
								$_POST['tipoelimina']		= '';
							}

							if ($_POST['agregadet'] == '02') {
								$_POST['dPlaca'][]	  	  	 = $_POST['placa'];
								$_POST['dNombre'][] 		 = $_POST['nombre'];
								$_POST['dValor'][]	  	  	 = $_POST['valor'];
								$_POST['dValorDepreciado'][] = $_POST['valorDepreciado'];

								$_POST['agregadet']		     = 0;

								echo "
										<script>
											document.getElementById('placa').value='';
											document.getElementById('nombre').value='';
											document.getElementById('valor').value='';
											document.getElementById('valorDepreciado').value='';
										</script>";
							}

							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							$conparti2 = count((array) $_POST['dValor']);

							for ($x = 0; $x < $conparti2; $x++) {
								$total += ($_POST['dValor'][$x]);
								$total2 += ($_POST['dValorDepreciado'][$x]);

								echo "
											<input type='hidden' name='dPlaca[]' value='" . $_POST['dPlaca'][$x] . "'/>
											<input type='hidden' name='dNombre[]' value='" . $_POST['dNombre'][$x] . "'/>
											<input type='hidden' name='dValor[]' value='" . $_POST['dValor'][$x] . "'/>
											<input type='hidden' name='dValorDepreciado[]' value='" . $_POST['dValorDepreciado'][$x] . "'/>
											<input type='hidden' name='dValorTotal[]' value='" . $_POST['dValortotal'][$x] . "'/>
											<input type='hidden' name='tipoentra' value='" . $_POST['tipoentra'] . "'/>";



								echo "
											<tr class='$iter'>
												<td>" . ($x + 1) . "</td>
												<td>" . $_POST['dPlaca'][$x] . "</td>
												<td>" . $_POST['dNombre'][$x] . "</td>
												<td style='text-align:center;'>" . $_POST['dValor'][$x] . "</td>
												<td style='text-align:center;'> " . $_POST['dValorDepreciado'][$x] . "</td>
												<td style='text-align:center;' onclick=\"eliminar($x,'3')\">
													<img src='imagenes/del.png' class='icoop'>
												</td>
											</tr>";

								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}

							echo "
                                    <tr class='saludo2'>
										<td colspan='3'></td>

										<td style='text-align:right; font-weight: bold'>$ " . number_format((float) ($total ?? 0), 2) . "</td>

										<td colspan='1' style='text-align:right; font-weight: bold'>$ " . number_format((float) ($total2 ?? 0), 2) . "</td>

										<td colspan='1'></td>
									</tr>";
							?>
						</table>
					</div>
				</div>
			</div>
		</div>

		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="agregadet" id="agregadet" value="0" />
		<input type='hidden' name='elimina' id='elimina' value="" />
		<input type='hidden' name='tipoelimina' id='tipoelimina' value="" />
		<input type='hidden' name='partielimina' id='partielimina' value="<?php echo $_POST['partielimina']; ?>" />
		<input type='hidden' name='articelimina' id='articelimina' value="<?php echo $_POST['articelimina']; ?>" />
		<input type='hidden' name='estadogn' id='estadogn' value="<?php echo $_POST['estadogn']; ?>" />
		<input type='hidden' name='bt' id='bt' value="" />

		<?php
		if ($_POST['oculto'] == "2") {
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);

			$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";

			$sqlr = "UPDATE actictoajusteent SET fecha='$fechaf',doctercero='$_POST[tercero]',nomtercero='$_POST[ntercero]', valortotal='$_POST[valort]',ciudad='$_POST[ciudad]',lugarfisico='$_POST[lugarfi]',motivo='$_POST[motivo]',otrosdetalles='$_POST[otdetalles]' WHERE id='$_POST[codigo]'";

			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','Error al almacenar');</script>";
			} else {
				$cont = 0;
				$contx = count((array) $_POST['dValor']);

				$sqlr = "DELETE FROM actictoajusteentarticu WHERE idacto='$_POST[consec]' AND tipo_mov='$_POST[tipoentra]'";
				//echo $sqlr;
				mysqli_query($linkbd, $sqlr);

				$consp = selconsecutivo('actictoajusteentpartici', 'id');

				//var_dump($contx);

				for ($x = 0; $x < $contx; $x++) {
					$sqlr = "INSERT INTO actictoajusteentarticu (id,idacto,codigo,descripcion,valor,valordep,estado,tipo_mov) VALUES ($consp,'$_POST[consec]','" . $_POST['dPlaca'][$x] . "','" . $_POST['dNombre'][$x] . "','" . $_POST['dValor'][$x] . "','" . $_POST['dValorDepreciado'][$x] . "','S','$_POST[tipoentra]')";
					//echo $sqlr;
					if (!mysqli_query($linkbd, $sqlr)) {
						$cont2 = $cont2 + 1;
					}

					$consp++;
				}

				if ($_POST['partielimina'] != "") {
					$nuparti = explode('<->', $_POST['partielimina']);

					for ($x = 0; $x < count($nuparti); $x++) {
						$sqlr = "UPDATE actictoajusteentpartici SET estado='N' WHERE id='$nuparti[$x]'";
						if (!mysqli_query($linkbd, $sqlr)) {
							$cont2 = $cont2 + 1;
						}
					}
				}

				$cont2 = 0;
				$contx = count((array) $_POST['agdescripcion']);

				for ($x = 0; $x < $contx; $x++) {
				}


				if ($cont != 0) {
					echo "<script>despliegamodalm('visible','2','Error al almacenar Participantes');</script>";
				} elseif ($cont2 != 0) {
					echo "<script>despliegamodalm('visible','2','Error al almacenar Articulos');</script>";
				} else {
					echo "<script>despliegamodalm('visible','1','Acto Administrativo No $_POST[codigo] editada con Exito');</script>";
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

	</form>
	</div>
	</div>
</body>

</html>