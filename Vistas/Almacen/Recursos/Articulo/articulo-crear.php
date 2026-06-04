<?php headerAdmin($data);?>
<div class="d-flex w-75">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">UNSPSC<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="text-center colordobleclik" placeholder="Código UNSPSC" v-model="articulo.unspsc" @dblclick="getCatalogoUnspsc()" @change="buscarDescripcionUnspsc">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.unspsc" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control w-75">
        <label class="form-label m-0" for="">Descripción<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="articulo.descripcion" disabled>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.descripcion" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<div class="d-flex w-75">
    <div class="form-control">
        <label class="form-label m-0" for="">Atributo<span class="text-danger fw-bolder">*</span></label>
        <input type="text" placeholder="i5-13420H (8C) 16GB DDR5 512GB SSD FreeDOS" v-model="articulo.atributo">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.atributo" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<div class="d-flex w-75">
    <div class="form-control">
        <label class="form-label m-0" for="">Unidad de medida<span class="text-danger fw-bolder">*</span></label>
        <select v-model="articulo.unidad_medida">
            <option value="">Seleccione</option>
            <option v-for="item in listUnidadesMedida" :value="item.unidad_medida">{{ item.unidad_medida }}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.unidad_medida" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Grupo inventario<span class="text-danger fw-bolder">*</span></label>
        <select v-model="articulo.grupo_inventario" :disabled="articulo.descripcion != ''">
            <option value="">Seleccione</option>
            <option v-for="item in listGruposInventario" :value="item.codigo">{{ item.nombre }}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.grupo_inventario" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Consecutivo<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="text-center" v-model="articulo.consecutivo" disabled>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.consecutivo" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<div v-show="isModalUnspsc" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Listado códigos UNSPSC</h5>
                <button type="button" @click="isModalUnspsc=false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Busca por código o nombre" v-model="searchUnspsc" @keyup.enter="getCatalogoUnspsc()">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getCatalogoUnspsc()">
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
                        <button type="button" class="btn btn-primary" @click="getCatalogoUnspsc()">Buscar</button>
                    </div>
                </div>
            </div>
            <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr>
                            <th class="w-25">Código</th>
                            <th>Descripción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item,index) in listUnspsc" :key="index" @dblclick="selectItem('unspsc', item)">
                            <td class="text-center">{{item.codigo}}</td>
                            <td>{{item.nombre}}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div v-if="listUnspsc.length > 0" class="list-pagination-container">
            <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
            <ul class="list-pagination">
                <li v-show="paginaActual > 1" @click="getCatalogoUnspsc(paginaActual = 1)"> << </li>
                <li v-show="paginaActual > 1" @click="getCatalogoUnspsc(--paginaActual)"> < </li>
                <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getCatalogoUnspsc(pagina)" :key="index">{{pagina}}</li>
                <li v-show="paginaActual < intTotalPaginas" @click="getCatalogoUnspsc(++paginaActual)">></li>
                <li v-show="paginaActual < intTotalPaginas" @click="getCatalogoUnspsc(paginaActual = intTotalPaginas)">>></li>
            </ul>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>