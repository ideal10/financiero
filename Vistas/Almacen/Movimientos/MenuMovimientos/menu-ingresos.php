<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='<?=URL?>/Almacen/Movimientos/IngresoCompra/crear'">Ingreso por compra de bienes</li>
            <li @click="window.location.href='<?=URL?>/Almacen/Movimientos/MenuMovimientos/menuSalidas'">Ingreso por donación</li>
            <li @click="window.location.href='<?=URL?>/Almacen/Movimientos/MenuMovimientos/menuSalidas'">Ingreso por ajuste</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
