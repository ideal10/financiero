<?php
/**
 * Los rubros que afecta la liquidación, con el valor que lleva cada uno. Los
 * calcula el servidor (LiquidacionCatalog::budget()); los escribe en el
 * presupuesto el recibo de caja, no la liquidación.
 */
?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Presupuesto <span class="panel-formulario__contador">{{ presupuesto.length }}</span></h2>
                    </header>
                    <p v-if="strAvisoEjecucion" class="nota-ayuda">{{ strAvisoEjecucion }}</p>
                    <p v-if="!presupuesto.length" class="panel-formulario__vacio">{{ textoSinPresupuesto }}</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Rubro presupuestal</th>
                                    <th>Fuente</th>
                                    <th>Ingreso</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in presupuesto" :key="index">
                                    <td><span class="text-nowrap">{{ linea.rubro }}</span><div class="celda-secundaria">{{ linea.rubro_name }}</div></td>
                                    <td>{{ linea.source }}<div class="celda-secundaria">{{ linea.source_name }}</div></td>
                                    <td>{{ linea.income }}<div class="celda-secundaria">{{ linea.income_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(presupuesto, 'value')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
