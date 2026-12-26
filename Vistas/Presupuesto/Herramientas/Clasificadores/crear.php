<?php
/**
 * Clasificadores de ingresos y de gastos > Crear. Datos y métodos:
 * assets/js/Presupuesto/Herramientas/clasificadores.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Presupuesto › Clasificadores presupuestales'] + $data);
?>
    <input type="hidden" id="clasificador" value="<?= htmlspecialchars((string) json_encode($data['clasificador'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Dele un nombre y haga clic en los rubros de la izquierda para armarlo a la derecha; otro clic los quita. Una cuenta mayor agrega todos los que tiene debajo en la lista. Son los rubros de <?= $data['clasificador']['rubros'] ?>. Sirve de filtro en <?= $data['clasificador']['reportes'] ?>. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
<?php require __DIR__.'/_rubros.php'; ?>
<?php footerAdmin($data); ?>
