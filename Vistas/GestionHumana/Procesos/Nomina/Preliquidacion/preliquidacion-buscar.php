<?php headerAdmin($data);?>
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
                <th>Mes</th>
                <th>Vigencia</th>
                <th>Descripcion</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/preliquidacion/ver/'+data.id">
                <td class="text-center">{{data.id}} </td>
                <td>{{data.fecha}}</td>
                <td>{{data.mes}}</td>
                <td class="text-center">{{data.vigencia}}</td>
                <td>{{data.descripcion}}</td>
                <td class="text-center">
                    <span :class="[data.estado == 'S' && data.prenomina == 0  ? 'badge-success' : data.estado == 'S' && data.prenomina > 0 ? 'badge-warning' : 'badge-danger']"class="badge">{{ data.estado == 'S' && data.prenomina == 0  ? 'Activo' : data.estado == 'S' && data.prenomina > 0 ? 'Liquidado' : 'Inactivo' }}</span>
                </td>
                <td>
                    <div class="d-flex justify-center" >
                        <?php if(checkPermiso("u","gestion-humana/procesos/nomina/menu")){?>
                        <div class="d-flex align-items-center ms-1 me-1" v-if="data.prenomina == 0">
                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data)">
                                <span></span>
                            </label>
                        </div>
                        <?php }?>
                        <?php if(checkPermiso("d","gestion-humana/procesos/nomina/menu")){?>
                        <button v-if="data.prenomina == 0 && arrData[0].id == data.id" type="button" @click="delData(data)" class="ms-1 me-1 btn btn-sm btn-danger btn-danger-hover d-flex justify-between align-items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                        </button>
                        <?php }?>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>