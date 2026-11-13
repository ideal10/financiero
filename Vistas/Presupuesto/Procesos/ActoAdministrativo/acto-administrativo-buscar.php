<?php headerAdmin($data); ?>
<input type="hidden" value = "<?=$data['tipo_acto']?>" ref="actoTipo">
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Fecha inicial:</label>
        <input type="date" v-model="strFechaInicial">
    </div>
    <div class="form-control">
        <label class="form-label">FechaFinal:</label>
        <input type="date" v-model="strFechaFinal">
    </div>
    <div class="form-control">
        <label class="form-label">Buscar:</label>
        <input type="text" v-model="strBuscar">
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
                <th>ID</th>
                <th>Número</th>
                <th>Vigencia</th>
                <th>Fecha</th>
                <th v-if="intTipoActoAdministrativo == 1">Tipo de acto</th>
                <th>Tipo acuerdo</th>
                <th>Descripción</th>
                <th v-if="intTipoActoAdministrativo == 1">Inicial</th>
                <th>Adición</th>
                <th>Reducción</th>
                <th>Traslado</th>
                <th>estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="view('',data.id)"> 
                <td class="text-center">{{data.id}}</td>
                <td class="text-center">{{data.consecutivo}}</td>
                <td class="text-center">{{data.vigencia}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center" v-if="intTipoActoAdministrativo == 1">
                    {{data.tipo_acto == 1 ? "Por acuerdo" : data.tipo_acto==2 ? "Por resolucion" : "Por decreto"}}
                </td>
                <td class="text-center">{{data.tipo_acuerdo == "M" ? "Modificación" : "Inicial"}}</td>
                <td>{{data.descripcion}}</td>
                <td class="text-right" v-if="intTipoActoAdministrativo == 1">{{$formatNumber(data.inicial)}}</td>
                <td class="text-right">{{$formatNumber(data.adicion)}}</td>
                <td class="text-right">{{$formatNumber(data.reduccion)}}</td>
                <td class="text-right">{{$formatNumber(data.traslado)}}</td>
                <td class="text-center">
                    <span :class="[data.estado == 'F'  ? 'badge-warning' : data.estado == 'S' ? 'badge-success' : 'badge-danger']" class="badge">
                        {{ data.estado == 'F' ? 'Finalizado' : data.estado == 'S' ? 'Activo' : 'Anulado' }}
                    </span>
                </td>
                <td>
                   <div class="d-flex justify-center gap-2">
                        <app-button v-if="data.archivo != ''" btn="archivo" @click="view('buscar','',data.archivo_url)"></app-button>
                        <app-button btn="editar" @click="view('',data.id)"></app-button>
                        <?php if(checkPermiso("d")){?> <app-button btn="eliminar" v-if="data.estado == 'S'" @click="changeStatus(data.id)"></app-button> <?php }?>
                   </div> 
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
