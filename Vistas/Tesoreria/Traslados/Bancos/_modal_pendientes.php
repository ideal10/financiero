<?php
/**
 * La ventana para escoger el traslado SSF que se devuelve (arrPendientes). Va
 * antes de page-scroll-body.
 */
?>
    <div v-if="isModalPendientes" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Traslados SSF por devolver</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalPendientes = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="pendienteTexto">Buscar</label>
                        <input type="search" id="pendienteTexto" ref="buscarPendiente" placeholder="Número, concepto, transacción o cuenta" v-model="strBuscarPendiente">
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ pendientesFiltrados.length }}</strong> · clic en una fila para devolver ese traslado</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Número</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Concepto</th>
                                    <th>Salió de</th>
                                    <th>Entró a</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(pendiente, index) in pendientesFiltrados" :key="index" class="cursor-pointer" :class="{ 'fila-seleccionada': pendiente.number === intDevuelve }" title="Clic para devolver este traslado" @click="elegirPendiente(pendiente)">
                                    <td class="text-center fw-bold">{{ pendiente.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(pendiente.date) }}</td>
                                    <td>{{ pendiente.concept }}<div class="celda-secundaria">Transacción {{ pendiente.transaction }}</div></td>
                                    <td>{{ pendiente.origin_number }}<div class="celda-secundaria">CC {{ pendiente.origin_cost_center }}</div></td>
                                    <td>{{ pendiente.destination_number }}<div class="celda-secundaria">CC {{ pendiente.destination_cost_center }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(pendiente.value) }}</td>
                                </tr>
                                <tr v-if="!pendientesFiltrados.length">
                                    <td colspan="6" class="text-center">{{ isCargandoPendientes ? 'Cargando…' : 'No hay traslados SSF por devolver.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
