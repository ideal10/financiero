<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label">Código:</label>
        <input type="text" v-model="strCodigo" @keyup.enter="getSearch()" placeholder="Ej. 1">
    </div>
    <div class="form-control">
        <label class="form-label">Vigencia o periodo:</label>
        <input type="search" v-model="strBuscar" @keyup.enter="getSearch()" placeholder="Ej. 2024 o 2024 - 2027">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Estado:</label>
        <select v-model="strEstadoFiltro" @change="getSearch()">
            <option value="">Todos</option>
            <option value="S">Activo</option>
            <option value="N">Inactivo</option>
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
                <th>Vigencia inicial</th>
                <th>Vigencia final</th>
                <th>Duración</th>
                <th>Planes asociados</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-if="arrData.length === 0">
                <td colspan="7" class="text-center">No se encontraron periodos de gobierno registrados.</td>
            </tr>
            <tr v-for="(data,index) in arrData" :key="data.id" class="text-center" @dblclick="view(data.id)" title="Doble clic para ver o editar">
                <td>{{data.id}}</td>
                <td>{{data.vigencia_inicial}}</td>
                <td>{{data.vigencia_final}}</td>
                <td>{{(parseInt(data.vigencia_final) - parseInt(data.vigencia_inicial)) + 1}} años</td>
                <td>{{data.total_planes}}</td>
                <td>
                    <span :class="data.estado === 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ data.estado === 'S' ? 'Activo' : 'Inactivo' }}
                    </span>
                </td>
                <td>
                    <div class="d-flex justify-center align-items-center gap-2">
                        <app-button btn="editar" @click.stop="view(data.id)" title="Editar periodo de gobierno"></app-button>
                        <?php if(checkPermiso("u")){ ?>
                        <label :for="'switchPeriodo'+data.id" class="form-switch" :title="data.estado === 'S' ? 'Inactivar periodo' : 'Activar periodo'" @click.stop>
                            <input type="checkbox" :id="'switchPeriodo'+data.id" :checked="data.estado === 'S'" @change="changeStatus(data)">
                            <span></span>
                        </label>
                        <?php } ?>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion"); ?>
<?php footerAdmin($data); ?>
