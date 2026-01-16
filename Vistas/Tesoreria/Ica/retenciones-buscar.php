
<?php headerAdmin($data);?>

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
        <label class="form-label">No. Reporte:</label>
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
                <th>No. Reporte</th>
                <th>Descripción</th>
                <th>Tercero</th>
                <th>CC/NIT</th>
                <th>Fecha</th>
                <th>Valor</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/Tesoreria/Ica/Retenciones/ver/'+data.id">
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
                    <div class="d-flex justify-center" v-if="data.estado != 'P' && data.cuotas_pagas <= 0">
                        <div class="d-flex align-items-center" >
                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data)">
                                <span></span>
                            </label>
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>