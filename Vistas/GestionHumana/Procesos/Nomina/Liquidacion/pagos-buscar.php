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
                        {{ data.planilla && data.estado == 'S' ? 'Con planilla' : data.estado == 'S' ? 'Activo'  : data.estado=='P' ? 'Aprobado' : 'Anulado'}}
                    </span>
                </td>
                <td>
                    <div class="d-flex justify-center gap-2">
                        <button type="button" @click="exportData('pdf',data.id)" class="btn btn-sm btn-white btn-white-hover d-flex justify-between align-items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path></svg>
                        </button>
                        <button type="button" @click="exportData('excel',data.id)" class="btn btn-sm btn-white btn-white-hover d-flex justify-between align-items-center">
                            <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path></svg>
                        </button>
                    <?php if(checkPermiso("d","gestion-humana/procesos/nomina/menu")){?>
                        <button v-if="data.estado == 'S' && data.solicitud =='' && !data.planilla" class="btn btn-danger btn-sm" @click="changeStatus(data,0)"><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#5f6368"><path d="M480-80q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q54 0 104-17.5t92-50.5L228-676q-33 42-50.5 92T160-480q0 134 93 227t227 93Zm252-124q33-42 50.5-92T800-480q0-134-93-227t-227-93q-54 0-104 17.5T284-732l448 448Z"/></svg></button>
                    <?php }?>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
