<div v-show="isModalRubro" class="modal">
    <div class="modal-dialog modal-xl" >
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar rubros de inversión</h5>
                <button type="button" @click="isModalRubro=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            
            <div class="modal-body">
                <div class="d-flex">
                    <div class="w-75 d-flex">
                        <div class="form-control">
                            <label class="form-label m-0" for="">Sector:</label>
                            <select v-model="selectSector" @change="selectPrograma='';selectProducto='';getSearch(1,'proyecto_bpin');">
                                <option value="">Seleccione</option>
                                <option :value="data.codigo" v-for="(data,index) in filterSectores" :key="index">{{data.codigo+"-"+data.nombre}}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label m-0" for="">Programa:</label>
                            <select v-model="selectPrograma" @change="selectProducto='';getSearch(1,'proyecto_bpin')">
                                <option value="">Seleccione</option>
                                <option :value="data.codigo" v-for="(data,index) in filterProgramas" :key="index">{{data.codigo+"-"+data.nombre}}</option>
                            </select>
                        </div>
                    </div>
                    <div class="w-25 d-flex">
                        <div class="form-control" >
                            <label class="form-label m-0" for="">Producto:</label>
                            <select v-model="selectProducto" @change="getSearch(1,'proyecto_bpin')">
                                <option value="" selected>Seleccione</option>
                                <option v-for="(data,index) in filterProductos" :key="index" :value="data.codigo">
                                    {{data.codigo+"-"+data.nombre}}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="d-flex">
                    <div class="w-75">
                        <div class="form-control justify-between">
                            <label class="form-label" for="">Buscar:</label>
                            <input type="search" v-model="strBuscar" @keyup="getSearch(1,'proyecto_bpin')">
                        </div>
                    </div>
                    <div class="w-25">
                        <div class="form-control">
                            <label class="form-label" for="">Por página:</label>
                            <select v-model="selectPorPagina"  @change="getSearch(1,'proyecto_bpin')">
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
                </div>
                <div class="overflow-auto max-vh-50">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Sector</th>
                                <th>Programa</th>
                                <th>Producto</th>
                                <th>Indicador</th>
                                <th>Meta</th>
                                <th>Proyecto</th>
                                <th>Dependencia</th>
                                <th>Fuente</th>
                                <th>Vigencia</th>
                                <th>Medio pago</th>
                                <th>Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'proyecto_bpin')">
                                <td>{{data.sector+" - "+data.nombre_sector}}</td>
                                <td>{{data.programa_format+" - "+data.nombre_programa}}</td>
                                <td>{{data.producto_format+" - "+data.nombre_producto}}</td>
                                <td>{{data.indicador_format+" - "+data.nombre_indicador}}</td>
                                <td>{{data.meta+" - "+data.nombre_meta}}</td>
                                <td>{{data.codigo+" - "+data.nombre}}</td>
                                <td>{{data.seccion+" - "+data.nombre_seccion}}</td>
                                <td>{{data.fuente+" - "+data.nombre_fuente}}</td>
                                <td>{{data.vigencia+" - "+data.nombre_vigencia}}</td>
                                <td class="text-center">{{data.pago}}</td>
                                <td class="text-right">{{data.saldo_format}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","proyecto_bpin")?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"  @click="isModalRubro=false;">Cerrar</button>
            </div>
        </div>
    </div>
</div>