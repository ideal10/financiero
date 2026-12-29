<?php
/**
 * Información Exógena > Formatos, Conceptos o Columnas calculadas > Crear. El
 * formulario está en _formulario.php.
 *
 * @var array{catalogo: string} $data
 */
headerAdmin(['seccion' => true] + $data);
?>
    <input type="hidden" id="catalogo" value="<?= $data['catalogo'] ?>">
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (*) son obligatorios. No puede repetir uno que ya exista, aunque esté inactivo.</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
