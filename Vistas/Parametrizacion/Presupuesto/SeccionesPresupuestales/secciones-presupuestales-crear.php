<?php
/**
 * Secciones presupuestales > Crear. Los campos están en _formulario.php, compartido con Ver.
 */
headerAdmin($data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">La sección agrupa las dependencias del presupuesto. Su código CUIPO no se puede repetir.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
