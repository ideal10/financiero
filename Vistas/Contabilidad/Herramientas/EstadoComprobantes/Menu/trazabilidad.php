<?php headerAdmin($data); ?>
<div class="bg">
    <div class="menu-columns">
        <ol class="list-group">
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/trazabilidad-radicados'">Trazabilidad documentos radicados stock de almacén</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/trazabilidad-entradas-almacen'">Trazabilidad entradas almacén</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
