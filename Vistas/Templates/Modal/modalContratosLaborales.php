<div v-show="isModalContratosLaborales" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar contratos laborales</h5>
                <button type="button" @click="isModalContratosLaborales=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label" for="">Código:</label>
                        <input type="text" v-model="strCodigo" @keyup="getSearch(1,'contratos_laborales')">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Documento:</label>
                        <input type="text" v-model="strTercero" @keyup="getSearch(1,'contratos_laborales')">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Tipo de contrato:</label>
                        <select v-model="selectTipoContrato" @change="getSearch(1,'contratos_laborales')">
                            <option value="">Todo</option>
                            <option value="1">Indefinido</option>
                            <option value="2">Fijo</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Nombre:</label>
                        <input type="text" v-model="strBuscar" @keyup="getSearch(1,'contratos_laborales')">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'contratos_laborales')">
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
                                <th>Tercero</th>
                                <th>Nombre tercero</th>
                                <th>Fecha inicio</th>
                                <th>Fecha fin</th>
                                <th>Tipo contrato</th>
                                <th>Renovación automática</th>
                                <th>Cargo</th>
                                <th>Salario</th>
                                <th>Periodo de pago</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'contratos_laborales')">
                                <td class="text-center">{{data.id}}</td>
                                <td>{{data.tercero}}</td>
                                <td>{{data.nombre_tercero}}</td>
                                <td class="text-center">{{data.fecha_inicial}}</td>
                                <td class="text-center">{{data.fecha_final}}</td>
                                <td>{{data.tipo}}</td>
                                <td class="text-center">{{data.automatico}}</td>
                                <td>{{data.nombre_cargo}}</td>
                                <td class="text-right">{{formatMoney(data.salario)}}</td>
                                <td>{{data.nombre_periodo}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","contratos_laborales")?>
            </div>
        </div>
    </div>
</div>
