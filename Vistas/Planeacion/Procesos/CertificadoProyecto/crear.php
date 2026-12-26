<?php
/**
 * Certificado de proyecto > Crear: a la izquierda las solicitudes pendientes
 * (_pendientes.php) y a la derecha la que se certifica (_certificar.php). Las
 * dos zonas se desplazan por separado, con las clases de Tareas en
 * css/style.css. Datos y métodos:
 * assets/js/Planeacion/Procesos/certificado_proyecto.js.
 *
 * @var array<string, mixed> $data  solicitud: la que llega elegida, o 0
 */
headerAdmin(['seccion' => 'Planeación › Ciclo de proyecto'] + $data);
?>
    <input type="hidden" value="<?= $data['solicitud'] ?>" ref="solicitud">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija una solicitud pendiente y revise la cantidad de cada meta. Solo se certifica si el presupuesto que queda alcanza.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="tareas-bandeja" :class="{ 'tareas-bandeja--abierta': objSolicitud }">
<?php require __DIR__.'/_pendientes.php'; ?>
<?php require __DIR__.'/_certificar.php'; ?>
    </div>
<?php footerAdmin($data); ?>
