<?php
/**
 * Banco de proyectos > Crear. Los campos están en _formulario.php, compartido con Ver.
 */
headerAdmin($data);
getModal('modalFuentes');
getModal('modalSectores');
getModal('modalProgramas');
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Los indicadores y las metas salen del plan indicativo activo del programa. A cada meta se le asignan sus fuentes y valores por año.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
