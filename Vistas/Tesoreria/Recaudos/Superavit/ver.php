<?php
/**
 * Superávit fiscal > Ver: la fecha, el concepto y los valores se pueden cambiar
 * mientras esté activo; si no, es de solo consulta. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/superavit.js.
 *
 * @var array<string, mixed> $data  editable y periodo_abierto, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Superávit';
$campoValor = 'total';
$datosPropios = ['Acto administrativo' => "objDocumento.agreement_label || '—'"];
$seccion = 'Tesorería › Recaudo';
$textoGuardar = 'Guardar cambios';
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php require dirname(__DIR__, 2).'/_documento/identidad.php'; ?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar la fecha, el concepto y los valores mientras esté activo.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status !== 'S' ? ': está ' + objDocumento.status_label.toLowerCase() : '<?= $data['periodo_abierto'] ? '' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-if="isDescuadrado" class="nota-ayuda nota-ayuda--alerta">El superávit se guardó por ${{ $formatNumber(objDocumento.total) }}, pero sus ingresos suman ${{ $formatNumber(objDocumento.lines_total) }}, que es lo que cuenta la ejecución presupuestal.<?= $data['editable'] ? ' Al guardar un cambio en los valores, el total queda igual a la suma.' : '' ?></p>
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Acto que adicionó los ingresos</h2></header>
<?php require __DIR__.'/_acto.php'; ?>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos del superávit</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                        </dl>
                    </section>
                </div>
<?php }
require __DIR__.'/_ingresos.php';
?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
