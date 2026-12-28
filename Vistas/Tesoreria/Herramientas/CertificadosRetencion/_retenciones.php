<?php
/**
 * Lo certificado: el resumen por retención, como sale en el PDF, y los
 * documentos de donde viene (`objRetenciones`). Lo usan Crear y Ver.
 */
?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Lo que dice el certificado <span class="panel-formulario__contador">{{ objRetenciones?.retentions.length ?? 0 }}</span></h2>
                    </header>
                    <p v-if="!objRetenciones?.retentions.length" class="panel-formulario__vacio">{{ textoSinRetenciones }}</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Código</th>
                                    <th>Retención</th>
                                    <th style="width: 1%">Documentos</th>
                                    <th style="width: 1%">Pago sujeto a retención</th>
                                    <th style="width: 1%">Valor retenido</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="retencion in objRetenciones.retentions" :key="retencion.code">
                                    <td class="text-center">{{ retencion.code }}</td>
                                    <td>{{ retencion.name }}</td>
                                    <td class="text-center">{{ retencion.count }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(retencion.base) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="4" class="text-right">Total retenido:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objRetenciones.total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
                <section v-if="objRetenciones?.documents.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Documentos donde se retuvo <span class="panel-formulario__contador">{{ objRetenciones.documents.length }}</span></h2>
                    </header>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Documento</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Concepto</th>
                                    <th>Retención</th>
                                    <th style="width: 1%">Pago sujeto a retención</th>
                                    <th style="width: 1%">Valor retenido</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(documento, indice) in objRetenciones.documents" :key="indice">
                                    <td class="text-nowrap">{{ documento.source_label }} {{ documento.number }}<div v-if="documento.order && documento.order !== documento.number" class="celda-secundaria">Obligación {{ documento.order }}</div></td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(documento.date) }}</td>
                                    <td>{{ documento.concept || '—' }}</td>
                                    <td>{{ documento.code }}<div class="celda-secundaria">{{ documento.name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(documento.base) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(documento.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
