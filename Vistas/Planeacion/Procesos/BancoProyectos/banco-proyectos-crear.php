<?php 
    headerAdmin($data); 
    getModal("modalSectores");
    getModal("modalProgramas");
    getModal("modalProductos");
    getModal("modalIndicadores");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="form-control">
    <label class="form-label mb-0" for="">Objeto del proyecto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="2"></textarea>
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
        <select id="labelSelectName3" v-model="intPlanDesarrollo">
            <option value="" selected>Seleccione</option>
            <option v-for="(data,index) in arrPlanes" :key="index" :value="data.id">{{data.nombre + " - "+data.periodo}}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.seccion" :key="index">{{data}}</li></ul>
    </div>
</div>

<div class="form-control">
    <label class="form-label mb-0" for="">Sector <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input class="w-25" type="input" disabled >
        <input type="input" disabled >
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Programa <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input class="w-25" type="input" disabled >
        <input type="input" disabled >
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Subprograma <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input class="w-25" type="input" disabled >
        <input type="input" disabled >
    </div>
</div>



<?php footerAdmin($data); ?>