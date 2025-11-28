<?php 
    headerAdmin($data); 
    getModal("modalBancoProyectos");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="mt-2 d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFechaRegistro" @change="changeSeccion()">
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Código bpin <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer" readonly @dblclick="isModalBancoProyectos=true;getSearch(1,'banco_proyectos');">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.bpin" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Plan de desarrollo:</label>
        <input  type="text" disabeld>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Línea estratégica:</label>
        <input  type="text" disabeld>
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Objeto del proyecto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="2"></textarea>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Sector <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="w-25" disabled>
        <input type="text" disabled>
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.sector" :key="index">{{data}}</li></ul>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Programa <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="w-25" disabled>
        <input type="text" disabled>
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.programa" :key="index">{{data}}</li></ul>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Subprograma <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="w-25" disabled>
        <input type="text" disabled>
    </div>
</div>
<h2 class="titulos m-0">Detalle</h2>
<?php footerAdmin($data); ?>