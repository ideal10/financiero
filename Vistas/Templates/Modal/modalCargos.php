<div v-show="isModalCargo" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar cargos</h5>
                <button type="button" @click="isModalCargo=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre o documento" v-model="strBuscar" @keyup="getSearch(1,'cargos')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getSearch(1,'cargos')">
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
                                <th>Código</th>
                                <th>Dependencia</th>
                                <th>Cargo</th>
                                <th>CC/NIT</th>
                                <th>Nombre</th>
                                <th>Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'cargos')">
                                <td class="text-center">{{data.codigo}}</td>
                                <td>{{data.dependencia}}</td>
                                <td>{{data.nombre}}</td>
                                <td>{{data.cedulanit}}</td>
                                <td>{{data.nombre_tercero}}</td>
                                <td class="text-right">{{formatNum(data.valor)}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","cargos")?>
            </div>
        </div>
    </div>
</div>
