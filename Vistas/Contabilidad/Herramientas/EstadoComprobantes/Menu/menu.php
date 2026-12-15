<?php headerAdmin($data); ?>
<div class="bg">
    <div class="menu-columns">
        <ol class="list-group">
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/estructura'">Estructura</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/comparacion'">Comparación frente a documento origen</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/herramientas/estado-comprobantes/trazabilidad'">Trazabilidad</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
