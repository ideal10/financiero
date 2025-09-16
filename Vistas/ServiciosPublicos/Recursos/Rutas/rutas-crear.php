<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Nombre de ruta <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNombreRuta">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre_ruta" :key="index">{{data}}</li></ul>
        </div> 
    </div>
</div>
<?php footerAdmin($data);?>