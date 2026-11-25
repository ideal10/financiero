<html>
<head>
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
</head>
<body>
	<table>
		<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos(); ?></tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
</body>
</html>
-----
<html>
<head>
	<title>IDEAL 10 SAS - Tesoreria</title>
</head>
<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
	</div>
	</div>
</body>
</html>
