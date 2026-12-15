<?php headerAdmin($data); ?>
<div class="bg">
    <div class="menu-columns">
        <ol class="list-group">
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/libro-mayor'">Libro mayor y balances</li>
            <li onclick="window.location.href='<?= URL ?>/contabilidad/reportes/libro-diario'">Libro diario</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
