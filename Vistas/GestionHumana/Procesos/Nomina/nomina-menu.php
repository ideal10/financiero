<?php headerAdmin($data);?>
<div class="bg">
    <div class="overflow-auto d-flex" style="height:70vh">
        <ol class="list-group w-50" >
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/descuentos/buscar'">Descuentos nómina</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/vacaciones/buscar'">Novedad de Vacaciones</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/incapacidades/buscar'">Novedad de Incapacidades</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/preliquidacion/buscar'">Preliquidación de nómina</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/retenciones/buscar'">Aplicar retenciones</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/liquidaciones/buscar'">Crear liquidación</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/solicitud-cdp/buscar'">Solicitud de CDP de nómina</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/aprobar-nomina/buscar'">Aprobar liquidación</li>
        </ol>
        <ol class="list-group w-50" >
            <li onclick="window.location.href='hum-ams-raw_planillas'">Carga de planilla</li>
            <li onclick="window.location.href='hum-nomina-validar'">Validar liquidación</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/retroactivos'">Retroactivos</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>