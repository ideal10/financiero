<?php
/**
 * Plan indicativo > Crear. Los campos están en _formulario.php, compartido con Ver.
 */
headerAdmin($data);
getModal('modalSectores');
getModal('modalProgramas');
getModal('modalProductos');
getModal('modalIndicadores');
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija el plan y sus líneas, después el sector y el programa, y agregue los indicadores con sus metas. Hay un solo plan indicativo por sector y programa.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
