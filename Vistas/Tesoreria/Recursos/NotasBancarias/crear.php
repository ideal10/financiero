<?php
/**
 * Recursos > Notas Bancarias > Crear. El formulario está en _formulario.php.
 */
headerAdmin(['seccion' => 'Tesorería › Recursos'] + $data);
?>
    <template v-if="isCargado">
<?php require dirname(__DIR__, 2).'/Ingresos/_buscador.php'; ?>
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Cree un código por cada cosa que el banco cobra o abona. Los campos con (*) son obligatorios; el número se asigna al guardar.</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
