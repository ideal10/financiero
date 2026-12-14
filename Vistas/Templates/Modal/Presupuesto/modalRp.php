<div v-show="isModalRps" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar registros presupuestales</h5>
                <button type="button" @click="isModalRps=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <label class="form-label" for="">Por RP:</label>
                        <input type="search" v-model="strCodigo" @keyup.enter="getSearch(1,'rps')" >
                    </div>
                    <div class="form-control justify-between">
                        <label class="form-label" for="">Por CDP:</label>
                        <input type="search" v-model="strCodigoCdp" @keyup.enter="getSearch(1,'rps')" >
                    </div>
                    <div class="form-control justify-between">
                        <label class="form-label" for="">Por tercero o detalle:</label>
                        <input type="search" v-model="strBuscar" @keyup.enter="getSearch(1,'rps')" >
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'rps')">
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
                        <button type="button" @click="getSearch(1,'rps')" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>RP</th>
                                <th>CDP</th>
                                <th>Tercero</th>
                                <th>Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'rps')">
                                <td>{{data.rp}}</td>
                                <td>{{data.cdp}}</td>
                                <td>{{data.cedulanit+" - "+data.nombre}}</td>
                                <td>{{data.detalle}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","rps")?>
            </div>
        </div>
    </div>
</div>