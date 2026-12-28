<?php
/**
 * Parametrización > Tesorería > Medios de Pago > Editar. El formulario está en _formulario.php.
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
require __DIR__.'/_encabezado.php';
$strVacio = 'No hay cuentas contables auxiliares con esa búsqueda.';
require dirname(__DIR__).'/_ventana_cuentas.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Lo que guarde se usa en los documentos nuevos; los guardados no cambian. Los campos con (*) son obligatorios.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php require dirname(__DIR__).'/_advertencias.php'; ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
