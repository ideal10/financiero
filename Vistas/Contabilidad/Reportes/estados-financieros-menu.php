<?php headerAdmin($data);?>
<div class="bg">
	<div class="menu-columns">
		<ol class="list-group">
			<li onclick="window.location.href='<?=URL?>/contabilidad/reportes/estados-financieros/situacion-financiera'">Estado de situación financiera</li>
			<li onclick="window.location.href='<?=URL?>/contabilidad/reportes/estados-financieros/resultados'">Estado de resultados</li>
		</ol>
	</div>
</div>
<?php footerAdmin($data); ?>