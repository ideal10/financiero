<?php
/**
 * Recursos > Notas Bancarias > Editar. El formulario está en _formulario.php.
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
require __DIR__.'/_encabezado.php';
?>
    <template v-if="isCargado">
<?php require dirname(__DIR__, 2).'/Ingresos/_buscador.php'; ?>
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Lo que guarde se usa en las notas del año que escoja y de los siguientes. Las notas ya guardadas no cambian.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php require __DIR__.'/_advertencias.php'; ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
