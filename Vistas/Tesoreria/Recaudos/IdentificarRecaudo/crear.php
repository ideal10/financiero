<?php
/**
 * Identificar recaudo por clasificar > Crear, en pasos y con el resumen de lo
 * que falta. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/identificar_recaudo.js.
 */
headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
require __DIR__.'/_modales.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija el recaudo por clasificar que ya se sabe de qué es. Los ingresos, el banco y el contribuyente son los del recaudo. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del ingreso</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Recaudo por clasificar</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objRecaudo }" role="button" tabindex="0" @click="abrirModal()" @keyup.enter="abrirModal()">
                            <span class="selector-catalogo__etiqueta">Recaudo que se identifica<span class="text-danger">*</span></span>
                            <span v-if="objRecaudo" class="selector-catalogo__valor"><strong>{{ objRecaudo.number }}</strong>{{ objRecaudo.concept }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar el recaudo</span>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Identificación</p>
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="strFecha" :minima="objRecaudo?.date" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                        <p v-if="isFechaAnterior" class="nota-ayuda nota-ayuda--alerta campo-ancho" role="alert">La fecha no puede ser anterior a la del recaudo ({{ fechaCorta(objRecaudo.date) }}).</p>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Concepto<span class="text-danger">*</span></label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="200" v-model="strConcepto"></textarea>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado">
                        <h2>Resumen</h2>
                        <a v-if="objRecaudo" class="btn btn-primary btn-sm" :href="urlRecaudo + objRecaudo.number" target="_blank" rel="noopener">Ver recaudo</a>
                    </header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Contribuyente</dt><dd>{{ objRecaudo ? conNombre(objRecaudo.third_party, objRecaudo.third_party_name) : '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Cuenta bancaria</dt><dd>{{ objRecaudo ? conNombre(objRecaudo.bank_account_number, objRecaudo.bank_holder_name) : '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Centro de costo</dt><dd>{{ objRecaudo ? conNombre(objRecaudo.cost_center, objRecaudo.cost_center_name) : '—' }}</dd></div>
                        <div><dt>Fecha del recaudo</dt><dd>{{ objRecaudo ? fechaCorta(objRecaudo.date) : '—' }}</dd></div>
                        <div><dt>Valor</dt><dd>${{ $formatNumber(objRecaudo ? objRecaudo.total : 0) }}</dd></div>
                        <div v-if="objRecaudo" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Guardar ingreso</button>
                </section>
            </div>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Ingresos identificados <span class="panel-formulario__contador">{{ objRecaudo ? objRecaudo.lines.length : 0 }}</span></h2>
                </header>
                <p v-if="!objRecaudo || !objRecaudo.lines.length" class="panel-formulario__vacio">{{ objRecaudo ? 'El recaudo no tiene ingresos.' : 'Elija el recaudo en el paso 1.' }}</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th style="width: 1%">Código</th>
                                <th>Ingreso</th>
                                <th style="width: 1%">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in objRecaudo.lines" :key="index">
                                <td class="text-center">{{ linea.code }}</td>
                                <td>{{ linea.name }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="2" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(objRecaudo.total) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Asiento contable que quedará</h2>
                    <span v-if="arrComprobante.length && !isRevisando" class="badge" :class="isCuadrado ? 'badge-success' : 'badge-danger'">{{ isCuadrado ? 'Cuadrado' : 'Descuadrado' }}</span>
                </header>
                <p v-if="!arrComprobante.length" class="panel-formulario__vacio">{{ textoSinComprobante }}</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Cuenta</th>
                                <th class="text-nowrap" style="width: 1%">Centro de costo</th>
                                <th>Detalle</th>
                                <th style="width: 1%">Débito</th>
                                <th style="width: 1%">Crédito</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrComprobante" :key="index">
                                <td>{{ linea.account }}<div class="celda-secundaria">{{ linea.name || 'La cuenta no existe en el plan de cuentas' }}</div></td>
                                <td class="text-center">{{ linea.cost_center }}</td>
                                <td>{{ linea.detail }}</td>
                                <td class="text-right text-nowrap">{{ linea.debit ? '$' + $formatNumber(linea.debit) : '' }}</td>
                                <td class="text-right text-nowrap">{{ linea.credit ? '$' + $formatNumber(linea.credit) : '' }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(suma(arrComprobante, 'debit')) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(suma(arrComprobante, 'credit')) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>
    </div>
<?php footerAdmin($data); ?>
