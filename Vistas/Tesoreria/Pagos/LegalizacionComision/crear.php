<?php
/**
 * Legalización de comisión > Crear, en pasos, con el resumen de lo que falta y el
 * comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Pagos/legalizacion_comision.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Tesorería › Pagos'] + $data);
$textoGuardar = 'Guardar legalización';
$isNueva = true;
require __DIR__.'/_modales.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Registre en qué se gastó el dinero de una comisión y adjunte los soportes. Lo que no se gastó se registra en Recaudo › Devolución por Comisión. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
