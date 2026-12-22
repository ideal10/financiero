<?php
/**
 * Terceros > Crear. El formulario está en _formulario.php.
 */
headerAdmin($data);
?>
    <input type="hidden" value="0" ref="intId">
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (*) son obligatorios. Después de guardar no se cambian el tipo de persona ni el documento.</p>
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
