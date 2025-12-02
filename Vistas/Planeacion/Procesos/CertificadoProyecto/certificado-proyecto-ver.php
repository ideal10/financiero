<?php 
    headerAdmin($data); 
    getModal("modalBancoProyectos");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="mt-2 d-flex">
    <div class="form-control">
        <label class="form-label" for="">Consecutivo:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFecha">
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Código bpin <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer" :value="objProyecto.bpin" readonly @dblclick="isModalBancoProyectos=true;getSearch(1,'banco_proyectos');">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.bpin" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Valor <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="text" class="text-right" @keyup="setValue" :value="valorProyecto">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Definitivo:</label>
        <input  type="text" class="text-right" :value="objProyecto.estado_ptto ? formatMoney(objProyecto.estado_ptto.definitivo) : 0" disabled>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Saldo por disponer:</label>
        <input  type="text" class="text-right" :value="objProyecto.estado_ptto ? formatMoney(objProyecto.estado_ptto.saldo) : 0" disabled>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Plan de desarrollo:</label>
        <input  type="text" disabled :value="objProyecto.nombre_plan">
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Líneas estratégicas:</label>
    <input  type="text" disabled :value="objProyecto.lineas_nombre">
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Nombre de proyecto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="2" disabled :value="objProyecto.objeto"></textarea>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Sector <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="w-25" disabled :value="objProyecto.sector">
        <input type="text" disabled :value="objProyecto.nombre_sector">
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.sector" :key="index">{{data}}</li></ul>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Programa <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="w-25" disabled :value="objProyecto.programa">
        <input type="text" disabled :value="objProyecto.nombre_programa">
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.programa" :key="index">{{data}}</li></ul>
</div>

<!-- Estructura presupuestal -->
<div class="mt-2">
    <h2 class="titulos m-0">Indicadores</h2>
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>BPIN</th>
                <th>Sector</th>
                <th>Programa</th>
                <th>Subprograma</th>
                <th>Producto</th>
                <th>Indicador</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in objProyecto.indicadores" :key="index">
                <td>{{objProyecto.bpin}}</td>
                <td>{{objProyecto.sector+" - "+objProyecto.nombre_sector}}</td>
                <td>{{objProyecto.programa+" - "+objProyecto.nombre_programa}}</td>
                <td>{{objProyecto.subprograma+" - "+objProyecto.nombre_subprograma}}</td>
                <td>{{data.producto.codigo+" - "+data.producto.nombre}}</td>
                <td>{{data.codigo+" - "+data.nombre}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>