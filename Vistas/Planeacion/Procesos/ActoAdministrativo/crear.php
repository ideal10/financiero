<?php
/**
 * Acto administrativo de Planeación > Crear. Datos y métodos:
 * assets/js/Planeacion/Procesos/acto_administrativo.js.
 *
 * @var array<string, mixed> $data  tipos, extensiones y largo, de ActoAdministrativoController::paraCrear()
 */
headerAdmin(['seccion' => 'Planeación › Modificaciones al proyecto'] + $data);
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios. Escriba al menos un valor; sus rubros se registran después, en Modificación al proyecto.</p>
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
