<?php
/**
 * Horas mensuales y Periodos > Crear. Los campos están en _formulario.php, compartido con Ver.
 *
 * @var array{ayuda_formulario: string} $data
 */
headerAdmin(['seccion' => true] + $data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['ayuda_formulario'] ?></p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
