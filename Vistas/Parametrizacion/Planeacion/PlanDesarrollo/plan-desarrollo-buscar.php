<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label">Código:</label>
        <input type="text" v-model="strCodigo" @keyup.enter="getSearch()" placeholder="Ej. 1">
    </div>
    <div class="form-control">
        <label class="form-label">Buscar:</label>
        <input type="search" v-model="strBuscar" @keyup.enter="getSearch()" placeholder="Nombre del PDT, mandatario o periodo">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Estado:</label>
        <select v-model="strEstadoFiltro" @change="getSearch()">
            <option value="S">Activo</option>
            <option value="N">Inactivo</option>
            <option value="">Todos</option>
        </select>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Por página:</label>
        <select v-model="selectPorPagina" @change="getSearch()">
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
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
                <th class="text-left">Plan de desarrollo territorial</th>
                <th>Periodo</th>
                <th class="text-left">Mandatario</th>
                <th>Fecha inicio</th>
                <th>Fecha fin</th>
                <th>Líneas</th>
                <th>Proyectos</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-if="arrData.length === 0">
                <td colspan="10" class="text-center">No se encontraron planes de desarrollo territorial.</td>
            </tr>
            <tr v-for="(data,index) in arrData" :key="data.id" class="text-center" @dblclick="view(data.id)" title="Doble clic para ver resumen y editar">
                <td>{{data.id}}</td>
                <td class="text-left">{{data.nombre_pdt}}</td>
                <td>{{data.periodo}}</td>
                <td class="text-left">{{data.nombre_mandatario}}</td>
                <td>{{data.fecha_inicio}}</td>
                <td>{{data.fecha_final}}</td>
                <td>{{data.total_lineas}}</td>
                <td>{{data.total_proyectos}}</td>
                <td>
                    <span :class="data.estado === 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ data.estado === 'S' ? 'Activo' : 'Inactivo' }}
                    </span>
                </td>
                <td>
                    <div class="d-flex justify-center gap-2">
                        <app-button btn="editar" @click.stop="view(data.id)" title="Ver resumen y editar"></app-button>
                        <?php if(checkPermiso("d")){ ?>
                        <app-button btn="eliminar" v-if="data.estado === 'S'" @click.stop="delPdt(data.id)" title="Inactivar plan de desarrollo"></app-button>
                        <?php } ?>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion"); ?>
<?php footerAdmin($data); ?>
