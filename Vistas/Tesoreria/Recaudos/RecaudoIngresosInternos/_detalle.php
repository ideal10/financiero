<?php
/**
 * Los ingresos de la liquidación y los rubros que afecta el recaudo en la
 * ejecución de ingresos: los guardados o, si hay cambios, los que quedarían
 * (arrRubros).
 */
?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Ingresos que se recaudan <span class="panel-formulario__contador">{{ objLiquidacion?.lines.length ?? 0 }}</span></h2>
                    </header>
                    <p v-if="!objLiquidacion?.lines.length" class="panel-formulario__vacio">{{ objLiquidacion ? (isRevisando ? 'Cargando…' : 'La liquidación no tiene ingresos.') : 'Elija la liquidación en el paso 1.' }}</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Ingreso</th>
                                    <th>Sección presupuestal</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objLiquidacion.lines" :key="index">
                                    <td>{{ linea.income }}<div class="celda-secundaria">{{ linea.income_name }}</div></td>
                                    <td>{{ linea.section_name ? linea.section : '—' }}<div class="celda-secundaria">{{ linea.section_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(objLiquidacion.lines, 'value')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Ejecución presupuestal de ingresos <span class="panel-formulario__contador">{{ arrRubros.length }}</span></h2>
                    </header>
                    <p v-if="objLiquidacion" class="nota-ayuda">{{ strAvisoEjecucion }}</p>
                    <p v-else class="panel-formulario__vacio">Aquí verá los rubros en que se recauda.</p>
                    <div v-if="arrRubros.length" class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Rubro presupuestal</th>
                                    <th>Fuente</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(fila, index) in arrRubros" :key="index">
                                    <td><span class="text-nowrap">{{ fila.rubro }}</span><div class="celda-secundaria">{{ fila.rubro_name }}</div></td>
                                    <td>{{ fila.source || '—' }}<div class="celda-secundaria">{{ fila.source_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fila.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(arrRubros, 'value')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
