<?php
/**
 * Notas bancarias > Crear, en pasos, con el resumen de lo que falta, los rubros
 * que afecta y el comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Pagos/notas_bancarias.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Tesorería › Pago'] + $data);
$textoGuardar = 'Guardar nota bancaria';
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Registre lo que el banco cobró (GMF, comisiones, IVA) o abonó (intereses, reintegros) en sus cuentas, un movimiento por línea. Abajo ve los rubros y el comprobante antes de guardar. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
