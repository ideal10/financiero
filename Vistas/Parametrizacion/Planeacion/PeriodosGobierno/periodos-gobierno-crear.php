<?php
/**
 * Periodos de gobierno > Crear. Los campos están en _formulario.php, compartido con Ver.
 */
headerAdmin($data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Es lo primero que se crea: de sus años salen los del plan de desarrollo y los de las metas. Siempre son cuatro y no se cruzan con otro periodo activo.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
