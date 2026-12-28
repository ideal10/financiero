<?php
/**
 * Parametrización > Tesorería > Cuentas Bancarias > Crear. El formulario está en _formulario.php.
 */
headerAdmin(['seccion' => 'Parametrización › Tesorería'] + $data);
$strVacio = 'No hay cuentas contables de bancos libres con esa búsqueda. Si falta, pida a contabilidad que la cree en el catálogo de cuentas.';
require dirname(__DIR__).'/_ventana_cuentas.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Cada cuenta bancaria tiene su propia cuenta contable: solo se ofrecen las que no usa otra. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
