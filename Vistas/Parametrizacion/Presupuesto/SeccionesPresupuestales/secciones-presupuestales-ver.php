<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">ID <span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="number" class="text-center" v-model="id" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.id" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-25">
            <label class="form-label">Código CUIPO<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="text-center" v-model="codigoSeccion">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="nombreSeccion">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control w-50">
            <label class="form-label">Tipo entidad <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="tipoEntidad">
                <option value="">Seleccione</option>
                <option value="S">Interno</option>
                <option value="N">Externo</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tipo_entidad" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control w-25">
            <label class="form-label">Estado <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="estadoSeccion">
                <option value="">Seleccione</option>
                <option value="S">Activo</option>
                <option value="N">Inactivo</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estado" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>