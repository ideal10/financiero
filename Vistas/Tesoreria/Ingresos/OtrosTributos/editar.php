<?php
/**
 * Recaudo Impuestos > Editar: el código con sus vecinos, lo que está mal
 * parametrizado y los datos (_formulario.php), solo de consulta para quien no
 * puede escribir.
 */
headerAdmin($data);
$nombreIngreso = 'objCabecera.nombre';
?>
    <input type="hidden" value="<?= htmlspecialchars($data['codigo'], ENT_QUOTES, 'UTF-8') ?>" ref="strCodigo">
    <template v-if="isCargado">
<?php if ($data['editable']) {
    require dirname(__DIR__).'/_buscador.php';
} ?>
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (*) son obligatorios. Lo que guarde se usa en los próximos recaudos de este ingreso.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Con este detalle se contabilizan los recaudos del ingreso.</p>
<?php } ?>
        </div>
<?php require dirname(__DIR__).'/_encabezado.php'; ?>
        <p v-if="arrAdvertencias.length" class="nota-ayuda nota-ayuda--alerta"><strong>Mal parametrizado:</strong> {{ arrAdvertencias.join(' ') }}</p>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
