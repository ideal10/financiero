<?php
/**
 * Información Exógena > Configurar conceptos > Crear. El formulario está en
 * _formulario.php.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Escoja el concepto y agregue las cuentas con las que se reporta. Los campos con (*) son obligatorios.</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
