<?php 
    headerAdmin($data);
    getModal("Presupuesto/modalCpcServicios");
?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Buscar</label>
            <input type="search" v-model="filtroBusqueda" placeholder="Buscar por rubro o nombre">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Dependencia <span class="text-danger fw-bolder">*</span></label>
            <select v-model="codigoDependencia" @change="cambioSeleccion">
                <option value="" disabled>Seleccione</option>
                <option v-for="item in arrDependencias" :value="item.codigo">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
                <button type="button" class="btn btn-primary" @click="getCuentasIngresos()">Buscar cuentas</button>
            </div>
        </div>  
    </div>

    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Rubro</th>
                <th>Nombre</th>
                <th>Acciones</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item,index) in arrCuentas" :key="index" :class="item.tipo == 'A' ? 'fw-bold' : ''">
                <td class="text-left">{{ item.rubro }}</td>
                <td class="text-left">{{ item.nombre }}</td>
                <td>
                    <?php if (checkPermiso("w")) { ?>
                        <div class="d-flex align-items-center" style="justify-content: center;" v-if="item.tipo == 'C' && item.codigo_auxiliar == null">
                            <boton btn="editar" @click="getCuentasAuxiliares(item.rubro)">Editar</boton>
                        </div>
                    <?php } ?>
                </td>

                <td>
                    <?php if (checkPermiso("w")) { ?>
                        <div class="d-flex align-items-center" style="justify-content: center;" v-if="item.tipo == 'C'">
                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" v-model="item.checkCuenta" @change="cambioSeleccionCuenta(item)"> 
                                <span></span>
                            </label>
                        </div>
                    <?php } ?>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<div v-show="isModalCuentasSeleccionadas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Catalogo de ingresos para la entidad</h5>
                <boton btn="excel" @click="exportData('excel')">Exportar Excel</boton>
                <button type="button" @click="isModalCuentasSeleccionadas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Rubro</th>
                                <th>Nombre</th>
                                <th>Tipo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrCuentasSeleccionadas" :key="index" :class="item.tipo == 'A' ? 'fw-bold' : ''">
                                <td>{{item.codigo}}</td>
                                <td>{{item.nombre}}</td>
                                <td>{{item.tipo}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalCreaCuentas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cuentas auxiliares agregadas</h5>
                <button type="button" @click="isModalCreaCuentas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-between">
                    <div class="form-control w-25">
                        <label for="labelCheckCpc" class="me-2">¿Tiene CPC? </label>
                        <label for="labelCheckCpc" class="form-switch">
                            <input type="checkbox" id="labelCheckCpc" v-model="isCheckCpc" @click="arrCuentasAuxiliares=[]">
                            <span></span>
                        </label>
                    </div>
                    <div class="form-control" v-if="isCheckCpc">
                        <label class="form-label mb-0" for="">CPC <span class="text-danger fw-bolder">*</span>:</label>
                        <input type="text" class="bg-warning cursor-pointer" :value="objCpc.codigo" readonly @dblclick="isModalCpcServicios=true;getSearch(1,'banco_proyectos');">
                    </div>
                    <div class="form-control justify-between text-center w-25">
                        <label class="form-label m-0" for=""></label>
                            <button type="button" class="btn btn-primary" @click="agregaCuentaAuxiliar">Agregar auxiliar</button>
                        </div>
                    </div>  
                    <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr>
                                    <th class="w-25">Rubro</th>
                                    <th>Nombre</th>
                                    <th>Opciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item,index) in arrCuentasAuxiliares" :key="index">
                                    <td>{{item.rubro}}</td>
                                    <td>
                                        <div class="form-control">
                                            <input type="text" v-model="item.nombre">
                                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-center gap-2">
                                            <boton btn="eliminar" @click="eliminaCuentaAuxiliar(index)"></boton>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-end gap-2 p-1">
                <button type="button" class="btn btn-primary" @click="saveCuentasAuxiliares">Guardar</button>
                <button type="button" class="btn btn-danger" @click="isModalCreaCuentas=false;">Cerrar</button>
            </div>  
        </div>
    </div>
</div>



<?php footerAdmin($data);?>