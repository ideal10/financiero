<?php
/**
 * Solicitud de proyecto > Crear. Datos y métodos:
 * assets/js/Planeacion/Procesos/solicitud_proyecto.js.
 */
headerAdmin(['seccion' => 'Planeación › Ciclo de proyecto'] + $data);
require __DIR__.'/_proyectos.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Escriba los datos, agregue uno o más proyectos y ponga el valor de los recursos que necesita. La solicitud vence a los 120 días si no se certifica.</p>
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
