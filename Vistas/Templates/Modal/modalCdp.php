<div v-show="isModalCdp" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar certificados de disponibilidad presupuestal (CDP)</h5>
                <button type="button" @click="isModalCdp=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control w-50">
                        <label class="form-label" for="">Area</label>
                        <select v-model="selectArea" @change="getSearch(1,'cdp')">
                            <option value="0">Todas</option>
                            <option v-for="area in arrAreas" :value="area.codigo">{{area.nombre}}</option>
                        </select>
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Fecha inicial</label>
                        <input type="date" v-model="strFechaInicial" @change="getSearch(1,'cdp')">
                    </div>

                    <div class="form-control w-25">
                        <label class="form-label" for="">Fecha final</label>
                        <input type="date" v-model="strFechaFinal" @change="getSearch(1,'cdp')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Código</label>
                        <input type="number" v-model="strCdp" @keyup="getSearch(1,'cdp')">
                    </div>
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por objeto o BPIM" v-model="strBuscar" @keyup="getSearch(1,'cdp')" >
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'cdp')">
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
                                <th class="text-center">Código</th>
                                <th class="text-center">Fecha</th>
                                <th style="width: 50%;">Objeto</th>
                                <th class="text-center">BPIM</th>
                                <th class="text-center">Area</th>
                                <th class="text-right">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'cdp')">
                                <td class="text-center">{{data.consvigencia}}</td>
                                <td class="text-center">{{data.fecha}}</td>
                                <td>{{data.objeto}}</td>
                                <td class="text-center">{{data.bpim}}</td>
                                <td class="text-center">{{data.nombre_area}}</td>
                                <td class="text-right">{{data.valor_format}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","cdp")?>
            </div>
        </div>
    </div>
</div>
