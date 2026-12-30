<?php
/**
 * Variables de retención > Crear. Los campos están en _formulario.php, compartido con Ver.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Es un descuento para pagarle a un tercero: una libranza, un embargo, una cuota sindical. La retención en la fuente no se configura aquí. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php
$strVacio = 'No hay cuentas auxiliares activas con esa búsqueda.';
require dirname(__DIR__, 2).'/Tesoreria/_ventana_cuentas.php';
footerAdmin($data);
?>
