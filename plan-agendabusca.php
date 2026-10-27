<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>::SPID-Planeaci&oacute;n Estrat&eacute;gica</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function cargarinforme() {
			var tinfo = document.form1.tinforme.value;
			switch (tinfo) {
				case "1":
					var winat = "activos";
					var pagaux = "plan-agendabuscactivos.php";
					document.getElementById('botbuscar').innerHTML = '<img src="imagenes/busca.png" title="Buscar" onclick="parent.activos.funbuscar();">';
					break;
				case "2":
					var winat = "vencidos";
					var pagaux = "plan-agendabuscavencidos.php";
					document.getElementById('botbuscar').innerHTML = '<img src="imagenes/busca.png" title="Buscar" onclick="parent.vencidos.funbuscar();">';
					break;
				case "3":
					var winat = "cumplidos";
					var pagaux = "plan-agendabuscacumplidos.php";
					document.getElementById('botbuscar').innerHTML = '<img src="imagenes/busca.png" title="Buscar" onclick="parent.cumplidos.funbuscar();">';
					break;
				default:
					document.form2.submit();
			}
			if (tinfo != "0") {
				document.getElementById('todastablas').innerHTML = '<IFRAME src="' + pagaux + '" name="' + winat + '" scrolling="no" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana1" frameSpacing=0 style="width:100%; height:66%;"></IFRAME>';
			}
		}

		function cargarpagina(pagina) {
			document.location.href = pagina;
		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ContenidoMirar').innerHTML = ""
			}
		}

		function actulizar(idfecha, idlinea) {
			despliegamodal2("hidden");
			var winat = "actualizar";
			var pagaux = 'calendario1/mensajes-actualizar.php?fecha=' + idfecha + '&' + 'horaini=' + idlinea;
			document.getElementById('ContenidoMirar').innerHTML = '<div id="bgventanamodal2"><div id="ventanamodal2"><IFRAME  src="' + pagaux + '" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME></div></div>';
			despliegamodal2('visible');
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<span id="ContenidoMirar"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("meci");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("meci"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='plan-agenda.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" id="botbuscar" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('meci-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form name="form1" method="post" action="plan-actareasbusca.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="2">:: Buscar Eventos Programados para: <?php $nresul = buscaresponsable($_SESSION['cedulausu']);
																					echo $nresul; ?> </td>
				<td width="14%" class="cerrar"><a href="meci-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td width="11%" class="saludo1">Seleccionar Estado :</td>
				<td>
					<select id="tinforme" name="tinforme" class="elementosmensaje" style="width:30%" onKeyUp="return tabular(event,this)" onChange="cargarinforme();">
						<option onChange="" value="0" <?php if ($_POST['tinforme'] == "0") {
															echo " SELECTED";
														} ?>>Seleccione....</option>
						<option onChange="" value="1" <?php if ($_POST['tinforme'] == "1") {
															echo " SELECTED";
														} ?>>Eventos Vigentes</option>
						<option onChange="" value="2" <?php if ($_POST['tinforme'] == "2") {
															echo " SELECTED";
														} ?>>Eventos Vencidos</option>
						<option onChange="" value="3" <?php if ($_POST['tinforme'] == "3") {
															echo " SELECTED";
														} ?>>Eventos Cumplidos</option>
					</select>
				</td>
			</tr>
		</table>
		<span id="todastablas"></span>
	</form>
</body>

</html>