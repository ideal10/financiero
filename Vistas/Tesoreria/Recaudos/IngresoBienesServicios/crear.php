<?php
/**
 * Recaudo de bienes y servicios > Crear, en pasos, con el resumen de lo que
 * falta, los rubros de los ingresos y el comprobante que quedaría. Datos y
 * métodos: assets/js/Tesoreria/Recaudos/ingreso_bienes_servicios.js.
 */
headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$textoGuardar = 'Guardar recaudo';
require __DIR__.'/_modales.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija la liquidación y dónde entró el dinero y, si aplica, agregue retenciones. Abajo ve el comprobante antes de guardar. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php
require __DIR__.'/_formulario.php';
require __DIR__.'/_retenciones.php';
require __DIR__.'/_detalle.php';
require __DIR__.'/_comprobante_previo.php';
?>
        </div>
    </div>
<?php footerAdmin($data); ?>
