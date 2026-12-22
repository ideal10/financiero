<?php
/**
 * Plan anual de adquisiciones > Crear: un PAA nuevo (_formulario.php,
 * compartido con Ver).
 */
headerAdmin($data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Complete los campos con <span class="text-danger">*</span> y agregue por lo menos un código UNSPSC. El número se asigna al guardar.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
