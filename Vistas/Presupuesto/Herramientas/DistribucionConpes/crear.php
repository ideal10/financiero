<?php headerAdmin(['seccion' => 'Presupuesto › Herramientas'] + $data); ?>
<?php require __DIR__.'/_terceros.php'; ?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios. Al guardar se abre la vista del documento, donde se puede editar, anular o imprimir.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <?php /* Solo esta parte se desplaza: el título y la nota quedan a la vista. */ ?>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
