<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='<?=URL?>/tesoreria/pagos/nomina/empleados/crear'">Pago de empleados</li>
            <li @click="window.location.href='<?=URL?>/tesoreria/pagos/nomina/planilla/crear'">Pago de planilla</li>
            <li @click="window.location.href='<?=URL?>/tesoreria/pagos/nomina/descuentos/crear'">Pago de descuentos</li>
            <li @click="window.location.href='<?=URL?>/teso-buscapagonomina.php'">Nómina Versión anterior</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
