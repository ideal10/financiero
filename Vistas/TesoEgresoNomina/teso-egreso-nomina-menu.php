<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='<?=URL?>/TesoEgresoNomina/crearEmpleados'">Pago de empleados</li>
            <li @click="window.location.href='<?=URL?>/TesoEgresoNomina/crearPlanilla'">Pago de planilla</li>
            <li @click="window.location.href='<?=URL?>/TesoEgresoNomina/crearDescuentos'">Pago de descuentos</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
