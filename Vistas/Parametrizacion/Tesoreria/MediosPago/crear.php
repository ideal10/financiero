<?php
/**
 * Parametrización > Tesorería > Medios de Pago > Crear. El formulario está en _formulario.php.
 */
headerAdmin(['seccion' => 'Parametrización › Tesorería'] + $data);
$strVacio = 'No hay cuentas contables auxiliares con esa búsqueda.';
require dirname(__DIR__).'/_ventana_cuentas.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Cree uno por cada entidad que recauda o paga sin que el dinero pase por un banco. Los campos con (*) son obligatorios; el código se asigna al guardar.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
