<?php
/**
 * Egresos > Ver: la ficha con su comprobante; mientras esté activo, la fecha y
 * el concepto se pueden cambiar, y el egreso anular o reversar. Datos y
 * métodos: assets/js/Tesoreria/Pagos/egresos.js.
 *
 * @var array<string, mixed> $data  editable, reversable y motivo_consulta, entre otros
 */
use Modules\Tesoreria\Egreso\NuevoEgreso;

headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Egreso';
$campoValor = 'gross';
$seccion = 'Tesorería › Pago';
$datosPropios = [
    'Obligación' => "objDocumento.order + (objDocumento.is_partial ? ' (pago parcial)' : '')",
    'Beneficiario' => 'objDocumento.third_party_name || objDocumento.third_party',
    'Forma de pago' => "[objDocumento.payment_label, objDocumento.document].filter((parte) => parte).join(' ')",
    'Neto pagado' => "'$' + \$formatNumber(objDocumento.value)",
];
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php require dirname(__DIR__, 2).'/_documento/identidad.php'; ?>
<?php if ($data['reversable']) { ?>
    <div v-if="strDeshacer" class="modal" style="display: flex;" @keydown.esc="strDeshacer = ''">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ isReversion ? 'Reversar' : 'Anular' }} el egreso {{ objDocumento.number }}</h5>
                    <button type="button" aria-label="Cerrar" @click="strDeshacer = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <p class="nota-ayuda">{{ isReversion ? 'El egreso queda reversado y se hace un comprobante contrario con la fecha que escoja.' : 'El egreso y su comprobante contable quedan anulados, con su misma fecha.' }} Los ${{ $formatNumber(objDocumento.gross) }} vuelven al saldo por pagar de la obligación {{ objDocumento.order }}.</p>
                    <div class="panel-formulario__rejilla">
                        <template v-if="isReversion">
                            <elegir-fecha v-model="strFechaReversion" campo="fechaReversion" etiqueta="Fecha de la reversión" :minima="objDocumento.date"></elegir-fecha>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="motivo">Motivo de la reversión<span class="text-danger">*</span></label>
                                <textarea id="motivo" class="formulario-textarea" rows="3" maxlength="<?= NuevoEgreso::CONCEPT_LENGTH ?>" placeholder="Más de 12 letras" v-model="strMotivo"></textarea>
                            </div>
                        </template>
                        <div v-if="objDocumento.payment_type === 'cheque'" class="form-control campo-ancho">
                            <span class="form-label">¿Qué pasa con el cheque {{ objDocumento.document }}?</span>
                            <div class="segmentado" role="radiogroup" aria-label="Qué pasa con el cheque">
                                <button v-for="[valor, nombre] in [[false, 'Queda anulado'], [true, 'No se entregó: se puede volver a usar']]" :key="nombre" type="button" role="radio" :aria-checked="isChequeLibre === valor" :class="{ 'segmentado--activo': isChequeLibre === valor }" @click="isChequeLibre = valor">{{ nombre }}</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-white me-1" @click="strDeshacer = ''">Cancelar</button>
                    <button type="button" class="btn btn-danger" :disabled="isLoading" @click="deshacer()">{{ isReversion ? 'Reversar egreso' : 'Anular egreso' }}</button>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar la fecha, en el mismo año, y el concepto. Para cambiar el valor o la forma de pago, anúlelo y haga otro.</p>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta<?= $data['motivo_consulta'] === '' ? '' : ': '.htmlspecialchars($data['motivo_consulta'], ENT_QUOTES, 'UTF-8') ?>.</p>
<?php }
if ($data['reversable']) { ?>
            <button type="button" class="btn btn-sm btn-danger text-nowrap me-1" title="Deshacerlo con otra fecha, sin tocar el comprobante original" @click="abrirDeshacer('reversar')">Reversar</button>
<?php }
if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos del egreso</h2></header>
<?php if ($data['editable']) { ?>
                        <div class="panel-formulario__rejilla">
                            <elegir-fecha v-model="strFecha" :minima="strFechaMinima" :maxima="objDocumento.date.slice(0, 4) + '-12-31'"></elegir-fecha>
                            <div class="form-control campo-ancho">
                                <label class="form-label d-flex" for="concepto"><span>Concepto<span class="text-danger">*</span></span>
                                    <span class="formulario-contador">{{ strConcepto.length }} / <?= NuevoEgreso::CONCEPT_LENGTH ?></span>
                                </label>
                                <textarea id="concepto" class="formulario-textarea" rows="3" maxlength="<?= NuevoEgreso::CONCEPT_LENGTH ?>" v-model="strConcepto"></textarea>
                            </div>
                        </div>
<?php } ?>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Beneficiario</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
<?php if (! $data['editable']) { ?>
                            <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
<?php } ?>
                            <div v-if="objDocumento.bank.account" class="datos-rubro__completo"><dt>Sale de</dt><dd>{{ [objDocumento.bank.number, objDocumento.bank.name].filter((parte) => parte).join(' · ') }}<div class="celda-secundaria">{{ objDocumento.bank.account }}</div></dd></div>
                            <div v-if="objDocumento.medium" class="datos-rubro__completo"><dt>Medio de pago</dt><dd>{{ objDocumento.medium }}</dd></div>
                            <div><dt>RP</dt><dd>{{ objDocumento.rp || '—' }}</dd></div>
                            <template v-if="objDocumento.reversal">
                                <div><dt>Reversado el</dt><dd>{{ fechaCorta(objDocumento.reversal.date) }}</dd></div>
                                <div class="datos-rubro__completo"><dt>Motivo de la reversión</dt><dd>{{ objDocumento.reversal.concept }}</dd></div>
                            </template>
                        </dl>
                    </section>
                    <section class="panel-formulario rp-basico__resumen">
                        <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div><dt>Valor que paga</dt><dd>${{ $formatNumber(objDocumento.gross) }}</dd></div>
                            <div><dt>Retenciones</dt><dd>${{ $formatNumber(objDocumento.withheld) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Neto pagado</dt><dd>${{ $formatNumber(objDocumento.value) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                            <div><dt>Obligación {{ objDocumento.order }}</dt><dd>${{ $formatNumber(objDocumento.order_value) }}</dd></div>
                            <div><dt>Le falta por pagar</dt><dd>${{ $formatNumber(objDocumento.order_balance) }}</dd></div>
                        </dl>
                    </section>
                </div>
                <section v-if="objDocumento.is_partial || objDocumento.order_payments.length > 1" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Pagos vigentes de la obligación {{ objDocumento.order }} <span class="panel-formulario__contador">{{ objDocumento.order_payments.length }}</span></h2></header>
                    <p v-if="!objDocumento.order_payments.length" class="panel-formulario__vacio">Hoy no tiene pagos vigentes.</p>
                    <div v-else class="overflow-auto">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Egreso</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th style="width: 1%">Valor</th>
                                    <th style="width: 1%">Neto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="pago in objDocumento.order_payments" :key="pago.number" class="cursor-pointer" title="Doble clic para abrir el egreso" @dblclick="irA(pago.number)">
                                    <td>{{ pago.number }}{{ pago.number === objDocumento.number ? ' (este)' : '' }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(pago.date) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(pago.gross) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(pago.net) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(objDocumento.order_payments, 'gross')) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(objDocumento.order_payments, 'net')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Rubros que paga <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2></header>
                    <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">No tiene rubros.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Rubro</th>
                                    <th>Fuente</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(rubro, index) in objDocumento.lines" :key="index">
                                    <td>
                                        <span class="text-nowrap">{{ rubro.code }}</span>
                                        <div v-if="rubro.project" class="celda-secundaria">{{ rubro.project }}</div>
                                        <div class="celda-secundaria">{{ rubro.project ? conNombre(rubro.account, rubro.name) : rubro.name }}</div>
                                    </td>
                                    <td>{{ rubro.source }}<div class="celda-secundaria">{{ rubro.source_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(rubro.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(objDocumento.lines, 'value')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
                <section v-if="objDocumento.withholdings.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Retenciones <span class="panel-formulario__contador">{{ objDocumento.withholdings.length }}</span></h2></header>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Retención</th>
                                    <th style="width: 1%">%</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(retencion, index) in objDocumento.withholdings" :key="index">
                                    <td>{{ conNombre(retencion.code, retencion.name) }}</td>
                                    <td class="text-center">{{ retencion.percentage }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(objDocumento.withholdings, 'value')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
                <section v-if="objDocumento.budget_withholdings.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Ingresos presupuestales de las retenciones <span class="panel-formulario__contador">{{ objDocumento.budget_withholdings.length }}</span></h2></header>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Rubro</th>
                                    <th>Fuente</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(ingreso, index) in objDocumento.budget_withholdings" :key="index">
                                    <td><span class="text-nowrap">{{ ingreso.code }}</span><div class="celda-secundaria">{{ ingreso.name }}</div></td>
                                    <td>{{ ingreso.source }}<div class="celda-secundaria">{{ ingreso.source_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(ingreso.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
