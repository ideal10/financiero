<?php
/**
 * La ventana para escoger la obligación que se paga. Va antes de page-scroll-body.
 */
?>
    <div v-if="isModalOrdenes" class="modal" style="display: flex;" @keydown.esc="isModalOrdenes = false">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Obligaciones por pagar</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalOrdenes = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoOrden">Buscar</label>
                            <input type="search" id="textoOrden" ref="textoOrden" autocomplete="off" placeholder="Número, documento o nombre del beneficiario, o concepto" v-model="strBuscarOrden" @input="escribirOrden()" @keyup.enter="getOrdenes()">
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ arrOrdenes.length }}</strong><template v-if="arrOrdenes.length >= intLimiteOrdenes"> · se muestran las más nuevas, precise la búsqueda</template> · clic en una fila para escoger la obligación</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Número</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Beneficiario</th>
                                    <th>Concepto</th>
                                    <th style="width: 1%">Valor</th>
                                    <th style="width: 1%">Saldo por pagar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="orden in arrOrdenes" :key="orden.number" class="cursor-pointer" :class="{ 'fila-seleccionada': objOrden?.number === orden.number }" @click="elegirOrden(orden.number)">
                                    <td class="text-center fw-bold">{{ orden.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(orden.date) }}</td>
                                    <td>{{ orden.name || 'El tercero ya no existe' }}<div class="celda-secundaria">{{ orden.third_party }}</div></td>
                                    <td>{{ orden.concept }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(orden.value) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(orden.balance) }}<div v-if="orden.balance < orden.value" class="celda-secundaria">Ya tiene pagos</div></td>
                                </tr>
                                <tr v-if="!arrOrdenes.length">
                                    <td colspan="6" class="text-center">{{ isBuscandoOrdenes ? 'Buscando…' : 'No hay obligaciones con saldo por pagar que coincidan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
