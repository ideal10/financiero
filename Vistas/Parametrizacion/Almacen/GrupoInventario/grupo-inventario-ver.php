<?php headerAdmin($data); ?>

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Código<span class="text-danger fw-bolder">*</span></label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text" class="text-center" v-model="grupo.codigo" disabled>
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
        
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Nombre<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="grupo.nombre">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Estado<span class="text-danger fw-bolder">*</span></label>
        <span :class="grupo.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
            {{ grupo.estado == 'S' ? 'Activo' : 'Desactivado' }}
        </span>
    </div>
</div>

<div class="d-flex">
    <div class="w-50 me-1">
        <label class="form-label m-0" for="">Concepto contable<span class="text-danger fw-bolder">*</span></label>
        <multiselect 
            v-model="grupo.concepto_contable" 
            track-by="codigo" 
            value-by="codigo"
            label="nombre" 
            placeholder="Seleccion concepto contable" 
            :options="arrConceptosContables" 
            :searchable="true">
        </multiselect>

        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.concepto_contable" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<?php footerAdmin($data); ?>
