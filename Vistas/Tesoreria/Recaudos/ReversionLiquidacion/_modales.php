<?php
/**
 * La ventana de Crear para buscar la liquidación. Va antes de page-scroll-body.
 */
use Modules\Tesoreria\ReversionLiquidacion\ReversionRepository;

?>
    <div v-show="isModal" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Liquidaciones pendientes de recaudo</h5>
                    <button type="button" @click="isModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" aria-label="Buscar" placeholder="Número, concepto o tercero" v-model="strBuscarModal" @input="buscarModalAlEscribir()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Número</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Concepto</th>
                                    <th>Tercero</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in arrModal" :key="item.number" class="cursor-pointer" title="Clic para escoger" @click="elegirLiquidacion(item)">
                                    <td class="text-center">{{ item.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(item.date) }}</td>
                                    <td>{{ item.concept }}</td>
                                    <td>{{ item.third_party }}<div class="celda-secundaria">{{ item.third_party_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(item.value) }}</td>
                                </tr>
                                <tr v-if="!arrModal.length">
                                    <td colspan="5" class="text-center">{{ isBuscandoModal ? 'Buscando…' : 'No hay liquidaciones pendientes con esa búsqueda.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="arrModal.length >= <?= ReversionRepository::PENDING_LIMIT ?>" class="text-center fw-normal">Se muestran las más recientes; precise la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
