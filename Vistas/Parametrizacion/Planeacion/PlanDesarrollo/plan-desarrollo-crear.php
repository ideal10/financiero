<?php headerAdmin($data); ?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios. Las fechas deben estar dentro del periodo de gobierno seleccionado.</p>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="nombrePdt">Nombre del PDT <span class="text-danger fw-bolder">*</span>:</label>
        <input id="nombrePdt" type="text" v-model="namePdt" placeholder="Ingrese el nombre del plan de desarrollo">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.nombre_pdt" :key="index">{{err}}</li></ul>
    </div>
    <div class="form-control w-50">
        <label class="form-label m-0" for="fechaIni">Fecha de inicio <span class="text-danger fw-bolder">*</span>:</label>
        <input id="fechaIni" type="date" v-model="fechaIni" class="text-center">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.fecha_inicio" :key="index">{{err}}</li></ul>
    </div>
    <div class="form-control w-50">
        <label class="form-label m-0" for="fechaFin">Fecha de fin <span class="text-danger fw-bolder">*</span>:</label>
        <input id="fechaFin" type="date" v-model="fechaFin" class="text-center">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.fecha_final" :key="index">{{err}}</li></ul>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="representante">Nombre del mandatario electo <span class="text-danger fw-bolder">*</span>:</label>
        <input id="representante" type="text" v-model="representante" placeholder="Nombre del alcalde o mandatario">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.representante" :key="index">{{err}}</li></ul>
    </div>
    <div class="form-control w-50">
        <label class="form-label m-0" for="periodoGobierno">Periodo de gobierno <span class="text-danger fw-bolder">*</span>:</label>
        <select id="periodoGobierno" v-model="periodo" @change="sugerirFechasPeriodo()">
            <option value="">Seleccione</option>
            <option v-for="(p, index) in periodos" :key="p.id" :value="p.id">{{p.vigencia_inicial}} - {{p.vigencia_final}}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.periodo" :key="index">{{err}}</li></ul>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="visionPdt">Visión <span class="text-danger fw-bolder">*</span>:</label>
        <textarea id="visionPdt" rows="4" v-model="vision" placeholder="Describa la visión del plan de desarrollo"></textarea>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.vision" :key="index">{{err}}</li></ul>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="objetivoInput">Objetivos <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex gap-2">
            <input id="objetivoInput" type="text" v-model="txtObjetivo" @keyup.enter="addObjetivo()" placeholder="Digite un objetivo y haga clic en Agregar">
            <app-button color="primary" @click="addObjetivo()">Agregar</app-button>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.objetivos" :key="index">{{err}}</li></ul>
    </div>
</div>

<div class="table-responsive mt-2">
    <table class="table table-hover fw-normal">
        <thead>
            <tr>
                <th class="text-center" style="width:60px;">#</th>
                <th>Objetivo</th>
                <th class="text-center" style="width:90px;">Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-if="objetivos.length === 0">
                <td colspan="3" class="text-center">Agregue al menos un objetivo para el Plan de Desarrollo.</td>
            </tr>
            <tr v-for="(obj, index) in objetivos" :key="index">
                <td class="text-center">{{index + 1}}</td>
                <td>{{obj}}</td>
                <td class="text-center">
                    <app-button btn="eliminar" @click="delObjetivo(index)" title="Quitar objetivo"></app-button>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
