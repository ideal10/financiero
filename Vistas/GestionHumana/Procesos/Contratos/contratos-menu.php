<?php headerAdmin($data);?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/contratos/contratos-laborales/buscar'">Contratos laborales</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/contratos/motivos-retiro/buscar'">Motivos de retiro</li>
            <li onclick="window.location.href='<?=URL?>/gestion-humana/procesos/contratos/novedades-contratos/buscar'">Novedades de contratos</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
