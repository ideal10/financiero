<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label " for="">Fecha inicial:</label>
        <input type="date" v-model="strFechaInicial" >
    </div>
    <div class="form-control">
        <label class="form-label" for="">Fecha final:</label>
        <input type="date" v-model="strFechaFinal">
    </div>
    <div class="form-control">
        <label class="form-label">Código:</label>
        <input type="text" v-model="strCodigo">
    </div>
    <div class="form-control">
        <label class="form-label">Sectores:</label>
        <select v-model="strSector" @change ="strPrograma = ''">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrSectoresFiltro" :key="index" :value="data.codigo">{{data.codigo+"-"+data.nombre}}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Programas:</label>
        <select v-model="strPrograma">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in filterProgramas" :key="index" :value="data.codigo">{{data.codigo+"-"+data.nombre}}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Descripcion:</label>
        <input type="text" v-model="strBuscar">
    </div>
    <div class="form-control">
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
                <th>Fecha de solicitud</th>
                <th>Fecha de vencimiento</th>
                <th>Solicita</th>
                <th>Objeto</th>
                <th>Total</th>
                <th>estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="view(data.id)"> 
                <td class="text-center">{{data.id}}</td>
                <td class="text-center">{{data.fecha_solicitud}}</td>
                <td class="text-center">{{data.fecha_vencimiento}}</td>
                <td>{{data.solicita}}</td>
                <td>{{data.objeto}}</td>
                <td class="text-right">{{$formatNumber(data.total)}}</td>
                <td class="text-center">
                    <span :class="[data.estado == 'S'  ? 'badge-warning' : data.estado == 'A' ? 'badge-success' : 'badge-danger']" class="badge">
                        {{ data.estado == 'S' ? 'Pendiente' : data.estado == 'A' ? 'Aprobado' : 'Anulado' }}
                    </span>
                </td>
                <td>
                   <div class="d-flex justify-center gap-2">
                        <app-button btn="editar" @click="view(data.id)"></app-button>
                        <?php if(checkPermiso("d")){?> <app-button btn="eliminar" v-if="data.estado == 'S'" @click="changeStatus(data.id)"></app-button> <?php }?>
                   </div> 
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
