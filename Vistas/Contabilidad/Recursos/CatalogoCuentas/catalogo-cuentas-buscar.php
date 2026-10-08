<?php headerAdmin($data); ?>
<div>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Número cuenta</label>
            <input type="search" v-model="txtSearchCuenta">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre cuenta</label>
            <input type="search" v-model="txtSearchDescripción">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Naturaleza</label>
            <select v-model="selectSearchNaturaleza">
                <option value="">Todas</option>
                <option v-for="item in arrNaturalezas" :value="item.naturaleza">{{ item.naturaleza }}</option>
            </select>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Estado</label>
            <select v-model="selectSearchEstado">
                <option value="">Todos</option>
                <option v-for="item in arrEstados" :value="item.estado">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Tipo catalogo</label>
            <select v-model="selectSearchTipoCatalogo">
                <option value="1">Con auxiliares</option>
                <option value="2">Todas</option>
            </select>
        </div>

        <!-- Se comenta linea de código ya que se decide no dejar paginación -->
        <!-- <div class="form-control w-15">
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
        </div> -->

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
        </div>
    </div>
</div>

<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Número cuenta</th>
                <th>Descripción</th>
                <th>Tipo de cuenta</th>
                <th>Naturaleza</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-show="arrData.length == 0">
                <td colspan="7">
                    <div style="text-align: center; font-size:large" class="h4 text-center">
                        No hay cuentas contables creadas
                    </div>
                </td>
            </tr>
            <tr v-for="(item,index) in arrData" :key="index" @dblclick="view(item.cuenta)">
                <td class="text-left">{{ item.cuenta }}</td>
                <td>{{ item.nombre }}</td>
                <td class="text-center">{{ item.tipo }}</td>
                <td class="text-center">{{ item.naturaleza }}</td>
                <td class="text-center">
                    <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ item.estado == 'S' ? 'Activo' : 'Inactivo' }}
                    </span>
                </td>
                <td class="justify-center">
                    <div class="d-flex justify-center gap-2">
                        <app-button btn="editar" @click="view(item.cuenta)"></app-button>
                        <?php if (checkPermiso("d")) { ?> <app-button v-if="item.estado == 'S' && (item.tipo == 'Auxiliar' || item.tipo == 'AUXILIAR')" btn="anular" @click="changeStatus(item, '0', index)"></app-button> <?php } ?>
                        <?php if (checkPermiso("d")) { ?> <app-button v-if="(item.tipo == 'Auxiliar' || item.tipo == 'AUXILIAR')" btn="eliminar" @click="changeStatus(item, '1', index)"></app-button> <?php } ?>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<!-- <div v-if="arrData.length > 0" class="list-pagination-container">
        <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="paginaActual > 1" @click="getSearch(paginaActual = 1)"><< </li>
            <li v-show="paginaActual > 1" @click="getSearch(--paginaActual)"><</li>
            <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getSearch(pagina)" :key="index">{{pagina}}</li>
            <li v-show="paginaActual < intTotalPaginas" @click="getSearch(++paginaActual)">></li>
            <li v-show="paginaActual < intTotalPaginas" @click="getSearch(paginaActual = intTotalPaginas)" >>></li>
        </ul>
    </div> -->
</div>
<?php footerAdmin($data); ?>