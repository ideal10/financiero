<?php
/**
 * Certificado de proyecto > Crear. Datos y métodos:
 * assets/js/Planeacion/Procesos/certificado_proyecto.js.
 *
 * @var array<string, mixed> $data  solicitud: la que llega elegida, o 0
 */
headerAdmin(['seccion' => 'Planeación › Ciclo de proyecto'] + $data);
?>
    <input type="hidden" value="<?= $data['solicitud'] ?>" ref="solicitud">
<?php require __DIR__.'/_solicitudes.php'; ?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Elija una solicitud pendiente y revise la cantidad de cada meta. Solo se certifica si el presupuesto que queda alcanza.</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
