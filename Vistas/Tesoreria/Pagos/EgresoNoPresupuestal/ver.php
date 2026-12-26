<?php
/**
 * Egreso no presupuestal > Ver: el formulario si se puede cambiar, o la ficha de
 * solo consulta, y el comprobante guardado. Datos y métodos:
 * assets/js/Tesoreria/Pagos/egreso_no_presupuestal.js.
 *
 * @var array<string, mixed> $data  editable y periodo_abierto, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Egreso';
$campoValor = 'value';
$seccion = 'Tesorería › Pagos';
$datosPropios = [
    'Tercero' => 'objDocumento.third_party_name || objDocumento.third_party',
    'Neto pagado' => "'$' + \$formatNumber(objDocumento.net)",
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
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar todo menos el número. Al guardar se vuelven a escribir su afectación presupuestal y su comprobante contable.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status !== 'S' ? ': está anulado' : '<?= $data['periodo_abierto'] ? '' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-if="objDocumento.lines_total !== objDocumento.value" class="nota-ayuda nota-ayuda--alerta">El egreso es por ${{ $formatNumber(objDocumento.value) }}, pero su detalle suma ${{ $formatNumber(objDocumento.lines_total) }}: la pantalla anterior no guardaba dos veces el mismo concepto. El comprobante contable sí está completo.<?= $data['editable'] ? ' Si lo va a cambiar, agregue primero lo que falta.' : '' ?></p>
                <p v-if="objDocumento.budget_pending" class="nota-ayuda nota-ayuda--alerta">Practicó retenciones propias y no afectó el presupuesto de ingresos: antes esta pantalla no lo hacía.<?= $data['editable'] ? ' Guárdelo otra vez para que lo afecte.' : '' ?></p>
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del egreso</h2></header>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                        <div><dt>Forma de pago</dt><dd>{{ objDocumento.payment_label }} {{ objDocumento.document }}</dd></div>
                        <div><dt>De dónde salió</dt><dd>{{ [objDocumento.payer, objDocumento.account_number].filter((parte) => parte).join(' · ') || '—' }}</dd></div>
                        <div><dt>Cuenta contable</dt><dd>{{ objDocumento.account || '—' }}</dd></div>
                        <div v-if="objDocumento.resolution"><dt>Resolución</dt><dd>{{ objDocumento.resolution }}</dd></div>
                        <div v-if="objDocumento.resolution_date"><dt>Fecha de la resolución</dt><dd>{{ fechaCorta(objDocumento.resolution_date) }}</dd></div>
                        <div v-if="objDocumento.file"><dt>Archivo</dt><dd><a v-if="strUrlArchivo" :href="strUrlArchivo" target="_blank" rel="noopener">{{ objDocumento.file }}</a><span v-else>{{ objDocumento.file }} (no se encuentra)</span></dd></div>
                        <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Lo que se paga <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">No tiene detalle.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Tipo</th>
                                    <th>Concepto</th>
                                    <th>Centro de costo</th>
                                    <th style="width: 1%">Cuenta</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objDocumento.lines" :key="index">
                                    <td>{{ nombreTipo(linea.kind) }}</td>
                                    <td>{{ conNombre(linea.code, linea.name) }}</td>
                                    <td>{{ conNombre(linea.cost_center, linea.cost_center_name) }}</td>
                                    <td>{{ linea.account }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="4" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.lines_total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
                <section v-if="objDocumento.withholdings.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Retenciones que se practicaron <span class="panel-formulario__contador">{{ objDocumento.withholdings.length }}</span></h2>
                    </header>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Retención</th>
                                    <th style="width: 1%">Presupuesto</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(retencion, index) in objDocumento.withholdings" :key="index">
                                    <td>{{ conNombre(retencion.code, retencion.name) }}</td>
                                    <td class="text-center text-nowrap">{{ textoAfecta(retencion) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.withheld) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
<?php
    require __DIR__.'/_presupuesto.php';
} ?>
                <template v-if="!isVistaPrevia">
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
                </template>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
