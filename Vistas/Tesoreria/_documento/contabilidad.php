<?php
/**
 * La discriminación contable de Ver: las líneas del comprobante del documento
 * (objDocumento.accounting_entries).
 */
?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Discriminación contable <span class="panel-formulario__contador">{{ objDocumento.accounting_entries.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.accounting_entries.length" class="panel-formulario__vacio">No tiene comprobante contable.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Cuenta</th>
                                    <th>Detalle</th>
                                    <th style="width: 1%">Débito</th>
                                    <th style="width: 1%">Crédito</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objDocumento.accounting_entries" :key="index">
                                    <td>{{ linea.account }}<div class="celda-secundaria">{{ linea.name }}</div></td>
                                    <td>{{ linea.detail }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.debit) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.credit) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Totales:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.debit_total) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.credit_total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
