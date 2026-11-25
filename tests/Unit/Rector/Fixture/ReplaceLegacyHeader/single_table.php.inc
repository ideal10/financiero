<?php
require "comun.inc";
require "funciones.inc";
?>
<!DOCTYPE>
<html lang="es">
<body>
	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
	<div class="bg-white group-btn p-1"></div>
	<?php if ($_POST['oculto']) { $total = 1; } ?>
	<form name="form2" method="post" action=""></form>
</body>
</html>
-----
<?php
require "comun.inc";
require "funciones.inc";
?>
<!DOCTYPE>
<html lang="es">
<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
	<span id="todastablas2"></span>
	<div class="bg-white group-btn p-1"></div>
	<?php if ($_POST['oculto']) { $total = 1; } ?>
	<form name="form2" method="post" action=""></form>
	</div>
	</div>
</body>
</html>
