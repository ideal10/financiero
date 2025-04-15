<?php headerAdmin($data); ?>
<div>
    <div class="overflow-auto" style="height:70vh">
        <ol class="list-group w-50" >
            <li @click="window.location.href='trans-caracterizacion-servicio-buscar'">Tipo de servicio</li>
            <li @click="window.location.href='trans-caracterizacion-combustible-buscar'">Tipo de combustible</li>
            <li @click="window.location.href='trans-caracterizacion-publico-buscar'">Tipo de público</li>
            <li @click="window.location.href='trans-caracterizacion-carroceria-buscar'">Carrocería</li>
            <li @click="window.location.href='trans-caracterizacion-cilindraje-buscar'">Cilindraje</li>
            <li @click="window.location.href='trans-caracterizacion-marca-buscar'">Marcas</li>
            <li @click="window.location.href='trans-caracterizacion-linea-buscar'">Líneas</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>
