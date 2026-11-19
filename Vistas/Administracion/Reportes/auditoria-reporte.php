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
            <div class="modal-body overflow-auto max-vh-50">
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
                <select v-model="modulo" @change="cambiarModulo">
                    <option value="">Todo</option>
                    <option v-for="item in arrModulos" :value="item.id_modulo" >{{item.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Funcion:</label>
                <select v-model="funcion">
                    <option value="">Todo</option>
                    <option v-for="item in arrFunciones" :value="item" >{{item}}</option>
                </select>
                <!-- <multiselect
                    v-model="funcion"
                    @update:model-value="seleccionarFuncion"
                    placeholder="Seleccione una función"
                    :options="arrFunciones"
                    :searchable="true"
                    :allow-empty="true"
                    :show-labels="false">
                </multiselect> -->
            </div>
            <div class="form-control">
                <label class="form-label">Buscar:</label>
                <input v-model="usuario" placeholder="Usuario, documento o rol">
            </div>
            <div class="form-control">
                <label class="form-label">Consecutivo:</label>
                <input v-model="consecutivo">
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

    <div ref="tabla" class="nav-tabs p-1" >
        <div class="nav-item active" @click="showTab(1)">Reporte</div>
        <div class="nav-item"  @click="showTab(2)">Graficas Indicadores Auditoria </div>
    </div>

    <div ref="rTabsContent" class="nav-tabs-content">
        <div class="nav-content active ">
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
        </div>
    
        <div class="nav-content">
        
            <div class="d-flex w-100 justify-center">
                
                <div class="w-30 cursor-pointer cards mb-3 ">
                    <div class="d-flex align-items-center p-2">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="35px" viewBox="0 0 640 640">
                                <path fill="#4a90c2" d="M80 480L80 224L560 224L560 480C560 488.8 552.8 496 544 496L352 496C352 451.8 316.2 416 272 416L208 416C163.8 416 128 451.8 128 496L96 496C87.2 496 80 488.8 80 480zM96 96C60.7 96 32 124.7 32 160L32 480C32 515.3 60.7 544 96 544L544 544C579.3 544 608 515.3 608 480L608 160C608 124.7 579.3 96 544 96L96 96zM240 376C270.9 376 296 350.9 296 320C296 289.1 270.9 264 240 264C209.1 264 184 289.1 184 320C184 350.9 209.1 376 240 376zM408 272C394.7 272 384 282.7 384 296C384 309.3 394.7 320 408 320L488 320C501.3 320 512 309.3 512 296C512 282.7 501.3 272 488 272L408 272zM408 368C394.7 368 384 378.7 384 392C384 405.3 394.7 416 408 416L488 416C501.3 416 512 405.3 512 392C512 378.7 501.3 368 488 368L408 368z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Total Acciones</h2>
                            <h1 class="fs-3">{{formatonumero(arrIndicadores.totalAcciones)}}</h1>
                            <p>Acciones registradas.</p>
                        </div>
                    </div>   
                </div>

                 <div class="w-30 cursor-pointer cards mb-3 ">
                    <div class="d-flex align-items-center p-2">
                        <div class="me-2 p-2">
                            <svg xmlns="http://www.w3.org/2000/svg" height="35px" viewBox="0 0 640 640">
                                <path fill="#d6b866" d="M256 96C256 78.3 270.3 64 288 64L352 64C369.7 64 384 78.3 384 96L384 160C384 177.7 369.7 192 352 192L288 192C270.3 192 256 177.7 256 160L256 96zM288 448L352 448C369.7 448 384 462.3 384 480L384 544C384 561.7 369.7 576 352 576L288 576C270.3 576 256 561.7 256 544L256 480C256 462.3 270.3 448 288 448zM480 448L544 448C561.7 448 576 462.3 576 480L576 544C576 561.7 561.7 576 544 576L480 576C462.3 576 448 561.7 448 544L448 480C448 462.3 462.3 448 480 448zM384 256L448 256C465.7 256 480 270.3 480 288L480 352C480 369.7 465.7 384 448 384L384 384C366.3 384 352 369.7 352 352L352 288C352 270.3 366.3 256 384 256zM201.4 252.1C213.9 239.6 234.2 239.6 246.7 252.1L292 297.4C304.5 309.9 304.5 330.2 292 342.7L246.7 388C234.2 400.5 213.9 400.5 201.4 388L156.1 342.6C143.6 330.1 143.6 309.8 156.1 297.3L201.4 252zM96 448L160 448C177.7 448 192 462.3 192 480L192 544C192 561.7 177.7 576 160 576L96 576C78.3 576 64 561.7 64 544L64 480C64 462.3 78.3 448 96 448z"/>
                            </svg>
                        </div>
                        <div>
                            <h2 class="fs-3 fw-bold m-0">Modulo más activo</h2>
                            <h1 class="fs-3" >{{formatonumero(arrIndicadores.moduloActivo)}}</h1>
                            <p>Modulo con más acciones.</p>
                        </div>
                    </div>   
                </div>

                
            </div>

           
                
            <div class="d-flex w-100 justify-center">
                <div class="w-50 justify-center m-4">
                    <h2 style="text-align: center;">Comparación Acumulada Definitivo vs Compromisos vs Obligaciones vs Pagos</h2>
                    <div class="d-flex w-100 justify-center">
                        <div class="w-100 h-100">
                            <div class="w-100">
                                <line-chart2 :gastos="arrGastos"></line-chart2>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w-50 justify-center m-4">
                    <h2 style="text-align: center;">Comparación Mensual Compromisos vs Obligaciones vs Pagos</h2>
                <div class="d-flex w-100 justify-center">
                        <div class="w-100 h-100">
                            <div class="w-100">
                                <line-chart3 :datos-mensuales="arrDatosMensuales"></line-chart3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>   
             
                     
        </div>
                  
    </div>
</div>

    


<?php footerAdmin($data); ?>