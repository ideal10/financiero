<?php
/**
 * Liquidación de otros tributos > Crear, en pasos, con el resumen de lo
 * que falta y el comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/liquidacion_otros_tributos.js.
 */
headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$textoGuardar = 'Guardar liquidación';
require __DIR__.'/_modales.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija el tercero y agregue los ingresos que se liquidan. Abajo ve los rubros que afectará y el comprobante contable antes de guardar. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
<?php require __DIR__.'/_aviso_parametros.php'; ?>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
