<?php
/**
 * Modificación al proyecto > Crear. Datos y métodos:
 * assets/js/Planeacion/Procesos/modificacion_proyecto.js.
 */
headerAdmin(['seccion' => 'Planeación › Modificaciones al proyecto'] + $data);
require __DIR__.'/_rubros.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Elija el acto que autoriza la modificación y reparta su valor entre los rubros de los proyectos inscritos. Puede guardar por partes; al completar el valor se finaliza.</p>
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
