<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" class="text-center" v-model="intConsecutivo" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Grupo<span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectGrupo" disabled>
                <option value="">Seleccione grupo</option>
                <option v-for="grupo in arrGrupo" :value="grupo.codigo">{{ grupo.nombre }}</option>
            </select>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Codigo articulo<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-center" v-model="intCodArticulo" disabled>
        </div>

        <div class="form-control">      
            <label class="form-label m-0" for="">Nombre<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNombre">
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Unidad de medida<span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectUnidad">
                <option value="">Seleccione unidad</option>
                <option v-for="unidad in arrUnidad" :value="unidad.id">{{ unidad.nombre }}</option>
            </select>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">CPC<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="colordobleclik" v-model="intCpc" @dblclick="modalCpc=true;" readonly>
        </div>

        <div class="form-control justify-between">
            <label class="form-label m-0" for=""></label>
            <input type="text" v-model="txtNombreCpc" readonly>
        </div>
    </div>

    <div v-show="modalCpc" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Clasificadores bienes transportables</h5>
                    <button type="button" @click="modalCpc=false;" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex">
                        <div class="form-control justify-between">
                            <label class="form-label m-0" for=""></label>
                            <input type="search" v-model="txtSearchCpc" placeholder="Busca por código o nombre">
                        </div>

                        <div class="form-control w-25">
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

                        <div class="form-control justify-between text-center w-25">
                            <label class="form-label m-0" for=""></label>
                            <button type="button" @click="getCpc()" class="btn btn-primary">Buscar</button>
                        </div>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-show="arrCpc.length == 0">
                                    <td colspan="2">
                                        <div style="text-align: center; font-size:large" class="h4 text-center">
                                            No hay clasificadores creados
                                        </div>
                                    </td>
                                </tr>

                                <tr v-for="(data,index) in arrCpc" :key="index" @click="fillDataFromModal('Articulo', data)">
                                    <td class="text-center w-15">{{ data.grupo }}</td>
                                    <td>{{ data.titulo }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="arrCpc.length > 0" class="list-pagination-container">
                        <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                        <ul class="list-pagination">
                            <li v-show="paginaActual > 1" @click="getCpc(paginaActual = 1)"><< </li>
                            <li v-show="paginaActual > 1" @click="getCpc(--paginaActual)"><</li>
                            <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getCpc(pagina)" :key="index">{{pagina}}</li>
                            <li v-show="paginaActual < intTotalPaginas" @click="getCpc(++paginaActual)">></li>
                            <li v-show="paginaActual < intTotalPaginas" @click="getCpc(paginaActual = intTotalPaginas)" >>></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
<?php footerAdmin($data);?>