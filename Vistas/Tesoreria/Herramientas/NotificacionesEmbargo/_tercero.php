<?php
/**
 * Lo que hay hoy del tercero embargado: sus otros embargos activos y lo que
 * está pendiente de pagarle. Lo usan Crear y Ver.
 */
?>
            <section v-if="arrOtrosEmbargos.length" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Otros embargos activos del tercero <span class="panel-formulario__contador">{{ arrOtrosEmbargos.length }}</span></h2>
                </header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th style="width: 1%">Número</th>
                                <th style="width: 1%">Notificado</th>
                                <th>Lo ordena</th>
                                <th>Observación</th>
                                <th style="width: 1%">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="embargo in arrOtrosEmbargos" :key="embargo.number">
                                <td class="text-center"><a :href="urlVer(embargo.number)" target="_blank">{{ embargo.number }}</a></td>
                                <td class="text-center text-nowrap">{{ fechaCorta(embargo.date) }}</td>
                                <td>{{ embargo.entity || '—' }}<div v-if="embargo.office" class="celda-secundaria">Oficio {{ embargo.office }}</div></td>
                                <td>{{ embargo.concept }}</td>
                                <td class="text-right text-nowrap">{{ textoValor(embargo.limit) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Obligaciones por pagarle <span class="panel-formulario__contador">{{ objDelTercero?.obligaciones.length ?? 0 }}</span></h2>
                </header>
                <p v-if="!objDelTercero?.obligaciones.length" class="panel-formulario__vacio">{{ objDelTercero ? 'No tiene obligaciones pendientes de pago.' : strErrorTercero || (objTercero ? 'Consultando…' : 'Elija el tercero para ver qué está pendiente de pagarle.') }}</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th style="width: 1%">Obligación</th>
                                <th style="width: 1%">Fecha</th>
                                <th>Concepto</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%">Por pagar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="obligacion in objDelTercero.obligaciones" :key="obligacion.number">
                                <td class="text-center"><a :href="urlObligacion + obligacion.number" target="_blank">{{ obligacion.number }}</a></td>
                                <td class="text-center text-nowrap">{{ fechaCorta(obligacion.date) }}</td>
                                <td>{{ obligacion.concept }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(obligacion.value) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(obligacion.balance) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
