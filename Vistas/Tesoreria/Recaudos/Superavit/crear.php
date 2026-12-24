<?php
/**
 * Superávit fiscal > Crear, en pasos, con el resumen de lo que falta. Datos y
 * métodos: assets/js/Tesoreria/Recaudos/superavit.js.
 */
headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$textoGuardar = 'Guardar superávit';
require __DIR__.'/_modal_actos.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija el acto administrativo que adicionó el superávit al presupuesto y revise cuánto se recauda de cada ingreso. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php
require __DIR__.'/_formulario.php';
require __DIR__.'/_ingresos.php';
?>
        </div>
    </div>
<?php footerAdmin($data); ?>
