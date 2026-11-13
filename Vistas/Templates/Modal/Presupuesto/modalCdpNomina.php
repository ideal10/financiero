<div v-show="isModalCdpNomina" class="modal z-2">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar certificado de disponibilidad presupuestal</h5>
                <button type="button" @click="isModalCdpNomina=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre" v-model="strBuscar" @keyup="getSearch(1,'cdps_nomina')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getSearch(1,'cdps_nomina')">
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
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th class="text-center">Código</th>
                                <th>Objeto</th>
                                <th class="text-right">Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-if="arrData.length == 0">
                                <td colspan="3" class="text-center">No hay CDPs de nómina disponibles</td>
                            </tr>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'cdps_nomina')">
                                <td class="text-center">{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                                <td class="text-right">{{$viewFormatNumber(data.saldo)}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","cdps_nomina")?>
            </div>
        </div>
    </div>
</div>
