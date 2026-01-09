<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Código:</label>
        <input type="text" v-model="strCodigo">
    </div>
    <div class="form-control">
        <label class="form-label">Bpin:</label>
        <input type="text" v-model="strBuscar">
    </div>
    <div class="form-control">
        <label class="form-label">Sector:</label>
        <input type="text" v-model="strSector">
    </div>
    <div class="form-control">
        <label class="form-label">Programa:</label>
        <input type="text" v-model="strPrograma">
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

<div class="overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Solicitud</th>
                <th>Fecha certificado</th>
                <th>Objeto</th>
                <th>BPIN</th>
                <th>Vigencia</th>
                <th>Sector</th>
                <th>Programa</th>
                <th>Total certificado</th>
                <th>estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="view(data.consecutivo)"> 
                <td class="text-center">{{data.consecutivo}}</td>
                <td class="text-center">{{data.solicitud}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td>{{data.objeto}}</td>
                <td>{{data.bpin+"-"+data.nombre_proyecto}}</td>
                <td class="text-center">{{data.vigencia}}</td>
                <td>{{data.sector+"-"+data.nombre_sector}}</td>
                <td>{{formatCodigo(data.programa,[2,2])+"-"+data.nombre_sector}}</td>
                <td class="text-right">{{formatMoney(data.total)}}</td>
                <td class="text-center">
                    <span :class="[data.estado == 'CE'  ? 'badge-success' : 'badge-danger']" class="badge">
                        {{ data.estado == 'CE' ? 'Activo' : 'Anulado' }}
                    </span>
                </td>
                <td>
                   <div class="d-flex justify-center gap-2">
                        <app-button btn="editar" @click="view(data.consecutivo)"></app-button>
                        <?php if(checkPermiso("d")){?> <app-button btn="eliminar" v-if="data.estado == 'CE'" @click="changeStatus(data.consecutivo)"></app-button> <?php }?>
                   </div> 
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
