<?php
/**
 * The pickers of Crear: bank accounts, payment sources ("Fuente de
 * recurso") and contributors, one at a time (strModal).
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
                        <input type="search" :placeholder="objModales[strModal]?.placeholder" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'cuentas'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Banco</th>
                                    <th>Cuenta contable</th>
                                    <th>Cuenta bancaria</th>
                                    <th>Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(cuenta, index) in arrModal" :key="index" class="cursor-pointer" @dblclick="elegirCuenta(cuenta)" title="Doble clic para elegir la cuenta">
                                    <td>{{ cuenta.holder_name }}</td>
                                    <td>{{ cuenta.account }} - {{ cuenta.account_name }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'fuentes'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Código</th>
                                    <th>Nombre</th>
                                    <th>Cuenta contable</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(fuente, index) in arrModal" :key="index" class="cursor-pointer" @dblclick="elegirFuente(fuente)" title="Doble clic para elegir la fuente">
                                    <td class="text-center">{{ fuente.code }}</td>
                                    <td>{{ fuente.name }}</td>
                                    <td class="text-center">{{ fuente.account }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Documento</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(tercero, index) in arrModal" :key="index" class="cursor-pointer" @dblclick="elegirTercero(tercero)" title="Doble clic para elegir el tercero">
                                    <td class="text-center">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
