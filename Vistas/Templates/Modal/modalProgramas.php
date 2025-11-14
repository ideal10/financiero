<div v-show="isModalProgramas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar programas</h5>
                <button type="button" @click="isModalProgramas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre o codigo" v-model="strBuscar" @keyup="getSearch(1,'programas')" >
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'programas')">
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
                            <tr>
                                <th>Código</th>
                                <th>Programa</th>
                                <th>Código subprograma</th>
                                <th>Subprograma</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'programas')">
                                <td>{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                                <td>{{data.codigo_subprograma}}</td>
                                <td>{{data.nombre_subprograma}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","programas")?>
            </div>
        </div>
    </div>
</div>
