<?php headerAdmin($data);?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='<?=URL."/TransIngresos/buscarRecaudo"?>'">Recaudo impuestos</li>
            <li @click="window.location.href='<?=URL."/TransIngresos/buscarSanciones"?>'">Sanciones</li>
            <li @click="window.location.href='<?=URL."/TransIngresos/buscarTramites"?>'">Trámites RUNT</li>
            <li @click="window.location.href='<?=URL."/TransIngresos/buscarServicios"?>'">Servicios de tránsito</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
