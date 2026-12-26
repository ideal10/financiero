<?php
/**
 * Las vigencias futuras de la solicitud, en Crear y en Ver.
 */
?>
                        <section v-if="objSolicitud?.vigencias_futuras.length" class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>Vigencias futuras</h2>
                                <span class="panel-formulario__contador">{{ dinero(objSolicitud.total_vigencia_futura) }}</span>
                            </header>
                            <p class="celda-secundaria">Acuerdo {{ objSolicitud.numero_vigencia_futura }} · {{ objSolicitud.objeto_vigencia_futura }}</p>
                            <div class="overflow-auto">
                                <table class="table fw-normal">
                                    <thead>
                                        <tr class="text-center">
                                            <th style="width: 1%">Año</th>
                                            <th>Sector</th>
                                            <th>Fuente</th>
                                            <th>Proyecto</th>
                                            <th style="width: 1%">Valor</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(futura, k) in objSolicitud.vigencias_futuras" :key="k">
                                            <td class="text-center">{{ futura.vigencia }}</td>
                                            <td>{{ futura.sector }}</td>
                                            <td>{{ futura.fuente }}</td>
                                            <td>{{ futura.proyecto }}</td>
                                            <td class="text-right text-nowrap">{{ dinero(futura.valor) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
