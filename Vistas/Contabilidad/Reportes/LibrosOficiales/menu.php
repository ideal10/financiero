<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50">
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/libro-mayor'">Libro mayor y balances</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/libro-diario'">Libro diario</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
