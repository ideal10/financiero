<div v-show="isModalCuentasBancarias" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar cuentas bancarias</h5>
                <button type="button" @click="isModalCuentasBancarias=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Buscar:</label>
                        <input type="search" v-model="strModalBuscar" placeholder="Banco, cuenta contable, número o NIT" @keyup.enter="getSearch(1,'bancos')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label">Por página:</label>
                        <select v-model="selectPorPagina" @change="getSearch(1,'bancos')">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                    <div class="form-control justify-between">
                        <div></div>
                        <button type="button" @click="getSearch(1,'bancos')" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Banco</th>
                                <th>Cuenta</th>
                                <th>Cuenta contable</th>
                                <th>Cuenta bancaria</th>
                                <th>Tipo</th>
                                <th>Saldo</th>
                                <th v-if="objForm.forma_pago == 'cheque'">Chequera</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'bancos')" class="cursor-pointer">
                                <td>{{data.nombre}}</td>
                                <td>{{data.nombre_cuenta}}</td>
                                <td class="text-center">{{data.cuenta}}</td>
                                <td class="text-center">{{data.cuenta_banco}}</td>
                                <td class="text-center">{{data.tipo}}</td>
                                <td class="text-right">{{$formatNumber($parseDecimal(data.saldo))}}</td>
                                <td class="text-center" v-if="objForm.forma_pago == 'cheque'">
                                    <span class="badge" :class="data.tiene_chequera ? 'badge-success' : 'badge-danger'">
                                        {{data.tiene_chequera ? 'Activa' : 'Sin chequera'}}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="arrData.length === 0 && !isLoading">
                                <td :colspan="objForm.forma_pago == 'cheque' ? 7 : 6" class="text-center fw-bold">No se encontraron cuentas bancarias.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","bancos"); ?>
            </div>
        </div>
    </div>
</div>
