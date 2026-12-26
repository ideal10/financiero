<div v-show="isModalRubroIngreso" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar rubros de ingresos</h5>
                <button type="button" @click="isModalRubroIngreso=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Rubro completo o una parte, nombre o fuente" v-model="strBuscar" @keyup="getSearch(1,'rubro_ingreso')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getSearch(1,'rubro_ingreso')">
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
                            <tr class="text-center">
                                <th>CCPET</th>
                                <th>Fuente</th>
                                <th>Dependencia</th>
                                <th>Vigencia</th>
                                <th>Medio pago</th>
                                <th>Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'rubro_ingreso')">
                                <td>{{data.codigo+" - "+data.nombre}}</td>
                                <td>{{data.fuente+" - "+data.nombre_fuente}}</td>
                                <td class="text-nowrap">{{data.dependencia+" - "+data.nombre_dependencia}}</td>
                                <td class="text-nowrap">{{data.vigencia+" - "+data.nombre_vigencia}}</td>
                                <td class="text-center">{{data.medio_pago}}</td>
                                <td class="text-right">{{data.saldo_format}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","rubro_ingreso")?>
            </div>
        </div>
    </div>
</div>
