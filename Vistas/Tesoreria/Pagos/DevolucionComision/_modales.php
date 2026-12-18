    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strModal == 'cuentas' ? 'Cuentas bancarias' : 'Obligaciones disponibles' }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" :placeholder="strModal == 'cuentas' ? 'Busca por cuenta bancaria, banco o tipo' : 'Busca código, objeto o beneficiario'" v-model="strBuscarModal">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'obligaciones'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th class="text-nowrap" style="width: 1%;">Obligación</th>
                                    <th>Objeto</th>
                                    <th>Beneficiario</th>
                                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="obligacion in modalFiltrado" :key="obligacion.number" class="cursor-pointer" @dblclick="elegirObligacion(obligacion)">
                                    <td class="text-center">{{ obligacion.number }}</td>
                                    <td>{{ obligacion.purpose }}</td>
                                    <td>{{ obligacion.third_party }} - {{ obligacion.third_party_name }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(obligacion.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Cuenta bancaria</th>
                                    <th>Banco</th>
                                    <th>Tipo</th>
                                    <th>Cuenta contable</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in modalFiltrado" :key="cuenta.number + cuenta.account" class="cursor-pointer" @dblclick="elegirCuenta(cuenta)">
                                    <td class="text-center">{{ cuenta.number }}</td>
                                    <td>{{ cuenta.bank }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
                                    <td class="text-center">{{ cuenta.account }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && modalFiltrado.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
