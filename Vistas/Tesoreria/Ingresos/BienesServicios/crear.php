<?php
/**
 * Venta de bienes y servicios > Crear. El formulario está en _formulario.php.
 */
headerAdmin($data);
?>
    <template v-if="isCargado">
<?php require dirname(__DIR__).'/_buscador.php'; ?>
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (*) son obligatorios. El código se asigna al guardar.</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
