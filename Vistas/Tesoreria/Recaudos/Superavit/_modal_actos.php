<?php
/**
 * La ventana para escoger el acto administrativo. Va antes de page-scroll-body.
 */
?>
    <div v-if="isModalActos" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Actos administrativos con ingresos por recaudar</h5>
                    <button type="button" @click="isModalActos = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="actoTexto">Buscar</label>
                        <input type="search" id="actoTexto" ref="buscarActo" placeholder="Número, vigencia o nombre del acto" v-model="strBuscarActo" @keyup.enter="actosFiltrados.length === 1 && elegirActo(actosFiltrados[0])">
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ actosFiltrados.length }}</strong> · clic en una fila para escoger. Primero, los que adicionaron recursos del balance. No salen los anulados, los ya recaudados ni los de una vigencia bloqueada.</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th class="text-nowrap" style="width: 1%">Acto</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Nombre</th>
                                    <th style="width: 1%">Adicionado</th>
                                    <th class="text-nowrap" style="width: 1%">Por recaudar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="acto in actosFiltrados" :key="acto.id" class="cursor-pointer" :class="{ 'fila-seleccionada': acto.id === objActo?.id }" title="Clic para escoger el acto" @click="elegirActo(acto)">
                                    <td class="text-nowrap fw-bold">{{ acto.label }}<div v-if="!acto.is_finished" class="celda-secundaria">Sin finalizar</div></td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(acto.date) }}</td>
                                    <td>{{ acto.name }}<div v-if="!acto.has_balance" class="celda-secundaria">No adicionó recursos del balance (1.2.10)</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(acto.added) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(acto.pending) }}</td>
                                </tr>
                                <tr v-if="!actosFiltrados.length">
                                    <td colspan="5" class="text-center">{{ isLoading ? 'Cargando…' : 'No hay actos con ingresos por recaudar que coincidan con la búsqueda.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
