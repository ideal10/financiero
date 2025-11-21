<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Buscar</label>
            <input type="search" v-model="filtroBusqueda" placeholder="Buscar por id, código o nombre de la sección" @keyup.enter="getDataSearch()">
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="">Por página:</label>
            <select class="text-center" v-model="selectPorPagina">
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="250">250</option>
                <option value="500">500</option>
                <option value="1000">1000</option>
                <option value="">Todo</option>
            </select>
        </div>

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
                <button type="button" class="btn btn-primary" @click="getDataSearch()">Buscar</button>
            </div>
        </div>  
    </div>

    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>ID</th>
                    <th>Código CUIPO</th>
                    <th>Nombre</th>
                    <th>Tipo de entidad</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrData" :key="index" @dblclick="redireccionVer(item.id)">
                    <td class="text-center">{{ item.id }}</td>
                    <td class="text-center">{{ item.codigo_cuipo }}</td>
                    <td>{{ item.nombre }}</td>
                    <td class="text-center">
                        {{ item.entidad == 'S' ? 'Interna' : 'Externa' }}
                    </td>
                    <td class="text-center">
                        <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.estado == 'S' ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex justify-center gap-2">
                            <boton btn="editar" @click="redireccionVer(item.id)"></boton>
                        </div> 
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="arrData.length > 0" class="list-pagination-container">
        <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="paginaActual > 1" @click="getDataSearch(paginaActual = 1)"><< </li>
            <li v-show="paginaActual > 1" @click="getDataSearch(--paginaActual)"><</li>
            <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataSearch(pagina)" :key="index">{{pagina}}</li>
            <li v-show="paginaActual < intTotalPaginas" @click="getDataSearch(++paginaActual)">></li>
            <li v-show="paginaActual < intTotalPaginas" @click="getDataSearch(paginaActual = intTotalPaginas)" >>></li>
        </ul>
    </div>
</div>

<?php footerAdmin($data);?>