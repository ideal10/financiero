<?php 
    headerAdmin($data); 
    getModal("modalBancoProyectos");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="mt-2 d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFechaRegistro">
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Código bpin <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer" :value="objProyecto.bpin" readonly @dblclick="isModalBancoProyectos=true;getSearch(1,'banco_proyectos');">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.bpin" :key="index">{{data}}</li></ul>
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
    <label class="form-label mb-0" for="">Objeto <span class="text-danger fw-bolder">*</span>:</label>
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
<div class="form-control">
    <label class="form-label mb-0" for="">Subprograma <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="w-25" disabled :value="objProyecto.subprograma">
        <input type="text" disabled :value="objProyecto.nombre_plan">
    </div>
</div>

<!-- Estructura presupuestal -->
<div class="mt-2">
    <h2 class="titulos m-0">Estructura presupuestal</h2>
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Sector</th>
                <th>Programa</th>
                <th>Subprograma</th>
                <th>Producto</th>
                <th>BPIN</th>
                <th>Fuente</th>
                <th>Rubro</th>
                <th>Definitivo</th>
                <th>Saldo por disponer</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in objProyecto.rubros" :key="index">
                <td>{{objProyecto.sector+" - "+objProyecto.nombre_sector}}</td>
                <td>{{objProyecto.programa+" - "+objProyecto.nombre_programa}}</td>
                <td>{{objProyecto.subprograma+" - "+objProyecto.nombre_subprograma}}</td>
                <td>{{data.codigo_indicador+" - "+data.nombre_indicador}}</td>
                <td>{{objProyecto.bpin}}</td>
                <td>{{data.codigo+" - "+data.nombre}}</td>
                <td>{{data.rubro+"-"+data.codigo_indicador+"-"+objProyecto.bpin+"-"+data.codigo+"-"+objProyecto.dependencia}}</td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>