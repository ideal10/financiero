<div v-show="isModalMediosPago" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar medios de pago (SSF)</h5>
                <button type="button" @click="isModalMediosPago=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Buscar:</label>
                        <input type="search" v-model="strModalBuscar" placeholder="Nombre, cuenta contable o tercero" @keyup.enter="getSearch(1,'medios_pago')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label">Por página:</label>
                        <select v-model="selectPorPagina" @change="getSearch(1,'medios_pago')">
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
                        <button type="button" @click="getSearch(1,'medios_pago')" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Cuenta contable</th>
                                <th>Tercero</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="data.medio_pago ?? index" @dblclick="selectItem(data,'medios_pago')" class="cursor-pointer">
                                <td class="text-center">{{data.medio_pago}}</td>
                                <td>{{data.nombre}}</td>
                                <td class="text-center">{{data.cuenta}}</td>
                                <td class="text-center">{{data.cuenta_banco}}</td>
                            </tr>
                            <tr v-if="arrData.length === 0 && !isLoading">
                                <td colspan="4" class="text-center fw-bold">No se encontraron medios de pago.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","medios_pago"); ?>
            </div>
        </div>
    </div>
</div>
