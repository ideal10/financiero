<?php
/**
 * Banco de proyectos > Crear, en cuatro pasos. Datos y métodos:
 * assets/js/Planeacion/Procesos/banco_proyectos.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Parametrización › Planeación'] + $data);
$textoGuardar = 'Guardar proyecto';
require __DIR__.'/_ventanas.php';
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
