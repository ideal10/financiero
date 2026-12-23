<?php
/**
 * Liquidación bienes y servicios > Crear, en pasos, con el resumen de lo que
 * falta y el comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/liquidacion_bienes_servicios_crear.js.
 */
headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
require __DIR__.'/_modales.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija el contribuyente, agregue los ingresos que se le cobran y, si aplica, las retenciones. Abajo ve el comprobante contable antes de guardar. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Datos de la liquidación</h2>
                        <span v-if="intConsecutivo" class="panel-formulario__contador" title="El número definitivo se asigna al guardar">Número {{ intConsecutivo }}</span>
                    </header>
                    <p class="panel-formulario__paso"><span>1</span>A quién y por qué se le cobra</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objTercero }" role="button" tabindex="0" @click="abrirModal('terceros')" @keyup.enter="abrirModal('terceros')">
                            <span class="selector-catalogo__etiqueta">Contribuyente<span class="text-danger">*</span></span>
                            <span v-if="objTercero" class="selector-catalogo__valor"><strong>{{ objTercero.document }}</strong>{{ objTercero.name }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar el contribuyente</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
                            <input type="date" id="fecha" v-model="strFecha">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="vigencia">Vigencia</label>
                            <input type="text" id="vigencia" :value="strFecha.split('-')[0]" disabled>
                        </div>
                        <div class="form-control">
                            <span class="form-label">Causación contable</span>
                            <div class="segmentado" role="radiogroup" aria-label="Causación contable">
                                <button v-for="(nombre, codigo) in { 1: 'Sí', 2: 'No' }" :key="codigo" type="button" role="radio" :aria-checked="strCausacion == codigo" :class="{ 'segmentado--activo': strCausacion == codigo }" @click="elegirCausacion(codigo)">{{ nombre }}</button>
                            </div>
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Concepto<span class="text-danger">*</span></label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= \Modules\Tesoreria\BienesServicios\LiquidacionForm::CONCEPT_LENGTH ?>" v-model="strConcepto"></textarea>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Ingresos que se liquidan</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objIngreso }" role="button" tabindex="0" @click="abrirModal('ingresos')" @keyup.enter="abrirModal('ingresos')">
                            <span class="selector-catalogo__etiqueta">Ingreso<span class="text-danger">*</span></span>
                            <span v-if="objIngreso" class="selector-catalogo__valor"><strong>{{ objIngreso.code }}</strong>{{ objIngreso.name }} · {{ objIngreso.taxed ? 'gravado con IVA' : 'no gravado' }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar el ingreso</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="centro">Centro de costo<span class="text-danger">*</span></label>
                            <select id="centro" v-model="strCentroCosto">
                                <option value="">Seleccione</option>
                                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="fuente">Fuente<span v-if="arrFuentes.length" class="text-danger">*</span></label>
                            <select id="fuente" v-model="strFuente" :disabled="!arrFuentes.length">
                                <option value="">{{ !objIngreso ? 'Elija primero el ingreso' : arrFuentes.length ? 'Seleccione' : 'El ingreso no tiene fuentes' }}</option>
                                <option v-for="fuente in arrFuentes" :key="fuente.code" :value="fuente.code">{{ fuente.code }} - {{ fuente.name }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="valor">{{ objIngreso && objIngreso.taxed ? 'Valor con IVA incluido' : 'Valor' }}<span class="text-danger">*</span></label>
                            <input type="text" id="valor" ref="valor" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValor" @input="strValor = enMiles($event)" @keyup.enter="agregarIngreso()">
                        </div>
                    </div>
                    <div class="panel-formulario__pie">
                        <button type="button" class="btn btn-primary" :disabled="isAgregando" @click="agregarIngreso()">Agregar ingreso</button>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Valor sin IVA</dt><dd>${{ $formatNumber(totalNeto) }}</dd></div>
                        <div><dt>IVA</dt><dd>${{ $formatNumber(totalIva) }}</dd></div>
                        <div><dt>Total</dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div><dt>Retenciones</dt><dd>${{ $formatNumber(totalRetenciones) }}</dd></div>
                        <div v-if="arrIngresos.length" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strError && arrIngresos.length" class="nota-ayuda nota-ayuda--alerta">{{ strError }}</p>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando" @click="save()">Guardar liquidación</button>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Ingresos <span class="panel-formulario__contador">{{ arrIngresos.length }}</span></h2>
                </header>
                <p v-for="aviso in arrAvisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta">{{ aviso }}</p>
                <p v-if="!arrIngresos.length" class="panel-formulario__vacio">Agregue los ingresos en el paso 2.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Ingreso</th>
                                <th>Centro de costo</th>
                                <th style="width: 1%">Fuente</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%">IVA</th>
                                <th style="width: 1%">Total</th>
                                <th style="width: 1%"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrIngresos" :key="index">
                                <td>{{ linea.income_code }}<div class="celda-secundaria">{{ linea.income_name }}</div></td>
                                <td>{{ linea.cost_center }}<div class="celda-secundaria">{{ nombreCentro(linea.cost_center) }}</div></td>
                                <td class="text-center text-nowrap">{{ linea.source || '—' }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.net_value) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.vat_value) }}<div v-if="linea.vat_percentage" class="celda-secundaria">{{ linea.vat_percentage }}%</div></td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.total_value) }}</td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + linea.income_name" title="Quitar el ingreso" @click="quitarIngreso(index)">X</button></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(totalNeto) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(totalIva) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Retenciones <span class="panel-formulario__contador">{{ arrRetenciones.length }}</span></h2>
                </header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="retencion">Agregar retención (opcional)</label>
                        <select id="retencion" v-model="strRetencion" :disabled="!arrIngresos.length" @change="agregarRetencion()">
                            <option value="">{{ arrIngresos.length ? 'Seleccione' : 'Agregue primero los ingresos' }}</option>
                            <option v-for="retencion in retencionesLibres" :key="retencion.id" :value="retencion.id">{{ retencion.code }} - {{ retencion.name }}</option>
                        </select>
                    </div>
                </div>
                <p v-if="!arrRetenciones.length" class="panel-formulario__vacio">Sin retenciones.</p>
                <template v-else>
                    <p class="nota-ayuda">El valor se calcula con el porcentaje y se puede cambiar.{{ strCausacion == 2 ? ' Sin causación contable, las retenciones quedan en la liquidación pero no en la contabilidad.' : '' }}</p>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Retención</th>
                                    <th class="text-nowrap" style="width: 1%">Base</th>
                                    <th style="width: 8rem">Porcentaje</th>
                                    <th style="width: 12rem">Valor</th>
                                    <th style="width: 1%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(retencion, index) in arrRetenciones" :key="retencion.id">
                                    <td>{{ retencion.code }}<div class="celda-secundaria">{{ retencion.name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(baseRetencion(retencion)) }}<div class="celda-secundaria">{{ retencion.on_vat ? 'IVA' : 'Valor sin IVA' }}</div></td>
                                    <td><div class="form-control p-0"><input type="text" class="text-right" inputmode="decimal" :aria-label="'Porcentaje de ' + retencion.name" :value="retencion.percentage" @input="cambiarPorcentaje(retencion, $event)"></div></td>
                                    <td><div class="form-control p-0"><input type="text" class="text-right" inputmode="decimal" :aria-label="'Valor de ' + retencion.name" :value="retencion.value" @input="cambiarValor(retencion, $event)"></div></td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + retencion.name" title="Quitar la retención" @click="arrRetenciones.splice(index, 1)">X</button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(totalRetenciones) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </template>
            </section>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Comprobante contable</h2>
                    <span v-if="strCausacion == 1 && arrIngresos.length && !isRevisando" class="badge" :class="isComprobanteListo ? 'badge-success' : 'badge-danger'">{{ isComprobanteListo ? 'Cuadrado' : 'Por revisar' }}</span>
                </header>
                <p v-if="strCausacion == 2" class="panel-formulario__vacio">Sin causación contable no se genera comprobante, y el concepto lo dirá.</p>
                <p v-else-if="!arrIngresos.length" class="panel-formulario__vacio">Aquí verá las cuentas que se van a afectar.</p>
                <p v-else-if="!arrComprobante.length" class="panel-formulario__vacio">{{ isRevisando ? 'Calculando…' : 'No se puede armar el comprobante: el motivo está en el resumen.' }}</p>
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
                                <td>{{ linea.account }}<div class="celda-secundaria">{{ linea.account_name || 'La cuenta no existe en el plan de cuentas' }}</div></td>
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
