<?php
/**
 * Pago de recaudo a terceros > Ver: el formulario si se puede cambiar, o la
 * ficha de solo consulta, y el comprobante guardado. También es la pantalla de
 * Reflejar documentos. Datos y métodos: assets/js/Tesoreria/Pagos/pago_terceros.js.
 *
 * @var array<string, mixed> $data  editable, reflejar y periodo_abierto, entre otros
 */
$isReflejar = str_starts_with($data['titulo_pagina'], 'Reflejar');
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Pago';
$campoValor = 'value';
$seccion = $isReflejar ? 'Contabilidad › Reflejar documentos' : 'Tesorería › Pagos';
$datosPropios = [
    'Periodo pagado' => 'textoPeriodo(objDocumento.from, objDocumento.to)',
    'Tercero' => 'objDocumento.third_party_name || objDocumento.third_party',
];
$textoGuardar = 'Guardar cambios';
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php
require dirname(__DIR__, 2).'/_documento/identidad.php';
if ($data['editable']) {
    require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
    require __DIR__.'/_modal_conceptos.php';
}
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar todo menos el número. Lo liquidado se conserva mientras no cambie el periodo; al guardar se vuelve a escribir su comprobante contable.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } elseif ($isReflejar) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">{{ objDocumento.status === 'N' ? 'Está anulado: no se puede reflejar.' : 'Reflejar vuelve a escribir su comprobante contable desde el detalle guardado. El pago no cambia.' }}</p>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status !== 'S' ? ': está anulado' : '<?= $data['periodo_abierto'] ? '' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-if="!objDocumento.is_complete" class="nota-ayuda nota-ayuda--alerta">Se pagaron ${{ $formatNumber(objDocumento.value) }}, pero el detalle guardado suma ${{ $formatNumber(objDocumento.lines_total) }}. El comprobante contable de abajo es el que se registró; no se puede reflejar.</p>
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del pago</h2></header>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                        <div><dt>Forma de pago</dt><dd>{{ objDocumento.payment_label }} {{ objDocumento.document }}</dd></div>
                        <div><dt>De dónde salió</dt><dd>{{ [objDocumento.payer, objDocumento.account_number].filter((parte) => parte).join(' · ') || '—' }}</dd></div>
                        <div><dt>Cuenta contable</dt><dd>{{ objDocumento.account || '—' }}</dd></div>
                        <div><dt>Liquidado</dt><dd>${{ $formatNumber(objDocumento.lines_total) }}</dd></div>
                        <div v-if="objDocumento.is_complete"><dt>Ajuste a miles</dt><dd>{{ objDocumento.rounds ? '$' + $formatNumber(objDocumento.difference) : 'No' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Lo que se pagó <span class="panel-formulario__contador">{{ objDocumento.concepts.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.concepts.length" class="panel-formulario__vacio">No tiene detalle.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
<?php
    $grupos = 'objDocumento.concepts';
    $total = 'objDocumento.lines_total';
    $quitar = false;
    require __DIR__.'/_conceptos.php';
?>
                        </table>
                    </div>
                </section>
<?php } ?>
                <template v-if="!isVistaPrevia">
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
                </template>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
