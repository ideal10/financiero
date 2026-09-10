<?php headerAdmin($data);?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li onclick="window.location.href='<?=URL?>/tesoreria/informes/retenciones/general'">Informe general</li>
            <li onclick="window.location.href='<?=URL?>/tesoreria/informes/retenciones/detallado'">Informe detallado</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
