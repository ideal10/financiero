<?php
/**
 * Recaudo por clasificar > Crear, en pasos, con el resumen de lo que falta y el
 * comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/recaudo_por_clasificar.js.
 */
headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$textoGuardar = 'Guardar recaudo';
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Registre el dinero que entró al banco y todavía no se sabe de qué es. Abajo ve el comprobante antes de guardar. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
<?php require __DIR__.'/_aviso_parametros.php'; ?>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
