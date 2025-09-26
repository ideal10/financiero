<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Vigencia:</label>
        <input type="text" v-model="strBuscar">
    </div>
    <div class="form-control w-25">
        <label class="form-label" for="">Por página:</label>
        <select v-model="selectPorPagina">
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="250">250</option>
            <option value="500">500</option>
            <option value="1000">1000</option>
            <option value="">Todo</option>
        </select>
    </div>
    <div class="form-control justify-between w-25">
        <div></div>
        <button type="button" @click="getSearch(1,'buscar')" class="btn btn-primary">Buscar</button>
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:50vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Vigencia</th>
                <th>UVT</th>
                <th>SMLV</th>
                <th>Transporte</th>
                <th>Alimentación</th>
                <th>ARL</th>
                <th>SENA</th>
                <th>CCF</th>
                <th>ICBF</th>
                <th>Inst. Técnico</th>
                <th>ESAP</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="view(data.id)">
                <td class="text-center">{{data.id}}</td>
                <td class="text-center">{{data.vigencia}}</td>
                <td class="text-center">{{data.uvt}}</td>
                <td class="text-right">{{formatNum(data.salario)}}</td>
                <td class="text-right">{{formatNum(data.transporte)}}</td>
                <td class="text-right">{{formatNum(data.alimentacion)}}</td>
                <td >{{data.indiceinca+" - "+data.nombre_arl}}</td>
                <td >{{data.sena+" - "+data.nombre_sena}}</td>
                <td >{{data.cajas+" - "+data.nombre_ccf}}</td>
                <td >{{data.icbf+" - "+data.nombre_icbf}}</td>
                <td >{{data.iti+" - "+data.nombre_ins}}</td>
                <td >{{data.esap+" - "+data.nombre_esap}}</td>
            </tr>
        </tbody>
    </table>
</div>
<div v-if="arrData.length > 0" class="list-pagination-container">
    <p>Página {{ intPagina }} de {{ intTotalPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="intPagina > 1" @click="getSearch(intPagina = 1)"><< </li>
        <li v-show="intPagina > 1" @click="getSearch(--intPagina)"><</li>
        <li v-for="(pagina,index) in arrBotones" :class="intPagina == pagina ? 'active' : ''" @click="getSearch(pagina)" :key="index">{{pagina}}</li>
        <li v-show="intPagina < intTotalPaginas" @click="getSearch(++intPagina)">></li>
        <li v-show="intPagina < intTotalPaginas" @click="getSearch(intPagina = intTotalPaginas)" >>></li>
    </ul>
</div>
<?php footerAdmin($data); ?>