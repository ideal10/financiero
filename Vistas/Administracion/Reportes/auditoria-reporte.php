<?php 
    headerAdmin($data); 
?>  

<div v-show="isModalAuditoria" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Detalle de auditoria</h5>
                <button type="button" @click="isModalAuditoria=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body overflow-auto max-vh-50 overflow-x-hidden">
                <div class="d-flex">
                    <table class="table fw-normal">
                        <tbody>
                            <tr>
                                <td>Modulo</td>
                                <td>{{arrDetalle.nombre}}</td>
                            </tr>
                            <tr>
                                <td>Opcion</td>
                                <td>{{arrDetalle.nom_opcion}}</td>
                            </tr>
                            <tr>
                                <td>Funcion</td>
                                <td>{{arrDetalle.nombre_funcion}}</td>
                            </tr>
                            <tr>
                                <td>Usuario</td>
                                <td>{{arrDetalle.nom_usu}}</td>
                            </tr>
                            <tr>
                                <td>Rol</td>
                                <td>{{arrDetalle.nom_rol}}</td>
                            </tr>
                            <tr>
                                <td>Accion</td>
                                <td>{{arrDetalle.accion}}</td>
                            </tr>
                            <tr>
                                <td>Fecha</td>
                                <td>{{arrDetalle.fecha}}</td>
                            </tr>
                            <tr>
                                <td>IP</td>
                                <td>{{arrDetalle.ip}}</td>
                            </tr>
                            <tr><td :colspan="2" class="bg-blue-light fw-bold">Detalles</td></tr>
                            <tr v-for="(data,index) in arrDetalle.auditoria.cabecera">
                                <td v-for="(det,j) in data">{{det}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div >
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th v-for="(data,index) in arrDetalle.auditoria.detalle.columnas">{{data}}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrDetalle.auditoria.detalle.contenido">
                                <td v-for="(det,j) in data">{{det}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="w-100">
    <div class="d-flex">
            <div class="form-control">
                <label class="form-label " for="">Fecha inicial:</label>
                <input type="date" v-model="strFechaInicial" >
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fecha final:</label>
                <input type="date" v-model="strFechaFinal">
            </div>
            <div class="form-control">
                <label class="form-label">Modulo:</label>
                <select v-model="modulo">
                    <option value="">Todo</option>
                    <option v-for="item in arrModulos" :value="item.id_modulo" >{{item.nombre}}</option>
                </select>
            </div>
          
            
            <div class="form-control">
                <label class="form-label">Accion:</label>
                <select v-model="accion">
                    <option value="">Todo</option>
                     <option v-for="item in arrAcciones" :value="item" >{{item}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Buscar:</label>
                <input v-model="usuario">
            </div>
            <div class="form-control">
                <label class="form-label" for="">Por página:</label>
                <select v-model="selectPorPagina">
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
                <button type="button" @click="getSearch(1)" class="btn btn-primary">Buscar</button>
            </div>
           
    </div>
</div>
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Id</th>
                    <th>Módulo</th>
                    <th>Opción</th>
                    <th>Función</th>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th>Acción</th>
                    <th>Consecutivo</th>
                    <th>Fecha</th>
                    <th>Ip</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index">
                    <td class="text-center">{{data.id}}</td>
                    <td class="text-left">{{data.nombre}}</td>
                    <td class="text-left">{{data.nom_opcion}}</td>
                    <td class="text-left">{{data.nombre_funcion}}</td>
                    <td class="text-left">{{data.nom_usu}}</td>
                    <td class="text-left">{{data.nom_rol}}</td>
                    <td class="text-center">{{data.accion}}</td>
                    <td class="text-center">{{data.consecutivo}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td class="text-left">{{data.ip}}</td>
                    <td>
                        <div class="d-flex justify-center" v-if="data.detalle != ''">
                            <app-button btn="ver" @click="view(data.id)"></app-button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>