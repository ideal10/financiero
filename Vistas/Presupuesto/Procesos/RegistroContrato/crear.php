<?php headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data); ?>
    <input type="hidden" value="0" ref="intId">
<?php require __DIR__.'/_formulario.php'; ?>
<?php footerAdmin($data); ?>
