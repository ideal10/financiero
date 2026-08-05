<?php headerAdmin($data);?>
<div class="bg">
	<div class="overflow-auto d-flex" style="height:70vh">
		<ol class="list-group w-50" >
			<li onclick="window.location.href='<?=URL?>/tesoreria/herramientas/declaracion-retenciones/por-documento'">Declaraci&oacute;n de retenciones por documento</li>
			<li onclick="window.location.href='<?=URL?>/tesoreria/herramientas/declaracion-retenciones/por-banco'">Declaraci&oacute;n de retenciones por banco</li>
			<li onclick="window.location.href='<?=URL?>/teso-pagoRetenciones.php'">Reporte de pagos de retenciones</li>
		</ol>
	</div>
</div>
<?php footerAdmin($data); ?>