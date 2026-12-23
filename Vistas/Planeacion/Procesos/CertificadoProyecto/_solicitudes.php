<?php
/**
 * Las solicitudes pendientes y sin vencer. Va antes de page-scroll-body.
 */
?>
    <div v-if="strModal === 'solicitudes'" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Solicitudes pendientes de certificar</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoModal">Buscar</label>
                            <input type="search" id="textoModal" ref="buscarModal" placeholder="Número, objeto o área" v-model="strBuscarModal" @keyup.enter="buscarSolicitudes(1)" @search="buscarSolicitudes(1)">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" @click="buscarSolicitudes(1)">Buscar</button>
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalModal }}</strong> · clic en una fila para elegir</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Número</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th style="width: 1%">Vence</th>
                                    <th>Objeto</th>
                                    <th>Área</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in arrModal" :key="fila.number" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.number === objSolicitud?.id }" @click="elegirSolicitud(fila.number)">
                                    <td class="text-center fw-bold">{{ fila.number }}</td>
                                    <td class="text-center text-nowrap">{{ dmy(fila.date) }}</td>
                                    <td class="text-center text-nowrap">{{ dmy(fila.due_date) }}</td>
                                    <td>{{ fila.concept }}</td>
                                    <td>{{ fila.area }}</td>
                                    <td class="text-right text-nowrap">{{ dinero(fila.value) }}</td>
                                </tr>
                                <tr v-if="!arrModal.length">
                                    <td colspan="6" class="text-center">{{ isLoading ? 'Buscando…' : 'No hay solicitudes pendientes que coincidan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="buscarSolicitudes(intPaginaModal - 1)">&lt;</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="buscarSolicitudes(intPaginaModal + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
