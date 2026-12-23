<?php
/**
 * Las retenciones: las de la liquidación, que no se cambian, y las que se
 * agregan al recaudar. Solo se agregan y se quitan en Crear.
 */
$esCrear = $data['tipo_pagina'] === 1;
?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Retenciones <span class="panel-formulario__contador">{{ retencionesFijas.length + arrRetenciones.length }}</span></h2>
                    </header>
<?php if ($esCrear) { ?>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="retencion">Agregar retención (opcional)</label>
                            <select id="retencion" v-model="strRetencion" :disabled="!isLiquidacionLista" @change="agregarRetencion()">
                                <option value="">{{ isLiquidacionLista ? 'Seleccione' : 'Elija primero la liquidación' }}</option>
                                <option v-for="retencion in retencionesLibres" :key="retencion.id" :value="retencion.id">{{ retencion.code }} - {{ retencion.name }}</option>
                            </select>
                        </div>
                    </div>
<?php } ?>
                    <p v-if="!retencionesFijas.length && !arrRetenciones.length" class="panel-formulario__vacio">Sin retenciones.</p>
                    <template v-else>
                        <p v-if="arrRetenciones.length" class="nota-ayuda">El valor se calcula con el porcentaje y se puede cambiar.</p>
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
                                    <tr v-for="(retencion, index) in retencionesFijas" :key="'fija-' + index">
                                        <td>{{ retencion.code }}<div class="celda-secundaria">{{ retencion.name }}</div></td>
                                        <td class="text-center text-nowrap">{{ retencion.type === 'L' || retencion.type === 'RL' ? 'De la liquidación' : 'Agregada' }}</td>
                                        <td class="text-right">{{ retencion.percentage }}%</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                                        <td></td>
                                    </tr>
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
                                        <td class="text-right text-nowrap">${{ $formatNumber(objValores.retenciones) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </template>
                </section>
