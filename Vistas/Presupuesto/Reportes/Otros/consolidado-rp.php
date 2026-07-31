<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Fecha inicial:</label>
        <input type="date" v-model="txtFechaInicial">
    </div>
    <div class="form-control">
        <label class="form-label">Fecha final:</label>
        <input type="date" v-model="txtFechaFinal">
    </div>
    <div class="form-control">
        <label class="form-label">Dependencias:</label>
        <select v-model="selectDependencia">
            <option value="">Todas</option>
            <option v-for="(data,index) in arrDependencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Vigencia del gasto:</label>
        <select v-model="selectVigencia">
            <option v-for="(data,index) in arrVigencias" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Tipo:</label>
        <select v-model="selectTipo">
            <option value="">Todas</option>
            <option v-for="(data,index) in arrTipos" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Filtrar por saldo:</label>
        <select v-model="selectFiltroSaldo">
            <option value="">Todo</option>
            <option value="1">Con saldo</option>
            <option value="2">Sin saldo</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Filtrar por pagar:</label>
        <select v-model="selectFiltroPagar">
            <option value="">Todo</option>
            <option value="1">Con saldo</option>
            <option value="2">Sin saldo</option>
        </select>
    </div>
    <div class="form-control justify-between">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="genData()">Generar</button>
    </div>
</div>
<div class="overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>RP</th>
                <th>Rubro</th>
                <th>Descripción</th>
                <th class="text-center">Fecha compromiso</th>
                <th>CDP</th>
                <th>Documento</th>
                <th>Nombre</th>
                <th>Objeto</th>
                <th>Contrato</th>
                <th>Compromiso</th>
                <th>Obligaciones</th>
                <th>Saldo compromiso</th>
                <th>Pagos</th>
                <th>Por pagar</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrInfo" :key="index">
                <td class="text-center">{{data.rp}}</td>
                <td class="text-nowrap">{{data.rubro}}</td>
                <td>{{data.nombre_rubro}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center">{{data.cdp}}</td>
                <td>{{data.documento}}</td>
                <td>{{data.nombre_tercero}}</td>
                <td>{{data.objeto}}</td>
                <td>{{data.contrato}}</td>
                <td class="text-right">{{data.format_rp}}</td>
                <td class="text-right">{{data.format_obligacion}}</td>
                <td class="text-right">{{data.format_saldo}}</td>
                <td class="text-right">{{data.format_egreso}}</td>
                <td class="text-right">{{data.format_pagar}}</td>
            </tr>
            <tr class="fw-bold text-right">
                <td colspan="9">Total:</td>
                <td>{{arrTotal.format_rp}}</td>
                <td>{{arrTotal.format_obligacion}}</td>
                <td>{{arrTotal.format_saldo}}</td>
                <td>{{arrTotal.format_egreso}}</td>
                <td>{{arrTotal.format_pagar}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>