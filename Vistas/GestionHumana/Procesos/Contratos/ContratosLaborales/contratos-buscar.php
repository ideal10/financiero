<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Código:</label>
        <input type="text" v-model="strCodigo">
    </div>
    <div class="form-control">
        <label class="form-label" for="">Tercero:</label>
        <input type="text" v-model="strTercero">
    </div>
    <div class="form-control">
        <label class="form-label" for="">Tipo de contrato:</label>
        <select v-model="selectTipoContrato">
            <option value="">Todo</option>
            <option value="1">Indefinido</option>
            <option value="2">Fijo</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Buscar:</label>
        <input type="text" v-model="strBuscar">
    </div>
    <div class="form-control">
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
    <div class="form-control justify-between">
        <div></div>
        <button type="button" @click="getSearch(1,'buscar')" class="btn btn-primary">Buscar</button>
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:50vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Tercero</th>
                <th>Nombre tercero</th>
                <th>Fecha inicio</th>
                <th>Fecha fin</th>
                <th>Tipo contrato</th>
                <th>Renovación automática</th>
                <th>Cargo</th>
                <th>Salario</th>
                <th>Periodo de pago</th>
                <th>Vinculación</th>
                <th>Salarios</th>
                <th>Otros pagos</th>
                <th>Parafiscales</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/gestion-humana/procesos/contratos/contratos-laborales/ver/'+data.id">
                <td class="text-center">{{data.id}}</td>
                <td>{{data.tercero}}</td>
                <td>{{data.nombre_tercero}}</td>
                <td class="text-center">{{data.fecha_inicial}}</td>
                <td class="text-center">{{data.fecha_final}}</td>
                <td>{{data.tipo}}</td>
                <td class="text-center">{{data.automatico}}</td>
                <td>{{data.nombre_cargo}}</td>
                <td class="text-right">{{formatNum(data.salario)}}</td>
                <td>{{data.nombre_periodo}}</td>
                <td class="text-center">{{data.ptto.vinculacion}}</td>
                <td class="text-center">{{data.ptto.ptto_salario}}</td>
                <td class="text-center">{{data.ptto.ptto_pago}}</td>
                <td class="text-center">{{data.ptto.ptto_para}}</td>
                <td class="text-center"><span :class="[data.estado == 'activo'  ? 'badge-success' : data.estado == 'renovado' ? 'badge-warning' : 'badge-danger']"class="badge">{{ data.estado}}</span></td>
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