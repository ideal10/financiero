<?php headerAdmin($data);?>
<input type="hidden" value = "1" ref="tipoPago">
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Fecha Inicial:</label>
        <input type="date" v-model="searchFechaInicial">
    </div>
    <div class="form-control">
        <label class="form-label">Fecha Final:</label>
        <input type="date" v-model="searchFechaFinal">
    </div>
    <div class="form-control">
        <label class="form-label">Código:</label>
        <input type="text" v-model="searchCodigo">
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
                <th>Fecha</th>
                <th>Solicitud de cdp</th>
                <th>Mes</th>
                <th>Descripción</th>
                <th>Vigencia</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="viewEdit(data.id)">
                <td class="text-center">{{data.id}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center">{{data.solicitud}}</td>
                <td class="text-center">{{data.mes}}</td>
                <td>{{data.descripcion}}</td>
                <td class="text-center">{{data.vigencia}}</td>
                <td class="text-center">
                    <span :class="[data.planilla && data.estado == 'S' ? 'badge-warning' : data.estado == 'S'  ? 'badge-success' : data.estado == 'P' ? 'badge-primary' : 'badge-danger']"class="badge">
                        {{ data.planilla && data.estado == 'S' ? 'Con planilla' : data.estado == 'S' ? 'Activo'  : data.estado=='P' ? 'Pagado' : 'Anulado'}}
                    </span>
                </td>
                <td>
                    <div class="d-flex justify-center">
                        <button v-if="data.estado != 'P' && arrData[0].id == data.id && data.solicitud =='' && !data.planilla" class="btn btn-danger btn-sm" @click="changeStatus(data,1)"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg></button>
                        <button v-if="data.estado == 'S' && arrData[0].id != data.id && data.solicitud =='' && !data.planilla" class="btn btn-danger btn-sm" @click="changeStatus(data,0)"><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#5f6368"><path d="M480-80q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q54 0 104-17.5t92-50.5L228-676q-33 42-50.5 92T160-480q0 134 93 227t227 93Zm252-124q33-42 50.5-92T800-480q0-134-93-227t-227-93q-54 0-104 17.5T284-732l448 448Z"/></svg></button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
