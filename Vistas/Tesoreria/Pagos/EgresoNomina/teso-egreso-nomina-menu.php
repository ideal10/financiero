<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='<?=URL?>/Tesoreria/Pagos/EgresoNomina/crearEmpleados'">Pago de empleados</li>
            <li @click="window.location.href='<?=URL?>/Tesoreria/Pagos/EgresoNomina/crearPlanilla'">Pago de planilla</li>
            <li @click="window.location.href='<?=URL?>/Tesoreria/Pagos/EgresoNomina/crearDescuentos'">Pago de descuentos</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
