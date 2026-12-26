<?php
/**
 * Las ventanas de búsqueda: las liquidaciones pendientes (solo en Crear) y las
 * cuentas bancarias. Van antes de page-scroll-body.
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
                            <input type="search" id="liquidacionTexto" ref="buscarModal" placeholder="Número, contribuyente o concepto" v-model="strBuscarModal" @keyup.enter="buscarLiquidaciones(1)" @search="buscarLiquidaciones(1)">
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
                                    <th>Contribuyente</th>
                                    <th>Concepto</th>
                                    <th class="text-nowrap" style="width: 1%">Total con IVA</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in arrModal" :key="fila.number" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.number === objLiquidacion?.number }" title="Clic para escoger la liquidación" @click="elegirLiquidacion(fila)">
                                    <td class="text-center fw-bold">{{ fila.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(fila.date) }}</td>
                                    <td>{{ fila.third_party }}<div class="celda-secundaria">{{ fila.third_party_name }}</div></td>
                                    <td>{{ fila.concept }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fila.total) }}</td>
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
<?php require dirname(__DIR__, 2).'/_documento/modal_cuentas.php'; ?>
