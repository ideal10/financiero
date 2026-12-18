<?php headerAdmin($data);?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li onclick="window.location.href='<?=URL?>/presupuesto/procesos/registro-presupuestal/basico/crear'">Básico</li>
            <li onclick="window.location.href='<?=URL?>/presupuesto/procesos/registro-presupuestal/nomina-crear'">Nómina empleados</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
