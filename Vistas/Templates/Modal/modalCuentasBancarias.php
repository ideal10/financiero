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
                        <input type="text" v-model="strBuscar" @keyup="getSearch(1,'bancos')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'bancos')">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Banco</th>
                                <th>CC/NIT</th>
                                <th>Número de cuenta</th>
                                <th>Cuenta contable</th>
                                <th>Tipo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'bancos')">
                                <td>{{data.nombre}}</td>
                                <td>{{data.tercero}}</td>
                                <td>{{data.cuenta_banco}}</td>
                                <td>{{data.cuenta}}</td>
                                <td class="text-center">{{data.tipo}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","bancos")?>
            </div>
        </div>
    </div>
</div>
