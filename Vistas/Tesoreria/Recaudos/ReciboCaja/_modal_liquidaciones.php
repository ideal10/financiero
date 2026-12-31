<?php
/**
 * La ventana de Crear con las liquidaciones pendientes del tipo de recaudo
 * elegido. Va antes de page-scroll-body.
 */
?>
    <div v-if="isModalLiquidaciones" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Liquidaciones pendientes de recaudo: {{ tipos[strTipo].nombre }}</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalLiquidaciones = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="liquidacionTexto">Buscar</label>
                            <input type="search" id="liquidacionTexto" ref="buscarLiquidacion" :placeholder="tipos[strTipo].busqueda" v-model="strBuscarLiquidacion" @keyup.enter="buscarLiquidaciones(1)">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" @click="buscarLiquidaciones(1)">Buscar</button>
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalLiquidaciones }}</strong> · clic en una fila para escoger la liquidación<template v-if="strTipo === '1'">. La lista es la última copia de AMS; lo que se debe se confirma al escogerla.</template></span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Número</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Contribuyente</th>
                                    <th>Detalle</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in arrLiquidaciones" :key="fila.number" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.number === objLiquidacion?.number }" title="Clic para escoger la liquidación" @click="elegirLiquidacion(fila)">
                                    <td class="text-center fw-bold">{{ fila.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(fila.date) }}</td>
                                    <td>{{ fila.third_party }}<div class="celda-secundaria">{{ fila.third_party_name }}</div></td>
                                    <td>{{ fila.detail }}<div v-if="strTipo === '1'" class="celda-secundaria">{{ fila.is_authorized ? 'Factura autorizada' : 'Factura' }} · {{ antiguedadCopia(fila) }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fila.value) }}</td>
                                </tr>
                                <tr v-if="!arrLiquidaciones.length">
                                    <td colspan="5" class="text-center">{{ isLoading ? 'Buscando…' : 'No hay liquidaciones pendientes que coincidan con la búsqueda.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="intPaginasLiquidaciones > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaLiquidaciones }} de {{ intPaginasLiquidaciones }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaLiquidaciones > 1" @click="buscarLiquidaciones(intPaginaLiquidaciones - 1)">&lt;</li>
                            <li v-show="intPaginaLiquidaciones < intPaginasLiquidaciones" @click="buscarLiquidaciones(intPaginaLiquidaciones + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
