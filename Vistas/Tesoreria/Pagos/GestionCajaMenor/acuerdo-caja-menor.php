<?php 
    headerAdmin($data); 
?>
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
                <label class="form-label">Numero:</label>
                <input type="text" v-model="filtroNumeroAcuerdo">
            </div>
            <div class="form-control">
                <label class="form-label">Acto Administrativo :</label>
                <input type="text" v-model="filtroDetalleAcuerdo">
                
            </div>
            <div class="form-control">
                <label class="form-label">Estados:</label>
                <select v-model="strEstado">
                    <option value="">Todo</option>
                    <option value="S" class="text-success fw-bold">Activo</option>
                    <option value="N" class="text-danger fw-bold">Anulado</option>
                </select>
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
        
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 20%;">No Acuerdo</th>
                    <th style="width: 30%;">Acto Administrativo</th>
                    <th style="width: 10%;">Fecha</th>
                    <th style="width: 20%;">Valor</th>
                    <th style="width: 10%;">Estado</th>
                    <th style="width: 10%;">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="viewEdit(data.id_acuerdo)">
                    <td class="text-center">{{data.consecutivo}}</td>
                    <td class="text-left">{{data.detalle_acuerdo}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td style="text-align: right;">{{$formatNumber(data.valor)}}</td>
                    <td class="text-center">
                        <span class="badge" :class="data.estado == 'S' ? 'badge-success' : 'badge-danger'">
                            {{data.estado == "S" ? "Activo" : "Anulado"}}
                        </span>
                    </td>
                    
                    <td>                         
                        <?php if (checkPermiso("u", "tesoreria/pagos/gestion-caja-menor/menu")) { ?>
                            <div class="d-flex align-items-center" style="justify-content: center;" v-if="data.estado == 'S'">
                                <boton btn="editar" @click="getDatos(data.id_acuerdo)"></boton>
                            </div>
                        <?php } ?>                            
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-show="isModalCrearAcuerdo" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Agregar Acto Administrativo</h5>
                    <button type="button" @click="isModalCrearAcuerdo = false"  class="btn btn-close">
                        <div></div>
                        <div></div>
                    </button>
                </div>

                <div class="modal-body">

                    <div class="w-100">
                        <div class= "d-flex">
                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                                    <input type="date" v-model="strFecha">
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
                                </div>
                            </div>                     
                            <div class="form-control">
                                    <label class="form-label">Numero Acuerdo <span class="text-danger fw-bolder">*</span>:</label>
                                    <input type="text" v-model="txtNumeroAcuerdo">
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.numero" :key="index">{{data}}</li></ul>
                            </div>
                            <div class="form-control">
                                    <label class="form-label">Valor <span class="text-danger fw-bolder">*</span>:</label>
                                    <input type="text" @input = "formatInputNumber(this, 'valor_formato', 'valor')" v-model="valor_formato" class="text-right">
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor" :key="index">{{data}}</li></ul>
                            </div>
                        </div>
                        <div class="d-flex">
                            <div class="d-flex w-100">

                                <div class="d-flex w-100">    
                                    <div class="form-control">
                                        <label class="form-label">Acto Administrativo <span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" v-model="txtDetalleAcuerdo">
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
                                        
                                    </div>
                                </div>
                                <div class="form-control justify-between w-30">
                                    <label class= "form-label"> &nbsp;</label>
                                     <div class="d-flex justify-center gap-2 p-1">
                                        <button type="button" class="btn btn-primary" @click="guardar">Guardar</button>
                                        <button type="button" class="btn btn-danger" @click="isModalCrearAcuerdo=false;">Cerrar</button>
                                    </div>  
                                    
                                </div>

                            </div>  
                            
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <div v-show="isModalEditarAcuerdo" class="modal">
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Editar Acto Administrativo</h5>
                    <button type="button" @click="isModalEditarAcuerdo = false"  class="btn btn-close">
                        <div></div>
                        <div></div>
                    </button>
                </div>

                <div class="modal-body">

                    <div class="w-100">
                        <div class= "d-flex">
                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                                    <input type="date" v-model="objAcuerdo.fecha">
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
                                </div>
                            </div>                     
                            <div class="form-control">
                                    <label class="form-label">Numero Acuerdo <span class="text-danger fw-bolder">*</span>:</label>
                                    <input type="text" v-model="objAcuerdo.consecutivo">
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.numero" :key="index">{{data}}</li></ul>
                            </div>
                            <div class="form-control">
                                    <label class="form-label">Valor <span class="text-danger fw-bolder">*</span>:</label>
                                    <input type="text" @input = "formatInputNumber(this, 'valor_formato', 'valor')" v-model="objAcuerdo.valor" class="text-right">
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor" :key="index">{{data}}</li></ul>
                            </div>
                        </div>
                        <div class="d-flex">
                            <div class="d-flex w-100">

                                <div class="d-flex w-100">    
                                    <div class="form-control">
                                        <label class="form-label">Acto Administrativo <span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="text" v-model="objAcuerdo.detalle_acuerdo">
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
                                    </div>
                                </div>
                                <div class="form-control justify-between w-50">
                                    <label class= "form-label"> &nbsp;</label>
                                     <div class="d-flex justify-center gap-2 p-1">
                                        <button type="button" class="btn btn-primary" @click="updateCabecera">Guardar</button>
                                        <?php  if(checkPermiso("d", "tesoreria/pagos/gestion-caja-menor/menu")){ ?>
                                            <div class="d-flex justify-center" v-if="objAcuerdo.estado == 'S'">
                                                <boton btn="anular" @click="anular(objAcuerdo)">Anular</boton>
                                            </div>
                                        <?php } ?>
                                        <button type="button" class="btn btn-danger" @click="isModalEditarAcuerdo=false;">Cerrar</button>
                                    </div>  
                                </div>

                            </div>  
                            
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

</div>    
<?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>