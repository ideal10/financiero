<?php
/**
 * Notificación de embargo > Crear. Datos y métodos:
 * assets/js/Tesoreria/Herramientas/notificaciones_embargo.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Tesorería › Herramientas'] + $data);
$textoGuardar = 'Guardar la notificación';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Registre el oficio de embargo de un tercero. Desde que se guarda, la observación sale como aviso al obligar y al pagarle, hasta que se levante. No retiene ni impide pagar.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php
require __DIR__.'/_formulario.php';
require __DIR__.'/_tercero.php';
?>
        </div>
    </div>
<?php footerAdmin($data); ?>
