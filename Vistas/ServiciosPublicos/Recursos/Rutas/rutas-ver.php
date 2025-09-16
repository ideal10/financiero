<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código <span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="number" class="text-center" v-model="intCodigo" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.id" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre de ruta <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNombreRuta">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre_ruta" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-15">
            <label class="form-label m-0" for="">Estado <span class="text-danger fw-bolder">*</span></label>
            <span :class="txtEstado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                {{ txtEstado == 'S' ? 'Activo' : 'Inactivo' }}
            </span>
        </div> 
    </div>
</div>
<?php footerAdmin($data);?>