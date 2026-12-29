<?php headerAdmin($data); ?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0">Consecutivo:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')" title="Anterior">&lt;</button>
            <input type="text" class="text-center" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')" title="Siguiente">&gt;</button>
        </div>
    </div>
    <div class="form-control w-25">
        <label class="form-label m-0">Estado:</label>
        <div>
            <span :class="strEstado === 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                {{ strEstado === 'S' ? 'Activo' : 'Inactivo' }}
            </span>
        </div>
    </div>
    <div class="form-control w-50">
        <label class="form-label m-0" for="selectPdt">Plan de desarrollo territorial <span class="text-danger fw-bolder">*</span>:</label>
        <select id="selectPdt" v-model="pdtId">
            <option value="">Seleccione</option>
            <option v-for="(pdt, index) in planes" :key="pdt.id" :value="pdt.id">{{pdt.nombre_pdt}} ({{pdt.periodo}})</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.pdt_id" :key="index">{{err}}</li></ul>
    </div>
</div>

<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label m-0" for="inputNombreEje">Nombre de la línea estratégica <span class="text-danger fw-bolder">*</span>:</label>
        <input id="inputNombreEje" type="text" v-model="nombreEje">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.nombre" :key="index">{{err}}</li></ul>
    </div>
    <div class="form-control w-25">
        <label class="form-label m-0" for="selectPrioridad">Nivel de prioridad <span class="text-danger fw-bolder">*</span>:</label>
        <select id="selectPrioridad" v-model="nivelPrioridad">
            <option value="">Seleccione</option>
            <option value="1">1 - Muy alta</option>
            <option value="2">2 - Alta</option>
            <option value="3">3 - Media</option>
            <option value="4">4 - Baja</option>
            <option value="5">5 - Muy baja</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.prioridad" :key="index">{{err}}</li></ul>
    </div>
    <div class="form-control w-25">
        <label class="form-label m-0" for="inputColor">Color indicativo <span class="text-danger fw-bolder">*</span>:</label>
        <input id="inputColor" type="color" v-model="color">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.color" :key="index">{{err}}</li></ul>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="txtDescripcion">Descripción <span class="text-danger fw-bolder">*</span>:</label>
        <textarea id="txtDescripcion" rows="3" v-model="descripcion"></textarea>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(err,index) in errores.descripcion" :key="index">{{err}}</li></ul>
    </div>
</div>
<?php footerAdmin($data); ?>
