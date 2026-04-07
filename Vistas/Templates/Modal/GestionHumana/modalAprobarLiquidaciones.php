<div v-show="isModalAprobarLiquidacion" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar liquidaciones</h5>
                <button type="button" @click="isModalAprobarLiquidacion=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar" v-model="strBuscar" @keyup="getSearch(1,'aprobar_liquidaciones')" >
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'aprobar_liquidaciones')">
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
                                <th>Liquidación</th>
                                <th>Descripción</th>
                                <th>Vigencia</th>
                                <th>Fecha</th>
                                <th>Total solicitud</th>
                                <th>Total cdp</th>
                                <th>Total rp</th>
                            </tr>
                        </thead>
                        <tbody>
                            
                            <tr v-if="arrData.length == 0">
                                <td colspan="7" class="text-center fw-bold" >Recuerde que para aprobar una liquidación debe tener Solicitud, CDP y RP</td>
                            </tr>
                            <tr v-else v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'aprobar_liquidaciones')">
                                <td class="text-center">{{data.nomina}}</td>
                                <td>{{data.descripcion}}</td>
                                <td class="text-center">{{data.vigencia}}</td>
                                <td class="text-center">{{data.fecha_formato}}</td>
                                <td class="text-right">{{formatMoney(data.total_solicitud)}}</td>
                                <td class="text-right">{{formatMoney(data.total_cdp)}}</td>
                                <td class="text-right">{{formatMoney(data.total_rp)}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","aprobar_liquidaciones")?>
            </div>
        </div>
    </div>
</div>
