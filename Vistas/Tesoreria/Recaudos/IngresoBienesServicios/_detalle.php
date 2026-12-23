<?php
/**
 * Los ingresos que cobra el recaudo (arrIngresos), con su IVA, y el rubro
 * presupuestal de cada uno (arrRubros).
 */
?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Ingresos que se recaudan <span class="panel-formulario__contador">{{ arrIngresos.length }}</span></h2>
                    </header>
                    <p v-if="!arrIngresos.length" class="panel-formulario__vacio">{{ objLiquidacion ? (isRevisando ? 'Cargando…' : 'La liquidación no tiene ingresos.') : objDocumento ? 'Este recaudo se guardó sin ingresos.' : 'Elija la liquidación en el paso 1.' }}</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Ingreso</th>
                                    <th class="text-nowrap" style="width: 1%">Centro de costo</th>
                                    <th style="width: 1%">Fuente</th>
                                    <th class="text-nowrap" style="width: 1%">Valor sin IVA</th>
                                    <th style="width: 1%">IVA</th>
                                    <th style="width: 1%">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in arrIngresos" :key="index">
                                    <td>{{ linea.income_code }}<div class="celda-secundaria">{{ linea.income_name }}</div></td>
                                    <td class="text-center">{{ linea.cost_center }}</td>
                                    <td class="text-center text-nowrap">{{ linea.source || '—' }}</td>
                                    <td class="text-right text-nowrap">{{ linea.value === null ? '—' : '$' + $formatNumber(linea.value) }}</td>
                                    <td class="text-right text-nowrap">{{ linea.vat === null ? '—' : '$' + $formatNumber(linea.vat) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.total) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="5" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(arrIngresos, 'total')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Rubro presupuestal de los ingresos <span class="panel-formulario__contador">{{ arrRubros.length }}</span></h2>
                    </header>
                    <p v-if="!arrRubros.length" class="panel-formulario__vacio">Aquí verá el rubro de cada ingreso.</p>
                    <template v-else>
                        <p class="nota-ayuda" :class="{ 'nota-ayuda--alerta': objNotaPresupuesto.isAlerta }">{{ objNotaPresupuesto.texto }}</p>
                        <div class="overflow-auto">
                            <table class="table fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Rubro presupuestal</th>
                                        <th>Fuente</th>
                                        <th class="text-nowrap" style="width: 1%">Valor sin IVA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(fila, index) in arrRubros" :key="index">
                                        <td><span class="text-nowrap">{{ fila.rubro || 'Sin rubro: el ingreso no tiene cuenta presupuestal y no se verá en la ejecución' }}</span><div class="celda-secundaria">{{ fila.rubro_name || conNombre(fila.income, fila.income_name) }}</div></td>
                                        <td>{{ fila.source || '—' }}<div class="celda-secundaria">{{ fila.source_name }}</div></td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(fila.value) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </section>
