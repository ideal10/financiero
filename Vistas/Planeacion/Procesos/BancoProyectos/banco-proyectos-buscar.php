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
    <div class="form-control">
        <label class="form-label">Subprograma:</label>
        <input type="text" v-model="strSubprograma">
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
                <th>PDT</th>
                <th>Bpin</th>
                <th>Objeto</th>
                <th>Sector</th>
                <th>Programa</th>
                <th>Subprograma</th>
                <th>Fecha de registro</th>
                <th>Fecha de actualizacion</th>
                <th>Responsable</th>
                <th>Inscrito</th>
                <th>Estado de proyecto</th>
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
                <td>{{data.sector+"-"+data.nombre_sector}}</td>
                <td>{{data.programa+"-"+data.nombre_programa}}</td>
                <td>{{data.subprograma+"-"+data.nombre_subprograma}}</td>
                <td>{{data.fecha_registro}}</td>
                <td>{{data.fecha_actualizacion}}</td>
                <td>{{data.responsable}}</td>
                <td class="text-center">{{data.inscrito == 1 ? "Si" : "No"}}</td>
                <td class="text-center">{{data.estado_proyecto}}</td>
                <td class="text-center">
                    <span :class="[data.estado == 'S' ? 'badge-success' : 'badge-danger']" class="badge">
                        {{ data.estado == 'S' ? 'Activo' : 'Inactivo'}}
                    </span>
                </td>
                <td>
                   <div class="d-flex justify-center gap-2">
                        <app-button btn="editar" @click="view(data.id)"></app-button>
                   </div> 
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
