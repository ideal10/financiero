    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strModal == 'cuentas' ? 'Cuentas bancarias' : 'Terceros' }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" :placeholder="strModal == 'cuentas' ? 'Tercero, razón social, cuenta o número' : 'Documento o nombre'" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'cuentas'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Razón social</th>
                                    <th>Cuenta</th>
                                    <th>Cuenta contable</th>
                                    <th>Cuenta bancaria</th>
                                    <th>Tipo cuenta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(cuenta, index) in arrModal" :key="index" class="cursor-pointer" style="text-transform: uppercase;" @dblclick="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.holder_name }}</td>
                                    <td>{{ cuenta.account_name }}</td>
                                    <td class="text-center">{{ cuenta.account }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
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
                                <tr v-for="(item, index) in arrModal" :key="index" class="cursor-pointer" @dblclick="elegirTercero(item)">
                                    <td class="text-center">{{ item.document }}</td>
                                    <td>{{ item.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
