<?php
/**
 * Parametrización > Tesorería > Cuentas Bancarias > Editar. El formulario está en _formulario.php.
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
require __DIR__.'/_encabezado.php';
$strVacio = 'No hay cuentas contables de bancos libres con esa búsqueda. Si falta, pida a contabilidad que la cree en el catálogo de cuentas.';
require dirname(__DIR__).'/_ventana_cuentas.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Lo que ya usan los documentos no se puede cambiar. Los campos con (*) son obligatorios.</p>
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
