<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50">
            <li onclick="window.location.href='<?= URL ?>/tesoreria/cambio-banco/egresos/buscar'">Modificar banco egreso</li>
            <li onclick="window.location.href='<?= URL ?>/tesoreria/cambio-banco/egresos-nomina/buscar'">Modificar banco egreso nómina</li>
            <li onclick="window.location.href='<?= URL ?>/tesoreria/cambio-banco/recibos-caja/buscar'">Modificar banco recibo de caja</li>
            <li onclick="window.location.href='<?= URL ?>/tesoreria/cambio-banco/recaudos-transferencia/buscar'">Modificar banco recaudo transferencia</li>
            <li onclick="window.location.href='<?= URL ?>/tesoreria/cambio-banco/ingresos-internos/buscar'">Modificar banco ingresos internos</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
