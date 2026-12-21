<?php
/**
 * The pickers of Crear and Ver: the settlements pending collection, and the
 * bank accounts or payment media the money was collected in, one at a time
 * (strModal).
 */
?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ objModales[strModal]?.titulo }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" :placeholder="objModales[strModal]?.placeholder" v-model="strBuscarModal" @keyup.enter="buscarModal(1)" @search="buscarModal(1)">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'liquidaciones'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Código</th>
                                    <th>Concepto</th>
                                    <th class="text-nowrap" style="width: 1%;">Fecha</th>
                                    <th>Contribuyente</th>
                                    <th class="text-nowrap" style="width: 1%;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="liquidacion in arrModal" :key="liquidacion.number" class="cursor-pointer" @dblclick="elegirLiquidacion(liquidacion)" title="Doble clic para elegir la liquidación">
                                    <td class="text-center">{{ liquidacion.number }}</td>
                                    <td>{{ liquidacion.concept }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(liquidacion.date) }}</td>
                                    <td>{{ liquidacion.third_party }} - {{ liquidacion.third_party_name }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(liquidacion.total) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>{{ strModal == 'bancos' ? 'Banco' : 'Medio de pago' }}</th>
                                    <th>Cuenta contable</th>
                                    <th>{{ strModal == 'bancos' ? 'Cuenta bancaria' : 'Tercero' }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(cuenta, index) in arrModal" :key="index" class="cursor-pointer" @dblclick="elegirCuenta(cuenta)" title="Doble clic para elegir la cuenta">
                                    <td>{{ cuenta.name }}</td>
                                    <td class="text-center">{{ cuenta.account }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="buscarModal(intPaginaModal - 1)">&lt;</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="buscarModal(intPaginaModal + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
