<?php require 'comun.inc'; ?>
<body>
<table>
<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos(); ?></tr>
<tr><?php menu_desplegable('ccplet'); ?></tr>
</table>
<?php if ($error) { ?>
</body>
<?php } else { ?>
<p>Listo</p></body>
<?php } ?>
-----
<?php require 'comun.inc'; ?>
<body>
<div class="d-flex" style="height:100vh">
<?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccplet']); ?>
<div class="w-100 content-display">
<?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccplet']); ?>
<?php if ($error) { ?>
</div>
</div>
</body>
<?php } else { ?>
<p>Listo</p></div></div></body>
<?php } ?>
