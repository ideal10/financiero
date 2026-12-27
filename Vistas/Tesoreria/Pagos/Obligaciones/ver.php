<?php
/**
 * Obligaciones > Ver: el formulario si se puede cambiar, o la ficha de solo
 * consulta, con su comprobante. Datos y métodos:
 * assets/js/Tesoreria/Pagos/obligaciones.js.
 *
 * @var array<string, mixed> $data  editable, motivo_consulta y retenciones, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Obligación';
$campoValor = 'total';
$seccion = 'Tesorería › Pago';
$datosPropios = [
    'RP' => 'objDocumento.rp',
    'Tercero' => "objDocumento.third_party_name || objDocumento.third_party",
    'Neto a pagar' => "'$' + \$formatNumber(objDocumento.net)",
];
$textoGuardar = 'Guardar cambios';
$conGuardado = true;
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php
require dirname(__DIR__, 2).'/_documento/identidad.php';
if ($data['editable']) {
    require __DIR__.'/_modales.php';
}
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">{{ strAyuda }}</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta<?= $data['motivo_consulta'] === '' ? '' : ': '.htmlspecialchars($data['motivo_consulta'], ENT_QUOTES, 'UTF-8') ?>.</p>
<?php } ?>
        </div>
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos de la obligación</h2></header>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                            <div v-if="objRp" class="datos-rubro__completo"><dt>RP {{ objDocumento.rp }}</dt><dd>{{ objRp.description }}</dd></div>
                            <div v-if="objRp"><dt>CDP</dt><dd>{{ objRp.cdp }}</dd></div>
                            <div v-if="objRp && objRp.contract"><dt>Contrato</dt><dd>{{ objRp.contract }}</dd></div>
                            <div><dt>Medio de pago</dt><dd>{{ objDocumento.medium === 'SSF' ? 'Sin situación de fondos' : 'Con situación de fondos' }}</dd></div>
                            <div v-if="objDocumento.is_advance || objDocumento.is_commission"><dt>Clase</dt><dd>{{ [objDocumento.is_advance ? 'Anticipo' : '', objDocumento.is_commission ? 'Comisión' : ''].filter((clase) => clase).join(' y ') }}</dd></div>
                            <div v-if="objDocumento.created_by"><dt>Hecha por</dt><dd>{{ objDocumento.created_by }}</dd></div>
                        </dl>
                    </section>
                    <section class="panel-formulario rp-basico__resumen">
                        <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div><dt>Valor de la obligación</dt><dd>${{ $formatNumber(objDocumento.total) }}</dd></div>
                            <div><dt>IVA incluido</dt><dd>${{ $formatNumber(objDocumento.vat) }}</dd></div>
                            <div><dt>Base de retenciones</dt><dd>${{ $formatNumber(objDocumento.base) }}</dd></div>
                            <div><dt>Retenciones</dt><dd>${{ $formatNumber(objDocumento.withheld) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Neto a pagar</dt><dd>${{ $formatNumber(objDocumento.net) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                            <div v-for="documento in objDocumento.documents" class="datos-rubro__completo" :key="documento.name + documento.number"><dt>{{ documento.name }}</dt><dd>{{ documento.number }} · {{ fechaCorta(documento.date) }}<template v-if="documento.value !== null"> · ${{ $formatNumber(documento.value) }}</template></dd></div>
                            <div v-if="objDocumento.status === 'A'" class="datos-rubro__completo"><dt>Falta por pagar</dt><dd>${{ $formatNumber(objDocumento.balance) }}</dd></div>
                        </dl>
                    </section>
                </div>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Rubros <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">No tiene rubros.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Rubro</th>
                                    <th>Dependencia</th>
                                    <th>Cuentas contables</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(rubro, index) in objDocumento.lines" :key="index">
                                    <td>{{ rubro.rubro }}<div class="celda-secundaria">{{ rubro.rubro_name || rubro.account_name }}</div></td>
                                    <td>{{ conNombre(rubro.section, rubro.section_name) }}<div class="celda-secundaria">{{ rubro.validity_name }}</div></td>
                                    <td><template v-if="rubro.debit">Débito {{ rubro.debit }}<div class="celda-secundaria">Crédito {{ rubro.credit }}</div></template><template v-else>—</template></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(rubro.value) }}</td>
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
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Retenciones <span class="panel-formulario__contador">{{ objDocumento.withholdings.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.withholdings.length" class="panel-formulario__vacio">No tiene retenciones.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Retención</th>
                                    <th style="width: 1%">%</th>
                                    <th style="width: 1%">Base</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="retencion in objDocumento.withholdings" :key="retencion.id">
                                    <td>{{ conNombre(retencion.code, retencion.name) }}</td>
                                    <td class="text-center">{{ retencion.percentage }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(retencion.base) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(objDocumento.withholdings, 'value')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
                <section v-if="objDocumento.amortizations.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Obligaciones que amortiza</h2></header>
                    <dl class="datos-rubro">
                        <div v-for="pago in objDocumento.amortizations" :key="pago.order"><dt>Obligación {{ pago.order }}</dt><dd>${{ $formatNumber(pago.value) }}</dd></div>
                    </dl>
                </section>
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
            </div>
        </div>
<?php } ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
