<div v-show="isModalCajas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar cuentas de caja</h5>
                <button type="button" @click="isModalCajas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Buscar:</label>
                        <input type="search" v-model="strModalBuscar" placeholder="Cuenta contable o nombre de caja" @keyup.enter="getSearch(1,'cajas')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label">Por página:</label>
                        <select v-model="selectPorPagina" @change="getSearch(1,'cajas')">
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
                        <button type="button" @click="getSearch(1,'cajas')" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Cuenta contable</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'cajas')" class="cursor-pointer">
                                <td class="text-center">{{data.cuenta}}</td>
                                <td>{{data.nombre}}</td>
                            </tr>
                            <tr v-if="arrData.length === 0 && !isLoading">
                                <td colspan="2" class="text-center fw-bold">No se encontraron cuentas de caja configuradas.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","cajas"); ?>
            </div>
        </div>
    </div>
</div>
