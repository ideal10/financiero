<?php
/**
 * Periodos > Crear. Los campos están en _formulario.php, compartido con Ver.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Los días dividen el salario para saber cuánto vale uno. Cambiarlos afecta las liquidaciones nuevas de los contratos que tienen este periodo.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
