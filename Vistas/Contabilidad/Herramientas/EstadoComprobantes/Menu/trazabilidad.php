<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50">
            <li onclick="window.location.href='<?= URL ?>/cont-trazabilidadRadicados.php'">Trazabilidad documentos radicados stock de almacén</li>
            <li onclick="window.location.href='<?= URL ?>/cont-trazabilidadEntradasAlmacen.php'">Trazabilidad entradas almacén</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
