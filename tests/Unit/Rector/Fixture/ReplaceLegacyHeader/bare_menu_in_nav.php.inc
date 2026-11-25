<?php require 'comun.inc'; ?>
<body>
	<header>
		<table>
			<tr><script>barra_imagenes("para");</script><?php cuadro_titulos();?></tr>
		</table>
	</header>
	<nav>
		<?php menu_desplegable("para");?>
		<div class="bg-white group-btn p-1"></div>
	</nav>
	<nav><?php menu_desplegable_extra(); ?></nav>
</body>
-----
<?php require 'comun.inc'; ?>
<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>
	<nav>
		<div class="bg-white group-btn p-1"></div>
	</nav>
	<nav><?php menu_desplegable_extra(); ?></nav>
	</div>
	</div>
</body>
