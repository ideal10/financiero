<?php headerAdmin($data);?>
<div>
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='<?=URL."/TransCaracterizacionVehiculos/buscarServicio"?>'">Tipo de servicio</li>
            <li @click="window.location.href='<?=URL."/TransCaracterizacionVehiculos/buscarCombustible"?>'">Tipo de combustible</li>
            <li @click="window.location.href='<?=URL."/TransCaracterizacionVehiculos/buscarPublico"?>'">Tipo de público</li>
            <li @click="window.location.href='<?=URL."/TransCaracterizacionVehiculos/buscarCarroceria"?>'">Carrocería</li>
            <li @click="window.location.href='<?=URL."/TransCaracterizacionVehiculos/buscarCilindraje"?>'">Cilindraje</li>
            <li @click="window.location.href='<?=URL."/TransCaracterizacionVehiculos/buscarMarca"?>'">Marcas</li>
            <li @click="window.location.href='<?=URL."/TransCaracterizacionVehiculos/buscarLinea"?>'">Líneas</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
