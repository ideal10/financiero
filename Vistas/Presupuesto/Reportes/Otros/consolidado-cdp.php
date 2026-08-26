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
    <div class="form-control justify-between">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="genData()">Generar</button>
    </div>
</div>
<div class="overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>CDP</th>
                <th>Rubro</th>
                <th>Descripción</th>
                <th class="text-center">Fecha expedicion</th>
                <th>Solicitante</th>
                <th>Objeto</th>
                <th>Disponibilidad</th>
                <th>Comprometido</th>
                <th>Saldo disponible</th>
                <th>Obligaciones</th>
                <th>Pagos</th>
            </tr>
        </thead>
        <tbody>
            
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>