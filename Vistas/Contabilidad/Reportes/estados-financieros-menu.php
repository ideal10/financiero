<?php headerAdmin($data);?>
<div class="bg">
	<div class="overflow-auto d-flex" style="height:70vh">
		<ol class="list-group w-50" >
			<li onclick="window.location.href='<?=URL?>/contabilidad/reportes/estados-financieros/situacion-financiera'">Estado de situación financiera</li>
			<li onclick="window.location.href='<?=URL?>/contabilidad/reportes/estados-financieros/resultados'">Estado de resultados</li>
		</ol>
	</div>
</div>
<?php footerAdmin($data); ?>