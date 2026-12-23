<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50">
            <li onclick="window.location.href='<?= URL ?>/tesoreria/ingresos/predial/buscar'">Predial</li>
            <li onclick="window.location.href='<?= URL ?>/teso-buscaIngresosIca.php'">ICA</li>
            <li onclick="window.location.href='<?= URL ?>/tesoreria/ingresos/otros-tributos/buscar'">Recaudo Impuestos</li>
            <li onclick="window.location.href='<?= URL ?>/tesoreria/ingresos/bienes-servicios/buscar'">Venta de bienes y servicios</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
