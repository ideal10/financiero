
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
                <th>Anular</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/tesoreria/ica/retenciones/ver/'+data.id">
                <td class="text-center">{{data.id}}</td>
                <td>{{data.concepto}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-center">{{data.tercero}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-right">{{viewFormatNumber(data.valor)}}</td>
                <td>
                    <span :class="data.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ data.estado == 'S' ? 'Activo' : 'Anulado' }}
                    </span>
                </td>
                <td>
                    <div class="d-flex justify-center" v-if="data.estado == 'S'">
                        <button type="button" @click="anular(data)" class="btn btn-sm btn-danger btn-danger-hover d-flex justify-between align-items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                        </button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>