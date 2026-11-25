<?php
require 'comun.inc';
// Markup inside PHP strings is never touched.
echo '<table><tr><script>barra_imagenes("teso");</script>';
cuadro_titulos();
echo '</tr></table>';
?>
<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
	<p>Ya migrada</p>
	</div>
	</div>
</body>
