<?php headerAdmin($data);?>
<div class="bg">
	<div class="overflow-auto d-flex" style="height:70vh">
		<ol class="list-group w-50" >
			<li onclick="window.location.href='<?=URL?>/parametrizacion/contabilidad/estados-financieros/situacion-financiera'">Parámetros cuentas de situación financiera</li>
			<li onclick="window.location.href='<?=URL?>/parametrizacion/contabilidad/estados-financieros/resultados'">Parámetros cuentas estado de resultados</li>
		</ol>
	</div>
</div>
<?php footerAdmin($data); ?>