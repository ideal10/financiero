<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='<?=URL?>/Almacen/Movimientos/MenuMovimientos/menuIngresos'">Ingresos de inventario</li>
            <li @click="window.location.href='<?=URL?>/Almacen/Movimientos/MenuMovimientos/menuSalidas'">Salidas de inventario</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
