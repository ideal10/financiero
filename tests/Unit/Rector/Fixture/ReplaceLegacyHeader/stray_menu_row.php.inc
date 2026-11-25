<?php require 'comun.inc'; ?>
<body>
	<table>
		<tr>
			<script>
				barra_imagenes("acti");
			</script><?php cuadro_titulos(); ?>
		</tr>
	</table>
		<?php menu_desplegable("acti"); ?></tr>
		<tr>
	<div class="bg-white group-btn p-1"></div>
</body>
-----
<?php require 'comun.inc'; ?>
<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'acti']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'acti']); ?>
		<tr>
	<div class="bg-white group-btn p-1"></div>
	</div>
	</div>
</body>
