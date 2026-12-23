<?php
/**
 * Recaudo de ingresos internos > Ver: la fecha, la cuenta y el concepto se pueden cambiar
 * mientras esté activo; si no, es de solo consulta. También es la pantalla de
 * Reflejar documentos. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/recaudo_ingresos_internos.js.
 *
 * @var array<string, mixed> $data  editable, reflejar y periodo_abierto, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Recaudo';
$campoValor = 'total';
$datosPropios = ['Liquidación' => "objLiquidacion?.number ?? '—'"];
$seccion = $data['reflejar'] ? 'Contabilidad › Reflejar documentos' : 'Tesorería › Recaudo';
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
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar la fecha, la cuenta y el concepto mientras esté activo. Al guardar se vuelven a escribir su presupuesto y su comprobante contable.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } elseif ($data['reflejar']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">{{ objDocumento.status === 'N' ? 'Está anulado: no se puede reflejar.' : 'Reflejar vuelve a escribir los rubros que afecta y su comprobante contable, con la parametrización actual de los ingresos.' }}</p>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status !== 'S' ? ': está ' + objDocumento.status_label.toLowerCase() : '<?= ($data['periodo_abierto'] ?? true) ? '' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del recaudo</h2></header>
                    <div class="datos-rubro--fondo">
<?php require __DIR__.'/_datos_liquidacion.php'; ?>
                        <dl class="datos-rubro mt-2">
                            <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Recaudado en</dt><dd>{{ textoCuenta(objDocumento.collected_in) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                        </dl>
                    </div>
                </section>
<?php }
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
