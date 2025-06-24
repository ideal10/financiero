<?php headerAdmin($data); ?>
<div class="bg">
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='<?=URL?>/Almacen/Movimientos/MenuMovimientos/menuIngresos'">Salida por bienes de consumo</li>
            <li @click="window.location.href='<?=URL?>/Almacen/Movimientos/MenuMovimientos/menuSalidas'">Salida por bienes devolutivos</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
