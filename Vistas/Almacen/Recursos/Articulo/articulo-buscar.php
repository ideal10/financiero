<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label m-0" for="">Código o nombre de articulo</label>
        <input type="search" v-model="formBuscar.searchArticulo" placeholder="Buscar por código o nombre de articulo" @keyup.enter="datosInicialesBuscar()">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">UNSPSC</label>
        <input type="search" v-model="formBuscar.searchUnspsc" placeholder="Buscar por código UNSPSC" @keyup.enter="datosInicialesBuscar()">
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Grupo de inventario</label>
        <select v-model="formBuscar.grupoInventario">
            <option value="">Seleccione</option>
            <option v-for="item in listGruposInventario" :value="item.codigo">{{ item.nombre }}</option>
        </select>
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Por página:</label>
        <select class="text-center" v-model="selectPorPagina" @change="datosInicialesBuscar()">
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
        <button type="button" class="btn btn-primary" @click="datosInicialesBuscar()">Buscar</button>
    </div>
</div>

<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Item</th>
                <th>Grupo</th>
                <th>Consecutivo</th>
                <th>Código articulo</th>
                <th>UNSPSC</th>
                <th>Descripción</th>
                <th>Unidad de medida</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center" v-for="(item,index) in listadoArticulos" :key="index" @dblclick="redireccionVer(item.grupoinven+item.codigo)">
                <td>{{ index  + 1 }}</td>
                <td>{{ item.grupoinven }}</td>
                <td>{{ item.codigo }}</td>
                <td>{{ item.grupoinven }}{{ item.codigo }}</td>
                <td>{{ item.codunspsc }}</td>
                <td class="text-left">{{ item.nombre }}</td>
                <td>{{ item.unidad }}</td>
            </tr>
        </tbody>
    </table>
</div>
<div v-if="listadoArticulos.length > 0" class="list-pagination-container">
    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="paginaActual > 1" @click="datosInicialesBuscar(paginaActual = 1)"><< </li>
        <li v-show="paginaActual > 1" @click="datosInicialesBuscar(--paginaActual)"><</li>
        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="datosInicialesBuscar(pagina)" :key="index">{{pagina}}</li>
        <li v-show="paginaActual < intTotalPaginas" @click="datosInicialesBuscar(++paginaActual)">></li>
        <li v-show="paginaActual < intTotalPaginas" @click="datosInicialesBuscar(paginaActual = intTotalPaginas)" >>></li>
    </ul>
</div>
<?php footerAdmin($data); ?>