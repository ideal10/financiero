<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha certificado<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="fecha">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código de PAA<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-center colordobleclik" v-model="codigoPaa" @dblclick="getDataPAA()" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo_paa" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Objeto</label>
            <input type="text" v-model="objeto" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.objeto" :key="index">{{data}}</li></ul>
        </div> 
    </div>

    <div class="d-flex w-50">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Valor PAA</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="valorVigenciaPaaFormat" readonly>
            </div>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Saldo de PAA</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="saldoFormat" readonly>
            </div>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Valor a solicitar</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="valorFormat" @input="formatInputNumber('valorFormat', 'valor')">
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor_solicitado" :key="index">{{data}}</li></ul>
        </div>
    </div>

    <h2 class="titulos m-0 text-center">Detalle de productos</h2>
    
    <div class="overflow-auto">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Item</th>
                    <th>Código de producto</th>
                    <th>Nombre</th>
                    <th>
                        <div class="d-flex align-items-right gap-2" style="justify-content: center;">
                            <span>Aprobar</span>
                            <input type="checkbox" v-model="checkAprobar" @change="cambiaCheck">
                        </div>
                    </th>
                    <th>
                        <div class="d-flex align-items-right gap-2" style="justify-content: center;">
                            Ingreso almacen
                            <input type="checkbox" v-model="checkAlmacen" @change="cambiaCheck">
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrProductos" :key="index" class="text-center">
                    <td>{{ index + 1 }}</td>
                    <td>{{ item.codigo }}</td>
                    <td class="text-left">{{ item.nombre }}</td>
                    <td>
                        <div class="d-flex align-items-center" style="justify-content: center;">
                            <label :for="'aprobar'+index" class="form-switch">
                                <input type="checkbox" :id="'aprobar'+index" v-model="item.aprobar"> 
                                <span></span>
                            </label>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex align-items-center" style="justify-content: center;">
                            <label :for="'ingresa_almacen'+index" class="form-switch">
                                <input type="checkbox" :id="'ingresa_almacen'+index" v-model="item.ingresa_almacen"> 
                                <span></span>
                            </label>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div v-show="modalPaa" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Plan anual de adquisiciones</h5>
                <button type="button" @click="modalPaa=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por código o objeto" v-model="searchPaa">
                    </div>

                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getDataPAA()">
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
                            <button type="button" class="btn btn-primary" @click="getDataPAA()">Buscar</button>
                        </div>
                    </div>  
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Objeto</th>
                                <th>Valor</th>
                                <th>Responsable</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrPaa" :key="index" @dblclick="selectItem('paa', item)">
                                <td class="text-center">{{ item.codplan }}</td>
                                <td>{{ item.descripcion }}</td>
                                <td class="text-right">{{ $formatNumber(item.valorestvigactual) }}</td>
                                <td>{{ item.contacto_respon }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div v-if="arrPaa.length > 0" class="list-pagination-container">
                <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                <ul class="list-pagination">
                    <li v-show="paginaActual > 1" @click="getDataPAA(paginaActual = 1)"><< </li>
                    <li v-show="paginaActual > 1" @click="getDataPAA(--paginaActual)"><</li>
                    <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataPAA(pagina)" :key="index">{{pagina}}</li>
                    <li v-show="paginaActual < intTotalPaginas" @click="getDataPAA(++paginaActual)">></li>
                    <li v-show="paginaActual < intTotalPaginas" @click="getDataPAA(paginaActual = intTotalPaginas)" >>></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data);?>