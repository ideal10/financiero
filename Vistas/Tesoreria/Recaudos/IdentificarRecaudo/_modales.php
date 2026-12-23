<?php
/**
 * La ventana de búsqueda de recaudos por clasificar de Crear. Va antes de
 * page-scroll-body.
 */
?>
    <div v-show="isModal" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Recaudos por clasificar</h5>
                    <button type="button" @click="isModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" aria-label="Buscar" placeholder="Número, concepto o contribuyente" v-model="strBuscarModal" @input="buscarModalAlEscribir()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Número</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Concepto</th>
                                    <th>Contribuyente</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in arrModal" :key="item.number" class="cursor-pointer" title="Clic para escoger" @click="elegirRecaudo(item)">
                                    <td class="text-center">{{ item.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(item.date) }}</td>
                                    <td>{{ item.concept }}</td>
                                    <td>{{ item.third_party }}<div class="celda-secundaria">{{ item.third_party_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(item.value) }}</td>
                                </tr>
                                <tr v-if="!arrModal.length">
                                    <td colspan="5" class="text-center">{{ isBuscandoModal ? 'Buscando…' : 'No hay coincidencias en la búsqueda.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="arrModal.length >= <?= \Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionRepository::SEARCH_LIMIT ?>" class="text-center fw-normal">Se muestran los más recientes; precise la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
