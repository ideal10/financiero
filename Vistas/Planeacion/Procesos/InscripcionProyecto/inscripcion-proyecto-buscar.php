<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Código:</label>
        <input type="text" v-model="intConsecutivo">
    </div>
    <div class="form-control">
        <label class="form-label">BPIN:</label>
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
                <th>PDT</th>
                <th>BPIN</th>
                <th>Nombre</th>
                <th>Seccion</th>
                <th>Dependencia</th>
                <th>Sector</th>
                <th>Programa</th>
                <th>Fecha</th>
                <th>Vigencia</th>
                <th>Valor</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="view(data.id)"> 
                <td class="text-center">{{data.id}}</td>
                <td>{{data.nombre_plan+" "+data.periodo}}</td>
                <td>{{data.bpin}}</td>
                <td>{{data.objeto}}</td>
                <td>{{data.seccion +"-"+data.nombre_seccion}}</td>
                <td>{{data.dependencia +"-"+data.nombre_dependencia}}</td>
                <td>{{data.sector+"-"+data.nombre_sector}}</td>
                <td>{{formatCodigo(data.programa,[2,2])+"-"+data.nombre_programa}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center">{{data.vigencia}}</td>
                <td class="text-right">{{formatMoney(data.valor)}}</td>
                <td class="text-center">
                    <span :class="[data.estado_inscripcion == 'S'  ? 'badge-success' : data.estado_inscripcion == 'A' ? 'badge-warning' : 'badge-danger']" class="badge">
                        {{ data.estado_inscripcion == 'S' ? 'Activo' : data.estado_inscripcion == 'A' ? 'Con certificado' : 'Anulado' }}
                    </span>
                </td>
                <td>
                   <div class="d-flex gap-2">
                        <app-button btn="editar" @click="view(data.id)"></app-button>
                        <?php if(checkPermiso("d")){?> <app-button btn="eliminar" v-if="data.estado_inscripcion == 'S'" @click="changeStatus(data.id)"></app-button> <?php }?>
                   </div> 
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
