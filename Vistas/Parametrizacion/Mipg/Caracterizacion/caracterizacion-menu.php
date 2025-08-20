<?php headerAdmin($data);?>
<div class="bg">
    <div class="overflow-auto d-flex" style="height:70vh">
        <ol class="list-group w-50" >
            <li onClick="location.href='<?=URL?>/parametrizacion/mipg/caracterizacion/funciones/buscar'">Funciones y competencias laborales</li>
            <li onClick="location.href='<?=URL?>/parametrizacion/mipg/caracterizacion/tipos/buscar'">Tipo de requisitos</li>
            <li onClick="location.href='<?=URL?>/parametrizacion/mipg/caracterizacion/requisitos/buscar'">Requisitos</li>
        </ol>
    </div>
</div>
<?php footerAdmin($data); ?>

