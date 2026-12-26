<?php
/**
 * Lo recaudado: por ingreso (`arrIngresos`) y recibo por recibo (`objDia`). Lo
 * usan Crear y Ver.
 */
$encabezadoRecibos = <<<'HTML'
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Recibo</th>
                                    <th style="width: 1%">Liquidación</th>
                                    <th>Tipo</th>
                                    <th>Concepto</th>
                                    <th style="width: 1%">Entró en</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
HTML;
$filaRecibo = <<<'HTML'
                                    <td class="text-center">{{ recibo.number }}</td>
                                    <td class="text-center">{{ recibo.settlement }}</td>
                                    <td>{{ recibo.type }}</td>
                                    <td>{{ recibo.concept || '—' }}<div v-if="!recibo.is_counted" class="celda-secundaria">No suma: se pagó con los abonos del acuerdo, que se cuentan el día de cada uno.</div></td>
                                    <td class="text-center">{{ recibo.medium }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(recibo.value) }}</td>
HTML;
?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Recaudo por ingreso <span class="panel-formulario__contador">{{ arrIngresos.length }}</span></h2>
                    </header>
                    <p v-if="!arrIngresos.length" class="panel-formulario__vacio">{{ textoSinRecaudo }}</p>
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
                                <tr v-for="ingreso in arrIngresos" :key="ingreso.code">
                                    <td class="text-center text-nowrap">{{ ingreso.code }}</td>
                                    <td>{{ ingreso.name || '—' }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(ingreso.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(totalIngresos) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Recibos del día <span class="panel-formulario__contador">{{ objDia?.receipts.length ?? 0 }}</span></h2>
                    </header>
                    <p v-if="!objDia?.receipts.length" class="panel-formulario__vacio">{{ textoSinRecaudo }}</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
<?= $encabezadoRecibos ?>

                            <tbody>
                                <tr v-for="recibo in objDia.receipts" :key="recibo.type + recibo.number">
<?= $filaRecibo ?>

                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="5" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDia.total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <section v-if="objDia?.annulled.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Recibos anulados <span class="panel-formulario__contador">{{ objDia.annulled.length }}</span></h2>
                        <span class="celda-secundaria">No suman en el cierre</span>
                    </header>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
<?= $encabezadoRecibos ?>

                            <tbody>
                                <tr v-for="recibo in objDia.annulled" :key="recibo.type + recibo.number">
<?= $filaRecibo ?>

                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
