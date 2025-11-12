<?php headerAdmin($data); ?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control w-50">
            <label class="form-label" for="">Consecutivo:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">Estado:</label>
            <span :class="[intEstado == 'S' ? 'badge-success' : 'badge-danger']"class="badge">{{ intEstado == 'S' ? 'Activo' : 'Inactivo'}}</span>
        </div>
        <div class="form-control">
            <label class="form-label">Código:</label>
            <input type="text" :value="strCodigo" disabled>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li></ul>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="strNombre">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label" for="labelSelectName2">Sección <span class="text-danger fw-bolder">*</span>:</label>
            <select id="labelSelectName2" v-model="intSeccion">
                <option value="" selected>Seleccione</option>
                <option v-for="(data,index) in arrSecciones" :key="index" :value="data.id">{{data.id+" - "+data.nombre}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.seccion" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label">Vigencia <span class="text-danger fw-bolder">*</span>:</label>
            <input type="number" v-model="intVigencia">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.vigencia" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label" for="labelSelectName2">Entidades AESGPRI:</label>
            <select id="labelSelectName2" v-model="strEntidad">
                <option value="" selected>Seleccione</option>
                <option v-for="(data,index) in arrEntidades" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
            </select>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label">Estado <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="intEstado">
                <option value="S">Activo</option>
                <option value="N">Inactivo</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estado" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
