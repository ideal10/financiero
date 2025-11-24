<?php 
    headerAdmin($data); 
    getModal("modalFuentes");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="form-control">
    <label class="form-label mb-0" for="">Objeto del proyecto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="2" v-model="strObjeto"></textarea>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="labelSelectName2">Plan indicativo <span class="text-danger fw-bolder">*</span>:</label>
        <select id="labelSelectName2" v-model="intPlan" @change="changePlan()">
            <option value="" selected>Seleccione</option>
            <option v-for="(data,index) in arrPlanes" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.seccion" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label m-0" for="labelSelectName3">Linea estratégica <span class="text-danger fw-bolder">*</span>:</label>
        <select id="labelSelectName3" v-model="intLinea">
            <option value="" selected>Seleccione</option>
            <option v-for="(data,index) in objPlan.lineas" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.seccion" :key="index">{{data}}</li></ul>
    </div>
</div>

<div class="form-control">
    <label class="form-label mb-0" for="">Sector <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input class="w-25" type="input" disabled :value="objPlan.sector">
        <input type="input" disabled :value="objPlan.nombre_sector" >
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Programa <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input class="w-25" type="input" disabled :value="objPlan.programa">
        <input type="input" disabled :value="objPlan.nombre_programa">
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Subprograma <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input class="w-25" type="input" disabled :value="objPlan.subprograma">
        <input type="input" disabled :value="objPlan.nombre_subprograma">
    </div>
</div>
<div v-if="objPlan.indicadores && objPlan.indicadores.length > 0">
    <h2 class="titulos m-0">Indicadores</h2>
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Producto</th>
                <th>Indicador</th>
                <th>Nombre</th>
                <th>Valor</th>
                <th>Fuente</th>
                <th>Actividad</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrIndicadores" :key="index">
                <td>{{data.tipo == "Indicador" ? data.producto : data.codigo}}</td>
                <td>{{data.tipo == "Indicador" ? data.codigo : "N/A"}}</td>
                <td>{{data.nombre}}</td>
                <td>
                    <div class="form-control">
                        <input type="text" class="text-right" v-model="data.fuente.valor_formato" @keyup="changeValor()">
                    </div>
                </td>
                <td>
                    <div class="form-control">
                        <div class="d-flex">
                            <input class="w-25 bg-warning cursor-pointer" 
                            @dblclick="isModalFuente=true;getSearch(1,'fuentes');intIndex=index;" 
                            readonly type="text"  
                            v-model="data.fuente.codigo">

                            <input type="input" disabled :value="data.fuente.nombre">
                        </div>
                    </div>
                </td>
                <td>
                    <div class="form-control">
                        <input type="text" >
                    </div>
                </td>
            </tr>
            <tr class="bg-blue-light">
                <td class="fw-bold text-right" colspan="3">Total:</td>
                <td class="fw-bold text-right">{{formatMoney(totalValor)}}</td>
            </tr>
        </tbody>
    </table>
</div>
<div v-if="intPlan !=''" class="mt-2">
    <div class="form-control">
        <label class="form-label mb-0" for="">Vigencias:</label>
        <div class="d-flex">
            <input v-for="(data,index) in arrCuatrenio" :key="index" type="input" disabled :value="data">
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>