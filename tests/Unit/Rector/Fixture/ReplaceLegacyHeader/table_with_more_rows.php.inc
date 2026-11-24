<?php require 'comun.inc'; ?>
<body>
	<table>
		<tr>
			<script>
				barra_imagenes("meci");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("meci"); ?></tr>
		<tr>
			<script>barra_imgbotones("inicio2");</script>
		</tr>
	</table>
</body>
-----
<?php require 'comun.inc'; ?>
<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'meci']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'meci']); ?>
	<table>
		<tr>
			<script>barra_imgbotones("inicio2");</script>
		</tr>
	</table>
	</div>
	</div>
</body>
