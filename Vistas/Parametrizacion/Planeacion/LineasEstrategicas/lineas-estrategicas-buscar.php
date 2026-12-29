<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label">Código:</label>
        <input type="text" v-model="strCodigo" @keyup.enter="getSearch()" placeholder="Ej. 1 o LE-1">
    </div>
    <div class="form-control">
        <label class="form-label">Plan de desarrollo:</label>
        <select v-model="intPdtFiltro" @change="getSearch()">
            <option value="">Todos</option>
            <option v-for="(p, index) in planes" :key="p.id" :value="p.id">{{p.nombre_pdt}} ({{p.periodo}})</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Buscar:</label>
        <input type="search" v-model="strBuscar" @keyup.enter="getSearch()" placeholder="Nombre o descripción de la línea">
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
                <th>Color</th>
                <th class="text-left">Plan de desarrollo</th>
                <th class="text-left">Nombre de línea estratégica</th>
                <th class="text-left">Descripción</th>
                <th>Prioridad</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-if="arrData.length === 0">
                <td colspan="8" class="text-center">No se encontraron líneas estratégicas registradas.</td>
            </tr>
            <tr v-for="(data,index) in arrData" :key="data.id" class="text-center" @dblclick="view(data.id)" title="Doble clic para ver o editar">
                <td>LE-{{data.id}}</td>
                <td>
                    <span style="display:inline-block;width:15px;height:15px;border-radius:50%;" :style="{ backgroundColor: data.color_representativo }" :title="data.color_representativo"></span>
                </td>
                <td class="text-left">{{data.nombre_pdt}} ({{data.periodo}})</td>
                <td class="text-left">{{data.nombre}}</td>
                <td class="text-left">{{data.descripcion}}</td>
                <td>{{data.prioridad}}</td>
                <td>
                    <span :class="data.estado === 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ data.estado === 'S' ? 'Activo' : 'Inactivo' }}
                    </span>
                </td>
                <td>
                    <div class="d-flex justify-center gap-2">
                        <app-button btn="editar" @click.stop="view(data.id)" title="Editar línea estratégica"></app-button>
                        <?php if(checkPermiso("d")){ ?>
                        <app-button btn="eliminar" v-if="data.estado === 'S'" @click.stop="delEje(data.id)" title="Inactivar línea estratégica"></app-button>
                        <?php } ?>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion"); ?>
<?php footerAdmin($data); ?>
