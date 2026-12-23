<?php
/**
 * Liquidación de ingresos internos > Ver: el formulario si se puede cambiar,
 * o la ficha de solo consulta; y el comprobante contable guardado. También es
 * la pantalla de Reflejar documentos. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/liquidacion_ingresos_internos.js.
 *
 * @var array<string, mixed> $data  editable, reflejar y periodo_abierto, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Liquidación';
$campoValor = 'total';
$seccion = $data['reflejar'] ? 'Contabilidad › Reflejar documentos' : 'Tesorería › Recaudo';
$datosPropios = ['Recaudo' => "objDocumento.collection || '—'"];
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
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiarla mientras esté pendiente de recaudo. Al guardar se vuelve a escribir su comprobante contable.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } elseif ($data['reflejar']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">{{ objDocumento.status === 'N' ? 'Está anulada: no se puede reflejar.' : 'Reflejar vuelve a escribir su comprobante contable con lo que está guardado, aunque no requiera causación.' }}</p>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.collection ? ': ya la cobró el recaudo ' + objDocumento.collection : objDocumento.status !== 'S' ? ': está ' + objDocumento.status_label.toLowerCase() : '<?= ($data['periodo_abierto'] ?? true) ? '' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
<?php } ?>
        </div>
<?php if ($data['editable']) {
    require __DIR__.'/_aviso_parametros.php';
} ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos de la liquidación</h2></header>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Tercero</dt><dd><strong>{{ objDocumento.third_party_name || '—' }}</strong><div class="celda-secundaria">CC/NIT {{ objDocumento.third_party }}</div></dd></div>
                        </dl>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                        </dl>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div><dt>Fecha</dt><dd>{{ fechaCorta(objDocumento.date) }}</dd></div>
                            <div><dt>Medio de pago</dt><dd>{{ objDocumento.payment }}</dd></div>
                            <div><dt>Causación contable</dt><dd>{{ objDocumento.accounted ? 'Sí' : 'No' }}</dd></div>
                        </dl>
                    </section>

                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Recaudo</h2>
                            <span class="badge" :class="claseEstado(objDocumento.status, objDocumento.collection)">{{ objDocumento.status_label }}</span>
                        </header>
                        <div class="resumen-modificacion">
                            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': claseEstado(objDocumento.status, objDocumento.collection) === 'badge-success', 'resumen-modificacion__cifra--error': claseEstado(objDocumento.status, objDocumento.collection) === 'badge-danger' }">
                                <span>{{ { 'badge-success': 'Valor recaudado', 'badge-warning': 'Valor por recaudar' }[claseEstado(objDocumento.status, objDocumento.collection)] ?? 'Valor de la liquidación' }}</span>
                                <strong>${{ $formatNumber(objDocumento.total) }}</strong>
                            </div>
                        </div>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                        </dl>
                        <template v-if="objRecaudo">
                            <dl class="datos-rubro datos-rubro--fondo">
                                <div><dt>Recaudo</dt><dd>{{ objRecaudo.number }}</dd></div>
                                <div><dt>Fecha del recaudo</dt><dd>{{ fechaCorta(objRecaudo.date) }}</dd></div>
                                <div class="datos-rubro__completo"><dt>Recaudado en</dt><dd>{{ objRecaudo.account_name || '—' }}<div class="celda-secundaria">{{ objRecaudo.account_number ? 'Número ' + objRecaudo.account_number + ' · ' : '' }}Cuenta contable {{ objRecaudo.account }}</div></dd></div>
                            </dl>
                            <a class="btn btn-primary btn-sm" :href="urlRecaudo">Ver recaudo {{ objRecaudo.number }}</a>
                        </template>
                        <p v-else class="panel-formulario__vacio">{{ objDocumento.status === 'S' ? 'Todavía no se ha recaudado.' : objDocumento.status === 'P' ? 'Está pagada, pero no se encontró su recaudo.' : 'No tiene un recaudo activo.' }}</p>
                    </section>
                </div>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Ingresos <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                    </header>
                    <p v-if="strAvisoEjecucion" class="nota-ayuda">{{ strAvisoEjecucion }}</p>
                    <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">La liquidación no tiene ingresos.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Ingreso</th>
                                    <th>Sección presupuestal</th>
                                    <th>Rubro presupuestal</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objDocumento.lines" :key="index">
                                    <td>{{ linea.income }}<div class="celda-secundaria">{{ linea.income_name }}</div></td>
                                    <td>{{ linea.section || '—' }}<div class="celda-secundaria">{{ linea.section_name }}</div></td>
                                    <td><template v-if="linea.rubro"><span class="text-nowrap">{{ codigoRubro(linea.rubro, linea.section, objDocumento.payment) }}</span><div class="celda-secundaria">{{ linea.rubro_name }}</div></template><span v-else class="celda-secundaria">No afecta el presupuesto</span></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(objDocumento.lines, 'value')) }}</td>
                                </tr>
                            </tfoot>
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
