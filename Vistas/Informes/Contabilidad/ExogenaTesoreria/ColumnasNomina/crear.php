<?php
/**
 * Exógena Tesorería > Columnas 2276 > Crear. El formulario está en
 * _formulario.php.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (*) son obligatorios. No puede repetir el código ni el nombre de otra columna.</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
