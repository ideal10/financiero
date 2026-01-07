<div v-show="isModalBancoProyectos" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar proyectos BPIN</h5>
                <button type="button" @click="isModalBancoProyectos=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label" for="">Sector:</label>
                        <select v-model="strSector" @change="strPrograma='';getSearch(1,'banco_proyectos');">
                            <option value="">Seleccione</option>
                            <option :value="data.codigo" v-for="(data,index) in arrSectores" :key="index">{{data.codigo+"-"+data.nombre}}</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Programa:</label>
                        <select v-model="strPrograma" @change="getSearch(1,'banco_proyectos')">
                            <option value="">Seleccione</option>
                            <option :value="data.codigo" v-for="(data,index) in arrProgramas" :key="index">{{data.codigo+"-"+data.nombre}}</option>
                        </select>
                    </div>
                    <div class="form-control justify-between">
                        <label class="form-label" for="">BPIN:</label>
                        <input type="search" v-model="strBuscar" @keyup="getSearch(1,'banco_proyectos')" >
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'banco_proyectos')">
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
                                <th>PDT</th>
                                <th>BPIN</th>
                                <th>Objeto</th>
                                <th>Seccion</th>
                                <th>Dependencia</th>
                                <th>Sector</th>
                                <th>Programa</th>
                                <th>Subprograma</th>
                                <th>Fecha de registro</th>
                                <th>Fecha de actualizacion</th>
                                <th>Inscrito</th>
                                <th>Estado de proyecto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'banco_proyectos')">
                                <td class="text-center">{{data.id}}</td>
                                <td>{{data.nombre_plan+" "+data.periodo}}</td>
                                <td>{{data.bpin}}</td>
                                <td>{{data.objeto}}</td>
                                <td>{{data.seccion +"-"+data.nombre_seccion}}</td>
                                <td>{{data.dependencia +"-"+data.nombre_dependencia}}</td>
                                <td>{{data.sector+"-"+data.nombre_sector}}</td>
                                <td>{{data.programa+"-"+data.nombre_programa}}</td>
                                <td>{{data.subprograma+"-"+data.nombre_subprograma}}</td>
                                <td class="text-center">{{data.fecha_registro}}</td>
                                <td class="text-center">{{data.fecha_actualizacion}}</td>
                                <td class="text-center">
                                    <span :class="[data.inscrito == '1' ? 'badge-success' : 'badge-danger']" class="badge">
                                        {{ data.inscrito == 1 ? "Inscrito" : "No inscrito"}}
                                    </span>    
                                </td>
                                <td class="text-center">{{data.estado_proyecto}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","banco_proyectos")?>
            </div>
        </div>
    </div>
</div>
