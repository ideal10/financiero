<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
	session_destroy();
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<title>:: FINANCIERO</title>
		<?php titlepag();?>
	</head>
	<body style="background-color:darkseagreen; display: flex; justify-content: center; align-items: center;" >
		<script>
			function recarga()
			{
				//window.open('../Spid.php?pagina=index2.php','','');
				var pagina="index2.php";
				location.href=pagina;
			}
			setTimeout ("recarga()", 3000);
		</script>
		<div style="align-content: center;"><img src="imagenes/FONDO-2.png" align="absmiddle" style="width: 100%;"></div>
	</body>
</html>
