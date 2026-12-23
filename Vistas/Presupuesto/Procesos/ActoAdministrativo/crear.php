<?php headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data); ?>
<div class="pantalla-paneles">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios. Al guardar se abre la vista del acto, donde se puede editar, anular o imprimir.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
<?php require __DIR__.'/_formulario.php'; ?>
</div>
<?php footerAdmin($data); ?>
