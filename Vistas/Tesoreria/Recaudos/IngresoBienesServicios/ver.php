<?php
/**
 * Recaudo de bienes y servicios > Ver: la fecha, la cuenta y el concepto se
 * pueden cambiar mientras esté activo; si no, es de solo consulta. Datos y
 * métodos: assets/js/Tesoreria/Recaudos/ingreso_bienes_servicios.js.
 *
 * @var array<string, mixed> $data  editable y periodo_abierto, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Recaudo';
$campoValor = 'net_value';
$datosPropios = ['Liquidación' => "objDocumento.settlement || '—'"];
$seccion = 'Tesorería › Recaudo';
$textoGuardar = 'Guardar cambios';
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php require dirname(__DIR__, 2).'/_documento/identidad.php'; ?>
<?php
if ($data['editable']) {
    require __DIR__.'/_modales.php';
}
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar la fecha, la cuenta y el concepto mientras esté activo. Al guardar se vuelve a escribir su comprobante contable, con la parametrización actual de los ingresos.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status !== 'S' ? ': está ' + objDocumento.status_label.toLowerCase() : '<?= ($data['periodo_abierto'] ?? true) ? '' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos del recaudo</h2></header>
                        <div class="datos-rubro--fondo">
                            <dl class="datos-rubro">
                                <div class="datos-rubro__completo"><dt>Contribuyente</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
                                <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                                <div class="datos-rubro__completo"><dt>Recaudado en</dt><dd>{{ textoCuenta(objDocumento.collected_in) }}</dd></div>
                                <div v-if="objDocumento.settlement" class="datos-rubro__completo"><dt>Liquidación</dt><dd><a :href="urlLiquidacion" target="_blank" rel="noopener" title="Abrir la liquidación en otra pestaña">{{ objDocumento.settlement }}</a> · {{ objDocumento.settlement_concept }}</dd></div>
                            </dl>
                        </div>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Valores</h2></header>
<?php require __DIR__.'/_valores.php'; ?>
                    </section>
                </div>
<?php }
require __DIR__.'/_retenciones.php';
require __DIR__.'/_detalle.php';
if ($data['editable']) {
    require __DIR__.'/_comprobante_previo.php';
}
?>
                <template v-if="!isVistaPrevia">
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
                </template>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
