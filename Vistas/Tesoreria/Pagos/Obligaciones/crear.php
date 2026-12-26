<?php
/**
 * Obligaciones > Crear, en cuatro pasos; el último muestra el
 * comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Pagos/obligaciones.js.
 *
 * @var array<string, mixed> $data  retenciones: las activas
 */
headerAdmin(['seccion' => 'Tesorería › Pago'] + $data);
$textoGuardar = 'Guardar obligación';
$conGuardado = false;
require __DIR__.'/_modales.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">{{ strAyuda }}</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
<?php
require __DIR__.'/_formulario.php';
footerAdmin($data);

