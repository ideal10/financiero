<?php
/**
 * Las ventanas de búsqueda: las liquidaciones pendientes (solo en Crear) y las
 * cuentas bancarias o los medios de pago. Van antes de page-scroll-body.
 */
?>
<?php if ($data['tipo_pagina'] === 1) { ?>
    <div v-if="strModal === 'liquidaciones'" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Liquidaciones pendientes de recaudo</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="liquidacionTexto">Buscar</label>
                            <input type="search" id="liquidacionTexto" ref="buscarModal" placeholder="Número, tercero o concepto" v-model="strBuscarModal" @keyup.enter="buscarLiquidaciones(1)" @search="buscarLiquidaciones(1)">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" @click="buscarLiquidaciones(1)">Buscar</button>
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalModal }}</strong> · clic en una fila para escoger la liquidación</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Número</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Tercero</th>
                                    <th>Concepto</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in arrModal" :key="fila.number" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.number === objLiquidacion?.number }" title="Clic para escoger la liquidación" @click="elegirLiquidacion(fila)">
                                    <td class="text-center fw-bold">{{ fila.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(fila.date) }}</td>
                                    <td>{{ fila.third_party }}<div class="celda-secundaria">{{ fila.third_party_name }}</div></td>
                                    <td>{{ fila.concept }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fila.value) }}</td>
                                </tr>
                                <tr v-if="!arrModal.length">
                                    <td colspan="5" class="text-center">{{ isLoading ? 'Buscando…' : 'No hay liquidaciones pendientes que coincidan con la búsqueda.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="buscarLiquidaciones(intPaginaModal - 1)">&lt;</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="buscarLiquidaciones(intPaginaModal + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php } ?>
    <div v-if="strModal === 'cuentas'" class="modal" style="display: flex;">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ isEnMedio ? 'Medios de pago' : 'Cuentas bancarias' }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="cuentaTexto">Buscar</label>
                        <input type="search" id="cuentaTexto" ref="buscarModal" placeholder="Nombre, número o cuenta contable" v-model="strBuscarModal" @keyup.enter="cuentasFiltradas.length === 1 && elegirCuenta(cuentasFiltradas[0])">
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ cuentasFiltradas.length }}</strong> · clic en una fila para escoger</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>{{ nombreCuenta }}</th>
                                    <th>Cuenta contable</th>
                                    <th>{{ isEnMedio ? 'Tercero' : 'Número de cuenta' }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in cuentasFiltradas" :key="cuenta.key" class="cursor-pointer" :class="{ 'fila-seleccionada': cuenta.key === objCuenta?.key }" title="Clic para escoger" @click="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.name }}</td>
                                    <td>{{ cuenta.account }}<div class="celda-secundaria">{{ cuenta.account_name }}</div></td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                </tr>
                                <tr v-if="!cuentasFiltradas.length">
                                    <td colspan="3" class="text-center">No hay cuentas que coincidan con la búsqueda.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
