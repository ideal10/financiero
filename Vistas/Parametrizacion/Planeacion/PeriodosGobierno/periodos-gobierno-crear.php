<?php headerAdmin($data); ?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios. Un periodo de gobierno comprende exactamente 4 años (ej. 2024 - 2027).</p>
<div class="d-flex w-50">
    <div class="form-control">
        <label class="form-label m-0" for="vigenciaInicial">Vigencia inicial <span class="text-danger fw-bolder">*</span>:</label>
        <input id="vigenciaInicial" type="number" v-model="vigenciaIni" :min="minYear" :max="maxYear - 3" step="1" placeholder="Ej. 2024" class="text-center" @input="syncVigenciaFinal()" title="Ingrese el año de inicio; la vigencia final se calcula automáticamente a 4 años.">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.vigencia_inicial" :key="index">{{err}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label m-0" for="vigenciaFinal">Vigencia final <span class="text-danger fw-bolder">*</span>:</label>
        <input id="vigenciaFinal" type="number" v-model="vigenciaFin" :min="minYear + 3" :max="maxYear" step="1" placeholder="Ej. 2027" class="text-center" readonly title="Calculada automáticamente para completar exactamente 4 años de gobierno.">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.vigencia_final" :key="index">{{err}}</li></ul>
    </div>
</div>
<?php footerAdmin($data); ?>
