    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strModal == 'cuentas' ? 'Cuentas bancarias' : 'Órdenes de pago por pagar' }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" v-if="strModal == 'ordenes'" placeholder="Busca número, beneficiario o concepto" v-model="strBuscarModal" @keyup.enter="getOrdenes()" @search="getOrdenes()">
                        <input type="search" v-else placeholder="Busca por cuenta bancaria, banco o cuenta contable" v-model="strBuscarModal">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'ordenes'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th class="text-nowrap" style="width: 1%;">Orden</th>
                                    <th style="width: 1%;">Vigencia</th>
                                    <th>Beneficiario</th>
                                    <th>Concepto</th>
                                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="orden in arrOrdenes" :key="orden.number" class="cursor-pointer" @dblclick="elegirOrden(orden.number)">
                                    <td class="text-center">{{ orden.number }}</td>
                                    <td class="text-center">{{ orden.fiscal_year }}</td>
                                    <td>{{ orden.third_party }} - {{ orden.name }}</td>
                                    <td>{{ orden.concept }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(orden.value) }}</td>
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
                                    <th>Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in cuentasFiltradas" :key="cuenta.number + cuenta.account" class="cursor-pointer" @dblclick="elegirCuenta(cuenta)">
                                    <td class="text-center">{{ cuenta.number }}</td>
                                    <td>{{ cuenta.bank }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
                                    <td>{{ cuenta.account }} - {{ cuenta.name }}</td>
                                    <td class="text-right text-nowrap" :class="{ 'text-danger': cuenta.balance < objOrden?.net_value }">${{ $formatNumber(cuenta.balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && (strModal == 'ordenes' ? arrOrdenes : cuentasFiltradas).length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
