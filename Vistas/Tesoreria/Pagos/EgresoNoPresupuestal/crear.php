<?php
/**
 * Egreso no presupuestal > Crear, en pasos, con el resumen de lo que falta y el
 * comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Pagos/egreso_no_presupuestal.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Tesorería › Pagos'] + $data);
$textoGuardar = 'Guardar egreso';
$saldoMinimo = 'neto';
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
require __DIR__.'/_modal_conceptos.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Pague a un tercero las retenciones que se le practicaron a otros o los ingresos que se recaudaron para él. Lo que se paga no afecta el presupuesto; las retenciones propias que practique al pagar sí, como ingreso. Abajo ve los rubros y el comprobante antes de guardar. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
