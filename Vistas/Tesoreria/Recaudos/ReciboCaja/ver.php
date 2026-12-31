<?php
/**
 * Recibo de caja > Ver: lo que se recaudó, en qué rubros y cuentas, y la nota
 * para revelaciones. Aquí se cambian el contribuyente, el concepto, la fecha y la
 * nota, y se anula. Datos y métodos: assets/js/Tesoreria/Recaudos/recibo_caja.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\ReciboCaja\ConceptoRecibo;
use Modules\Tesoreria\ReciboCaja\ReciboCajaNota;

headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Recibo';
$campoValor = 'value';
$datosPropios = ['Vigencia' => 'objDocumento.fiscal_year', 'Recaudo' => "objDocumento.type_label || '—'"];
$seccion = 'Tesorería › Recaudo';
require dirname(__DIR__, 2).'/_documento/identidad.php';
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ objDocumento.refusal || 'De un recibo se puede cambiar <?= $data['puede_editar'] ? 'el contribuyente, el concepto, la fecha y la nota' : 'solo la nota' ?>: si tiene otro error, anúlelo y haga otro. Al anularlo, la liquidación queda otra vez pendiente de recaudo.' }}</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos del recibo</h2></header>
                        <div class="datos-rubro--fondo">
                            <dl class="datos-rubro">
                                <div><dt>{{ objDocumento.is_agreement ? 'Acuerdo de pago' : 'Liquidación' }}</dt><dd><a v-if="urlLiquidacion" :href="urlLiquidacion" target="_blank" rel="noopener" title="Abrir la liquidación en otra pestaña">{{ objDocumento.settlement }}</a><template v-else>{{ objDocumento.settlement }}</template></dd></div>
                                <div v-if="textoCuota"><dt>Cuota</dt><dd>{{ textoCuota }}</dd></div>
                                <div><dt>Elaborado por</dt><dd>{{ objDocumento.created_by || '—' }}</dd></div>
                                <template v-if="!isDatosEditables">
                                    <div class="datos-rubro__completo"><dt>Contribuyente</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
                                    <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                                </template>
                                <div v-if="objDocumento.settled_third_party" class="datos-rubro__completo"><dt>Contribuyente de la liquidación</dt><dd>{{ objDocumento.settled_third_party }}</dd></div>
                                <div class="datos-rubro__completo"><dt>Recaudado en</dt><dd>{{ textoRecaudadoEn }}</dd></div>
                                <div v-for="cuenta in objDocumento.bank_accounts" :key="cuenta.account" class="datos-rubro__completo"><dt>{{ [cuenta.label, cuenta.bank, 'cuenta contable ' + cuenta.account].filter((parte) => parte).join(' · ') }}</dt><dd>${{ $formatNumber(cuenta.value) }}</dd></div>
                                <div v-if="strLetras" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                            </dl>
                        </div>
<?php if ($data['puede_editar']) { ?>
                        <template v-if="isDatosEditables">
                            <div class="panel-formulario__rejilla">
                                <selector-tercero class="selector-catalogo--ancho" etiqueta="Contribuyente" requerido :documento="objContribuyente.document" :nombre="objContribuyente.name" :url="urlTerceros" @elegir="objContribuyente = $event"></selector-tercero>
                                <div class="form-control campo-ancho">
                                    <label class="form-label" for="concepto">Concepto<span class="text-danger">*</span></label>
                                    <textarea id="concepto" class="formulario-textarea" rows="3" maxlength="<?= ConceptoRecibo::LENGTH ?>" v-model="strConcepto"></textarea>
                                </div>
                                <p class="nota-ayuda campo-ancho">También cambian en el comprobante contable. La liquidación no cambia.</p>
                            </div>
                            <div class="panel-formulario__pie">
                                <span></span>
                                <button type="button" class="btn btn-primary" :disabled="isLoading || !isDatosCambiados || strConcepto.trim() === ''" @click="guardarDatos()">Guardar contribuyente y concepto</button>
                            </div>
                        </template>
                        <template v-if="objFecha.refusal === ''">
                            <div class="panel-formulario__rejilla">
                                <elegir-fecha v-model="strFecha" etiqueta="Fecha del recibo" :minima="objFecha.min" :maxima="objFecha.max"></elegir-fecha>
                                <p v-if="strErrorFecha" class="nota-ayuda nota-ayuda--alerta campo-ancho" role="alert">{{ strErrorFecha }}</p>
                                <p v-else class="nota-ayuda campo-ancho">No puede ser anterior a la liquidación ni de otro año. También cambia la del comprobante contable.</p>
<?php $reciboAviso = 'recibo anterior';
require __DIR__.'/_aviso_fecha.php'; ?>
                            </div>
                            <div class="panel-formulario__pie">
                                <span></span>
                                <button type="button" class="btn btn-primary" :disabled="isLoading || !isFechaCambiada || strErrorFecha !== '' || (objAviso !== null && !isAvisoAceptado)" @click="guardarFecha()">Guardar fecha</button>
                            </div>
                        </template>
<?php } ?>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Nota para revelaciones</h2>
                        </header>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="nota">Nota</label>
                                <textarea id="nota" class="formulario-textarea" rows="5" maxlength="<?= ReciboCajaNota::LENGTH ?>" placeholder="Sin nota" v-model="strNota"></textarea>
                            </div>
                        </div>
                        <div class="panel-formulario__pie">
                            <span class="celda-secundaria">{{ strNota.length }} de <?= ReciboCajaNota::LENGTH ?> caracteres</span>
                            <button type="button" class="btn btn-primary" :disabled="isLoading || !isNotaCambiada" @click="guardarNota()">Guardar nota</button>
                        </div>
                    </section>
                </div>

                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Ejecución presupuestal de ingresos <span class="panel-formulario__contador">{{ objDocumento.budget.length }}</span></h2>
                        </header>
                        <p v-if="!objDocumento.budget.length" class="panel-formulario__vacio">Este recibo no afecta el presupuesto.</p>
                        <div v-else class="overflow-auto">
                            <table class="table fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Rubro presupuestal</th>
                                        <th>Fuente</th>
                                        <th>Sección presupuestal</th>
                                        <th style="width: 1%">Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(linea, index) in objDocumento.budget" :key="index">
                                        <td><span class="text-nowrap">{{ linea.rubro }}</span><div class="celda-secundaria">{{ linea.name }}</div></td>
                                        <td>{{ linea.source || '—' }}<div class="celda-secundaria">{{ linea.source_name }}</div></td>
                                        <td>{{ linea.section || '—' }}<div class="celda-secundaria">{{ linea.section_name }}</div></td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td colspan="3" class="text-right">Total:</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.budget_total) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>

                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Ingresos recaudados <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                        </header>
                        <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">No se encontraron los ingresos de este recibo.</p>
                        <div v-else class="overflow-auto">
                            <table class="table fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Ingreso</th>
                                        <th style="width: 1%">Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(linea, index) in objDocumento.lines" :key="index">
                                        <td><a v-if="linea.code" :href="urlIngreso(linea.code)" target="_blank" rel="noopener" title="Abrir la parametrización del ingreso en otra pestaña">{{ linea.code }}</a><template v-else>—</template><div class="celda-secundaria">{{ linea.name }}</div></td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td class="text-right">Total:</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.total) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>
                </div>
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
