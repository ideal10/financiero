<div v-show="isModalOrdenes" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar obligaciones con saldo pendiente</h5>
                <button type="button" @click="isModalOrdenes=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <label class="form-label">Obligación:</label>
                        <input type="search" v-model="strModalOrden" placeholder="N° obligación" @keyup.enter="getSearch(1,'ordenes')">
                    </div>
                    <div class="form-control justify-between">
                        <label class="form-label">Tercero o concepto:</label>
                        <input type="search" v-model="strModalBuscar" placeholder="Documento, nombre o detalle" @keyup.enter="getSearch(1,'ordenes')">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Por página:</label>
                        <select v-model="selectPorPagina" @change="getSearch(1,'ordenes')">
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
                        <button type="button" @click="getSearch(1,'ordenes')" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>N° Obligación</th>
                                <th>Vigencia</th>
                                <th>RP</th>
                                <th>Tercero</th>
                                <th>Detalle</th>
                                <th>Valor obligación</th>
                                <th>Pagado</th>
                                <th>Saldo bruto</th>
                                <th>Saldo neto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="data.id_orden ?? index" @dblclick="selectItem(data,'ordenes')" class="cursor-pointer">
                                <td class="text-center">{{data.id_orden}}</td>
                                <td class="text-center">{{data.vigencia}}</td>
                                <td class="text-center">{{data.id_rp}}</td>
                                <td>{{data.tercero}} - {{data.nombre}}</td>
                                <td>{{data.conceptorden}}</td>
                                <td class="text-right">{{$formatNumber($parseDecimal(data.valor_bruto))}}</td>
                                <td class="text-right">{{$formatNumber($parseDecimal(data.pagado_bruto))}}</td>
                                <td class="text-right fw-bold">{{$formatNumber($parseDecimal(data.saldo_bruto))}}</td>
                                <td class="text-right">{{$formatNumber($parseDecimal(data.saldo_neto))}}</td>
                            </tr>
                            <tr v-if="arrData.length === 0 && !isLoading">
                                <td colspan="9" class="text-center fw-bold">No se encontraron obligaciones disponibles.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","ordenes"); ?>
            </div>
        </div>
    </div>
</div>
