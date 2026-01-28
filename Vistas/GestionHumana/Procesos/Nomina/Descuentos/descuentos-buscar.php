
<?php headerAdmin($data);?>
<!-- MODALES-->
<div v-show="isModal" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cargar descuentos</h5>
                <button type="button" @click="isModal=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Descargue la plantilla y llene los datos correspondientes</label>
                        <button type="button" class="btn btn-primary" @click="mypop=window.open('<?=URL?>/gestion-humana/procesos/nomina/descuentos/plantilla','','');mypop.focus();">Descargar plantilla</button>
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Seleccione el archivo y cargue</label>
                        <div class="d-flex align-items-center">
                            <input type="file" @change="getFile(this)" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel">
                            <button type="button" class="btn btn-primary w-25" @click="upload()">Cargar</button>
                        </div>
                    </div>
                </div>
                <ul class="p-0 m-0">
                    <li class="text-danger d-flex" v-for="(data,index) in arrErrores" :key="index">
                        <p class="me-2">Fila {{data.fila}}, falta:</p>
                        <p class="me-2" v-if="data.contrato ==''">contrato laboral</p>
                        <p class="me-2" v-if="data.valor ==''">valor</p>
                        <p class="me-2" v-if="data.cuotas ==''">cuotas</p>
                        <p class="me-2" v-if="data.modo_pago ==''">modo de pago</p>
                        <p class="me-2" v-if="data.retencion ==''">variable retención</p>
                        <p class="me-2" v-if="data.tipo_pago ==''">variable pago</p>
                        <p class="me-2" v-if="data.descripcion ==''">descripción</p>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label">Fecha Inicial:</label>
        <input type="date" v-model="searchFechaInicial">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Fecha Final:</label>
        <input type="date" v-model="searchFechaFinal">
    </div>
    <div class="form-control w-25">
        <label class="form-label">CC/NIT:</label>
        <input type="text" v-model="searchDocumento">
    </div>
    <div class="form-control w-25">
        <label class="form-label">No. Contrato:</label>
        <input type="number" v-model="searchContrato">
    </div>
    <div class="form-control">
        <label class="form-label">Descripcion:</label>
        <input type="text" v-model="searchDescripcion">
    </div>
    <div class="form-control w-25">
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
    <div class="form-control justify-between w-25">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Descripción</th>
                <th>CC/NIT</th>
                <th>No. Contrato</th>
                <th>Fecha</th>
                <th>Total deuda</th>
                <th>Cuotas</th>
                <th>Total pagado</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/descuentos/ver/'+data.id">
                <td class="text-center">{{data.id}}</td>
                <td>{{data.descripcion}}</td>
                <td>{{data.empleado}}</td>
                <td class="text-center">{{data.idfuncionario}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-right">{{formatNum(data.deuda)}}</td>
                <td class="text-center">{{data.cuotas_pagas+"/"+data.ncuotas}}</td>
                <td class="text-right">{{formatNum(data.total_pagado)}}</td>
                <td class="text-center">
                    <span :class="[data.cuotas_pagas > 0 && data.cuotas_pagas != data.ncuotas  ? 'badge-warning' : data.estado == 'P' ? 'badge-primary' : data.estado=='S' ? 'badge-success' : 'badge-danger']"class="badge">{{ data.cuotas_pagas > 0 && data.cuotas_pagas !=data.ncuotas ? "Pagando" : data.estado == "P" ? "Pagado" : data.estado=="S" ? "Activo" : "Inactivo" }}</span>
                </td>
                <td >
                    <?php if(checkPermiso("u","gestion-humana/procesos/nomina/menu")){?>
                    <div class="d-flex justify-center" v-if="data.estado != 'P' && data.cuotas_pagas <= 0">
                        <div class="d-flex align-items-center" >
                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data)">
                                <span></span>
                            </label>
                        </div>
                    </div>
                    <?php }?>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>