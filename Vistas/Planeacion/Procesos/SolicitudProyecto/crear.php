<?php
/**
 * Solicitud de proyecto > Crear, en cuatro pasos. Datos y métodos:
 * assets/js/Planeacion/Procesos/solicitud_proyecto.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Planeación › Ciclo de proyecto'] + $data);
$textoGuardar = 'Guardar solicitud';
require __DIR__.'/_proyectos.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ strAyuda }}</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
