<div v-show="isModalNominasAprobadas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar nominas aprobadas</h5>
                <button type="button" @click="isModalNominasAprobadas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Fecha Inicial:</label>
                        <input type="date" v-model="strFechaInicial" @change="getSearch(1,'nominas')">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Fecha Final:</label>
                        <input type="date" v-model="strFechaFinal" @change="getSearch(1,'nominas')">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Código:</label>
                        <input type="number" v-model="strCodigo" @keyup="getSearch(1,'nominas')">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Liquidación:</label>
                        <input type="number" v-model="strLiquidacion" @keyup="getSearch(1,'nominas')">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'nominas')">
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
                                <th>Fecha</th>
                                <th>Liquidación</th>
                                <th>Solicitud</th>
                                <th>CDP</th>
                                <th>RP</th>
                                <th>Tercero</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'nominas')">
                                <td class="text-center">{{data.id}}</td>
                                <td class="text-center">{{data.fecha}}</td>
                                <td class="text-center">{{data.nomina}}</td>
                                <td class="text-center">{{data.solicitud}}</td>
                                <td class="text-center">{{data.cdp}}</td>
                                <td class="text-center">{{data.rp}}</td>
                                <td>{{data.codigo+"-"+data.nombre}}</td>
                                <td>{{data.descripcion}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","nominas")?>
            </div>
        </div>
    </div>
</div>
