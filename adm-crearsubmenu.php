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
	<title>IDEAL 10 SAS - Administración</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		//************* ver reporte ************
		//***************************************
		function guardar(idfac) {
			if (document.form2.nombremenu.value != '' && document.form2.ruta.value != '' && document.form2.modulos.value != '' && document.form2.nivel.value != '' && document.form2.orden.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert("Faltan campos por llenar");
			}
		}
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}

		function validar() {
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='adm-crearsubmenu.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='adm-listasubmenus.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('adm-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	// if(!$_POST[oculto])
	// {

	// $sqlr="select id_modulo,nombre from modulos";
	// $res=mysql_query($sqlr,$linkbd);
	// while($r=mysql_fetch_row($res)){$_POST[nombremenu]=$r[1];}
	// }
	?>
	<form name="form2" method="post" action="">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">Crear sub-Menu </td>
				<td style='width:7%' class="cerrar"><a href="adm-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:7%" class="saludo1">Nombre Sub-Menu :</td>
				<td style="width:10%">
					<input name="nombremenu" type="text" id="nombremenu" style="width:100%" value="<?php echo $_POST['nombremenu'] ?>">
					<input name="oculto" type="hidden" id="oculto" value="1">
				</td>
				<td style="width:7%" class="saludo1">Ruta :</td>
				<td style="width:10%" colspan="3">
					<input name="ruta" type="text" id="ruta" style="width:100%" value="<?php echo $_POST['ruta'] ?>">
				</td>
			</tr>
			<tr>
				<td style="width:7%" class="saludo1">Modulo:</td>
				<td style="width:10%">
					<select name="modulos" id="modulos" style="width:100%;" onChange="validar()">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "select id_modulo,nombre from modulos";
						$res = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($res)) {

							if ($row[0] == $_POST['modulos']) {
								echo "<option value=$row[0] SELECTED>$row[1]</option>";
							} else {
								echo "<option value=$row[0]>$row[1]</option>";
							}
						}

						?>
					</select>
				</td>
				<td style="width:7%" class="saludo1">Nivel:</td>
				<td style="width:10%">
					<select name="nivel" id="nivel" style="width:100%;">
						<option value="">Seleccione...</option>
						<?php
						$sqlr = "select * from niveles where id_modulo='$_POST[modulos]' order by id_nivel";
						$res = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($res)) {
							if ($row[0] == $_POST['nivel']) {
								echo "<option value=$row[0] SELECTED>$row[2]</option>";
							} else {
								echo "<option value=$row[0]>$row[2]</option>";
							}
						}

						?>
					</select>
				</td>
				<td style="width:7%" class="saludo1">Orden:</td>
				<td style="width:7%">
					<input name="orden" type="text" id="orden" style="width:100%" value="<?php echo $_POST['orden'] ?>">
				</td>
				<td style="width:7%" class="saludo1">Comando:</td>
				<td style="width:7%">
					<input name="comando" type="text" id="comando" style="width:100%" value="<?php echo $_POST['comando'] ?>">
				</td>

			</tr>

		</table>
	</form>
	<?php

	if ($_POST['oculto'] == 2) {

		$sqlr = "insert into opciones(nom_opcion,ruta_opcion,niv_opcion,est_opcion,orden,modulo,especial,comando) values('$_POST[nombremenu]','$_POST[ruta]','$_POST[nivel]',1,'$_POST[orden]','$_POST[modulos]','','$_POST[comando]')";
		mysql_query($sqlr, $linkbd);
		$sqlr = "select max(id_opcion) from opciones";
		$resp = mysql_query($sqlr1, $linkbd);
		$row = mysql_fetch_row($resp);
		$sqlr = "insert into rol_priv(id_rol,id_opcion,est_rolpriv) values(1,'$row[0]',1) ";
		if (!mysql_query($sqlr, $linkbd)) {
			echo "<table class='inicio'><tr><td class='saludo1'><img src='imagenes\alert.png'> Error no se pudo actualizar $sqlr</td></tr></table>";
		} else {
			echo "<table class='inicio'><tr><td class='saludo1'>Se ha agregado el Sub-menu:$_POST[nombremenu]  <img src='imagenes\confirm.png'></td></tr></table>";
		}
	}
	?>
	</div>
	</div>
</body>

</html>