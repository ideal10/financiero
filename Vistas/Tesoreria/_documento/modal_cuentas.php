<?php
/**
 * La ventana para escoger la cuenta bancaria en que entró el dinero. Va antes
 * de page-scroll-body. La pantalla pone isModalCuentas, strBuscarCuenta,
 * cuentasFiltradas, objCuenta y elegirCuenta().
 */
?>
    <div v-if="isModalCuentas" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas bancarias</h5>
                    <button type="button" aria-label="Cerrar" @click="isModalCuentas = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="cuentaTexto">Buscar</label>
                        <input type="search" id="cuentaTexto" ref="buscarCuenta" placeholder="Número, banco, nombre o cuenta contable" v-model="strBuscarCuenta" @keyup.enter="cuentasFiltradas.length === 1 && elegirCuenta(cuentasFiltradas[0])">
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ cuentasFiltradas.length }}</strong> · clic en una fila para escoger la cuenta</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Número de cuenta</th>
                                    <th>Banco</th>
                                    <th>Cuenta contable</th>
                                    <th style="width: 1%">Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in cuentasFiltradas" :key="cuenta.account" class="cursor-pointer" :class="{ 'fila-seleccionada': cuenta.account === objCuenta?.account }" title="Clic para escoger la cuenta" @click="elegirCuenta(cuenta)">
                                    <td class="text-nowrap fw-bold">{{ cuenta.number }}</td>
                                    <td>{{ cuenta.holder_name }}<div class="celda-secundaria">{{ cuenta.holder }}</div></td>
                                    <td>{{ cuenta.account }}<div class="celda-secundaria">{{ cuenta.account_name }}</div></td>
                                    <td class="text-center">{{ cuenta.type }}</td>
                                </tr>
                                <tr v-if="!cuentasFiltradas.length">
                                    <td colspan="4" class="text-center">No hay cuentas activas que coincidan con la búsqueda.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
