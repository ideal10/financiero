<?php
/**
 * La ventana de búsqueda de obligaciones y cuentas bancarias de Crear. Va
 * antes de page-scroll-body.
 */
?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strModal == 'cuentas' ? 'Cuentas bancarias' : 'Obligaciones disponibles' }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" aria-label="Buscar" :placeholder="strModal == 'cuentas' ? 'Cuenta bancaria, banco, tipo o cuenta contable' : 'Número, objeto o beneficiario'" v-model="strBuscarModal" @input="buscarModalAlEscribir()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'obligaciones'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Obligación</th>
                                    <th>Objeto</th>
                                    <th>Beneficiario</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="obligacion in arrObligaciones" :key="obligacion.number" class="cursor-pointer" title="Clic para escoger" @click="elegirObligacion(obligacion)">
                                    <td class="text-center">{{ obligacion.number }}</td>
                                    <td>{{ obligacion.purpose }}</td>
                                    <td>{{ obligacion.third_party }}<div class="celda-secundaria">{{ obligacion.third_party_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(obligacion.value) }}</td>
                                </tr>
                                <tr v-if="!arrObligaciones.length">
                                    <td colspan="4" class="text-center">{{ isBuscandoModal ? 'Buscando…' : 'No hay coincidencias en la búsqueda.' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="strModal == 'obligaciones' && arrObligaciones.length >= <?= \Modules\Tesoreria\DevolucionComision\DevolucionComisionCatalog::SEARCH_LIMIT ?>" class="text-center fw-normal">Se muestran las más recientes; precise la búsqueda.</p>
                        <table v-if="strModal == 'cuentas'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Cuenta bancaria</th>
                                    <th>Banco</th>
                                    <th>Tipo</th>
                                    <th>Cuenta contable</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in cuentasFiltradas" :key="cuenta.number + cuenta.account" class="cursor-pointer" title="Clic para escoger" @click="elegirCuenta(cuenta)">
                                    <td class="text-center">{{ cuenta.number }}</td>
                                    <td>{{ cuenta.bank }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
                                    <td class="text-center">{{ cuenta.account }}</td>
                                </tr>
                                <tr v-if="!cuentasFiltradas.length">
                                    <td colspan="4" class="text-center">No hay coincidencias en la búsqueda.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
