<?php headerAdmin($data);?>
<div class="bg">
	<div class="overflow-auto" style="height:70vh">
		<ol class="list-group w-50">
			<li onclick="window.location.href='<?=URL?>/parametrizacion/presupuesto/formatos-fut/codigos/crear'">Códigos</li>
			<li onclick="window.location.href='<?=URL?>/parametrizacion/presupuesto/formatos-fut/fuentes/crear'">Fuentes</li>
			<!-- <li onclick="window.location.href='<?=URL?>/parametrizacion/presupuesto/formatos-fut/fuentes/crear'">Localizaciones</li> -->
			<li onclick="window.location.href='<?=URL /* @storage-path not-storage: route URL, not a file path */ ?>/parametrizacion/presupuesto/formatos-fut/formatos/crear'">Formatos</li>
			<li onclick="window.location.href='<?=URL?>/parametrizacion/presupuesto/formatos-fut/configuracion/crear'">Configuración de formatos</li>
		</ol>
	</div>
</div>
<?php footerAdmin($data); ?>