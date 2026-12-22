<?php
/**
 * Atención al Ciudadano > Crear: los cuatro pasos de la radicación y la guía
 * que dice qué falta (_formulario.php, compartido con Ver). Estilos:
 * "Pantallas en paneles" y "Atención al Ciudadano" de css/style.css.
 */
headerAdmin($data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Complete los pasos en orden; la guía muestra lo que falta. El número, la fecha y la hora se asignan al guardar.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <?php /* Only this part scrolls: the title and the note above stay in place. */ ?>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
