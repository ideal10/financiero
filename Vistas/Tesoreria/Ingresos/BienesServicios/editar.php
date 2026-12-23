<?php
/**
 * Venta de bienes y servicios > Editar: el código con sus vecinos y los datos
 * (_formulario.php), solo de consulta para quien no puede escribir.
 */
headerAdmin($data);
$nombreIngreso = 'objForm.nombre';
?>
    <input type="hidden" value="<?= htmlspecialchars($data['codigo'], ENT_QUOTES, 'UTF-8') ?>" ref="strCodigo">
    <template v-if="isCargado">
<?php if ($data['editable']) {
    require dirname(__DIR__).'/_buscador.php';
} ?>
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (*) son obligatorios. Lo que guarde se usa en las próximas liquidaciones y recaudos de este ingreso.<template v-if="intLineas > 1"> Este ingreso tiene {{ intLineas }} líneas de detalle: al guardar queda solo la que ve aquí.</template></p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Con este concepto, cuenta y fuentes se liquida y se recauda el ingreso.</p>
<?php } ?>
        </div>
<?php require dirname(__DIR__).'/_encabezado.php'; ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
