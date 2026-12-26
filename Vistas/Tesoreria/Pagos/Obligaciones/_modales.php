<?php
/**
 * Las ventanas para escoger el RP y la cuenta del IVA descontable. Van antes de
 * page-scroll-body.
 */
?>
    <div v-if="isModalRps" class="modal" style="display: flex;" @keydown.esc="isModalRps = false">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">RP por obligar · vigencia {{ strFecha.slice(0, 4) }}</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalRps = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoRp">Buscar</label>
                            <input type="search" id="textoRp" ref="textoRp" autocomplete="off" placeholder="Número del RP, CDP o contrato, tercero u objeto" v-model="strBuscarRp" @input="escribirBusqueda('getRps')" @keyup.enter="getRps()">
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalRps }}</strong><template v-if="intTotalRps > arrRps.length"> · se muestran {{ arrRps.length }}, precise la búsqueda</template> · clic en una fila para escoger el RP</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">RP</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th style="width: 1%">CDP</th>
                                    <th>Tercero</th>
                                    <th>Objeto</th>
                                    <th style="width: 1%">Valor</th>
                                    <th style="width: 1%">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="rp in arrRps" :key="rp.number" class="cursor-pointer" :class="{ 'fila-seleccionada': objRp?.number === rp.number }" @click="elegirRp(rp.number)">
                                    <td class="text-center fw-bold">{{ rp.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(rp.date) }}</td>
                                    <td class="text-center">{{ rp.cdp }}</td>
                                    <td>{{ rp.third_party_name }}<div class="celda-secundaria">{{ rp.third_party }}</div></td>
                                    <td>{{ rp.description }}<div v-if="rp.contract" class="celda-secundaria">Contrato {{ rp.contract }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(rp.value) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(rp.balance) }}</td>
                                </tr>
                                <tr v-if="!arrRps.length">
                                    <td colspan="7" class="text-center">{{ isBuscandoModal ? 'Buscando…' : 'No hay RP con saldo que coincidan. Solo salen los que tienen radicado su destino de compra.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="isModalCuentasIva" class="modal" style="display: flex;" @keydown.esc="isModalCuentasIva = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuenta del IVA descontable</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalCuentasIva = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoCuenta">Buscar</label>
                            <input type="search" id="textoCuenta" ref="textoCuenta" autocomplete="off" placeholder="Comienzo de la cuenta o parte del nombre" v-model="strBuscarCuenta" @input="escribirBusqueda('getCuentasIva')" @keyup.enter="getCuentasIva()">
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalCuentas }}</strong><template v-if="intTotalCuentas > arrCuentasIva.length"> · se muestran {{ arrCuentasIva.length }}, precise la búsqueda</template> · clic en una fila para escoger la cuenta</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Cuenta</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentasIva" :key="cuenta.account" class="cursor-pointer" :class="{ 'fila-seleccionada': objCuentaIva?.account === cuenta.account }" @click="elegirCuentaIva(cuenta)">
                                    <td class="fw-bold">{{ cuenta.account }}</td>
                                    <td>{{ cuenta.name }}</td>
                                </tr>
                                <tr v-if="!arrCuentasIva.length">
                                    <td colspan="2" class="text-center">{{ isBuscandoModal ? 'Buscando…' : 'No hay cuentas auxiliares que coincidan.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
