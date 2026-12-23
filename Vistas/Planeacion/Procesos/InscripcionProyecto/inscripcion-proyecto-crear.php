<?php
/**
 * Inscripción de proyectos > Crear. Los campos están en _formulario.php, compartido con Ver.
 */
headerAdmin($data);
getModal('modalBancoProyectos');
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija un proyecto del banco que no esté inscrito. Cada proyecto tiene una sola inscripción activa para todo el cuatrienio.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
