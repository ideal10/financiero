<?php headerAdmin($data); ?>

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Código</label>
        <input type="search" v-model="formBuscar.codigo" placeholder="Buscar por código de usuario" @keyup.enter="getAllGruposInventario()">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Nombre</label>
        <input type="search" v-model="formBuscar.nombre" placeholder="Buscar por código de usuario" @keyup.enter="getAllGruposInventario()">
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Por página:</label>
        <select class="text-center" v-model="selectPorPagina" @change="getAllGruposInventario()">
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
        <button type="button" class="btn btn-primary" @click="getAllGruposInventario()">Buscar</button>
    </div>
</div>

<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Nombre</th>
                <th>Concepto contable</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center" v-for="(item,index) in listadoGruposInventario" :key="index" @dblclick="redireccionVer(item.codigo)">
                <td>{{ item.codigo }}</td>
                <td class="text-left">{{ item.nombre }}</td>
                <td>{{ item.codigo_concepto }} - {{ item.nombre_concepto }}</td>
                <td>
                    <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ item.estado == 'S' ? 'Activo' : 'Desactivado' }}
                    </span>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<div v-if="listadoGruposInventario.length > 0" class="list-pagination-container">
    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="paginaActual > 1" @click="getAllGruposInventario(paginaActual = 1)"><< </li>
        <li v-show="paginaActual > 1" @click="getAllGruposInventario(--paginaActual)"><</li>
        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getAllGruposInventario(pagina)" :key="index">{{pagina}}</li>
        <li v-show="paginaActual < intTotalPaginas" @click="getAllGruposInventario(++paginaActual)">></li>
        <li v-show="paginaActual < intTotalPaginas" @click="getAllGruposInventario(paginaActual = intTotalPaginas)" >>></li>
    </ul>
</div>

<?php footerAdmin($data); ?>
