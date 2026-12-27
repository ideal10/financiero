<?php
/**
 * Pago de recaudo a terceros > Crear, en pasos, con el resumen de lo que falta
 * y el comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Pagos/pago_terceros.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Tesorería › Pagos'] + $data);
$textoGuardar = 'Guardar pago';
$saldoMinimo = 'numPagado';
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
require __DIR__.'/_modal_conceptos.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija el periodo y las retenciones o los ingresos: el sistema busca lo que se retuvo o se recaudó y todavía no se ha pagado. No afecta el presupuesto. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
