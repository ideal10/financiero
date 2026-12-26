<?php
/**
 * Consignaciones > Crear, en pasos, con el resumen de lo que falta y el
 * comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Traslados/consignaciones.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Tesorería › Traslados'] + $data);
$textoGuardar = 'Guardar consignación';
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Registre el dinero de la caja que se llevó al banco: una línea por cada consignación. Abajo ve el comprobante antes de guardar. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
