<html>
<head>
	<title>:: IDEAL 10 - <?= $titulo ?></title>
</head>
<body>
	<table>
		<tr><script>barra_imagenes("ccplet");</script><?php cuadro_titulos(); ?></tr>
	</table>
</body>
</html>
-----
<html>
<head>
	<title>:: IDEAL 10 - <?= $titulo ?></title>
</head>
<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccplet']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccplet']); ?>
	</div>
	</div>
</body>
</html>
