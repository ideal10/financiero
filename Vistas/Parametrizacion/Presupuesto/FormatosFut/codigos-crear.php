<?php headerAdmin($data); ?>
<p class="mb-1 ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Código <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strCodigo">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strNombre">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
    </div>
</div>
<?php footerAdmin($data); ?>