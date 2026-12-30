<?php headerAdmin($data);?>
<div class="bg">
	<div class="overflow-auto d-flex" style="height:70vh">
		<ol class="list-group w-50" >
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/descuentos/buscar'">Descuentos nómina</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/vacaciones/buscar'">Novedad de Vacaciones</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/incapacidades/buscar'">Novedad de Incapacidades</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/preliquidacion/buscar'">Preliquidación de nómina</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/retenciones/buscar'">Aplicar retenciones</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/pagos/buscar'">Crear pago empleados y descuentos</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/planilla/buscar'">Crear planilla</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/solicitud/buscar'">Solicitud de CDP de nómina</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/aprobar/buscar'">Aprobar liquidación</li>
		</ol>
		<ol class="list-group w-50" >
			<li onclick="window.location.href='<?=URL?>/hum-ams-raw_planillas'">Carga de planilla</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/validar'">Validar liquidación</li>
			<li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/retroactivos'">Retroactivos</li>
			<li onclick="window.location.href='<?=URL?>/hum-bancosbuscar.php'">Bancos</li>
			<li onclick="window.location.href='<?=URL?>/hum-nivelesarlbuscar.php'">Tarifas ARL</li>
		</ol>
	</div>
</div>
<?php footerAdmin($data); ?>